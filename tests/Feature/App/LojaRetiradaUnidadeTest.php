<?php

namespace Tests\Feature\App;

use App\Models\LojaOnline;
use App\Models\Pedido;
use App\Models\Unidade;
use App\Services\LojaOnline\Exclusivos\StiloVinte;
use App\Services\LojaOnline\LojasFisicas;
use App\Services\LojaOnline\ModelosLoja;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use Tests\Traits\CreatesTestData;

/**
 * Lojas físicas na loja online + modelo exclusivo STILO VINTE (02/12/2026).
 *
 * A regra é da loja (`lojas_online.config.lojas_fisicas`): quais lojas aparecem, com que
 * nome, onde dá para RETIRAR e o ponto no mapa. Retirada em outra unidade = o pedido nasce
 * nela e é o estoque dela que conta; a unidade só é oferecida se tiver todas as peças.
 * Sem nada gravado, a loja segue como sempre: retirada só na loja de origem, sem escolha.
 */
class LojaRetiradaUnidadeTest extends TestCase
{
    use RefreshDatabase, CreatesTestData;

    private $dono;
    private Unidade $filial;
    private Unidade $shopping;
    private $vestido;
    private $blusa;
    private LojaOnline $loja;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->empresa, $this->unidade] = $this->createTenant();
        $this->dono = $this->createUser($this->empresa, $this->unidade, 'dono');
        $this->empresa->update(['exige_documento_cadastro' => false]);

        $nova = fn (string $nome, string $rua) => Unidade::withoutGlobalScopes()->create([
            'empresa_id' => $this->empresa->id, 'nome' => $nome, 'status' => 'ativa', 'cep' => '64000090', 'cnpj' => $this->unidade->cnpj,
            'logradouro' => $rua, 'numero' => '10', 'bairro' => 'Centro', 'cidade' => 'Teresina', 'uf' => 'PI', 'telefone' => '86999990000',
        ]);
        $this->filial = $nova('02 FILIAL', 'Rua Barroso');
        $this->shopping = $nova('05 PRIME', 'Avenida Ininga');

        $this->vestido = $this->createProduto($this->empresa, ['preco_venda' => 100, 'descricao' => 'Vestido Aurora']);
        $this->blusa = $this->createProduto($this->empresa, ['preco_venda' => 40, 'descricao' => 'Blusa Canelada']);
        foreach ([$this->vestido, $this->blusa] as $p) {
            $p->forceFill(['loja_online' => true])->save();
        }
        // origem: tem as duas peças · filial: só o vestido · shopping: as duas
        $this->darEntradaEstoque($this->unidade, $this->vestido, 5, ['user_id' => $this->dono->id]);
        $this->darEntradaEstoque($this->unidade, $this->blusa, 5, ['user_id' => $this->dono->id]);
        $this->darEntradaEstoque($this->filial, $this->vestido, 2, ['user_id' => $this->dono->id]);
        $this->darEntradaEstoque($this->shopping, $this->vestido, 1, ['user_id' => $this->dono->id]);
        $this->darEntradaEstoque($this->shopping, $this->blusa, 3, ['user_id' => $this->dono->id]);

        $this->loja = LojaOnline::create([
            'empresa_id' => $this->empresa->id, 'ativo' => true, 'publicada' => true, 'slug' => 'moda',
            'nome' => 'Loja Moda', 'unidade_id' => $this->unidade->id, 'modelo' => 'vitrine',
        ]);
    }

    private function ligarRetirada(array $unidades): void
    {
        $cfg = [];
        foreach ([$this->unidade, $this->filial, $this->shopping] as $u) {
            $cfg[$u->id] = ['mostrar' => true, 'nome' => '', 'retirada' => in_array($u->id, $unidades, true), 'horario' => '', 'lat' => null, 'lng' => null];
        }
        $cfg[$this->shopping->id]['nome'] = 'Riverside Shopping';
        $cfg[$this->shopping->id]['horario'] = 'Seg a sáb, 10h às 22h';
        $this->loja->update(['config' => [LojasFisicas::CHAVE => $cfg] + ($this->loja->config ?? [])]);
    }

    private function por(int $produtoId, int $quantidade = 1)
    {
        return $this->postJson('/loja/moda/carrinho/adicionar', ['produto_id' => $produtoId, 'quantidade' => $quantidade]);
    }

    private function fechar(array $extra = [])
    {
        return $this->post('/loja/moda/finalizar', $extra + [
            'nome' => 'Clara Cliente', 'telefone' => '(86) 98888-2222', 'entrega' => 'retirada', 'pagamento' => 'combinar',
        ]);
    }

    private function ultimoPedido(): ?Pedido
    {
        return Pedido::withoutGlobalScopes()->whereNotNull('loja_token')->orderByDesc('id')->first();
    }

    public function test_loja_que_nao_configurou_continua_retirando_so_na_origem_sem_escolha(): void
    {
        $this->assertFalse(LojasFisicas::temEscolha($this->loja));
        $this->assertSame([$this->unidade->id], LojasFisicas::deRetirada($this->loja)->keys()->all());

        $this->por($this->vestido->id);
        $this->get('/loja/moda/finalizar')->assertOk()->assertDontSee('class="lj-retirar"', false)->assertDontSee('retirada_unidade_id', false);
        $this->fechar()->assertRedirect();

        $pedido = $this->ultimoPedido();
        $this->assertNotNull($pedido);
        $this->assertSame($this->unidade->id, (int) $pedido->unidade_id);
        $this->assertSame('retirada', $pedido->metodo_entrega);
    }

    public function test_com_mais_de_uma_loja_o_fechamento_lista_as_lojas_e_marca_a_que_nao_tem_a_peca(): void
    {
        $this->ligarRetirada([$this->unidade->id, $this->filial->id, $this->shopping->id]);
        $this->assertTrue(LojasFisicas::temEscolha($this->loja->fresh()));

        $this->por($this->vestido->id);
        $this->por($this->blusa->id);

        $tela = $this->get('/loja/moda/finalizar')->assertOk()
            ->assertSee('Em qual loja você retira?')
            ->assertSee('Riverside Shopping')->assertSee('Seg a sáb, 10h às 22h')
            ->assertSee('02 Filial')
            ->assertSee('Não tem lá: Blusa Canelada');
        // a filial (sem a blusa) vem desligada; as outras duas, não
        $html = $tela->getContent();
        $this->assertSame(1, preg_match_all('/lj-retirar__loja"\s+data-indisponivel/', $html));
        $this->assertMatchesRegularExpression('/name="retirada_unidade_id" value="' . $this->filial->id . '"[^>]*disabled/', $html);
        $this->assertDoesNotMatchRegularExpression('/name="retirada_unidade_id" value="' . $this->shopping->id . '"[^>]*disabled/', $html);
    }

    public function test_pedido_de_retirada_nasce_na_unidade_escolhida(): void
    {
        $this->ligarRetirada([$this->unidade->id, $this->filial->id, $this->shopping->id]);
        $this->por($this->vestido->id);
        $this->por($this->blusa->id, 2);

        $this->fechar(['retirada_unidade_id' => $this->shopping->id])->assertRedirect()->assertSessionMissing('loja_erro');

        $pedido = $this->ultimoPedido();
        $this->assertSame($this->shopping->id, (int) $pedido->unidade_id);
        $this->assertNull($pedido->estoque_id);
        $this->assertStringContainsString('RETIRADA na loja: Riverside Shopping', (string) $pedido->observacoes_internas);

        // a tela do pedido mostra a loja escolhida, com o nome do site
        $this->get('/loja/moda/pedido/' . $pedido->loja_token)->assertOk()->assertSee('Riverside Shopping')->assertSee('Avenida Ininga');
    }

    public function test_sem_escolher_a_loja_ou_escolhendo_a_que_nao_tem_a_peca_o_pedido_nao_fecha(): void
    {
        $this->ligarRetirada([$this->unidade->id, $this->filial->id, $this->shopping->id]);
        $this->por($this->vestido->id);
        $this->por($this->blusa->id);

        $this->fechar()->assertRedirect('/loja/moda/finalizar')->assertSessionHasErrors('retirada_unidade_id');
        $this->assertNull($this->ultimoPedido());

        // envio direto, sem passar pela tela: a filial não tem a blusa
        $this->fechar(['retirada_unidade_id' => $this->filial->id])->assertRedirect('/loja/moda/finalizar')->assertSessionHas('loja_erro');
        $this->assertStringContainsString('Blusa Canelada', (string) session('loja_erro'));
        $this->assertNull($this->ultimoPedido());

        // loja de outra empresa / que não aceita retirada não passa
        $this->fechar(['retirada_unidade_id' => 999999])->assertSessionHasErrors('retirada_unidade_id');
        $this->assertNull($this->ultimoPedido());
    }

    public function test_reserva_de_uma_loja_nao_tira_saldo_da_outra(): void
    {
        $this->ligarRetirada([$this->unidade->id, $this->filial->id, $this->shopping->id]);
        $loja = $this->loja->fresh();

        // um pedido leva o único vestido do shopping
        $this->por($this->vestido->id);
        $this->fechar(['retirada_unidade_id' => $this->shopping->id])->assertRedirect();

        $this->assertSame(0.0, LojasFisicas::saldos($loja, $this->shopping->id, [$this->vestido->id])[$this->vestido->id]);
        $this->assertSame(2.0, LojasFisicas::saldos($loja, $this->filial->id, [$this->vestido->id])[$this->vestido->id]);
        // a vitrine (loja de origem) segue com as 5
        $this->assertSame(5.0, (new \App\Services\LojaOnline\CatalogoLoja($loja))->saldo($this->vestido->id));

        // a próxima cliente já não consegue retirar o vestido no shopping
        $this->por($this->vestido->id);
        $this->fechar(['retirada_unidade_id' => $this->shopping->id])->assertRedirect('/loja/moda/finalizar')->assertSessionHas('loja_erro');
    }

    public function test_entrega_no_endereco_nao_muda_e_sai_da_loja_de_origem(): void
    {
        $this->ligarRetirada([$this->filial->id, $this->shopping->id]);
        $this->por($this->vestido->id);

        // retirada_unidade_id mandado junto com entrega é ignorado
        $this->post('/loja/moda/finalizar', [
            'nome' => 'Clara Cliente', 'telefone' => '(86) 98888-2222', 'entrega' => 'entrega', 'pagamento' => 'combinar',
            'cep' => '64000-090', 'logradouro' => 'Rua Rui Barbosa', 'numero' => '10', 'bairro' => 'Centro', 'cidade' => 'Teresina', 'uf' => 'PI',
            'retirada_unidade_id' => $this->shopping->id,
        ])->assertRedirect();

        $pedido = $this->ultimoPedido();
        $this->assertNotNull($pedido);
        $this->assertSame($this->unidade->id, (int) $pedido->unidade_id);
        $this->assertSame('entrega', $pedido->metodo_entrega);
    }

    public function test_pagina_do_produto_diz_em_quais_lojas_da_para_retirar(): void
    {
        $this->ligarRetirada([$this->unidade->id, $this->filial->id, $this->shopping->id]);
        $onde = LojasFisicas::ondeTem($this->loja->fresh(), $this->blusa->id)->pluck('nome')->all();
        $this->assertContains('Riverside Shopping', $onde);
        $this->assertNotContains('02 Filial', $onde);

        $caminho = (new \App\Services\LojaOnline\CatalogoLoja($this->loja))->paraVitrine(collect([$this->blusa]))->first()['caminho'];
        $this->get('/loja/moda/' . $caminho)->assertOk()->assertSee('Retire na loja')->assertSee('Riverside Shopping');
    }

    public function test_tela_lojas_fisicas_grava_so_o_que_e_da_empresa_e_recusa_ponto_fora_do_brasil(): void
    {
        [$outraEmpresa, $outraUnidade] = $this->createTenant('2');

        $this->actingAsUser($this->dono, $this->unidade)->get('/app/loja-online/lojas-fisicas')->assertOk()
            ->assertSee('02 FILIAL')->assertSee('05 PRIME')->assertSee('loja de origem do site');

        $this->actingAsUser($this->dono, $this->unidade)->put('/app/loja-online/lojas-fisicas', ['lojas' => [
            $this->unidade->id => ['mostrar' => '1', 'retirada' => '1', 'nome' => 'Centro <b>x</b>', 'horario' => '8h às 18h', 'lat' => '-5.0892', 'lng' => '-42.8016'],
            $this->filial->id => ['nome' => 'Barroso', 'lat' => '48.85', 'lng' => '2.35'],
            $outraUnidade->id => ['mostrar' => '1', 'retirada' => '1', 'nome' => 'Invasora'],
        ]])->assertRedirect('/app/loja-online/lojas-fisicas')->assertSessionHas('success');

        $cfg = $this->loja->fresh()->config[LojasFisicas::CHAVE];
        $this->assertEquals(['mostrar' => true, 'nome' => 'Centro x', 'retirada' => true, 'horario' => '8h às 18h', 'lat' => -5.0892, 'lng' => -42.8016, 'foto' => ''], $cfg[$this->unidade->id]);
        $this->assertFalse($cfg[$this->filial->id]['mostrar']);
        $this->assertFalse($cfg[$this->filial->id]['retirada']);
        $this->assertNull($cfg[$this->filial->id]['lat'], 'ponto fora do Brasil é descartado');
        $this->assertArrayNotHasKey($outraUnidade->id, $cfg);
        $this->assertFalse($cfg[$this->shopping->id]['mostrar'], 'loja que não veio marcada sai do site');

        // vendedor não grava
        $vendedor = $this->createUser($this->empresa, $this->unidade, 'vendedor');
        $this->actingAsUser($vendedor, $this->unidade)->put('/app/loja-online/lojas-fisicas', ['lojas' => []])->assertForbidden();
    }

    public function test_achar_pelo_endereco_devolve_o_ponto_e_explica_quando_nao_acha(): void
    {
        Http::fake(['nominatim.openstreetmap.org/*' => Http::sequence()
            ->push([['lat' => '-5.0611', 'lon' => '-42.7900']])
            ->push([])->push([])]);

        $this->actingAsUser($this->dono, $this->unidade)->postJson('/app/loja-online/lojas-fisicas/' . $this->shopping->id . '/localizar')
            ->assertOk()->assertJson(['ok' => true, 'lat' => -5.0611, 'lng' => -42.79]);
        $this->actingAsUser($this->dono, $this->unidade)->postJson('/app/loja-online/lojas-fisicas/' . $this->filial->id . '/localizar')
            ->assertStatus(422)->assertJsonPath('ok', false);
        $this->actingAsUser($this->dono, $this->unidade)->postJson('/app/loja-online/lojas-fisicas/999999/localizar')->assertNotFound();
    }

    public function test_modelo_stilo_vinte_e_so_da_loja_dona_e_aplica_logo_pagina_e_retirada(): void
    {
        Storage::fake('public');
        $this->assertArrayNotHasKey('stilovinte', ModelosLoja::todos());
        $this->assertCount(6, ModelosLoja::todos());
        $this->assertArrayNotHasKey('lojas_mapa', ModelosLoja::tiposDeBloco());
        $this->assertArrayNotHasKey('lojas_mapa', ModelosLoja::tiposDeBloco('merlinda'));
        $this->assertSame([], ModelosLoja::limparBlocos([['tipo' => 'lojas_mapa', 'titulo' => 'x', 'texto' => 'y']], [], 'vitrine'));
        $tema = ModelosLoja::tema('stilovinte');
        $this->assertSame($tema, array_merge($tema, ModelosLoja::limparTema($tema)), 'o tema do modelo passa pela própria higiene');
        $this->assertArrayNotHasKey('montserrat', ModelosLoja::fontesDaLoja($this->loja));

        $this->loja->update(['modelo_exclusivo' => 'stilovinte']);
        StiloVinte::instalar($this->loja->fresh());
        $loja = $this->loja->fresh();

        $this->assertSame('stilovinte', $loja->modelo);
        $this->assertSame('loja-online/' . $this->empresa->id . '/stilovinte-logo-dourada.png', $loja->tema['logo']);
        Storage::disk('public')->assertExists('loja-online/' . $this->empresa->id . '/stilovinte-marca.png');
        Storage::disk('public')->assertExists('loja-online/' . $this->empresa->id . '/stilovinte-marca.svg');
        $this->assertContains('lojas_mapa', array_column($loja->blocos, 'tipo'));
        $this->assertSame('lojastilovinte', $loja->opcao('instagram'));
        $this->assertArrayHasKey('montserrat', ModelosLoja::fontesDaLoja($loja));
        // retirada ligada nas três lojas (todas têm estoque de venda) → a cliente escolhe
        $this->assertTrue(LojasFisicas::temEscolha($loja));
        $this->assertCount(3, LojasFisicas::deRetirada($loja));

        // a página desenha o modelo, o mapa das lojas e (sem ponto marcado) só a lista
        $this->get('/loja/moda')->assertOk()
            ->assertSee('data-modelo="stilovinte"', false)->assertSee('Moda, amor e preço')->assertSee('stilovinte-marca.svg', false)
            ->assertSee('data-lj-mapa', false)->assertSee('Retire aqui a compra do site')
            ->assertDontSee('data-pontos=', false);

        // com o ponto marcado, o mapa entra
        $cfg = $loja->config;
        $cfg[LojasFisicas::CHAVE][$this->shopping->id] = ['mostrar' => true, 'nome' => 'Riverside Shopping', 'retirada' => true, 'horario' => '', 'lat' => -5.0611, 'lng' => -42.79];
        $loja->update(['config' => $cfg]);
        $this->get('/loja/moda')->assertOk()->assertSee('data-pontos=', false)->assertSee('Riverside Shopping')->assertSee('-42.79');

        // reaplicar não desfaz o que a loja decidiu
        $cfg[LojasFisicas::CHAVE][$this->filial->id]['retirada'] = false;
        $loja->update(['config' => $cfg]);
        StiloVinte::instalar($loja->fresh());
        $this->assertFalse($loja->fresh()->config[LojasFisicas::CHAVE][$this->filial->id]['retirada']);

        // outra empresa não enxerga o modelo no editor
        $this->assertArrayNotHasKey('stilovinte', ModelosLoja::paraLoja(new LojaOnline(['modelo' => 'vitrine'])));
    }

    public function test_topo_da_pagina_tem_duas_versoes_e_a_escolha_e_so_do_modelo_stilo_vinte(): void
    {
        Storage::fake('public');
        // a opção existe só para o modelo dono; os outros modelos não a aceitam nem a oferecem
        $this->assertArrayHasKey('topo', ModelosLoja::opcoesTema('stilovinte'));
        $this->assertSame('topo', array_key_first(ModelosLoja::opcoesTema('stilovinte')));
        $this->assertArrayNotHasKey('topo', ModelosLoja::opcoesTema('vitrine'));
        $this->assertArrayNotHasKey('topo', ModelosLoja::opcoesTema('merlinda'));
        $this->assertSame(ModelosLoja::OPCOES_TEMA, ModelosLoja::opcoesTema());
        $this->assertSame(['topo' => 'vinho'], ModelosLoja::limparTema(['topo' => 'vinho'], 'stilovinte'));
        $this->assertSame([], ModelosLoja::limparTema(['topo' => 'vinho'], 'vitrine'));
        $this->assertSame([], ModelosLoja::limparTema(['topo' => 'inventada'], 'stilovinte'));
        $this->assertSame('rosa', ModelosLoja::tema('stilovinte')['topo']);

        $this->loja->update(['modelo_exclusivo' => 'stilovinte']);
        StiloVinte::instalar($this->loja->fresh());

        // versão 1 (padrão): topo rosa
        $this->get('/loja/moda')->assertOk()->assertSee('data-topo="rosa"', false)->assertSee('stilovinte-logo-dourada.png', false);

        // a loja escolhe a versão 2 no editor: rascunho → prévia → publicar; a página montada continua a mesma
        $dono = $this->actingAsUser($this->dono, $this->unidade);
        $dono->get('/app/loja-online/editor')->assertOk()->assertSee('"topo":{"rosa":', false)->assertSee('rotulosTemaModelo: {"topo":', false);
        $r = $this->loja->fresh()->rascunhoEfetivo();
        $blocosAntes = $r['blocos'];
        $dono->postJson('/app/loja-online/editor/rascunho', ['modelo' => 'stilovinte', 'tema' => ['topo' => 'vinho'] + $r['tema'], 'blocos' => $r['blocos']])
            ->assertOk()->assertJsonPath('rascunho.tema.topo', 'vinho');
        $dono->get('/loja/moda?rascunho=1')->assertOk()->assertSee('data-topo="vinho"', false)->assertSee('stilovinte-logo-vinho.png', false);
        $this->get('/loja/moda')->assertSee('data-topo="rosa"', false); // o público só muda ao publicar
        $dono->postJson('/app/loja-online/editor/publicar')->assertOk();
        $loja = $this->loja->fresh();
        $this->assertSame('vinho', $loja->temaEfetivo()['topo']);
        $this->assertSame($blocosAntes, $loja->blocos);
        Storage::disk('public')->assertExists('loja-online/' . $this->empresa->id . '/stilovinte-logo-vinho.png');
        $this->get('/loja/moda')->assertOk()->assertSee('data-topo="vinho"', false);

        // logo enviado pela loja não é trocado pela versão 2
        $loja->update(['tema' => ['topo' => 'vinho', 'logo' => 'loja-online/' . $this->empresa->id . '/meu-logo.png']]);
        $this->get('/loja/moda')->assertOk()->assertDontSee('.lj-marca img{content:url(', false);

        // loja de outro modelo: sem o atributo e sem a opção no editor
        $this->loja->fresh()->update(['modelo_exclusivo' => null, 'modelo' => 'vitrine', 'tema' => ['topo' => 'vinho']]);
        $this->get('/loja/moda')->assertOk()->assertDontSee('data-modelo="stilovinte"', false);
        $this->actingAsUser($this->dono, $this->unidade)->get('/app/loja-online/editor')->assertOk()->assertDontSee('"topo":{"rosa":', false);
    }

    public function test_link_de_previa_mostra_a_loja_fora_do_ar_a_quem_nao_tem_login_so_para_olhar(): void
    {
        Storage::fake('public');
        $this->loja->update(['modelo_exclusivo' => 'stilovinte']);
        StiloVinte::instalar($this->loja->fresh());
        $this->loja->fresh()->update(['publicada' => false]);
        $loja = $this->loja->fresh();
        $caminho = fn (string $link) => substr($link, strlen(rtrim((string) config('app.url'), '/')));

        // sem link, quem não tem login não vê a loja fora do ar
        $this->get('/loja/moda')->assertStatus(503);

        // link da versão 2: abre, mostra a versão 2 e diz que é prévia
        $v2 = \App\Services\LojaOnline\PreviaLoja::link($loja, ['topo' => 'vinho']);
        $this->assertStringContainsString('/loja/moda?previa=', $v2);
        $this->get($caminho($v2))->assertOk()
            ->assertSee('data-topo="vinho"', false)->assertSee('Prévia da loja Loja Moda')->assertSee('Versão 2: topo claro e capa vinho')
            ->assertSee('noindex', false)->assertDontSee('logado no ERP');
        // o passeio pelas páginas continua liberado e na mesma versão (fica na sessão)
        $this->get('/loja/moda/produtos')->assertOk()->assertSee('data-topo="vinho"', false);
        // link da versão 1 troca a versão que a pessoa está vendo
        $this->get($caminho(\App\Services\LojaOnline\PreviaLoja::link($loja, ['topo' => 'rosa'])))->assertOk()->assertSee('data-topo="rosa"', false)->assertSee('Versão 1: topo rosa');

        // só para olhar: não fecha pedido nem grava contato; carrinho funciona
        $this->por($this->vestido->id)->assertOk();
        $this->fechar(['retirada_unidade_id' => $this->unidade->id])->assertRedirect('/loja/moda')->assertSessionHas('loja_erro');
        $this->assertNull($this->ultimoPedido());
        $this->postJson('/loja/moda/contato', ['email' => 'a@b.com', 'aceite' => 1])->assertStatus(403);
        $this->assertSame(0, \App\Models\LojaContato::count());
        $this->assertSame(0, (int) \Illuminate\Support\Facades\DB::table('loja_sessoes')->count(), 'prévia não conta visita');

        // link mexido, de outra loja ou vencido não abre (nem herda a prévia da sessão)
        $this->flushSession();
        $this->get($caminho(substr($v2, 0, -1) . (str_ends_with($v2, 'a') ? 'b' : 'a')))->assertStatus(503);
        [$empresa2, $unidade2] = $this->createTenant('2');
        $outra = LojaOnline::create(['empresa_id' => $empresa2->id, 'ativo' => true, 'publicada' => false, 'slug' => 'outra', 'nome' => 'Outra', 'unidade_id' => $unidade2->id, 'modelo' => 'vitrine']);
        $deOutra = \App\Services\LojaOnline\PreviaLoja::link($outra);
        $this->get('/loja/moda?' . parse_url($deOutra, PHP_URL_QUERY))->assertStatus(503);
        $this->get($caminho($v2))->assertOk();
        $this->travel(31)->days();
        $this->get($caminho($v2))->assertStatus(503);
        $this->get('/loja/moda')->assertStatus(503);
        $this->travelBack();

        // opção que o modelo não tem é descartada do link
        $this->assertSame(\App\Services\LojaOnline\PreviaLoja::link($loja, []), \App\Services\LojaOnline\PreviaLoja::link($loja, ['topo' => 'inventada', 'raio' => '20']));

        // loja no ar: o link não muda nada — vale o que está publicado
        $loja->update(['publicada' => true]);
        $this->flushSession();
        $this->get($caminho($v2))->assertOk()->assertSee('data-topo="rosa"', false)->assertDontSee('Prévia da loja');
        $this->assertSame([], \App\Services\LojaOnline\PreviaLoja::linksDoModelo($loja->fresh()));

        // o editor entrega um link por versão (loja fora do ar)
        $loja->update(['publicada' => false]);
        $this->actingAsUser($this->dono, $this->unidade)->get('/app/loja-online/editor')->assertOk()->assertSee('linksPrevia: {"topo":{"rosa":"', false);
    }

    public function test_modelo_stilo_vinte_poe_as_fotos_das_lojas_na_capa_e_nas_fachadas_sem_trocar_o_que_a_loja_escolheu(): void
    {
        Storage::fake('public');
        // a numeração das fotos da cliente bate com a da unidade no ERP (05 PRIME FILIAL = "Loja 5 - Riverside")
        $this->shopping->update(['nome' => '05 PRIME FILIAL']);
        $pasta = 'loja-online/' . $this->empresa->id . '/';

        $this->loja->update(['modelo_exclusivo' => 'stilovinte']);
        StiloVinte::instalar($this->loja->fresh());
        $loja = $this->loja->fresh();

        $capa = collect($loja->blocos)->firstWhere('tipo', 'carrossel')['lista'];
        $this->assertSame([$pasta . 'stilovinte-capa-1.jpg', $pasta . 'stilovinte-capa-2.jpg', $pasta . 'stilovinte-capa-3.jpg'], array_column($capa, 'imagem'));
        Storage::disk('public')->assertExists($pasta . 'stilovinte-capa-1.jpg');
        $lojas = $loja->config[LojasFisicas::CHAVE];
        $this->assertSame($pasta . 'stilovinte-loja-05.jpg', $lojas[$this->shopping->id]['foto']);
        $this->assertSame('', $lojas[$this->filial->id]['foto'] ?? '', 'unidade sem foto da cliente fica sem foto');

        // a página mostra a capa com a foto, a fachada da loja e prepara a abertura (só na página inicial)
        $this->get('/loja/moda')->assertOk()
            ->assertSee('stilovinte-capa-1.jpg', false)->assertSee('class="lj-mapa__fotos"', false)
            ->assertSee('alt="Fachada da loja', false)->assertSee("h.classList.add('sv-abre')", false);
        $this->get('/loja/moda/produtos')->assertOk()->assertDontSee("h.classList.add('sv-abre')", false);

        // aplicar de novo não troca nada; banner que a loja trocou fica, o que ficou sem foto ganha a do modelo
        $this->assertSame(['capa' => 0, 'lojas' => 0], StiloVinte::aplicarFotos($loja->fresh()));
        $blocos = $loja->fresh()->blocos;
        $i = array_search('carrossel', array_column($blocos, 'tipo'), true);
        $blocos[$i]['lista'][0]['imagem'] = $pasta . 'minha-capa.jpg';
        $blocos[$i]['lista'][1]['imagem'] = '';
        $loja->fresh()->update(['blocos' => $blocos]);
        $this->assertSame(['capa' => 1, 'lojas' => 0], StiloVinte::aplicarFotos($loja->fresh()));
        $lista = collect($loja->fresh()->blocos)->firstWhere('tipo', 'carrossel')['lista'];
        $this->assertSame($pasta . 'minha-capa.jpg', $lista[0]['imagem']);
        $this->assertSame($pasta . 'stilovinte-capa-2.jpg', $lista[1]['imagem']);

        // na tela Lojas físicas a lojista manda a foto de outra loja e tira a de uma
        $form = fn (array $extra = []) => ['lojas' => [
            $this->unidade->id => ['mostrar' => '1', 'retirada' => '1'],
            $this->filial->id => ['mostrar' => '1', 'retirada' => '1'],
            $this->shopping->id => ['mostrar' => '1', 'retirada' => '1'] + $extra,
        ]];
        $this->actingAsUser($this->dono, $this->unidade)->put('/app/loja-online/lojas-fisicas', $form() + [
            'fotos' => [$this->filial->id => UploadedFile::fake()->image('fachada.jpg', 800, 1000)],
        ])->assertRedirect('/app/loja-online/lojas-fisicas')->assertSessionHas('success');
        $cfg = $loja->fresh()->config[LojasFisicas::CHAVE];
        $this->assertStringStartsWith($pasta . 'loja-' . $this->filial->id . '-', $cfg[$this->filial->id]['foto']);
        Storage::disk('public')->assertExists($cfg[$this->filial->id]['foto']);
        $this->assertSame($pasta . 'stilovinte-loja-05.jpg', $cfg[$this->shopping->id]['foto'], 'salvar sem mandar foto mantém a que estava');
        $this->actingAsUser($this->dono, $this->unidade)->get('/app/loja-online/lojas-fisicas')->assertOk()->assertSee('Trocar a foto da loja');

        $this->actingAsUser($this->dono, $this->unidade)->put('/app/loja-online/lojas-fisicas', $form(['tirar_foto' => '1']))->assertSessionHas('success');
        $this->assertSame('', $loja->fresh()->config[LojasFisicas::CHAVE][$this->shopping->id]['foto']);

        // arquivo que não é imagem é recusado
        $this->actingAsUser($this->dono, $this->unidade)->put('/app/loja-online/lojas-fisicas', $form() + [
            'fotos' => [$this->filial->id => UploadedFile::fake()->create('nota.pdf', 20, 'application/pdf')],
        ])->assertSessionHasErrors('fotos.' . $this->filial->id);
    }
}
