<?php

namespace App\Services;

use App\Enums\StatusCaixa;
use App\Enums\StatusVenda;
use App\Enums\TipoMovimentacaoCaixa;
use App\Enums\TipoMovimentacaoEstoque;
use App\Models\Caixa;
use App\Models\Comissao;
use App\Models\ContaReceber;
use App\Models\Devolucao;
use App\Models\EstoqueMovimentacao;
use App\Models\MovimentacaoCaixa;
use App\Models\User;
use App\Models\Vale;
use App\Models\ValeUso;
use App\Models\Venda;
use App\Scopes\UnidadeScope;
use Illuminate\Support\Facades\DB;

/**
 * Cancelamento de venda (extraído do VendaController em 03/11/2026 para o
 * cancelamento de TROCA reaproveitar: trocar com peça nova gera uma venda
 * nova, e cancelar a troca precisa cancelar essa venda também).
 *
 * Devolve estoque, estorna o caixa, devolve o saldo do vale e cancela as
 * contas a receber. Documento fiscal vivo e troca registrada bloqueiam.
 *
 * Venda antiga sem abrir caixa (01/12/2026, pedido do Marcelo — MISS MERLINDA):
 * com `sem_abrir_caixa` (só a tela de Vendas manda, e só dono/gerente chegam nela),
 * a venda de um caixa JÁ FECHADO é cancelada sem exigir caixa aberto de quem cancela.
 * O estorno fica no caixa do dia da venda, marcado `apos_fechamento`: abate do total
 * vendido daquele caixa e fica fora da conta da gaveta (o fechamento contado não muda).
 * Dinheiro em espécie só sai de um caixa aberto quando quem cancela diz que está
 * devolvendo da gaveta agora. Sem a opção (cancelar troca, app da maquininha) vale a
 * regra de 24/09: caixa aberto de quem cancela, na mesma loja.
 */
class VendaCancelamentoService
{
    /** Quem não é dono/admin cancela venda de até este tanto de dias (01/12/2026). */
    public const LIMITE_DIAS = 30;

    /** Formas em que o cliente paga a loja depois — as mesmas que a troca abate (TrocaService). */
    private const FORMAS_A_PRAZO = ['crediario', 'boleto'];

    /**
     * @param bool  $liberaTroca true só quando quem chama é o cancelamento da
     *                           própria troca (ele já tratou estoque/vale dela).
     * @param array $opcoes      motivo (string), sem_abrir_caixa (bool), dinheiro_da_gaveta
     *                           (bool|null) e caixa_gaveta_id (int|null) — ver a classe.
     * @return array{apos_fechamento: bool, caixa_venda: ?Caixa, caixa_gaveta: ?Caixa, valor_gaveta: float, comissao_cancelada: float, comissao_paga: float, pedido: ?\App\Models\Pedido}
     * @throws VendaNaoCancelavelException
     */
    public function cancelar(Venda $venda, int $userId, bool $liberaTroca = false, bool $ignorarNotaVencida = false, array $opcoes = []): array
    {
        if ($venda->status === StatusVenda::Cancelada) {
            throw new VendaNaoCancelavelException('Esta venda ja esta cancelada.');
        }

        // NFC-e que a SEFAZ já não deixa cancelar (passou do prazo): o operador, avisado na
        // tela, pode cancelar só a venda (estoque/caixa/vale voltam). A nota segue valendo.
        $notaVencida = $ignorarNotaVencida ? self::notaForaDoPrazo($venda) : null;
        if (! $notaVencida) {
            $this->checarNotaFiscal($venda);
        }

        // Troca/devolução já mexeu em estoque, vale e caixa desta venda (ou a
        // venda é a nova de uma troca): cancelar por cima devolveria em dobro.
        if (! $liberaTroca) {
            $temTroca = Devolucao::withoutGlobalScope(UnidadeScope::class)
                ->where(fn ($q) => $q->where('venda_id', $venda->id)->orWhere('venda_nova_id', $venda->id))
                ->where('status', '!=', 'cancelada')
                ->exists();
            if ($temTroca) {
                throw new VendaNaoCancelavelException('Esta venda tem troca/devolução registrada — não pode ser cancelada por inteiro. Use a troca (F6 no PDV ou "Trocar / Devolver").');
            }
        }

        // Fiado já pago (todo ou em parte) pelo cliente (16/11/2026): o dinheiro
        // entrou no caixa por outro recibo; cancelar a venda deixaria esse
        // pagamento sem dívida. Antes, devolva o valor ao cliente e combine.
        $fiadoPago = \App\Models\ContaReceber::withoutGlobalScopes()
            ->where('venda_id', $venda->id)
            ->where('forma_pagamento', \App\Services\FiadoService::FORMA)
            ->where('valor_pago', '>', 0)
            ->where('observacoes', 'like', '%(recibo de pagamento nº%')
            ->exists();
        if ($fiadoPago) {
            throw new VendaNaoCancelavelException('O cliente já pagou parte desta venda (paga direto com a loja) — não dá para cancelar por inteiro. Use a troca/devolução, que abate do que ele ainda deve.');
        }

        // Parcela a prazo que o cliente JÁ pagou à loja (01/12/2026): cancelar por cima
        // apagava a parcela recebida sem aviso. O dinheiro entrou; o caminho é a troca.
        if (self::parcelaRecebidaDepois($venda)) {
            throw new VendaNaoCancelavelException('O cliente já pagou parcela desta venda — não dá para cancelar por inteiro. Use "Trocar / Devolver", que abate do que ele ainda deve.');
        }

        // O que a venda lançou no caixa volta pelo estorno, uma saída por entrada.
        // Caixa da venda ainda aberto: sai dele. Já fechado: ver a regra na classe.
        $entradas = MovimentacaoCaixa::withoutGlobalScope(UnidadeScope::class)
            ->where('venda_id', $venda->id)
            ->where('tipo', TipoMovimentacaoCaixa::Venda)
            ->get();

        $destino = [];        // id da entrada => [Caixa que recebe o estorno, é depois do fechamento?]
        $caixaVenda = null;
        $caixaGaveta = null;
        if ($entradas->isNotEmpty()) {
            $caixaVenda = Caixa::withoutGlobalScope(UnidadeScope::class)->find($venda->caixa_id ?: $entradas->first()->caixa_id);

            if ($caixaVenda && $caixaVenda->status === StatusCaixa::Aberto) {
                foreach ($entradas as $entrada) {
                    $destino[$entrada->id] = [$caixaVenda, false];
                }
            } elseif (empty($opcoes['sem_abrir_caixa']) || ! $caixaVenda) {
                // Regra de 24/09: o dinheiro sai da gaveta de hoje, de quem cancela.
                $caixaDeQuemCancela = Caixa::withoutGlobalScope(UnidadeScope::class)
                    ->where('unidade_id', $venda->unidade_id)
                    ->where('user_id', $userId)
                    ->where('status', StatusCaixa::Aberto)
                    ->first();

                if (! $caixaDeQuemCancela) {
                    throw new VendaNaoCancelavelException('O caixa desta venda já foi fechado. Abra o seu caixa nesta loja para cancelar: o valor da venda sai dele.');
                }
                foreach ($entradas as $entrada) {
                    $destino[$entrada->id] = [$caixaDeQuemCancela, false];
                }
            } else {
                // Caixa fechado, sem abrir caixa: fica no caixa do dia. Só o dinheiro em
                // espécie pode sair de um caixa aberto, e só se está saindo da gaveta agora.
                $temDinheiro = $entradas->contains(fn ($e) => self::ehDinheiro($e));
                if ($temDinheiro) {
                    $daGaveta = $opcoes['dinheiro_da_gaveta'] ?? null;
                    if ($daGaveta === null) {
                        throw new VendaNaoCancelavelException('Esta venda teve dinheiro em espécie e o caixa dela já foi fechado. Diga se o dinheiro está sendo devolvido da gaveta agora ou se a venda foi lançada errada.');
                    }
                    if ($daGaveta) {
                        $caixaGaveta = $this->caixaDaGaveta($venda, $userId, $opcoes['caixa_gaveta_id'] ?? null);
                    }
                }
                foreach ($entradas as $entrada) {
                    $destino[$entrada->id] = ($caixaGaveta && self::ehDinheiro($entrada))
                        ? [$caixaGaveta, false]
                        : [$caixaVenda, true];
                }
            }
        }

        $motivo = trim((string) ($opcoes['motivo'] ?? ''));
        $motivo = $motivo !== '' ? mb_substr($motivo, 0, 500) : null;

        $resultado = [
            'apos_fechamento'    => collect($destino)->contains(fn ($d) => $d[1]),
            'caixa_venda'        => $caixaVenda,
            'caixa_gaveta'       => $caixaGaveta,
            'valor_gaveta'       => 0.0,
            'comissao_cancelada' => 0.0,
            'comissao_paga'      => 0.0,
            'pedido'             => null,
        ];

        DB::transaction(function () use ($venda, $entradas, $destino, $caixaGaveta, $userId, $motivo, &$resultado) {
            // Dois cliques / duas abas: só o primeiro cancela e estorna.
            $travada = Venda::withoutGlobalScope(UnidadeScope::class)->lockForUpdate()->find($venda->id);
            if ($travada->status === StatusVenda::Cancelada) {
                return;
            }

            // A gaveta escolhida pode ter sido fechada entre a tela e o clique.
            if ($caixaGaveta) {
                $aindaAberta = Caixa::withoutGlobalScope(UnidadeScope::class)->lockForUpdate()->find($caixaGaveta->id);
                if (! $aindaAberta || $aindaAberta->status !== StatusCaixa::Aberto) {
                    throw new VendaNaoCancelavelException('O caixa escolhido para devolver o dinheiro acabou de ser fechado. Escolha outro e tente de novo.');
                }
            }

            foreach ($venda->itens as $item) {
                // Cafeteria (30/10/2026): item que baixou insumos/adicionais devolve exatamente o que saiu
                if (! empty($item->baixa_componentes)) {
                    ComposicaoEstoque::devolver($venda->empresa_id, $venda->unidade_id, $item->baixa_componentes, [
                        'origem_tipo' => Venda::class,
                        'origem_id'   => $venda->id,
                        'observacoes' => "Cancelamento Venda #{$venda->numero} — {$item->descricao}",
                    ]);
                    continue;
                }
                // Produzido sem registro do que saiu (venda de OS): devolver "1 cappuccino"
                // criaria saldo de um produto que não tem estoque próprio — não devolve.
                if ($item->produto_id && \App\Models\Produto::withoutGlobalScopes()->find($item->produto_id)?->ehProduzido()) {
                    continue;
                }
                if ($item->produto_id) {
                    // Volta para o estoque de onde a peça SAIU nesta venda (o PDV pode ter
                    // baixado de outro que não o de venda — 22/10/2026); sem registro, o de
                    // venda da MESMA loja da venda — não a da sessão, senão a peça reaparece
                    // na loja errada.
                    $estoqueDeOrigem = EstoqueMovimentacao::withoutGlobalScopes()
                        ->where('origem_tipo', Venda::class)
                        ->where('origem_id', $venda->id)
                        ->where('produto_id', $item->produto_id)
                        ->where('tipo', TipoMovimentacaoEstoque::Saida->value)
                        ->where('unidade_id', $venda->unidade_id)
                        ->latest('id')
                        ->value('estoque_id');

                    // Venda que veio de pedido: a baixa foi registrada no PEDIDO (05/11/2026 —
                    // com o "Sai de" ela pode ter saído de outro estoque que não o de venda)
                    if (! $estoqueDeOrigem && $venda->pedido_id) {
                        $estoqueDeOrigem = EstoqueMovimentacao::withoutGlobalScopes()
                            ->where('origem_tipo', \App\Models\Pedido::class)
                            ->where('origem_id', $venda->pedido_id)
                            ->where('produto_id', $item->produto_id)
                            ->where('tipo', TipoMovimentacaoEstoque::Saida->value)
                            ->where('unidade_id', $venda->unidade_id)
                            ->latest('id')
                            ->value('estoque_id');
                    }

                    SaldoEstoque::registrar(
                        $venda->empresa_id,
                        $venda->unidade_id,
                        $estoqueDeOrigem ?: SaldoEstoque::estoqueDeVendaId($venda->unidade_id),
                        (int) $item->produto_id,
                        TipoMovimentacaoEstoque::Devolucao->value,
                        (float) $item->quantidade,
                        [
                            'custo_unitario' => $item->preco_unitario,
                            'origem_tipo'    => Venda::class,
                            'origem_id'      => $venda->id,
                            'observacoes'    => "Cancelamento Venda #{$venda->numero}",
                        ]
                    );
                }
            }

            // Estorna o caixa: uma saída por entrada, mesma forma e valor.
            foreach ($entradas as $entrada) {
                [$caixaEstorno, $aposFechamento] = $destino[$entrada->id];
                MovimentacaoCaixa::create([
                    'empresa_id'      => $venda->empresa_id,
                    'unidade_id'      => $caixaEstorno->unidade_id,
                    'caixa_id'        => $caixaEstorno->id,
                    'venda_id'        => $venda->id,
                    'tipo'            => TipoMovimentacaoCaixa::Estorno,
                    'valor'           => $entrada->valor,
                    'forma_pagamento' => $entrada->forma_pagamento,
                    'forma_chave'     => $entrada->forma_chave, // estorna na mesma linha de forma (14/11/2026)
                    'forma_nome'      => $entrada->forma_nome,
                    'descricao'       => "Cancelamento Venda #{$venda->numero}" . ($aposFechamento ? ' — depois do fechamento do caixa' : ''),
                    'apos_fechamento' => $aposFechamento,
                    'user_id'         => $userId,
                ]);
                if ($caixaGaveta && (int) $caixaEstorno->id === (int) $caixaGaveta->id) {
                    $resultado['valor_gaveta'] = round($resultado['valor_gaveta'] + (float) $entrada->valor, 2);
                }
            }

            // Vale abatido na venda volta ao saldo do cliente.
            $usosVale = ValeUso::where('venda_id', $venda->id)->where('tipo', 'venda')->get();
            foreach ($usosVale as $uso) {
                $vale = Vale::lockForUpdate()->find($uso->vale_id);
                $vale?->estornar((float) $uso->valor, $venda->id, $userId);
            }

            // Comissão (01/12/2026): a pendente é cancelada junto — antes seguia "a pagar".
            // A já paga fica como está; quem chama avisa o valor a acertar com o vendedor.
            $comissoes = Comissao::withoutGlobalScopes()->where('venda_id', $venda->id)->lockForUpdate()->get();
            $resultado['comissao_paga'] = round((float) $comissoes->where('status', 'paga')->sum('valor_comissao'), 2);
            $pendentes = $comissoes->where('status', 'pendente');
            $resultado['comissao_cancelada'] = round((float) $pendentes->sum('valor_comissao'), 2);
            if ($pendentes->isNotEmpty()) {
                Comissao::withoutGlobalScopes()->whereIn('id', $pendentes->pluck('id'))->update(['status' => 'cancelada']);
            }

            $venda->contasReceber()->update(['status' => 'cancelada']);
            $venda->update([
                'status'              => StatusVenda::Cancelada,
                'cancelada_em'        => now(),
                'cancelada_por'       => $userId,
                'cancelamento_motivo' => $motivo,
            ]);

            // Venda que veio de pedido (02/12/2026, chamado do Pedro — STILO): o pedido
            // faturado/entregue é cancelado junto. Antes o pedido seguia "Faturado" e,
            // pelo outro lado, cancelar o pedido não desfazia a venda. Cancelar a venda
            // é o ÚNICO caminho do pedido faturado (a tela do pedido manda para cá).
            $resultado['pedido'] = $this->cancelarPedidoDaVenda($venda, $userId, $motivo);
        });

        return $resultado;
    }

    /**
     * Pedido faturado/entregue da venda passa a cancelado (02/12/2026). Pedido já
     * cancelado (o caso de antes desta regra) ou em outra situação não muda.
     * Devolve o pedido cancelado agora, ou null.
     */
    private function cancelarPedidoDaVenda(Venda $venda, int $userId, ?string $motivo): ?\App\Models\Pedido
    {
        if (! $venda->pedido_id) {
            return null;
        }
        $pedido = \App\Models\Pedido::withoutGlobalScopes()->lockForUpdate()->find($venda->pedido_id);
        if (! $pedido || ! in_array($pedido->status, [\App\Enums\StatusPedido::Faturado, \App\Enums\StatusPedido::Entregue], true)) {
            return null;
        }
        $de = $pedido->status->value;
        $pedido->update(['status' => \App\Enums\StatusPedido::Cancelado]);

        activity('Pedido')
            ->performedOn($pedido)
            ->causedBy(User::withoutGlobalScopes()->find($userId))
            ->event('cancelado_pela_venda')
            ->withProperties(['empresa_id' => $pedido->empresa_id, 'venda_id' => $venda->id, 'de' => $de, 'motivo' => $motivo])
            ->log("Pedido #{$pedido->numero} cancelado junto com a Venda #{$venda->numero}");

        return $pedido;
    }

    /** Movimento em dinheiro em espécie (sem forma gravada = dinheiro, como no resumo do caixa). */
    private static function ehDinheiro(MovimentacaoCaixa $mov): bool
    {
        return ($mov->forma_pagamento ?? 'dinheiro') === 'dinheiro';
    }

    /**
     * De qual caixa ABERTO da loja da venda o dinheiro sai. O escolhido na tela; sem
     * escolha, o de quem cancela; sem esse, o único aberto da loja.
     */
    private function caixaDaGaveta(Venda $venda, int $userId, $caixaId): Caixa
    {
        $abertos = fn () => Caixa::withoutGlobalScope(UnidadeScope::class)
            ->where('empresa_id', $venda->empresa_id)
            ->where('unidade_id', $venda->unidade_id)
            ->where('status', StatusCaixa::Aberto);

        if ($caixaId) {
            $caixa = $abertos()->find((int) $caixaId);
            if (! $caixa) {
                throw new VendaNaoCancelavelException('O caixa escolhido para devolver o dinheiro não está aberto na loja desta venda. Escolha um caixa aberto dessa loja.');
            }

            return $caixa;
        }

        if ($meu = $abertos()->where('user_id', $userId)->first()) {
            return $meu;
        }

        $todos = $abertos()->get();
        if ($todos->count() === 1) {
            return $todos->first();
        }

        throw new VendaNaoCancelavelException($todos->isEmpty()
            ? 'Não há caixa aberto nesta loja para o dinheiro sair. Se o dinheiro não está sendo devolvido agora (venda lançada errada), marque essa opção.'
            : 'Há mais de um caixa aberto nesta loja: escolha de qual gaveta o dinheiro está saindo.');
    }

    /** Dono e admin cancelam venda de qualquer data; os demais, até LIMITE_DIAS dias. */
    public static function foraDoLimite(Venda $venda, ?User $user): bool
    {
        if (! $user || $user->is_admin) {
            return false;
        }
        $perfil = $user->perfil instanceof \App\Enums\Perfil ? $user->perfil->value : (string) $user->perfil;
        if (in_array($perfil, ['admin', 'dono'], true)) {
            return false;
        }

        return (bool) $venda->created_at?->lt(now()->subDays(self::LIMITE_DIAS)->startOfDay());
    }

    /**
     * Parcela a prazo (crediário/boleto) que o cliente pagou DEPOIS da venda. A conta que
     * já nasce paga no ato não conta: nasce e é paga no mesmo instante.
     */
    public static function parcelaRecebidaDepois(Venda $venda): bool
    {
        return ContaReceber::withoutGlobalScopes()
            ->where('venda_id', $venda->id)
            ->whereIn('forma_pagamento', self::FORMAS_A_PRAZO)
            ->where('status', '!=', 'cancelada')
            ->where('valor_pago', '>', 0)
            ->where(fn ($q) => $q->whereNull('pago_em')
                ->orWhereRaw('DATE(pago_em) > DATE(created_at)')
                ->orWhereRaw('updated_at > DATE_ADD(created_at, INTERVAL 2 MINUTE)'))
            ->exists();
    }

    /**
     * O que a tela da venda precisa para montar a janela de cancelar: se quem está
     * logado pode, se passou do limite, se o caixa da venda já fechou, quanto foi em
     * dinheiro e quais caixas da loja estão abertos (para o dinheiro sair de um deles).
     */
    public static function situacao(Venda $venda, ?User $user): array
    {
        $entradas = MovimentacaoCaixa::withoutGlobalScope(UnidadeScope::class)
            ->where('venda_id', $venda->id)
            ->where('tipo', TipoMovimentacaoCaixa::Venda)
            ->get();

        $caixa = $entradas->isNotEmpty()
            ? Caixa::withoutGlobalScope(UnidadeScope::class)->with('operador')->find($venda->caixa_id ?: $entradas->first()->caixa_id)
            : null;
        $caixaFechado = $caixa && $caixa->status !== StatusCaixa::Aberto;
        $valorDinheiro = round((float) $entradas->filter(fn ($e) => self::ehDinheiro($e))->sum('valor'), 2);

        $caixasAbertos = collect();
        if ($caixaFechado && $valorDinheiro > 0) {
            $caixasAbertos = Caixa::withoutGlobalScope(UnidadeScope::class)->with('operador')
                ->where('empresa_id', $venda->empresa_id)
                ->where('unidade_id', $venda->unidade_id)
                ->where('status', StatusCaixa::Aberto)
                ->orderBy('numero_caixa')
                ->get();
        }

        return [
            'pode'             => \App\Http\Middleware\CheckPermission::canUser($user, 'vendas', 'excluir'),
            'fora_do_limite'   => self::foraDoLimite($venda, $user),
            'limite_dias'      => self::LIMITE_DIAS,
            'caixa'            => $caixa,
            'caixa_fechado'    => $caixaFechado,
            'valor_dinheiro'   => $valorDinheiro,
            'caixas_abertos'   => $caixasAbertos,
            'meu_caixa_id'     => $user ? $caixasAbertos->firstWhere('user_id', $user->id)?->id : null,
            'comissao_paga'    => round((float) Comissao::withoutGlobalScopes()->where('venda_id', $venda->id)->where('status', 'paga')->sum('valor_comissao'), 2),
            'parcela_recebida' => self::parcelaRecebidaDepois($venda),
        ];
    }

    /**
     * Cancelar a venda NÃO cancela o documento na SEFAZ — com cupom autorizado
     * vivo, o cancelamento precisa começar pela nota (prazo curto na NFC-e).
     */
    /** Prazo de cancelamento da NFC-e na SEFAZ (minutos). */
    public const PRAZO_CANCELAMENTO_NFCE_MIN = 30;

    /**
     * A nota que impede o cancelamento, quando ela é só uma NFC-e autorizada fora do prazo
     * (e não há nenhum outro documento vivo na venda). Senão, null: o bloqueio normal vale.
     */
    public static function notaForaDoPrazo(Venda $venda): ?\App\Models\NotaFiscal
    {
        $vivas = $venda->notasFiscais()
            ->whereIn('status', ['autorizada', 'pendente', 'contingencia'])
            ->get();

        if ($vivas->isEmpty()) {
            return null;
        }

        $limite = now()->subMinutes(self::PRAZO_CANCELAMENTO_NFCE_MIN);
        foreach ($vivas as $nota) {
            $vencida = $nota->tipo === \App\Enums\TipoNotaFiscal::NFCe
                && $nota->status === \App\Enums\StatusNotaFiscal::Autorizada
                && ($nota->emitida_em ?? $nota->created_at)?->lt($limite);
            if (! $vencida) {
                return null;
            }
        }

        return $vivas->first();
    }

    public function checarNotaFiscal(Venda $venda): void
    {
        $notaViva = $venda->notasFiscais()
            ->whereIn('status', ['autorizada', 'pendente', 'contingencia'])
            ->latest()
            ->first();

        if ($notaViva) {
            throw new VendaNaoCancelavelException(
                'Esta venda tem um documento fiscal ' . $notaViva->status->label() .
                '. Cancele o cupom/nota aqui primeiro (botão Cancelar) — depois cancele a venda. ' .
                'Atenção: NFC-e tem prazo curto de cancelamento na SEFAZ (em geral 30 minutos).',
                $notaViva
            );
        }
    }
}
