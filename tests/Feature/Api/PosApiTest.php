<?php

namespace Tests\Feature\Api;

use App\Models\Caixa;
use App\Models\ConfiguracaoLoja;
use App\Models\MovimentacaoCaixa;
use App\Models\Pedido;
use App\Models\PosEvento;
use App\Models\Venda;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Traits\CreatesTestData;

/**
 * API do app de vendas na maquininha Stone (api/integracao/pos/v1, 28/10/2026).
 * O dinheiro nunca pode sumir: cotação = valor gravado, Stone ≠ ERP → estorno,
 * reenvio com a mesma chave → uma venda só.
 */
class PosApiTest extends TestCase
{
    use RefreshDatabase, CreatesTestData;

    private const BASE = '/api/integracao/pos/v1';

    protected function setUp(): void
    {
        parent::setUp();
        [$this->empresa, $this->unidade] = $this->createTenant();
    }

    private function operador(string $perfil = 'caixa'): \App\Models\User
    {
        $user = $this->createUser($this->empresa, $this->unidade, $perfil);
        $user->unidades()->attach($this->unidade->id);

        return $user;
    }

    private function token(\App\Models\User $user): string
    {
        $r = $this->postJson(self::BASE . '/auth/login', [
            'email' => $user->email, 'senha' => 'password', 'serial' => 'PB0921TESTE', 'modelo' => 'P2',
        ]);
        $r->assertOk();

        return $r->json('token');
    }

    private function api(string $token): static
    {
        return $this->withHeaders(['Authorization' => 'Bearer ' . $token]);
    }

    private function venda(array $pagamento, array $extra = []): array
    {
        return array_merge([
            'chave' => (string) \Illuminate\Support\Str::uuid(),
            'itens' => [['produto_id' => $this->produto->id, 'quantidade' => 2]],
            'pagamento' => $pagamento,
        ], $extra);
    }

    private \App\Models\Produto $produto;

    private function prepararVenda(string $perfil = 'caixa'): array
    {
        $user = $this->operador($perfil);
        $this->produto = $this->createProduto($this->empresa, ['preco_venda' => 50.00, 'codigo_barras' => '7891000100103']);
        $this->darEntradaEstoque($this->unidade, $this->produto, 10, ['user_id' => $user->id]);
        $token = $this->token($user);
        $this->api($token)->postJson(self::BASE . '/caixa/abrir', ['valor_abertura' => 100])->assertOk();

        return [$user, $token];
    }

    public function test_login_devolve_token_e_loja_unica(): void
    {
        $user = $this->operador('vendedor');

        $r = $this->postJson(self::BASE . '/auth/login', ['email' => $user->email, 'senha' => 'password', 'serial' => 'X1']);

        $r->assertOk()->assertJsonPath('precisa_escolher_loja', false)->assertJsonCount(1, 'lojas');
        $this->assertStringStartsWith('pos_', $r->json('token'));
        $this->assertDatabaseHas('pos_tokens', ['user_id' => $user->id, 'unidade_id' => $this->unidade->id, 'dispositivo_serial' => 'X1']);
        $this->assertDatabaseMissing('pos_tokens', ['token_hash' => $r->json('token')]); // só o hash é salvo
    }

    public function test_login_com_senha_errada_e_sem_token(): void
    {
        $user = $this->operador();

        $this->postJson(self::BASE . '/auth/login', ['email' => $user->email, 'senha' => 'errada'])->assertStatus(422);
        $this->getJson(self::BASE . '/me')->assertStatus(401);
        $this->withHeaders(['Authorization' => 'Bearer pos_invalido'])->getJson(self::BASE . '/me')->assertStatus(401);
    }

    public function test_muitas_requisicoes_do_aparelho_nao_travam_o_login(): void
    {
        // Loja com várias maquininhas atrás do mesmo IP: o limite é por aparelho/e-mail, não um balde único por IP.
        $user = $this->operador();
        $token = $this->token($user);
        for ($i = 0; $i < 25; $i++) {
            $this->api($token)->getJson(self::BASE . '/me')->assertOk();
        }

        $outro = $this->operador('vendedor');
        $this->postJson(self::BASE . '/auth/login', ['email' => $outro->email, 'senha' => 'password'])->assertOk();
    }

    public function test_perfil_consulta_nao_entra_no_app(): void
    {
        $user = $this->operador('consulta');

        $this->postJson(self::BASE . '/auth/login', ['email' => $user->email, 'senha' => 'password'])->assertStatus(403);
    }

    public function test_me_traz_permissoes_do_perfil(): void
    {
        $token = $this->token($this->operador('caixa'));

        $this->api($token)->getJson(self::BASE . '/me')
            ->assertOk()
            ->assertJsonPath('permissoes.vender', true)
            ->assertJsonPath('permissoes.emitir_pedido', true) // caixa tira pedido, como na web desde 03/11/2026
            ->assertJsonPath('loja.id', $this->unidade->id)
            ->assertJsonPath('caixa', null);
    }

    public function test_busca_produto_por_codigo_de_barras_com_preco_e_estoque(): void
    {
        [, $token] = $this->prepararVenda();

        $this->api($token)->getJson(self::BASE . '/produtos?q=7891000100103')
            ->assertOk()
            ->assertJsonPath('produtos.0.id', $this->produto->id)
            ->assertJsonPath('produtos.0.precos.dinheiro_pix', 50)
            ->assertJsonPath('produtos.0.estoque', 10);
    }

    public function test_insumo_e_adicional_da_cafeteria_nao_aparecem_no_catalogo(): void
    {
        [, $token] = $this->prepararVenda();
        $this->createProduto($this->empresa, ['descricao' => 'Café em grão XYZ', 'tipo' => 'insumo']);
        $this->createProduto($this->empresa, ['descricao' => 'Calda XYZ', 'tipo' => 'adicional']);
        $produzido = $this->createProduto($this->empresa, ['descricao' => 'Cappuccino XYZ', 'tipo' => 'produzido']);

        $this->api($token)->getJson(self::BASE . '/produtos?q=XYZ')
            ->assertOk()
            ->assertJsonCount(1, 'produtos')
            ->assertJsonPath('produtos.0.id', $produzido->id);
    }

    public function test_produto_de_outra_empresa_nao_aparece(): void
    {
        [, $token] = $this->prepararVenda();
        [$outra] = $this->createTenant('2');
        $alheio = $this->createProduto($outra, ['descricao' => 'Produto alheio']);

        $this->api($token)->getJson(self::BASE . '/produtos/' . $alheio->id)->assertNotFound();
        $this->api($token)->getJson(self::BASE . '/produtos?q=alheio')->assertJsonCount(0, 'produtos');
    }

    public function test_catalogo_ordena_e_traz_foto_sem_caixa_aberto(): void
    {
        $user = $this->operador('vendedor');
        $barato = $this->createProduto($this->empresa, ['descricao' => 'Caneta', 'preco_venda' => 3.00, 'foto' => 'produtos/caneta.jpg']);
        $caro = $this->createProduto($this->empresa, ['descricao' => 'Agenda', 'preco_venda' => 40.00]);
        $meio = $this->createProduto($this->empresa, ['descricao' => 'Borracha', 'preco_venda' => 8.00]);
        $this->darEntradaEstoque($this->unidade, $meio, 50, ['user_id' => $user->id]);
        $this->darEntradaEstoque($this->unidade, $caro, 5, ['user_id' => $user->id]);
        $token = $this->token($user);
        $nomes = fn (string $ordem) => array_column($this->api($token)->getJson(self::BASE . '/produtos?ordem=' . $ordem)->assertOk()->json('produtos'), 'descricao');

        // Sem caixa aberto: o catálogo abre normalmente (só cobrar exige caixa)
        $this->assertNull(Caixa::withoutGlobalScopes()->where('user_id', $user->id)->where('status', 'aberto')->first());
        $this->assertSame(['Agenda', 'Borracha', 'Caneta'], $nomes('nome'));
        $this->assertSame(['Caneta', 'Borracha', 'Agenda'], $nomes('menor_preco'));
        $this->assertSame(['Agenda', 'Borracha', 'Caneta'], $nomes('maior_preco'));
        $this->assertSame(['Borracha', 'Agenda', 'Caneta'], $nomes('estoque'));
        $this->assertCount(3, $nomes('mais_vendidos'));

        $foto = collect($this->api($token)->getJson(self::BASE . '/produtos?q=Caneta')->json('produtos'))->first()['foto_url'];
        $this->assertStringEndsWith('/storage/produtos/caneta.jpg', $foto);
        $this->assertStringStartsWith('http', $foto);
        $this->api($token)->getJson(self::BASE . '/produtos?ordem=qualquer')->assertStatus(422);
    }

    public function test_mais_vendidos_vem_primeiro(): void
    {
        [$user, $token] = $this->prepararVenda();
        $this->createProduto($this->empresa, ['descricao' => 'AAA nunca vendido', 'preco_venda' => 1.00]);
        $this->api($token)->postJson(self::BASE . '/vendas', $this->venda(['forma' => 'dinheiro', 'valor_base' => 100, 'valor_recebido' => 100]))->assertOk();

        $primeiro = $this->api($token)->getJson(self::BASE . '/produtos?ordem=mais_vendidos')->json('produtos.0.id');
        $this->assertSame($this->produto->id, $primeiro);
    }

    public function test_vender_sem_caixa_aberto_e_bloqueado(): void
    {
        $user = $this->operador();
        $this->produto = $this->createProduto($this->empresa);
        $token = $this->token($user);

        $this->api($token)->postJson(self::BASE . '/vendas/cotar', $this->venda(['forma' => 'dinheiro']))
            ->assertStatus(409)->assertJsonPath('codigo', 'caixa_fechado');
    }

    public function test_cotar_nao_grava_nada(): void
    {
        [, $token] = $this->prepararVenda();

        $this->api($token)->postJson(self::BASE . '/vendas/cotar', $this->venda(['forma' => 'pix']))
            ->assertOk()->assertJsonPath('total', 100)->assertJsonPath('total_centavos', 10000);

        $this->assertSame(0, Venda::withoutGlobalScopes()->count());
    }

    public function test_cotar_credito_parcelado_inclui_juros_da_loja(): void
    {
        ConfiguracaoLoja::create([
            'empresa_id' => $this->empresa->id, 'unidade_id' => $this->unidade->id,
            'juros_por_parcela' => ['3' => 5], 'max_parcelas' => 12,
        ]);
        [, $token] = $this->prepararVenda();

        $r = $this->api($token)->postJson(self::BASE . '/vendas/cotar', $this->venda(['forma' => 'cartao_credito', 'parcelas' => 3]));

        $r->assertOk();
        $this->assertGreaterThan(100, $r->json('total'));
        $this->assertGreaterThan(0, $r->json('juros'));
        $this->assertSame(100.0, (float) $r->json('valor_base'));
    }

    public function test_venda_em_dinheiro_com_troco_entra_no_caixa(): void
    {
        [$user, $token] = $this->prepararVenda();

        $r = $this->api($token)->postJson(self::BASE . '/vendas', $this->venda([
            'forma' => 'dinheiro', 'valor_base' => 100, 'valor_recebido' => 150,
        ]));

        $r->assertOk()->assertJsonPath('venda.total', 100)->assertJsonPath('venda.troco', 50);
        $this->assertNotEmpty($r->json('cupom'));
        $this->assertTrue(collect($r->json('cupom'))->contains('v', 'RECIBO'));

        $venda = Venda::withoutGlobalScopes()->first();
        $this->assertSame($user->id, $venda->vendedor_id);
        $this->assertSame(100.0, (float) MovimentacaoCaixa::withoutGlobalScopes()->where('venda_id', $venda->id)->sum('valor'));
    }

    public function test_venda_no_credito_grava_dados_da_stone_e_e_idempotente(): void
    {
        [, $token] = $this->prepararVenda();
        $payload = $this->venda([
            'forma' => 'cartao_credito', 'parcelas' => 1, 'valor_base' => 100,
            'stone' => ['atk' => 'ATK123', 'autorizacao' => '654321', 'bandeira' => 'VISA', 'valor_centavos' => 10000, 'tipo' => 'CREDIT'],
        ]);

        $this->api($token)->postJson(self::BASE . '/vendas', $payload)->assertOk()->assertJsonPath('repetida', false);
        // Rede caiu depois da resposta: o app reenvia com a MESMA chave.
        $this->api($token)->postJson(self::BASE . '/vendas', $payload)->assertOk()->assertJsonPath('repetida', true);

        $this->assertSame(1, Venda::withoutGlobalScopes()->count());
        $pg = Venda::withoutGlobalScopes()->first()->pagamento_detalhes[0];
        $this->assertSame('01', $pg['bandeira']); // tBand Visa na NFC-e
        $this->assertSame('16501555000157', $pg['cnpj_credenciadora']);
        $this->assertSame('654321', $pg['autorizacao']);
        $this->assertSame('ATK123', $pg['stone_atk']);
    }

    public function test_valor_da_stone_diferente_do_total_pede_estorno_e_nao_grava(): void
    {
        [, $token] = $this->prepararVenda();

        $this->api($token)->postJson(self::BASE . '/vendas', $this->venda([
            'forma' => 'cartao_debito', 'valor_base' => 100,
            'stone' => ['atk' => 'ATK9', 'valor_centavos' => 9000],
        ]))->assertStatus(409)->assertJsonPath('estornar', true)->assertJsonPath('total_centavos', 10000);

        $this->assertSame(0, Venda::withoutGlobalScopes()->count());
        $this->assertDatabaseHas('pos_eventos', ['tipo' => 'valor_divergente']);
    }

    public function test_cancelar_venda_propria_estorna_o_caixa(): void
    {
        [, $token] = $this->prepararVenda();
        $id = $this->api($token)->postJson(self::BASE . '/vendas', $this->venda([
            'forma' => 'pix', 'valor_base' => 100, 'stone' => ['atk' => 'PIX1', 'valor_centavos' => 10000],
        ]))->json('venda.id');

        $this->api($token)->postJson(self::BASE . "/vendas/{$id}/cancelamento/validar")
            ->assertOk()->assertJsonPath('estornos.0.atk', 'PIX1')->assertJsonPath('estornos.0.valor_centavos', 10000);

        $this->api($token)->postJson(self::BASE . "/vendas/{$id}/cancelar", ['motivo' => 'Cliente desistiu', 'estornos' => [['atk' => 'PIX1', 'ok' => true]]])
            ->assertOk()->assertJsonPath('venda.status', 'cancelada');

        $this->assertDatabaseHas('movimentacoes_caixa', ['venda_id' => $id, 'tipo' => 'estorno', 'valor' => 100]);
    }

    public function test_vendedor_nao_cancela_venda_de_outro(): void
    {
        [, $tokenCaixa] = $this->prepararVenda();
        $id = $this->api($tokenCaixa)->postJson(self::BASE . '/vendas', $this->venda(['forma' => 'dinheiro', 'valor_base' => 100]))->json('venda.id');

        $outro = $this->operador('vendedor');
        $tokenOutro = $this->token($outro);

        $this->api($tokenOutro)->postJson(self::BASE . "/vendas/{$id}/cancelamento/validar")->assertStatus(422);
    }

    public function test_pedido_emitido_confirmado_e_recebido_no_pix(): void
    {
        [, $token] = $this->prepararVenda('gerente');
        $cliente = $this->createCliente($this->empresa);
        $chave = (string) \Illuminate\Support\Str::uuid();
        $payload = ['chave' => $chave, 'cliente_id' => $cliente->id, 'confirmar' => true,
            'itens' => [['produto_id' => $this->produto->id, 'quantidade' => 3]], 'condicao_pagamento' => 'pix'];

        $r = $this->api($token)->postJson(self::BASE . '/pedidos', $payload);
        $r->assertOk()->assertJsonPath('pedido.status', 'confirmado')->assertJsonPath('pedido.total', 150);
        $this->assertTrue(collect($r->json('cupom'))->contains(fn ($l) => str_starts_with($l['v'] ?? '', 'PEDIDO Nº')));
        $this->api($token)->postJson(self::BASE . '/pedidos', $payload)->assertJsonPath('repetida', true);
        $this->assertSame(1, Pedido::withoutGlobalScopes()->count());

        $id = $r->json('pedido.id');
        $this->api($token)->postJson(self::BASE . "/pedidos/{$id}/faturar", [
            'chave' => (string) \Illuminate\Support\Str::uuid(),
            'pagamento' => ['forma' => 'pix', 'stone' => ['atk' => 'PIXPED', 'valor_centavos' => 15000]],
        ])->assertOk()->assertJsonPath('venda.total', 150);

        $this->assertSame('faturado', Pedido::withoutGlobalScopes()->find($id)->status->value);
        $venda = Venda::withoutGlobalScopes()->where('pedido_id', $id)->first();
        $this->assertSame('PIXPED', $venda->pagamento_detalhes[0]['stone_atk']);
        $this->assertSame(150.0, (float) MovimentacaoCaixa::withoutGlobalScopes()->where('venda_id', $venda->id)->sum('valor'));
    }

    public function test_pedido_de_balcao_sem_cliente_com_nome_e_cobrado_depois(): void
    {
        // Cafeteria: tira o pedido só com o nome, entrega e cobra depois.
        [, $token] = $this->prepararVenda('gerente');
        $r = $this->api($token)->postJson(self::BASE . '/pedidos', [
            'chave' => (string) \Illuminate\Support\Str::uuid(), 'identificacao' => 'Ana  mesa 4', 'observacoes' => 'sem açúcar',
            'confirmar' => true, 'itens' => [['produto_id' => $this->produto->id, 'quantidade' => 1]],
        ]);
        $r->assertOk()->assertJsonPath('pedido.cliente', null)->assertJsonPath('pedido.identificacao', 'Ana mesa 4');
        $cupom = collect($r->json('cupom'))->pluck('v');
        $this->assertTrue($cupom->contains('PARA: ANA MESA 4'));
        // Desde 20/11/2026 o cupom junta linhas vizinhas num item só (PosCupomService::compactar,
        // que estava em produção sem commit): procurar o texto dentro do item, não o item inteiro.
        $this->assertTrue($cupom->contains(fn ($v) => str_contains((string) $v, 'sem açúcar')));
        $this->assertFalse($cupom->contains(fn ($v) => str_contains((string) $v, 'Assinatura do cliente')));

        $id = $r->json('pedido.id');
        $this->assertNull(Pedido::withoutGlobalScopes()->find($id)->cliente_id);
        $this->assertSame($id, $this->api($token)->getJson(self::BASE . '/pedidos?q=Ana')->json('pedidos.0.id'));
        $this->assertSame('Ana mesa 4', $this->api($token)->getJson(self::BASE . '/pedidos?q=Ana')->json('pedidos.0.identificacao'));

        $this->api($token)->postJson(self::BASE . "/pedidos/{$id}/faturar", [
            'chave' => (string) \Illuminate\Support\Str::uuid(), 'pagamento' => ['forma' => 'dinheiro', 'valor_recebido' => 50],
        ])->assertOk()->assertJsonPath('venda.total', 50);
        $this->assertSame('faturado', Pedido::withoutGlobalScopes()->find($id)->status->value);

        // Cliente informado que não é da empresa continua recusado
        $this->api($token)->postJson(self::BASE . '/pedidos', ['chave' => (string) \Illuminate\Support\Str::uuid(), 'cliente_id' => 999999,
            'itens' => [['produto_id' => $this->produto->id, 'quantidade' => 1]]])->assertStatus(422);
    }

    public function test_lista_de_pedidos_separa_pago_e_a_receber_com_totais(): void
    {
        [, $token] = $this->prepararVenda('gerente');
        $pedido = fn (string $nome, int $qtd) => $this->api($token)->postJson(self::BASE . '/pedidos', [
            'chave' => (string) \Illuminate\Support\Str::uuid(), 'identificacao' => $nome, 'confirmar' => true,
            'itens' => [['produto_id' => $this->produto->id, 'quantidade' => $qtd]],
        ])->assertOk()->json('pedido.id');
        $aberto = $pedido('Bruno', 1);               // R$ 50 a receber
        $pago = $pedido('Carla', 2);                 // R$ 100, recebido no PIX
        $this->api($token)->postJson(self::BASE . "/pedidos/{$pago}/faturar", [
            'chave' => (string) \Illuminate\Support\Str::uuid(),
            'pagamento' => ['forma' => 'pix', 'stone' => ['atk' => 'PAGO1', 'valor_centavos' => 10000]],
        ])->assertOk();

        $aReceber = $this->api($token)->getJson(self::BASE . '/pedidos?pagamento=a_receber')->assertOk();
        $this->assertSame([$aberto], array_column($aReceber->json('pedidos'), 'id'));
        $this->assertFalse($aReceber->json('pedidos.0.pago'));
        $this->assertSame(['qtd' => 1, 'valor' => 50], $aReceber->json('totais.a_receber'));
        $this->assertSame(['qtd' => 1, 'valor' => 100], $aReceber->json('totais.pago'));

        $pagos = $this->api($token)->getJson(self::BASE . '/pedidos?pagamento=pago')->assertOk();
        $this->assertSame([$pago], array_column($pagos->json('pedidos'), 'id'));
        $this->assertTrue($pagos->json('pedidos.0.pago'));

        // Faturado pelo ERP com conta ainda em aberto (a prazo) continua "a receber"
        Pedido::withoutGlobalScopes()->whereKey($aberto)->update(['status' => 'faturado']);
        $this->assertSame([$aberto], array_column($this->api($token)->getJson(self::BASE . '/pedidos?pagamento=a_receber')->json('pedidos'), 'id'));
        // A busca vale para os totais também
        $this->assertSame(0, $this->api($token)->getJson(self::BASE . '/pedidos?pagamento=pago&q=Bruno')->json('totais.pago.qtd'));
        $this->api($token)->getJson(self::BASE . '/pedidos?pagamento=outro')->assertStatus(422);
    }

    public function test_perfil_caixa_emite_pedido_como_na_web(): void
    {
        // Caixa passou a tirar pedido na web em 03/11/2026; o app segue a mesma matriz
        [, $token] = $this->prepararVenda('caixa');
        $cliente = $this->createCliente($this->empresa);

        $this->api($token)->postJson(self::BASE . '/pedidos', [
            'chave' => 'chave-123456', 'cliente_id' => $cliente->id,
            'itens' => [['produto_id' => $this->produto->id, 'quantidade' => 1]],
        ])->assertSuccessful();
    }

    public function test_fechar_caixa_e_comprovante(): void
    {
        [, $token] = $this->prepararVenda();
        $this->api($token)->postJson(self::BASE . '/vendas', $this->venda(['forma' => 'dinheiro', 'valor_base' => 100]))->assertOk();

        $r = $this->api($token)->postJson(self::BASE . '/caixa/fechar', ['valor_contado' => 200]);
        $r->assertOk()->assertJsonPath('caixa.status', 'fechado')->assertJsonPath('caixa.resumo.esperado_dinheiro', 200);

        $this->api($token)->getJson(self::BASE . '/caixa/' . $r->json('caixa.id') . '/comprovante')
            ->assertOk()->assertJsonFragment(['v' => 'FECHAMENTO DE CAIXA']);
        $this->assertSame('fechado', Caixa::withoutGlobalScopes()->find($r->json('caixa.id'))->status->value);
    }

    public function test_eventos_do_app_ficam_no_log(): void
    {
        $token = $this->token($this->operador());

        $this->api($token)->postJson(self::BASE . '/eventos', ['eventos' => [
            ['tipo' => 'stone_pagamento_recusado', 'mensagem' => 'Senha inválida', 'dados' => ['codigo' => '-6']],
            ['tipo' => 'impressao_sem_papel'],
        ]])->assertOk()->assertJsonPath('gravados', 2);

        $this->assertSame(1, PosEvento::where('tipo', 'app_stone_pagamento_recusado')->count());
        $this->assertSame(1, PosEvento::where('tipo', 'login')->count());
    }

    // ─── 23/11/2026: pedido do app nas regras do ERP ───

    private function pedidoApp(string $token, array $extra = []): \Illuminate\Testing\TestResponse
    {
        return $this->api($token)->postJson(self::BASE . '/pedidos', array_merge([
            'chave' => (string) \Illuminate\Support\Str::uuid(), 'confirmar' => true,
            'itens' => [['produto_id' => $this->produto->id, 'quantidade' => 2]],
        ], $extra));
    }

    public function test_pedido_no_app_sai_na_tabela_da_condicao_de_pagamento(): void
    {
        ConfiguracaoLoja::create([
            'empresa_id' => $this->empresa->id, 'unidade_id' => $this->unidade->id, 'percentual_credito' => 10,
        ]);
        [, $token] = $this->prepararVenda('gerente');

        $this->pedidoApp($token, ['condicao_pagamento' => 'cartao_credito'])->assertOk()
            ->assertJsonPath('pedido.total', 110)->assertJsonPath('pedido.itens.0.preco_unitario', 55);
        $this->pedidoApp($token, ['condicao_pagamento' => 'pix'])->assertOk()->assertJsonPath('pedido.total', 100);
        $this->pedidoApp($token)->assertOk()->assertJsonPath('pedido.total', 100);
    }

    public function test_pedido_no_app_com_preco_do_cartao_da_desconto_no_pix(): void
    {
        // Loja que cadastra o preço do cartão: PIX leva o desconto à vista, como na tela do pedido
        ConfiguracaoLoja::create([
            'empresa_id' => $this->empresa->id, 'unidade_id' => $this->unidade->id,
            'preco_base' => 'cartao', 'desconto_avista_percentual' => 10,
        ]);
        [, $token] = $this->prepararVenda('gerente');

        $this->pedidoApp($token, ['condicao_pagamento' => 'pix'])->assertOk()->assertJsonPath('pedido.total', 90);
        $this->pedidoApp($token, ['condicao_pagamento' => 'cartao_credito'])->assertOk()->assertJsonPath('pedido.total', 100);
    }

    public function test_pedido_no_app_respeita_desconto_maximo_da_loja(): void
    {
        ConfiguracaoLoja::create([
            'empresa_id' => $this->empresa->id, 'unidade_id' => $this->unidade->id, 'desconto_max_percentual' => 10,
        ]);
        [, $token] = $this->prepararVenda('gerente');

        $this->pedidoApp($token, ['desconto_valor' => 15])->assertStatus(422)
            ->assertJsonPath('erro', 'Desconto acima do máximo permitido pela loja (10%).');
        $this->pedidoApp($token, ['itens' => [['produto_id' => $this->produto->id, 'quantidade' => 2, 'desconto_percentual' => 20]]])
            ->assertStatus(422);
        $this->assertSame(0, Pedido::withoutGlobalScopes()->count());

        // Dentro do limite (R$ 10 = 10%): grava
        $this->pedidoApp($token, ['desconto_valor' => 10])->assertOk()->assertJsonPath('pedido.total', 90);

        // A venda direta já seguia a mesma trava
        $this->api($token)->postJson(self::BASE . '/vendas/cotar', $this->venda(['forma' => 'pix'], ['desconto_valor' => 15]))
            ->assertStatus(422);
    }

    public function test_me_traz_desconto_maximo_da_loja(): void
    {
        [, $token] = $this->prepararVenda();
        $this->api($token)->getJson(self::BASE . '/me')->assertJsonPath('regras.desconto_max_percentual', null);

        ConfiguracaoLoja::create([
            'empresa_id' => $this->empresa->id, 'unidade_id' => $this->unidade->id, 'desconto_max_percentual' => 7.5,
        ]);
        $this->api($token)->getJson(self::BASE . '/me')->assertJsonPath('regras.desconto_max_percentual', 7.5);
    }

    private function ligarNfce(array $configLoja): void
    {
        \Illuminate\Support\Facades\Bus::fake([\App\Jobs\BaixarXmlNotaJob::class]);
        \App\Models\ConfiguracaoFiscal::withoutGlobalScopes()->create([
            'empresa_id' => $this->empresa->id, 'unidade_id' => $this->unidade->id, 'ambiente' => 'homologacao',
            'focus_token' => 'tok-pos', 'serie_nfe' => 1, 'serie_nfce' => 1, 'csc_nfce' => 'CSC', 'csc_id_nfce' => '1',
            'emissao_fiscal_ativa' => true, 'emite_nfce' => true, 'tipo_cupom_pdv' => 'fiscal',
        ]);
        ConfiguracaoLoja::create(['empresa_id' => $this->empresa->id, 'unidade_id' => $this->unidade->id] + $configLoja);
        \Illuminate\Support\Facades\Http::fake([
            '*focusnfe.com.br/v2/nfce*' => \Illuminate\Support\Facades\Http::response([
                'status' => 'erro_autorizacao', 'status_sefaz' => '778', 'mensagem_sefaz' => 'Rejeicao: NCM inexistente',
            ], 200),
        ]);
    }

    private function receberPedido(string $token, array $extra = []): \Illuminate\Testing\TestResponse
    {
        $this->produto->update(['ncm' => '61091000', 'cfop' => '5102']);
        $id = $this->pedidoApp($token)->assertOk()->json('pedido.id');

        return $this->api($token)->postJson(self::BASE . "/pedidos/{$id}/faturar", array_merge([
            'chave' => (string) \Illuminate\Support\Str::uuid(),
            'pagamento' => ['forma' => 'cartao_debito', 'stone' => ['atk' => 'DEB1', 'bandeira' => 'VISA', 'valor_centavos' => 10000]],
        ], $extra));
    }

    public function test_receber_pedido_sem_escolha_segue_a_regra_da_loja_e_avisa_nfce_rejeitada(): void
    {
        $this->ligarNfce(['cupom_automatico_cartao' => true]);
        [, $token] = $this->prepararVenda('gerente');

        // Cartão + "cupom automático no cartão": emite sem o operador escolher; rejeição chega ao app
        $r = $this->receberPedido($token)->assertOk()->assertJsonPath('venda.total', 100);
        $this->assertSame('rejeitada', $r->json('nfce.status'));
        $this->assertStringContainsString('NCM inexistente', (string) $r->json('nfce_erro'));
        $this->assertSame(1, \App\Models\NotaFiscal::withoutGlobalScopes()->where('tipo', 'nfce')->count());

        // "Recibo" escolhido pelo operador: não emite
        $this->receberPedido($token, ['documento' => 'recibo'])->assertOk()->assertJsonPath('nfce', null);
        $this->assertSame(1, \App\Models\NotaFiscal::withoutGlobalScopes()->where('tipo', 'nfce')->count());
    }

    public function test_receber_pedido_sem_escolha_na_loja_de_recibo_nao_emite(): void
    {
        $this->ligarNfce(['cupom_automatico_cartao' => false, 'cpf_emite_fiscal' => false, 'padrao_impressao' => 'recibo']);
        [, $token] = $this->prepararVenda('gerente');

        $this->receberPedido($token)->assertOk()->assertJsonPath('nfce', null)->assertJsonPath('nfce_erro', null);
        $this->assertSame(0, \App\Models\NotaFiscal::withoutGlobalScopes()->count());
    }
}
