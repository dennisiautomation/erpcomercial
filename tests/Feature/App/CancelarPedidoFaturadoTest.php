<?php

namespace Tests\Feature\App;

use App\Enums\StatusPedido;
use App\Enums\StatusVenda;
use App\Enums\TipoMovimentacaoCaixa;
use App\Models\MovimentacaoCaixa;
use App\Models\Pedido;
use App\Models\PedidoItem;
use App\Models\Venda;
use App\Services\SaldoEstoque;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use Tests\Traits\CreatesTestData;

/**
 * Cancelar pedido faturado (02/12/2026, chamado do Pedro — STILO VINTE).
 *
 * Cancelar o pedido faturado só trocava o status: a venda seguia concluída, com o
 * estoque baixado e o valor no caixa. Agora o pedido faturado se cancela pela venda
 * (a tela do pedido leva para a janela de cancelar a venda) e cancelar a venda
 * cancela o pedido junto.
 */
class CancelarPedidoFaturadoTest extends TestCase
{
    use RefreshDatabase, CreatesTestData;

    private $dono;

    private $vendedor;

    private $produto;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->empresa, $this->unidade] = $this->createTenant();
        $this->dono     = $this->createUser($this->empresa, $this->unidade, 'dono');
        $this->vendedor = $this->createUser($this->empresa, $this->unidade, 'vendedor');
        $this->produto  = $this->createProduto($this->empresa, ['preco_venda' => 120.00]);
        $this->darEntradaEstoque($this->unidade, $this->produto, 10, ['custo_unitario' => 50.00, 'user_id' => $this->dono->id]);
        $this->openCaixa($this->empresa, $this->unidade, $this->dono);
    }

    /** Pedido de 3 peças (R$ 360) confirmado e faturado em PIX, como o #109 do Pedro. */
    private function pedidoFaturado(int $numero = 109): array
    {
        $pedido = Pedido::withoutGlobalScopes()->create([
            'empresa_id'         => $this->empresa->id,
            'unidade_id'         => $this->unidade->id,
            'cliente_id'         => $this->createCliente($this->empresa)->id,
            'vendedor_id'        => $this->dono->id,
            'numero'             => $numero,
            'condicao_pagamento' => 'pix',
            'subtotal'           => 360.00,
            'total'              => 360.00,
            'status'             => StatusPedido::Rascunho,
        ]);
        PedidoItem::create([
            'pedido_id'      => $pedido->id,
            'produto_id'     => $this->produto->id,
            'descricao'      => $this->produto->descricao,
            'quantidade'     => 3,
            'preco_unitario' => 120.00,
            'total'          => 360.00,
        ]);
        $this->actingAsUser($this->dono, $this->unidade)
            ->post(route('app.pedidos.update-status', $pedido), ['status' => 'confirmado']);
        $this->actingAsUser($this->dono, $this->unidade)
            ->post(route('app.pedidos.faturar', $pedido), ['documento' => 'nenhum', 'forma_pagamento' => 'pix'])
            ->assertSessionHasNoErrors();

        $venda = Venda::withoutGlobalScopes()->where('pedido_id', $pedido->id)->firstOrFail();

        return [$pedido->fresh(), $venda];
    }

    private function saldo(): float
    {
        return (float) SaldoEstoque::naUnidade($this->unidade->id, $this->produto->id);
    }

    private function estorno(Venda $venda): ?MovimentacaoCaixa
    {
        return MovimentacaoCaixa::withoutGlobalScopes()
            ->where('venda_id', $venda->id)->where('tipo', TipoMovimentacaoCaixa::Estorno)->first();
    }

    public function test_cancelar_pedido_faturado_nao_deixa_a_venda_concluida_para_tras(): void
    {
        [$pedido, $venda] = $this->pedidoFaturado();
        $this->assertSame(7.0, $this->saldo());

        $resp = $this->actingAsUser($this->dono, $this->unidade)
            ->post(route('app.pedidos.update-status', $pedido), ['status' => 'cancelado']);

        // Ou cancela tudo, ou não cancela nada — nunca pedido cancelado com venda viva
        $pedido->refresh();
        $venda->refresh();
        $this->assertFalse(
            $pedido->status === StatusPedido::Cancelado && $venda->status === StatusVenda::Concluida,
            'pedido cancelado com a venda ainda concluída (o caso do Pedro)'
        );
        $this->assertSame(StatusPedido::Faturado, $pedido->status, 'o pedido não pode ser cancelado só no status');
        $resp->assertRedirect(route('app.vendas.show', ['venda' => $venda, 'cancelar' => 1]));
        $resp->assertSessionHas('error');
    }

    public function test_cancelar_a_venda_do_pedido_cancela_o_pedido_e_devolve_estoque_e_caixa(): void
    {
        [$pedido, $venda] = $this->pedidoFaturado();

        $this->actingAsUser($this->dono, $this->unidade)
            ->delete(route('app.vendas.destroy', $venda), ['motivo' => 'Erro vendedora'])
            ->assertSessionHas('success', fn ($m) => str_contains($m, 'Pedido #109'));

        $this->assertSame(StatusVenda::Cancelada, $venda->fresh()->status);
        $this->assertSame(StatusPedido::Cancelado, $pedido->fresh()->status, 'o pedido cai junto com a venda');
        $this->assertSame(10.0, $this->saldo(), 'as 3 peças voltam ao estoque');
        $this->assertEquals(360.00, (float) $this->estorno($venda)?->valor, 'os R$ 360 saem do caixa');
        $this->assertSame('pix', $this->estorno($venda)->forma_pagamento);
    }

    public function test_venda_de_pedido_entregue_tambem_cancela_o_pedido(): void
    {
        [$pedido, $venda] = $this->pedidoFaturado();
        $this->actingAsUser($this->dono, $this->unidade)
            ->post(route('app.pedidos.update-status', $pedido), ['status' => 'entregue']);
        $this->assertSame(StatusPedido::Entregue, $pedido->fresh()->status);

        $this->actingAsUser($this->dono, $this->unidade)
            ->delete(route('app.vendas.destroy', $venda), ['motivo' => 'Cliente devolveu tudo'])
            ->assertSessionHas('success');

        $this->assertSame(StatusPedido::Cancelado, $pedido->fresh()->status);
    }

    public function test_pedido_ja_cancelado_com_venda_viva_cancela_a_venda_depois_sem_erro(): void
    {
        // O dado do Pedro: pedido cancelado antes desta correção, venda ainda concluída
        [$pedido, $venda] = $this->pedidoFaturado();
        $pedido->update(['status' => StatusPedido::Cancelado]);

        $this->actingAsUser($this->dono, $this->unidade)
            ->get(route('app.pedidos.show', $pedido))
            ->assertOk()
            ->assertSee('continua concluída', false)
            ->assertSee(route('app.vendas.show', ['venda' => $venda, 'cancelar' => 1]), false);

        $this->actingAsUser($this->dono, $this->unidade)
            ->delete(route('app.vendas.destroy', $venda), ['motivo' => 'Pedido já cancelado'])
            ->assertSessionHas('success', fn ($m) => ! str_contains($m, 'Pedido #'));

        $this->assertSame(StatusVenda::Cancelada, $venda->fresh()->status);
        $this->assertSame(StatusPedido::Cancelado, $pedido->fresh()->status);
        $this->assertSame(10.0, $this->saldo());
    }

    public function test_tela_do_pedido_faturado_leva_para_a_janela_da_venda(): void
    {
        [$pedido, $venda] = $this->pedidoFaturado();

        $this->actingAsUser($this->dono, $this->unidade)
            ->get(route('app.pedidos.show', $pedido))
            ->assertOk()
            ->assertSee('Cancelar Pedido e Venda #' . $venda->numero, false)
            ->assertSee(route('app.vendas.show', ['venda' => $venda, 'cancelar' => 1]), false);

        $this->actingAsUser($this->dono, $this->unidade)
            ->get(route('app.vendas.show', $venda))
            ->assertOk()
            ->assertSee('Pedido #109</strong> desta venda é cancelado junto', false);
    }

    public function test_vendedor_sem_permissao_nao_ve_o_botao_de_cancelar_a_venda(): void
    {
        [$pedido, $venda] = $this->pedidoFaturado();

        $resp = $this->actingAsUser($this->vendedor, $this->unidade)->get(route('app.pedidos.show', $pedido));
        if ($resp->status() === 200) {
            $resp->assertDontSee('Cancelar Pedido e Venda', false);
        } else {
            $this->assertContains($resp->status(), [302, 403]);
        }
    }

    public function test_pedido_confirmado_sem_venda_continua_cancelando_como_antes(): void
    {
        $pedido = Pedido::withoutGlobalScopes()->create([
            'empresa_id' => $this->empresa->id, 'unidade_id' => $this->unidade->id,
            'cliente_id' => $this->createCliente($this->empresa)->id, 'vendedor_id' => $this->dono->id,
            'numero' => 7, 'condicao_pagamento' => 'pix', 'subtotal' => 50, 'total' => 50,
            'status' => StatusPedido::Confirmado,
        ]);

        $this->actingAsUser($this->dono, $this->unidade)
            ->get(route('app.pedidos.show', $pedido))
            ->assertOk()
            ->assertSee('Cancelar Pedido', false)
            ->assertDontSee('Cancelar Pedido e Venda', false);

        $this->actingAsUser($this->dono, $this->unidade)
            ->post(route('app.pedidos.update-status', $pedido), ['status' => 'cancelado'])
            ->assertSessionHas('success');
        $this->assertSame(StatusPedido::Cancelado, $pedido->fresh()->status);
    }

    public function test_venda_do_pdv_sem_pedido_cancela_como_antes(): void
    {
        [, $vendaPedido] = $this->pedidoFaturado();
        $vendaSolta = Venda::withoutGlobalScopes()->create(array_merge(
            collect($vendaPedido->getAttributes())->except(['id', 'pedido_id', 'numero', 'created_at', 'updated_at'])->all(),
            ['pedido_id' => null, 'numero' => 9999, 'tipo' => 'pdv']
        ));

        $this->actingAsUser($this->dono, $this->unidade)
            ->delete(route('app.vendas.destroy', $vendaSolta), ['motivo' => 'Teste sem pedido'])
            ->assertSessionHas('success', fn ($m) => ! str_contains($m, 'Pedido #'));
        $this->assertSame(StatusVenda::Cancelada, $vendaSolta->fresh()->status);
        $this->assertSame(StatusVenda::Concluida, $vendaPedido->fresh()->status, 'a outra venda não muda');
    }
}
