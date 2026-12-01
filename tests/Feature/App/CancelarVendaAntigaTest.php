<?php

namespace Tests\Feature\App;

use App\Enums\StatusVenda;
use App\Enums\TipoMovimentacaoCaixa;
use App\Http\Controllers\App\CaixaController;
use App\Models\Caixa;
use App\Models\Comissao;
use App\Models\ContaReceber;
use App\Models\MovimentacaoCaixa;
use App\Models\User;
use App\Models\Venda;
use App\Services\SaldoEstoque;
use App\Services\VendaCancelamentoService;
use App\Services\VendaNaoCancelavelException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Traits\CreatesTestData;

/**
 * Cancelar venda antiga sem abrir caixa (01/12/2026, pedido do Marcelo — MISS MERLINDA).
 *
 * Gerente e dono cancelam a venda de um caixa já fechado sem ter caixa aberto: a saída
 * fica no caixa do dia da venda, marcada "depois do fechamento"; o fechamento contado
 * não muda. Dinheiro em espécie só sai de um caixa aberto quando quem cancela diz que
 * está devolvendo da gaveta. Motivo obrigatório, comissão pendente cancelada junto,
 * parcela de crediário já recebida bloqueia, gerente até 30 dias.
 */
class CancelarVendaAntigaTest extends TestCase
{
    use RefreshDatabase, CreatesTestData;

    private User $operador;

    private User $gerente;

    private User $dono;

    private Caixa $caixa;

    private $produto;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->empresa, $this->unidade] = $this->createTenant();
        $this->operador = $this->createUser($this->empresa, $this->unidade, 'caixa', ['comissao_percentual' => 5.00]);
        $this->gerente  = $this->createUser($this->empresa, $this->unidade, 'gerente');
        $this->dono     = $this->createUser($this->empresa, $this->unidade, 'dono');
        $this->produto  = $this->createProduto($this->empresa, ['preco_venda' => 100.00]);
        $this->darEntradaEstoque($this->unidade, $this->produto, 10, ['custo_unitario' => 40.00, 'user_id' => $this->dono->id]);
        $this->caixa = $this->openCaixa($this->empresa, $this->unidade, $this->operador);
    }

    /* ---------------------------- auxiliares ---------------------------- */

    private function vender(array $pagamentos, ?Caixa $caixa = null, ?User $operador = null): Venda
    {
        $caixa ??= $this->caixa;
        $operador ??= $this->operador;
        $total = array_sum(array_column($pagamentos, 'valor'));

        $this->actingAsUser($operador, $this->unidade)
            ->withSession(['caixa_id' => $caixa->id])
            ->postJson(route('app.pdv.venda'), [
                'itens' => [[
                    'produto_id'     => $this->produto->id,
                    'quantidade'     => 1,
                    'preco_unitario' => $total,
                    'desconto_valor' => 0,
                ]],
                'pagamentos' => $pagamentos,
            ])->assertOk();

        return Venda::withoutGlobalScopes()->latest('id')->firstOrFail();
    }

    /** Fecha o caixa como a tela fecha: guarda o esperado, o contado e a conferência. */
    private function fecharCaixa(?Caixa $caixa = null): Caixa
    {
        $caixa ??= $this->caixa;
        $caixa->load('movimentacoes');
        $resumo = app(CaixaController::class)->resumoCaixa($caixa);
        $caixa->update([
            'status'           => 'fechado',
            'fechado_em'       => now(),
            'valor_esperado'   => $resumo['esperado_dinheiro'],
            'valor_fechamento' => $resumo['esperado_dinheiro'],
            'conferencia'      => ['dinheiro' => [
                'esperado' => $resumo['esperado_dinheiro'], 'contado' => $resumo['esperado_dinheiro'], 'diferenca' => 0.0,
            ]],
        ]);

        return $caixa->fresh();
    }

    private function cancelar(User $quem, Venda $venda, array $dados = [])
    {
        return $this->actingAsUser($quem, $this->unidade)
            ->from(route('app.vendas.show', $venda))
            ->delete(route('app.vendas.destroy', $venda), $dados);
    }

    private function estornos(Venda $venda)
    {
        return MovimentacaoCaixa::withoutGlobalScopes()
            ->where('venda_id', $venda->id)
            ->where('tipo', TipoMovimentacaoCaixa::Estorno)
            ->get();
    }

    private function saldo(): float
    {
        return (float) SaldoEstoque::naUnidade($this->unidade->id, $this->produto->id);
    }

    private function resumo(Caixa $caixa): array
    {
        return app(CaixaController::class)->resumoCaixa($caixa->fresh()->load('movimentacoes'));
    }

    /* ------------------------- caixa já fechado ------------------------- */

    public function test_gerente_cancela_venda_de_caixa_fechado_sem_ter_caixa_aberto(): void
    {
        $venda = $this->vender([['forma' => 'pix', 'valor' => 100.00]]);
        $saldoDepoisDaVenda = $this->saldo();
        $this->fecharCaixa();

        $this->cancelar($this->gerente, $venda, ['motivo' => 'Venda lançada em dobro'])
            ->assertSessionHas('success');

        $venda->refresh();
        $this->assertEquals(StatusVenda::Cancelada, $venda->status);
        $this->assertEquals($saldoDepoisDaVenda + 1, $this->saldo(), 'a peça volta para o estoque');

        $estornos = $this->estornos($venda);
        $this->assertCount(1, $estornos);
        $this->assertEquals($this->caixa->id, $estornos[0]->caixa_id, 'a saída fica no caixa do dia da venda');
        $this->assertTrue((bool) $estornos[0]->apos_fechamento, 'marcada como depois do fechamento');
        $this->assertEquals('pix', $estornos[0]->forma_pagamento);
        $this->assertEquals(100.00, (float) $estornos[0]->valor);

        $this->assertEquals(0, Caixa::withoutGlobalScopes()->where('user_id', $this->gerente->id)->count(), 'o gerente não precisou abrir caixa');
        $this->assertEquals('cancelada', ContaReceber::withoutGlobalScopes()->where('venda_id', $venda->id)->value('status'));
    }

    public function test_cancelamento_guarda_motivo_quem_e_quando(): void
    {
        $venda = $this->vender([['forma' => 'pix', 'valor' => 100.00]]);
        $this->fecharCaixa();

        $this->cancelar($this->dono, $venda, ['motivo' => 'Cliente desistiu no dia seguinte']);

        $venda->refresh();
        $this->assertEquals('Cliente desistiu no dia seguinte', $venda->cancelamento_motivo);
        $this->assertEquals($this->dono->id, $venda->cancelada_por);
        $this->assertNotNull($venda->cancelada_em);
    }

    public function test_fechamento_contado_do_dia_nao_muda(): void
    {
        $this->vender([['forma' => 'dinheiro', 'valor' => 50.00]]);
        $venda = $this->vender([['forma' => 'dinheiro', 'valor' => 100.00]]);
        $fechado = $this->fecharCaixa();
        $antes = $this->resumo($fechado);
        $this->assertEquals(250.00, (float) $fechado->valor_esperado); // 100 de abertura + 150

        $this->cancelar($this->gerente, $venda, ['motivo' => 'Venda lançada errada', 'dinheiro_da_gaveta' => '0'])
            ->assertSessionHas('success');

        $depois = $this->resumo($fechado);
        $fechado->refresh();
        $this->assertEquals(250.00, (float) $fechado->valor_esperado, 'o esperado gravado no fechamento fica');
        $this->assertEquals(250.00, (float) $fechado->valor_fechamento, 'o contado gravado no fechamento fica');
        $this->assertEquals(0.0, (float) $fechado->conferencia['dinheiro']['diferenca']);
        $this->assertEquals($antes['esperado_dinheiro'], $depois['esperado_dinheiro'], 'a conta da gaveta do dia não muda');
        $this->assertEquals($antes['vendas_dinheiro'], $depois['vendas_dinheiro']);

        $this->assertEquals(50.00, (float) $depois['vendas'], 'o total vendido passa a bater com os relatórios');
        $this->assertEquals(100.00, (float) ($depois['estornos_pos_fechamento'] ?? 0));
        $this->assertEquals(0.0, (float) $depois['estornos'], 'não entra em "canceladas" do dia');
        $this->assertEquals(1, $depois['qtd_vendas']);
    }

    public function test_venda_em_dinheiro_exige_dizer_se_sai_da_gaveta(): void
    {
        $venda = $this->vender([['forma' => 'dinheiro', 'valor' => 100.00]]);
        $this->fecharCaixa();

        $this->cancelar($this->gerente, $venda, ['motivo' => 'Venda lançada errada'])
            ->assertSessionHas('error');

        $this->assertEquals(StatusVenda::Concluida, $venda->fresh()->status);
        $this->assertCount(0, $this->estornos($venda));
    }

    public function test_dinheiro_devolvido_agora_sai_do_caixa_aberto_escolhido(): void
    {
        $venda = $this->vender([['forma' => 'dinheiro', 'valor' => 100.00]]);
        $this->fecharCaixa();

        $outroOperador = $this->createUser($this->empresa, $this->unidade, 'caixa');
        $caixaHoje = $this->openCaixa($this->empresa, $this->unidade, $outroOperador, 200.00);
        $caixaHoje->update(['numero_caixa' => 2]);

        $this->cancelar($this->gerente, $venda, [
            'motivo' => 'Cliente devolveu a peça', 'dinheiro_da_gaveta' => '1', 'caixa_gaveta_id' => $caixaHoje->id,
        ])->assertSessionHas('success');

        $estornos = $this->estornos($venda);
        $this->assertCount(1, $estornos);
        $this->assertEquals($caixaHoje->id, $estornos[0]->caixa_id, 'o dinheiro sai do caixa aberto');
        $this->assertFalse((bool) $estornos[0]->apos_fechamento);
        $this->assertEquals($this->gerente->id, $estornos[0]->user_id);
        $this->assertEquals(100.00, (float) $this->resumo($caixaHoje)['esperado_dinheiro'], '200 de abertura − 100 devolvidos');
        $this->assertEquals(StatusVenda::Cancelada, $venda->fresh()->status);
    }

    public function test_dinheiro_da_gaveta_sem_caixa_aberto_na_loja_recusa(): void
    {
        $venda = $this->vender([['forma' => 'dinheiro', 'valor' => 100.00]]);
        $this->fecharCaixa();

        $this->cancelar($this->gerente, $venda, ['motivo' => 'Cliente devolveu a peça', 'dinheiro_da_gaveta' => '1'])
            ->assertSessionHas('error');

        $this->assertEquals(StatusVenda::Concluida, $venda->fresh()->status);
    }

    public function test_caixa_de_outra_loja_nao_serve_para_o_dinheiro(): void
    {
        $venda = $this->vender([['forma' => 'dinheiro', 'valor' => 100.00]]);
        $this->fecharCaixa();

        $outraLoja = \App\Models\Unidade::withoutGlobalScopes()->create([
            'empresa_id' => $this->empresa->id, 'nome' => 'Outra loja', 'cnpj' => '12345678000999', 'ie' => '999888777',
            'cep' => '01001000', 'logradouro' => 'Rua Teste', 'numero' => '200', 'bairro' => 'Centro',
            'cidade' => 'São Paulo', 'uf' => 'SP', 'telefone' => '11999999999', 'status' => 'ativa',
        ]);
        $caixaOutraLoja = $this->openCaixa($this->empresa, $outraLoja, $this->dono);

        $this->cancelar($this->dono, $venda, [
            'motivo' => 'Cliente devolveu a peça', 'dinheiro_da_gaveta' => '1', 'caixa_gaveta_id' => $caixaOutraLoja->id,
        ])->assertSessionHas('error');

        $this->assertEquals(StatusVenda::Concluida, $venda->fresh()->status);
        $this->assertCount(0, $this->estornos($venda));
    }

    public function test_venda_mista_dinheiro_sai_da_gaveta_e_pix_fica_no_caixa_do_dia(): void
    {
        $venda = $this->vender([['forma' => 'dinheiro', 'valor' => 60.00], ['forma' => 'pix', 'valor' => 40.00]]);
        $this->fecharCaixa();
        $caixaHoje = $this->openCaixa($this->empresa, $this->unidade, $this->gerente);
        $caixaHoje->update(['numero_caixa' => 2]);

        $this->cancelar($this->gerente, $venda, ['motivo' => 'Cliente devolveu a peça', 'dinheiro_da_gaveta' => '1'])
            ->assertSessionHas('success');

        $estornos = $this->estornos($venda)->keyBy('forma_pagamento');
        $this->assertCount(2, $estornos);
        $this->assertEquals($caixaHoje->id, $estornos['dinheiro']->caixa_id);
        $this->assertFalse((bool) $estornos['dinheiro']->apos_fechamento);
        $this->assertEquals(60.00, (float) $estornos['dinheiro']->valor);
        $this->assertEquals($this->caixa->id, $estornos['pix']->caixa_id);
        $this->assertTrue((bool) $estornos['pix']->apos_fechamento);
        $this->assertEquals(40.00, (float) $estornos['pix']->valor);
    }

    /* ------------------------------ regras ------------------------------ */

    public function test_motivo_e_obrigatorio(): void
    {
        $venda = $this->vender([['forma' => 'pix', 'valor' => 100.00]]);

        $this->cancelar($this->gerente, $venda)->assertSessionHas('error');
        $this->cancelar($this->gerente, $venda, ['motivo' => 'ok'])->assertSessionHas('error');

        $this->assertEquals(StatusVenda::Concluida, $venda->fresh()->status);
    }

    public function test_vendedor_e_caixa_nao_cancelam(): void
    {
        $venda = $this->vender([['forma' => 'pix', 'valor' => 100.00]]);
        $vendedor = $this->createUser($this->empresa, $this->unidade, 'vendedor');

        $this->cancelar($vendedor, $venda, ['motivo' => 'Quero cancelar'])->assertForbidden();
        $this->cancelar($this->operador, $venda, ['motivo' => 'Quero cancelar'])->assertForbidden();

        $this->assertEquals(StatusVenda::Concluida, $venda->fresh()->status);
    }

    public function test_gerente_ate_30_dias_e_dono_sem_limite(): void
    {
        $venda = $this->vender([['forma' => 'pix', 'valor' => 100.00]]);
        $this->fecharCaixa();
        Venda::withoutGlobalScopes()->where('id', $venda->id)->update(['created_at' => now()->subDays(31)]);

        $this->cancelar($this->gerente, $venda, ['motivo' => 'Venda antiga errada'])->assertSessionHas('error');
        $this->assertEquals(StatusVenda::Concluida, $venda->fresh()->status);

        $this->cancelar($this->dono, $venda, ['motivo' => 'Venda antiga errada'])->assertSessionHas('success');
        $this->assertEquals(StatusVenda::Cancelada, $venda->fresh()->status);
    }

    public function test_gerente_cancela_venda_de_30_dias(): void
    {
        $venda = $this->vender([['forma' => 'pix', 'valor' => 100.00]]);
        $this->fecharCaixa();
        Venda::withoutGlobalScopes()->where('id', $venda->id)->update(['created_at' => now()->subDays(30)]);

        $this->cancelar($this->gerente, $venda, ['motivo' => 'Venda antiga errada'])->assertSessionHas('success');
        $this->assertEquals(StatusVenda::Cancelada, $venda->fresh()->status);
    }

    public function test_comissao_pendente_e_cancelada_junto(): void
    {
        $venda = $this->vender([['forma' => 'pix', 'valor' => 100.00]]);
        $comissao = Comissao::withoutGlobalScopes()->where('venda_id', $venda->id)->firstOrFail();
        $this->assertEquals('pendente', $comissao->status);

        $this->cancelar($this->gerente, $venda, ['motivo' => 'Venda lançada em dobro'])->assertSessionHas('success');

        $this->assertEquals('cancelada', $comissao->fresh()->status);
    }

    public function test_comissao_ja_paga_nao_bloqueia_e_avisa_o_valor(): void
    {
        $venda = $this->vender([['forma' => 'pix', 'valor' => 100.00]]);
        Comissao::withoutGlobalScopes()->where('venda_id', $venda->id)->update(['status' => 'paga', 'pago_em' => now()]);

        $resposta = $this->cancelar($this->gerente, $venda, ['motivo' => 'Venda lançada em dobro']);
        $resposta->assertSessionHas('success');

        $this->assertEquals(StatusVenda::Cancelada, $venda->fresh()->status);
        $this->assertEquals('paga', Comissao::withoutGlobalScopes()->where('venda_id', $venda->id)->value('status'));
        $this->assertStringContainsString('5,00', (string) session('success'), 'a mensagem diz quanto acertar com o vendedor');
    }

    public function test_comissao_cancelada_sai_dos_totais_da_tela_de_comissoes(): void
    {
        $venda = $this->vender([['forma' => 'pix', 'valor' => 100.00]]);
        $this->vender([['forma' => 'pix', 'valor' => 200.00]]);
        $this->cancelar($this->gerente, $venda, ['motivo' => 'Venda lançada em dobro']);

        $resposta = $this->actingAsUser($this->dono, $this->unidade)->get(route('app.comissoes.index'));
        $resposta->assertOk();
        $this->assertEquals(10.00, (float) $resposta->viewData('totalPendente'));
        $this->assertEquals(10.00, (float) $resposta->viewData('totalMes'), 'a cancelada não soma no mês');
    }

    public function test_parcela_do_crediario_ja_recebida_bloqueia(): void
    {
        $venda = $this->vender([['forma' => 'pix', 'valor' => 100.00]]);
        $this->fecharCaixa();
        // A venda vira "a prazo com a loja" e o cliente já pagou a parcela dias depois.
        ContaReceber::withoutGlobalScopes()->where('venda_id', $venda->id)->update([
            'forma_pagamento' => 'crediario', 'status' => 'paga', 'valor_pago' => 100.00,
            'created_at' => now()->subDays(5), 'pago_em' => now()->toDateString(), 'updated_at' => now(),
        ]);

        $this->cancelar($this->gerente, $venda, ['motivo' => 'Cliente desistiu'])->assertSessionHas('error');

        $this->assertEquals(StatusVenda::Concluida, $venda->fresh()->status);
        $this->assertEquals('paga', ContaReceber::withoutGlobalScopes()->where('venda_id', $venda->id)->value('status'));
        $this->assertStringContainsString('Trocar', (string) session('error'));
    }

    /* ----------------------- o que não pode mudar ----------------------- */

    public function test_venda_com_caixa_ainda_aberto_estorna_nele_como_antes(): void
    {
        $venda = $this->vender([['forma' => 'dinheiro', 'valor' => 100.00]]);

        $this->cancelar($this->gerente, $venda, ['motivo' => 'Cliente desistiu na hora'])->assertSessionHas('success');

        $estornos = $this->estornos($venda);
        $this->assertCount(1, $estornos);
        $this->assertEquals($this->caixa->id, $estornos[0]->caixa_id);
        $this->assertFalse((bool) $estornos[0]->apos_fechamento);
        $resumo = $this->resumo($this->caixa);
        $this->assertEquals(100.00, (float) $resumo['esperado_dinheiro'], 'só a abertura fica na gaveta');
        $this->assertEquals(100.00, (float) $resumo['estornos']);
        $this->assertEquals(0.0, (float) ($resumo['estornos_pos_fechamento'] ?? 0));
    }

    public function test_cancelamento_da_troca_e_da_maquininha_segue_a_regra_antiga(): void
    {
        // Quem chama o serviço sem pedir o modo novo (cancelar troca, app da maquininha)
        // continua precisando do caixa aberto de quem cancela.
        $venda = $this->vender([['forma' => 'dinheiro', 'valor' => 100.00]]);
        $this->fecharCaixa();
        $venda->load('itens');

        try {
            app(VendaCancelamentoService::class)->cancelar($venda, $this->gerente->id);
            $this->fail('devia recusar: caixa da venda fechado e quem cancela sem caixa aberto');
        } catch (VendaNaoCancelavelException $e) {
            $this->assertStringContainsString('Abra o seu caixa', $e->getMessage());
        }

        $caixaGerente = $this->openCaixa($this->empresa, $this->unidade, $this->gerente);
        $caixaGerente->update(['numero_caixa' => 2]);
        app(VendaCancelamentoService::class)->cancelar($venda, $this->gerente->id);

        $estornos = $this->estornos($venda);
        $this->assertCount(1, $estornos);
        $this->assertEquals($caixaGerente->id, $estornos[0]->caixa_id);
        $this->assertFalse((bool) $estornos[0]->apos_fechamento);
    }

    /* ------------------------------ telas ------------------------------- */

    public function test_tela_da_venda_mostra_a_janela_de_cancelar_so_para_quem_pode(): void
    {
        $venda = $this->vender([['forma' => 'dinheiro', 'valor' => 100.00]]);
        $this->fecharCaixa();

        $this->actingAsUser($this->gerente, $this->unidade)->get(route('app.vendas.show', $venda))
            ->assertOk()
            ->assertSee('name="motivo"', false)
            ->assertSee('name="dinheiro_da_gaveta"', false)
            ->assertSee('O caixa desta venda já foi fechado');

        $vendedor = $this->createUser($this->empresa, $this->unidade, 'vendedor');
        $this->actingAsUser($vendedor, $this->unidade)->get(route('app.vendas.show', $venda))
            ->assertOk()
            ->assertDontSee('name="motivo"', false);
    }

    public function test_tela_da_venda_cancelada_mostra_quem_quando_e_motivo(): void
    {
        $venda = $this->vender([['forma' => 'pix', 'valor' => 100.00]]);
        $this->cancelar($this->gerente, $venda, ['motivo' => 'Venda lançada em dobro']);

        $this->actingAsUser($this->gerente, $this->unidade)->get(route('app.vendas.show', $venda))
            ->assertOk()
            ->assertSee('Venda lançada em dobro')
            ->assertSee($this->gerente->name);
    }

    public function test_telas_do_caixa_fechado_mostram_a_linha_separada(): void
    {
        $venda = $this->vender([['forma' => 'pix', 'valor' => 100.00]]);
        $this->fecharCaixa();
        $this->cancelar($this->gerente, $venda, ['motivo' => 'Venda lançada em dobro']);

        $this->actingAsUser($this->gerente, $this->unidade)->get(route('app.caixa.show', $this->caixa))
            ->assertOk()->assertSee('Canceladas depois do fechamento');
        $this->actingAsUser($this->gerente, $this->unidade)->get(route('app.caixa.comprovante', $this->caixa))
            ->assertOk()->assertSee('Canceladas depois do fechamento');
    }

    public function test_lista_de_vendas_leva_para_a_janela_de_cancelar(): void
    {
        $venda = $this->vender([['forma' => 'pix', 'valor' => 100.00]]);

        $this->actingAsUser($this->gerente, $this->unidade)->get(route('app.vendas.index'))
            ->assertOk()
            ->assertSee(route('app.vendas.show', ['venda' => $venda->id, 'cancelar' => 1]), false);
    }
}
