@extends('layouts.app')

@section('title', 'Venda #' . $venda->numero)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1">
            <i class="bi bi-bag-check me-2"></i>Venda #{{ $venda->numero }}
            <span class="badge rounded-pill bg-{{ $venda->status->color() }} ms-2">
                {{ $venda->status->label() }}
            </span>
        </h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="{{ route('app.dashboard') }}">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="{{ route('app.vendas.index') }}">Vendas</a></li>
                <li class="breadcrumb-item active">#{{ $venda->numero }}</li>
            </ol>
        </nav>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        @if($venda->status->value === 'concluida' && \App\Http\Middleware\CheckPermission::can(auth()->user()->perfil?->value ?? '', 'trocas', 'criar'))
            <a href="{{ route('app.trocas.create', ['venda' => $venda->id]) }}" class="btn btn-outline-warning" title="Devolver itens desta venda (sem levar nada agora). Para trocar por outro produto, use o PDV — F6.">
                <i class="bi bi-arrow-repeat me-1"></i> Trocar / Devolver
            </a>
        @endif
        {{-- Cancelar (01/12/2026): janela com motivo; só dono/gerente veem o botão --}}
        @if($venda->status->value === 'concluida' && $cancelamento['pode'])
            @if($cancelamento['fora_do_limite'])
                <button type="button" class="btn btn-outline-danger" disabled
                        title="Venda com mais de {{ $cancelamento['limite_dias'] }} dias: só o dono cancela. Para devolver peças, use Trocar / Devolver.">
                    <i class="bi bi-x-circle me-1"></i> Cancelar Venda
                </button>
            @else
                <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#modalCancelarVenda">
                    <i class="bi bi-x-circle me-1"></i> Cancelar Venda
                </button>
            @endif
        @endif
        <button type="button" class="btn btn-outline-dark" onclick="imprimirRecibo()">
            <i class="bi bi-receipt me-1"></i> Recibo
        </button>
        <button type="button" class="btn btn-outline-secondary" onclick="window.print()">
            <i class="bi bi-printer me-1"></i> Imprimir
        </button>
        <a href="{{ route('app.vendas.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Voltar
        </a>
    </div>
</div>

@if($venda->status->value === 'cancelada')
    <div class="alert alert-danger d-flex align-items-center mb-4" role="alert">
        <i class="bi bi-exclamation-triangle-fill me-2 fs-5"></i>
        <div>
            <strong>Venda Cancelada.</strong> Esta venda foi cancelada. O estoque foi revertido e as contas a receber foram canceladas.
            @if($venda->cancelada_em)
                <div class="mt-1">
                    Cancelada em {{ $venda->cancelada_em->format('d/m/Y H:i') }}@if($venda->canceladaPor) por <strong>{{ $venda->canceladaPor->name }}</strong>@endif.
                    @if($venda->cancelamento_motivo)Motivo: <em>{{ $venda->cancelamento_motivo }}</em>@endif
                </div>
            @endif
        </div>
    </div>
@endif

<div class="row g-4">
    {{-- Informacoes da Venda --}}
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-transparent fw-semibold">
                <i class="bi bi-info-circle me-1"></i> Informações da Venda
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-6">
                        <small class="text-muted d-block">Número</small>
                        <span class="fw-bold">#{{ $venda->numero }}</span>
                    </div>
                    <div class="col-6">
                        <small class="text-muted d-block">Data/Hora</small>
                        <span>{{ $venda->created_at->format('d/m/Y H:i:s') }}</span>
                    </div>
                    <div class="col-6">
                        <small class="text-muted d-block">Tipo</small>
                        @php
                            $tipoColors = ['pdv' => 'info', 'balcao' => 'primary', 'online' => 'success'];
                            $tipoBg = $tipoColors[$venda->tipo] ?? 'secondary';
                        @endphp
                        @if(\App\Services\Pos\PosStone::daMaquininha($venda->pagamento_detalhes))
                            <span class="badge bg-dark"><i class="bi bi-credit-card-2-front me-1"></i>MAQUININHA STONE</span>
                        @else
                            <span class="badge bg-{{ $tipoBg }}">{{ strtoupper($venda->tipo ?? 'N/A') }}</span>
                        @endif
                    </div>
                    <div class="col-6">
                        <small class="text-muted d-block">Status</small>
                        <span class="badge rounded-pill bg-{{ $venda->status->color() }}">{{ $venda->status->label() }}</span>
                    </div>
                    <div class="col-6">
                        <small class="text-muted d-block">Loja</small>
                        <span><i class="bi bi-shop me-1"></i>{{ $venda->unidade->nome ?? '-' }}</span>
                    </div>
                    @if($venda->caixa)
                        <div class="col-6">
                            <small class="text-muted d-block">Caixa</small>
                            <span><i class="bi bi-cash-stack me-1"></i>#{{ $venda->caixa->numero_caixa ?? $venda->caixa->id }}</span>
                        </div>
                    @endif
                    @if($venda->pedido)
                        <div class="col-6">
                            <small class="text-muted d-block">Pedido Origem</small>
                            <a href="{{ route('app.pedidos.show', $venda->pedido) }}" class="fw-semibold text-decoration-none">
                                <i class="bi bi-link-45deg me-1"></i>Pedido #{{ $venda->pedido->numero }}
                            </a>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>

    {{-- Cliente / Vendedor --}}
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-transparent fw-semibold">
                <i class="bi bi-person me-1"></i> Cliente / Vendedor
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-12">
                        <small class="text-muted d-block">Cliente</small>
                        <span class="fw-bold">{{ $venda->cliente->nome_razao_social ?? 'Consumidor Final' }}</span>
                    </div>
                    @if($venda->cliente)
                        <div class="col-6">
                            <small class="text-muted d-block">CPF/CNPJ</small>
                            <span>{{ $venda->cliente->cpf_cnpj ?? '-' }}</span>
                        </div>
                        <div class="col-6">
                            <small class="text-muted d-block">Telefone</small>
                            <span>{{ $venda->cliente->telefone ?? '-' }}</span>
                        </div>
                    @endif
                    <div class="col-6">
                        <small class="text-muted d-block">Vendedor</small>
                        <span>{{ $venda->vendedor->name ?? '-' }}</span>
                        {{-- Trocar vendedor (03/11/2026): só dono/gerente, venda não cancelada --}}
                        @php $statusVenda = $venda->status instanceof \App\Enums\StatusVenda ? $venda->status->value : $venda->status; @endphp
                        @if($vendedoresTroca->isNotEmpty() && $statusVenda !== 'cancelada')
                            @if($comissaoPaga)
                                <small class="d-block text-muted mt-1"><i class="bi bi-lock me-1"></i>Comissão já paga — vendedor não pode ser trocado</small>
                            @else
                                <button type="button" class="btn btn-sm btn-outline-primary mt-1 d-block" data-bs-toggle="modal" data-bs-target="#modalTrocarVendedor">
                                    <i class="bi bi-person-gear me-1"></i>Trocar vendedor
                                </button>
                            @endif
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Items Table --}}
    <div class="col-12">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-transparent fw-semibold">
                <i class="bi bi-list-ul me-1"></i> Itens da Venda
                <span class="badge bg-secondary ms-1">{{ $venda->itens->count() }}</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light">
                        <tr>
                            <th class="ps-3" style="width:5%">#</th>
                            <th>Descrição</th>
                            <th class="text-center" style="width:10%">Qtd</th>
                            <th class="text-end" style="width:12%">Preço Unit.</th>
                            <th class="text-center" style="width:10%">Desc.</th>
                            <th class="text-end" style="width:12%">Desc. R$</th>
                            <th class="text-end pe-3" style="width:12%">Total</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($venda->itens as $i => $item)
                            <tr>
                                <td class="ps-3 text-muted">{{ $i + 1 }}</td>
                                <td>
                                    <div class="fw-semibold">{{ $item->descricao ?? $item->produto->descricao ?? $item->servico->descricao ?? '-' }}</div>
                                    @if($item->produto)
                                        <small class="text-muted">Cod: {{ $item->produto->codigo_interno ?? '-' }}</small>
                                    @elseif($item->servico)
                                        <small class="text-info"><i class="bi bi-tools me-1"></i>Serviço</small>
                                    @endif
                                </td>
                                <td class="text-center">{{ number_format($item->quantidade, 3, ',', '.') }}</td>
                                <td class="text-end">R$ {{ number_format($item->preco_unitario, 2, ',', '.') }}</td>
                                <td class="text-center">
                                    @if($item->desconto_percentual > 0)
                                        <span class="badge bg-warning text-dark">{{ number_format($item->desconto_percentual, 1, ',', '.') }}%</span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    @if($item->desconto_valor > 0)
                                        <span class="text-danger">- R$ {{ number_format($item->desconto_valor, 2, ',', '.') }}</span>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                                <td class="text-end pe-3 fw-bold">R$ {{ number_format($item->total, 2, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            {{-- Totals Footer --}}
            <div class="card-footer bg-transparent">
                <div class="row justify-content-end">
                    <div class="col-lg-4">
                        <div class="d-flex justify-content-between py-1">
                            <span class="text-muted">Subtotal:</span>
                            <strong>R$ {{ number_format($venda->subtotal, 2, ',', '.') }}</strong>
                        </div>
                        @if($venda->desconto_valor > 0)
                            <div class="d-flex justify-content-between py-1 text-danger">
                                <span>
                                    Desconto
                                    @if($venda->desconto_percentual > 0)
                                        ({{ number_format($venda->desconto_percentual, 1, ',', '.') }}%)
                                    @endif
                                    :
                                </span>
                                <strong>- R$ {{ number_format($venda->desconto_valor, 2, ',', '.') }}</strong>
                            </div>
                        @endif
                        <hr class="my-2">
                        <div class="d-flex justify-content-between py-1">
                            <span class="fs-5 fw-bold">TOTAL:</span>
                            <span class="fs-5 fw-bold text-success">R$ {{ number_format($venda->total, 2, ',', '.') }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Payment Breakdown --}}
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-transparent fw-semibold">
                <i class="bi bi-credit-card me-1"></i> Detalhes do Pagamento
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <small class="text-muted d-block">Forma Principal</small>
                    @php
                        $formaIcons = [
                            'dinheiro' => 'bi-cash-stack',
                            'cartao_credito' => 'bi-credit-card',
                            'cartao_debito' => 'bi-credit-card-2-front',
                            'pix' => 'bi-qr-code',
                            'boleto' => 'bi-upc',
                            'split' => 'bi-diagram-2',
                        ];
                        $formaIcon = $formaIcons[$venda->forma_pagamento] ?? 'bi-wallet2';
                    @endphp
                    <span class="fs-5">
                        <i class="bi {{ $formaIcon }} me-1"></i>
                        {{ count($venda->pagamento_detalhes ?? []) === 1 && ! empty($venda->pagamento_detalhes[0]['forma_nome']) ? $venda->pagamento_detalhes[0]['forma_nome'] : ucfirst(str_replace('_', ' ', $venda->forma_pagamento ?? '-')) }}
                    </span>
                    @if(\App\Services\Pos\PosStone::daMaquininha($venda->pagamento_detalhes))
                        <span class="badge bg-dark ms-2 align-middle"><i class="bi bi-credit-card-2-front me-1"></i>Feita na maquininha Stone</span>
                    @endif
                </div>

                @if($venda->pagamento_detalhes && is_array($venda->pagamento_detalhes))
                    <div class="border-top pt-3 mt-2">
                        <small class="text-muted d-block mb-2 fw-semibold">Composicao do Pagamento:</small>
                        @foreach($venda->pagamento_detalhes as $pgto)
                            <div class="d-flex justify-content-between align-items-center py-2 {{ !$loop->last ? 'border-bottom' : '' }}">
                                <div>
                                    @php $pgtoIcon = $formaIcons[$pgto['forma'] ?? ''] ?? 'bi-wallet2'; @endphp
                                    <i class="bi {{ $pgtoIcon }} me-1 text-muted"></i>
                                    <span>{{ ! empty($pgto['forma_nome']) ? $pgto['forma_nome'] : ucfirst(str_replace('_', ' ', $pgto['forma'] ?? '-')) }}</span>
                                    @if(in_array($pgto['forma'] ?? '', ['cartao_credito', 'cartao_debito'], true) && ! empty($pgto['bandeira_nome']))
                                        <span class="text-muted small">{{ $pgto['bandeira_nome'] }}</span>
                                    @endif
                                    @if(($pgto['parcelas'] ?? 1) > 1) <span class="text-muted small">· {{ $pgto['parcelas'] }}x</span> @endif
                                </div>
                                <strong>R$ {{ number_format($pgto['valor'] ?? 0, 2, ',', '.') }}</strong>
                            </div>
                            @include('app.vendas._stone', ['pg' => $pgto])
                        @endforeach
                    </div>
                @endif

                @if($venda->troco > 0)
                    <div class="border-top pt-3 mt-2">
                        <div class="d-flex justify-content-between align-items-center">
                            <span><i class="bi bi-cash-coin me-1"></i> Troco</span>
                            <span class="fw-bold text-info fs-5">R$ {{ number_format($venda->troco, 2, ',', '.') }}</span>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- Emissao de Nota Fiscal --}}
    <div class="col-lg-6">
        <div class="erp-card h-100">
            <div class="card-header"><i class="bi bi-file-earmark-text me-2"></i>Nota Fiscal</div>
            <div class="card-body">
                @php
                    // Nota rejeitada/cancelada não impede nova emissão — a venda continua sem
                    // documento fiscal válido. Só some o botão quando existe nota viva.
                    $notaViva = $venda->notasFiscais->first(fn ($n) => in_array(
                        $n->status->value, ['autorizada', 'pendente', 'contingencia'], true
                    ));
                    // NFC-e (modelo 65) só vale dentro do estado: cliente de outra UF só tem NF-e.
                    $ufLoja = strtoupper($venda->unidade?->uf ?: $venda->unidade?->empresa?->uf ?: '');
                    $clienteOutraUf = $venda->cliente?->uf && $ufLoja
                        && strtoupper($venda->cliente->uf) !== $ufLoja;
                @endphp
                @if($venda->notasFiscais->count())
                    {{-- Show existing notas --}}
                    <div class="table-responsive">
                    <table class="erp-table">
                        <thead><tr><th>Tipo</th><th>Número</th><th>Status</th><th>Ações</th></tr></thead>
                        <tbody>
                        @foreach($venda->notasFiscais as $nota)
                            <tr>
                                <td><span class="badge bg-{{ $nota->tipo->value === 'nfce' ? 'success' : ($nota->tipo->value === 'nfe' ? 'primary' : 'info') }}">{{ strtoupper($nota->tipo->value) }}</span></td>
                                <td><a href="{{ route('app.notas-fiscais.show', $nota) }}" class="text-decoration-none">{{ $nota->numero ?? 'Processando...' }}</a></td>
                                <td><span class="badge bg-{{ $nota->status->color() }}">{{ $nota->status->label() }}</span></td>
                                <td>
                                    @if($nota->xml_url)<a href="{{ route('app.notas-fiscais.xml', $nota) }}" class="btn btn-sm btn-outline-secondary">XML</a>@endif
                                    @if($nota->tipo->value === 'nfce' && $nota->status->value === 'autorizada')
                                        {{-- Cupom térmico do ERP (80mm, QR + chave + protocolo), já abrindo a impressão --}}
                                        <a href="{{ route('app.vendas.recibo', $venda) }}?print=1" target="_blank" class="btn btn-sm btn-outline-primary" title="Imprimir cupom fiscal na térmica">Cupom</a>
                                    @elseif($nota->danfe_url)
                                        <a href="{{ route('app.notas-fiscais.danfe', $nota) }}" class="btn btn-sm btn-outline-primary" target="_blank">{{ $nota->tipo->value === 'nfce' ? 'Cupom' : ($nota->tipo->value === 'nfse' ? 'PDF' : 'DANFE') }}</a>
                                    @endif
                                    <a href="{{ route('app.notas-fiscais.show', $nota) }}" class="btn btn-sm btn-outline-secondary" title="Detalhes / cancelar">
                                        <i class="bi bi-three-dots"></i>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                        </tbody>
                    </table>
                    </div>

                    @unless($notaViva)
                        <div class="alert alert-warning small mt-3 mb-2">
                            <i class="bi bi-exclamation-triangle me-1"></i>
                            Esta venda <strong>não tem nota fiscal válida</strong> — a tentativa anterior foi
                            rejeitada ou cancelada. Corrija o que a SEFAZ apontou (Configuração Fiscal / cadastro
                            do produto) e emita de novo.
                        </div>
                        <div class="d-flex gap-2">
                            @unless($clienteOutraUf)
                            <form method="POST" action="{{ route('app.notas-fiscais.emitir-nfce', $venda) }}">
                                @csrf
                                <button class="btn btn-erp-primary" data-confirm="Emitir NFC-e novamente para esta venda?">
                                    <i class="bi bi-arrow-repeat me-1"></i> Emitir NFC-e novamente
                                </button>
                            </form>
                            @endunless
                            <form method="POST" action="{{ route('app.notas-fiscais.emitir-nfe', $venda) }}">
                                @csrf
                                <button class="btn btn-erp-outline" data-confirm="Emitir NF-e (modelo 55) para esta venda?">
                                    <i class="bi bi-file-earmark-text me-1"></i> Emitir NF-e
                                </button>
                            </form>
                        </div>
                    @endunless
                @else
                    {{-- No notas yet — show emit buttons --}}
                    <p class="text-muted mb-3">Nenhuma nota fiscal emitida para esta venda.</p>
                    <div class="d-flex gap-2">
                        <form method="POST" action="{{ route('app.notas-fiscais.emitir-nfe', $venda) }}">
                            @csrf
                            <button class="btn btn-erp-primary" data-confirm="Emitir NF-e para esta venda?">
                                <i class="bi bi-file-earmark-text me-1"></i> Emitir NF-e (DANFE)
                            </button>
                        </form>
                        @unless($clienteOutraUf)
                        <form method="POST" action="{{ route('app.notas-fiscais.emitir-nfce', $venda) }}">
                            @csrf
                            <button class="btn btn-erp-outline" data-confirm="Emitir NFC-e para esta venda?">
                                <i class="bi bi-receipt me-1"></i> Emitir NFC-e
                            </button>
                        </form>
                        @endunless
                    </div>
                    @if($clienteOutraUf)
                        <p class="text-muted small mt-2 mb-0">
                            <i class="bi bi-info-circle me-1"></i>
                            Cliente de <strong>{{ strtoupper($venda->cliente->uf) }}</strong>: venda para outra UF sai só como NF-e (NFC-e não vale fora do estado).
                        </p>
                    @endif
                @endif
            </div>
        </div>
    </div>

    {{-- Contas a Receber --}}
    @if($venda->devolucoes->where('status', '!=', 'cancelada')->count())
    <div class="col-12">
        <x-erp.card title="Trocas e devoluções desta venda" icon="arrow-repeat">
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light"><tr><th>Data</th><th>Tipo</th><th>Itens</th><th class="text-end">Valor</th><th>Sobra</th><th>Por</th><th></th></tr></thead>
                    <tbody>
                    @foreach($venda->devolucoes->where('status', '!=', 'cancelada') as $dev)
                        <tr>
                            <td class="text-nowrap"><small>{{ $dev->created_at->format('d/m/Y H:i') }}</small></td>
                            <td><span class="badge {{ $dev->tipo === 'troca' ? 'bg-info text-dark' : 'bg-warning text-dark' }}">{{ $dev->tipoLabel() }}</span></td>
                            <td><small>{{ $dev->itens->map(fn ($i) => rtrim(rtrim(number_format($i->quantidade, 3, ',', '.'), '0'), ',') . '× ' . ($i->produto->descricao ?? $i->vendaItem->descricao ?? 'item'))->implode(', ') }}</small></td>
                            <td class="text-end fw-semibold">R$ {{ number_format($dev->valor_estornado, 2, ',', '.') }}</td>
                            <td><small>{{ $dev->formaSobraLabel() }}@if($dev->vale) — <code>{{ $dev->vale->codigo }}</code>@endif
                                @if($dev->vendaNova) · gerou <a href="{{ route('app.vendas.show', $dev->vendaNova) }}">venda #{{ $dev->vendaNova->numero }}</a>@endif</small></td>
                            <td><small>{{ $dev->user->name ?? '-' }}</small></td>
                            <td class="text-end"><a href="{{ route('app.trocas.show', $dev) }}" class="btn btn-sm btn-outline-secondary">Detalhes</a></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </x-erp.card>
    </div>
    @endif

    @if($venda->contasReceber->count())
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-transparent fw-semibold">
                    <i class="bi bi-cash-stack me-1"></i> Contas a Receber
                    <span class="badge bg-secondary ms-1">{{ $venda->contasReceber->count() }}</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th class="ps-3">Descrição</th>
                                <th>Forma Pgto</th>
                                <th>Parcela</th>
                                <th class="text-end">Valor</th>
                                <th>Vencimento</th>
                                <th class="text-center pe-3">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($venda->contasReceber as $cr)
                                <tr>
                                    <td class="ps-3">{{ $cr->descricao }}</td>
                                    <td class="small">{{ ucfirst(str_replace('_', ' ', $cr->forma_pagamento ?? '-')) }}</td>
                                    <td>
                                        @if($cr->total_parcelas > 1)
                                            <span class="badge bg-light text-dark">{{ $cr->parcela }}/{{ $cr->total_parcelas }}</span>
                                        @else
                                            <span class="text-muted small">Parcela única</span>
                                        @endif
                                    </td>
                                    <td class="text-end fw-semibold">R$ {{ number_format($cr->valor, 2, ',', '.') }}</td>
                                    <td>
                                        @if($cr->vencimento)
                                            @if($cr->vencimento->isPast() && $cr->status === 'pendente')
                                                <span class="text-danger fw-semibold">
                                                    <i class="bi bi-exclamation-triangle me-1"></i>{{ $cr->vencimento->format('d/m/Y') }}
                                                </span>
                                            @else
                                                {{ $cr->vencimento->format('d/m/Y') }}
                                            @endif
                                        @else
                                            -
                                        @endif
                                    </td>
                                    <td class="text-center pe-3">
                                        @php
                                            $crStatusColors = [
                                                'pago' => 'success',
                                                'pendente' => 'warning',
                                                'cancelada' => 'danger',
                                                'vencida' => 'danger',
                                            ];
                                            $crColor = $crStatusColors[$cr->status] ?? 'secondary';
                                        @endphp
                                        <span class="badge rounded-pill bg-{{ $crColor }}{{ $crColor === 'warning' ? ' text-dark' : '' }}">
                                            {{ ucfirst($cr->status) }}
                                        </span>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
</div>
{{-- Janela de cancelar a venda (01/12/2026). O formulário já É a confirmação
     (data-erp-confirmed pula a pergunta genérica de exclusão do erp-core.js). --}}
@if($venda->status->value === 'concluida' && $cancelamento['pode'] && ! $cancelamento['fora_do_limite'])
@php
    $notaVencida = \App\Services\VendaCancelamentoService::notaForaDoPrazo($venda);
    $cxVenda = $cancelamento['caixa'];
    $brlC = fn ($v) => 'R$ ' . number_format((float) $v, 2, ',', '.');
    $perguntaGaveta = $cancelamento['caixa_fechado'] && $cancelamento['valor_dinheiro'] > 0;
@endphp
<div class="modal fade" id="modalCancelarVenda" tabindex="-1" aria-labelledby="modalCancelarVendaLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('app.vendas.destroy', $venda) }}" class="modal-content" data-erp-confirmed="1">
            @csrf
            @method('DELETE')
            @if($notaVencida)<input type="hidden" name="ignorar_nota_vencida" value="1">@endif
            <div class="modal-header">
                <h5 class="modal-title" id="modalCancelarVendaLabel"><i class="bi bi-x-circle me-1"></i>Cancelar a venda #{{ $venda->numero }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">
                    O estoque volta, as contas a receber são canceladas e o valor sai do caixa na mesma forma de pagamento (vale volta ao saldo).
                    @if($venda->pedido && in_array($venda->pedido->status->value, ['faturado', 'entregue']))
                        O <strong>Pedido #{{ $venda->pedido->numero }}</strong> desta venda é cancelado junto.
                    @endif
                    <strong>O sistema não devolve o dinheiro ao cliente:</strong> PIX e cartão, estorne no banco ou na maquininha.
                </p>

                @if($notaVencida)
                    <div class="alert alert-warning py-2 small">
                        O cupom (NFC-e nº {{ $notaVencida->numero }}) <strong>não pode mais ser cancelado</strong>: passou do prazo de
                        {{ \App\Services\VendaCancelamentoService::PRAZO_CANCELAMENTO_NFCE_MIN }} minutos da SEFAZ.
                        Só a venda será cancelada; a nota continua valendo — avise o contador.
                    </div>
                @endif

                @if($cancelamento['parcela_recebida'])
                    <div class="alert alert-danger py-2 small">
                        O cliente já pagou parcela desta venda: ela não pode ser cancelada por inteiro. Use <strong>Trocar / Devolver</strong>.
                    </div>
                @endif

                @if($cancelamento['caixa_fechado'] && $cxVenda)
                    <div class="alert alert-info py-2 small">
                        <strong>O caixa desta venda já foi fechado</strong>
                        (caixa nº {{ $cxVenda->numero_caixa }}, {{ $cxVenda->aberto_em?->format('d/m/Y') }}@if($cxVenda->operador), {{ $cxVenda->operador->name }}@endif).
                        Você não precisa abrir caixa: o cancelamento fica registrado nesse caixa, em
                        "Canceladas depois do fechamento". O fechamento contado naquele dia não muda.
                    </div>
                @endif

                @if($perguntaGaveta)
                    <fieldset class="mb-3">
                        <legend class="form-label fs-6 mb-1">
                            Esta venda teve <strong>{{ $brlC($cancelamento['valor_dinheiro']) }} em dinheiro</strong>.
                            O dinheiro está sendo devolvido da gaveta agora?
                        </legend>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="dinheiro_da_gaveta" id="gavetaNao" value="0" required>
                            <label class="form-check-label" for="gavetaNao">
                                <strong>Não</strong> — a venda foi lançada errada (nenhum caixa de hoje é mexido)
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="dinheiro_da_gaveta" id="gavetaSim" value="1" required
                                   @disabled($cancelamento['caixas_abertos']->isEmpty())>
                            <label class="form-check-label" for="gavetaSim">
                                <strong>Sim</strong> — estou devolvendo o dinheiro ao cliente agora
                                @if($cancelamento['caixas_abertos']->isEmpty())
                                    <span class="text-muted">(não há caixa aberto nesta loja)</span>
                                @endif
                            </label>
                        </div>
                        @if($cancelamento['caixas_abertos']->isNotEmpty())
                            <div class="mt-2 ms-4 d-none" id="gavetaCaixaBloco">
                                <label for="caixa_gaveta_id" class="form-label small mb-1">Sai da gaveta de qual caixa aberto?</label>
                                <select name="caixa_gaveta_id" id="caixa_gaveta_id" class="form-select form-select-sm">
                                    @foreach($cancelamento['caixas_abertos'] as $cxAberto)
                                        <option value="{{ $cxAberto->id }}" @selected((int) $cxAberto->id === (int) ($cancelamento['meu_caixa_id'] ?? 0))>
                                            Caixa nº {{ $cxAberto->numero_caixa }} — {{ $cxAberto->operador->name ?? 'operador' }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        @endif
                    </fieldset>
                @endif

                @if($cancelamento['comissao_paga'] > 0)
                    <div class="alert alert-warning py-2 small">
                        A comissão desta venda ({{ $brlC($cancelamento['comissao_paga']) }}) <strong>já foi paga</strong> ao vendedor.
                        O cancelamento não desfaz esse pagamento — acerte com ele.
                    </div>
                @endif

                <label for="cancelarMotivo" class="form-label">Motivo do cancelamento</label>
                <textarea name="motivo" id="cancelarMotivo" class="form-control" rows="2" minlength="5" maxlength="500" required
                          placeholder="Ex.: venda lançada em dobro"></textarea>
                <small class="text-muted d-block mt-1">Fica gravado na venda, com o seu nome e a data.</small>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Voltar</button>
                <button type="submit" class="btn btn-danger" @disabled($cancelamento['parcela_recebida'])>Cancelar a venda</button>
            </div>
        </form>
    </div>
</div>
@endif

<!-- Iframe para impressão de recibo -->
<iframe id="reciboFrame" style="display:none"></iframe>


@if($vendedoresTroca->isNotEmpty() && !$comissaoPaga)
<div class="modal fade" id="modalTrocarVendedor" tabindex="-1" aria-labelledby="modalTrocarVendedorLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('app.vendas.trocar-vendedor', $venda) }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title" id="modalTrocarVendedorLabel"><i class="bi bi-person-gear me-1"></i>Trocar vendedor</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">Venda feita no nome de <strong>{{ $venda->vendedor->name ?? '—' }}</strong>.</p>
                <label for="vendedor_id" class="form-label">Vendedor correto</label>
                <select name="vendedor_id" id="vendedor_id" class="form-select" required>
                    <option value="">Escolha…</option>
                    @foreach($vendedoresTroca as $v)
                        @continue((int) $v->id === (int) $venda->vendedor_id)
                        <option value="{{ $v->id }}">{{ $v->name }} ({{ $v->perfil instanceof \App\Enums\Perfil ? $v->perfil->label() : $v->perfil }})</option>
                    @endforeach
                </select>
                <small class="text-muted d-block mt-2">
                    Muda só o vendedor e a comissão desta venda. Itens, valores, caixa e nota fiscal continuam iguais.
                    A troca fica registrada na auditoria.
                </small>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Salvar vendedor</button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
// Janela de cancelar: a lista de vendas chega aqui com ?cancelar=1; "Sim" mostra a escolha do caixa
document.addEventListener('DOMContentLoaded', () => {
    const janela = document.getElementById('modalCancelarVenda');
    if (!janela) return;
    const bloco = document.getElementById('gavetaCaixaBloco');
    janela.querySelectorAll('input[name="dinheiro_da_gaveta"]').forEach((r) => r.addEventListener('change', () => {
        if (bloco) bloco.classList.toggle('d-none', !(r.checked && r.value === '1'));
    }));
    janela.addEventListener('shown.bs.modal', () => document.getElementById('cancelarMotivo')?.focus());
    if (new URLSearchParams(location.search).get('cancelar') === '1' && window.bootstrap) {
        bootstrap.Modal.getOrCreateInstance(janela).show();
    }
});

function imprimirRecibo() {
    const frame = document.getElementById('reciboFrame');
    const venda = @json($venda->load(['itens.produto', 'cliente', 'unidade.empresa']));

    let itensHtml = '';
    (venda.itens || []).forEach((item, i) => {
        itensHtml += `<tr><td>${i+1}</td><td>${item.descricao}</td><td style="text-align:right">${parseFloat(item.quantidade).toFixed(2)}</td><td style="text-align:right">R$ ${parseFloat(item.preco_unitario).toFixed(2)}</td><td style="text-align:right">R$ ${parseFloat(item.total).toFixed(2)}</td></tr>`;
    });

    const empresa = venda.unidade?.empresa || {};
    const html = `<!DOCTYPE html><html><head><style>
        body{font-family:monospace;font-size:12px;width:80mm;margin:0 auto;padding:8px}
        h3{text-align:center;margin:4px 0}
        .center{text-align:center}
        .line{border-top:1px dashed #000;margin:6px 0}
        table{width:100%;border-collapse:collapse}
        td{padding:2px 0;font-size:11px}
        .total{font-size:16px;font-weight:bold;text-align:center;margin:8px 0}
        .footer{text-align:center;font-size:10px;margin-top:10px}
    </style></head><body>
        <h3>${empresa.nome_fantasia || empresa.razao_social || 'ERP Comercial'}</h3>
        <div class="center" style="font-size:10px">${empresa.logradouro || ''}, ${empresa.numero || ''} - ${empresa.cidade || ''}/${empresa.uf || ''}<br>CNPJ: ${empresa.cnpj || ''} | Tel: ${empresa.telefone || ''}</div>
        <div class="line"></div>
        <div class="center"><strong>COMPROVANTE DE VENDA</strong></div>
        <div style="font-size:10px">Venda: #${venda.numero} | Data: ${new Date(venda.created_at).toLocaleString('pt-BR')}<br>
        Cliente: ${venda.cliente?.nome_razao_social || 'Consumidor'}<br>
        Operador: ${venda.vendedor?.name || '-'}</div>
        <div class="line"></div>
        <div class="table-responsive">
        <table><tr><th>#</th><th>Descrição</th><th style="text-align:right">Qtd</th><th style="text-align:right">Unit</th><th style="text-align:right">Total</th></tr>${itensHtml}</table>
        </div>
        <div class="line"></div>
        <div>Subtotal: R$ ${parseFloat(venda.subtotal).toFixed(2)}</div>
        ${parseFloat(venda.desconto_valor) > 0 ? '<div>Desconto: -R$ ' + parseFloat(venda.desconto_valor).toFixed(2) + '</div>' : ''}
        <div class="total">TOTAL: R$ ${parseFloat(venda.total).toFixed(2)}</div>
        <div>Pagamento: ${venda.forma_pagamento || '-'}</div>
        ${parseFloat(venda.troco) > 0 ? '<div>Troco: R$ ' + parseFloat(venda.troco).toFixed(2) + '</div>' : ''}
        <div class="line"></div>
        <div class="footer">Este comprovante nao possui valor fiscal<br>${new Date().toLocaleString('pt-BR')}</div>
    </body></html>`;

    frame.srcdoc = html;
    frame.onload = () => frame.contentWindow.print();
}
</script>
@endpush
