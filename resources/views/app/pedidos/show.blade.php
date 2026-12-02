@extends('layouts.app')

@section('title', 'Pedido #' . $pedido->numero)

@section('content')
<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h4 class="mb-1">
            <i class="bi bi-cart-check me-2"></i>Pedido #{{ $pedido->numero }}
            <span class="badge rounded-pill bg-{{ $pedido->status->color() }} ms-2">
                {{ $pedido->status->label() }}
            </span>
        </h4>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb mb-0 small">
                <li class="breadcrumb-item"><a href="{{ route('app.dashboard') }}">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="{{ route('app.pedidos.index') }}">Pedidos</a></li>
                <li class="breadcrumb-item active">#{{ $pedido->numero }}</li>
            </ol>
        </nav>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        @if($pedido->status->value === 'rascunho')
            <a href="{{ route('app.pedidos.edit', $pedido) }}" class="btn btn-outline-warning">
                <i class="bi bi-pencil me-1"></i> Editar
            </a>
        @endif
        <a href="{{ route('app.pedidos.imprimir', $pedido) }}" target="_blank" rel="noopener" class="btn btn-outline-secondary">
            <i class="bi bi-printer me-1"></i> Imprimir pedido
        </a>
        @if($pedido->venda)
            {{-- Faturado: o recibo/cupom da venda (térmica) também sai daqui --}}
            <a href="{{ route('app.vendas.recibo', $pedido->venda) }}?print=1" target="_blank" rel="noopener" class="btn btn-outline-secondary">
                <i class="bi bi-receipt me-1"></i> Recibo da venda
            </a>
        @endif
        <a href="{{ route('app.pedidos.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> Voltar
        </a>
    </div>
</div>

{{-- Status Workflow Visual --}}
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body py-3">
        @php
            $steps = [
                'rascunho'   => ['icon' => 'bi-pencil', 'label' => 'Rascunho'],
                'confirmado' => ['icon' => 'bi-check-circle', 'label' => 'Confirmado'],
                'faturado'   => ['icon' => 'bi-receipt', 'label' => 'Faturado'],
                'entregue'   => ['icon' => 'bi-truck', 'label' => 'Entregue'],
            ];
            $statusOrder = ['rascunho', 'confirmado', 'faturado', 'entregue'];
            $currentIdx = array_search($pedido->status->value, $statusOrder);
            $isCancelled = $pedido->status->value === 'cancelado';
        @endphp

        @if($isCancelled)
            <div class="text-center">
                <span class="badge bg-danger fs-6 px-4 py-2">
                    <i class="bi bi-x-circle me-2"></i>Pedido Cancelado
                </span>
            </div>
        @else
            <div class="d-flex justify-content-between text-center">
                @foreach($steps as $key => $step)
                    @php
                        $stepIdx = array_search($key, $statusOrder);
                        $isActive = $stepIdx <= $currentIdx;
                        $isCurrent = $stepIdx === $currentIdx;
                    @endphp
                    <div class="flex-fill">
                        <div class="{{ $isActive ? 'bg-' . $pedido->status->color() . ' text-white' : 'bg-light text-muted' }} rounded-circle d-inline-flex align-items-center justify-content-center {{ $isCurrent ? 'shadow' : '' }}"
                             style="width:44px;height:44px;{{ $isCurrent ? 'outline: 3px solid rgba(var(--bs-' . $pedido->status->color() . '-rgb), 0.3); outline-offset: 3px;' : '' }}">
                            <i class="bi {{ $step['icon'] }} fs-5"></i>
                        </div>
                        <div class="small mt-1 {{ $isActive ? 'fw-semibold' : 'text-muted' }}">{{ $step['label'] }}</div>
                    </div>
                    @if(!$loop->last)
                        <div class="flex-fill d-flex align-items-center px-1">
                            <div class="border-top flex-fill {{ $stepIdx < $currentIdx ? 'border-2 border-' . $pedido->status->color() : '' }}"></div>
                        </div>
                    @endif
                @endforeach
            </div>
        @endif
    </div>
</div>

{{-- Pedido cancelado antes de 02/12/2026 com a venda ainda concluída: falta cancelar a venda --}}
@if($pedido->status->value === 'cancelado' && $vendaViva)
    <div class="alert alert-warning d-flex align-items-center gap-3 flex-wrap mb-4" role="alert">
        <i class="bi bi-exclamation-triangle fs-4"></i>
        <div class="flex-fill">
            <strong>A Venda #{{ $vendaViva->numero }} deste pedido continua concluída.</strong>
            O estoque e o valor no caixa ainda contam. Cancele a venda para desfazer.
        </div>
        @if($podeCancelarVenda)
            <a href="{{ route('app.vendas.show', ['venda' => $vendaViva, 'cancelar' => 1]) }}" class="btn btn-danger">Cancelar a Venda #{{ $vendaViva->numero }}</a>
        @else
            <span class="small">Peça ao gerente ou ao dono.</span>
        @endif
    </div>
@endif

{{-- Status Action Buttons --}}
@if(!in_array($pedido->status->value, ['cancelado', 'entregue']))
    <div class="card border-0 shadow-sm mb-4 border-start border-4 border-primary">
        <div class="card-body py-3">
            <div class="d-flex align-items-center gap-3 flex-wrap">
                <span class="text-muted fw-semibold"><i class="bi bi-signpost-split me-1"></i> Ações:</span>

                @if($pedido->status->value === 'rascunho')
                    <form method="POST" action="{{ route('app.pedidos.update-status', $pedido) }}" class="d-inline">
                        @csrf
                        <input type="hidden" name="status" value="confirmado">
                        <button type="submit" class="btn btn-primary" data-confirm="Confirmar este pedido? Uma conta a receber sera criada.">
                            <i class="bi bi-check-circle me-1"></i> Confirmar Pedido
                        </button>
                    </form>
                @endif

                @if($pedido->status->value === 'confirmado')
                    <button type="button" class="btn btn-info text-white" data-bs-toggle="modal" data-bs-target="#modalFaturar">
                        <i class="bi bi-receipt me-1"></i> Faturar Pedido
                    </button>
                @endif

                @if($pedido->status->value === 'faturado')
                    <form method="POST" action="{{ route('app.pedidos.update-status', $pedido) }}" class="d-inline">
                        @csrf
                        <input type="hidden" name="status" value="entregue">
                        <button type="submit" class="btn btn-success" data-confirm="Marcar pedido como entregue?">
                            <i class="bi bi-truck me-1"></i> Marcar Entregue
                        </button>
                    </form>
                @endif

                <div class="vr d-none d-md-block"></div>

                @if($vendaViva)
                    {{-- Faturado (02/12/2026): cancela pela venda — estoque e caixa voltam e o pedido cai junto --}}
                    @if($podeCancelarVenda)
                        <a href="{{ route('app.vendas.show', ['venda' => $vendaViva, 'cancelar' => 1]) }}" class="btn btn-outline-danger">
                            <i class="bi bi-x-circle me-1"></i> Cancelar Pedido e Venda #{{ $vendaViva->numero }}
                        </a>
                        <span class="small text-muted">O estoque e o caixa voltam e o pedido é cancelado junto.</span>
                    @else
                        <span class="small text-muted"><i class="bi bi-lock me-1"></i>Pedido faturado na Venda #{{ $vendaViva->numero }}: para cancelar, peça ao gerente ou ao dono.</span>
                    @endif
                @else
                <form method="POST" action="{{ route('app.pedidos.update-status', $pedido) }}" class="d-inline">
                    @csrf
                    <input type="hidden" name="status" value="cancelado">
                    <button type="submit" class="btn btn-outline-danger" data-confirm="Cancelar este pedido? Esta ação não pode ser desfeita.">
                        <i class="bi bi-x-circle me-1"></i> Cancelar Pedido
                    </button>
                </form>
                @endif
            </div>
        </div>
    </div>

    {{-- Modal Faturar: escolha do documento --}}
    @if($pedido->status->value === 'confirmado')
    <div class="modal fade" id="modalFaturar" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('app.pedidos.faturar', $pedido) }}" class="modal-content">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title"><i class="bi bi-receipt me-1"></i> Faturar Pedido #{{ $pedido->numero }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    {{-- Forma de pagamento (27/10/2026): a venda e a NFC-e saíam "a definir". --}}
                    <label class="form-label fw-semibold mb-1" for="faturarForma">Forma de pagamento <span class="text-danger">*</span></label>
                    @php($dividirOld = (bool) old('dividir'))
                    <input type="hidden" name="dividir" id="faturarDividir" value="{{ $dividirOld ? 1 : 0 }}">
                    <div id="faturarUnicaBox">
                    <div class="row g-2 mb-2">
                        <div class="col">
                            <select name="forma_pagamento" id="faturarForma" class="form-select" required>
                                <option value="" @selected(! old('forma_pagamento', $formaSugerida))>Selecione...</option>
                                @foreach($formasFaturar as $fp)
                                    <option value="{{ $fp->chave }}" data-forma="{{ $fp->codigoGravado() }}" data-tipo="{{ $fp->tipo }}" @selected(old('forma_pagamento', $formaSugerida) === $fp->chave)>{{ $fp->nome }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-4" id="faturarParcelasBox" style="display:none">
                            <select name="parcelas" id="faturarParcelas" class="form-select" aria-label="Parcelas">
                                @for($p = 1; $p <= 12; $p++)
                                    <option value="{{ $p }}" @selected((int) old('parcelas', $pedido->orcamento?->parcelas ?? 1) === $p)>{{ $p }}x</option>
                                @endfor
                            </select>
                        </div>
                    </div>
                    {{-- Vale (03/11/2026): código + complemento se o saldo não cobrir o total --}}
                    <div id="faturarValeBox" class="border rounded p-2 mb-2" style="display:none">
                        <label class="form-label small fw-semibold mb-1" for="faturarValeCodigo">Código do vale</label>
                        <div class="input-group input-group-sm mb-1">
                            <input type="text" name="vale_codigo" id="faturarValeCodigo" class="form-control text-uppercase" maxlength="20"
                                   placeholder="VT-XXXX-XXXX" value="{{ old('vale_codigo') }}" autocomplete="off">
                            <button type="button" class="btn btn-outline-secondary" id="faturarValeConsultar">Consultar</button>
                        </div>
                        <div id="faturarValeInfo" class="small mb-2"></div>
                        <label class="form-label small fw-semibold mb-1" for="faturarComplemento">Se o saldo não cobrir, pagar o restante com</label>
                        <select name="forma_complemento" id="faturarComplemento" class="form-select form-select-sm">
                            <option value="">— nenhum (o vale cobre tudo) —</option>
                            @foreach($formasFaturar as $fp)
                                @if($fp->codigoGravado() !== 'vale')
                                    <option value="{{ $fp->chave }}" data-forma="{{ $fp->codigoGravado() }}" data-tipo="{{ $fp->tipo }}" @selected(old('forma_complemento') === $fp->chave)>{{ $fp->nome }}</option>
                                @endif
                            @endforeach
                        </select>
                    </div>
                    <button type="button" class="btn btn-link btn-sm px-0 mb-2" id="faturarDividirAbrir">
                        <i class="bi bi-plus-circle me-1"></i>Pagou em mais de uma forma? Dividir o pagamento
                    </button>
                    </div>{{-- /faturarUnicaBox --}}

                    {{-- Pagamento em mais de uma forma (24/11/2026, DK): ex. R$ 500 em dinheiro + R$ 77,60 no PIX --}}
                    @php($formasDividir = $formasFaturar->filter(fn ($fp) => $fp->codigoGravado() !== 'vale'))
                    @php($linhasOld = array_values((array) old('pagamentos', [])))
                    <div id="faturarDivididoBox" class="border rounded p-2 mb-2" style="{{ $dividirOld ? '' : 'display:none' }}">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span class="small fw-semibold">Pagamento dividido</span>
                            <button type="button" class="btn btn-link btn-sm p-0" id="faturarDividirFechar">Voltar para uma forma só</button>
                        </div>
                        <div id="faturarLinhas"></div>
                        <template id="faturarLinhaModelo">
                            <div class="row g-2 mb-2 align-items-center" data-linha>
                                <div class="col">
                                    <select class="form-select form-select-sm" data-campo="forma" aria-label="Forma">
                                        <option value="">Forma...</option>
                                        @foreach($formasDividir as $fp)
                                            <option value="{{ $fp->chave }}" data-forma="{{ $fp->codigoGravado() }}">{{ $fp->nome }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-3" data-parcelas-box style="display:none">
                                    <select class="form-select form-select-sm" data-campo="parcelas" aria-label="Parcelas">
                                        @for($p = 1; $p <= 12; $p++)<option value="{{ $p }}">{{ $p }}x</option>@endfor
                                    </select>
                                </div>
                                <div class="col-4">
                                    <div class="input-group input-group-sm">
                                        <span class="input-group-text">R$</span>
                                        <input type="text" class="form-control text-end" data-campo="valor" inputmode="decimal" placeholder="0,00" autocomplete="off" aria-label="Valor">
                                    </div>
                                </div>
                                <div class="col-auto">
                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-remover title="Tirar esta forma" aria-label="Tirar esta forma"><i class="bi bi-x-lg"></i></button>
                                </div>
                            </div>
                        </template>
                        <div class="d-flex justify-content-between align-items-center">
                            <button type="button" class="btn btn-outline-primary btn-sm" id="faturarLinhaAdd"><i class="bi bi-plus-lg me-1"></i>Adicionar outra forma</button>
                            <span class="small" id="faturarFalta" aria-live="polite"></span>
                        </div>
                    </div>
                    <div class="small text-muted mb-3">
                        Valor da venda: <strong>R$ {{ number_format($pedido->total, 2, ',', '.') }}</strong> (total do pedido).
                        @if($quadroOrcamento)
                            <br>O orçamento previa: Dinheiro/PIX <strong>R$ {{ number_format($quadroOrcamento['avista'], 2, ',', '.') }}</strong>
                            · Cartão <strong>{{ $quadroOrcamento['parcelas'] }}x de R$ {{ number_format($quadroOrcamento['valor_parcela'], 2, ',', '.') }}</strong>
                            (total R$ {{ number_format($quadroOrcamento['cartao_total'], 2, ',', '.') }}).
                        @endif
                    </div>

                    <p class="text-muted mb-3">O estoque será baixado e a venda entra no seu caixa aberto desta loja. Qual documento deseja emitir?</p>

                    <div class="list-group">
                        <label class="list-group-item d-flex gap-2 align-items-start">
                            <input class="form-check-input mt-1" type="radio" name="documento" value="recibo" checked>
                            <span>
                                <strong>Pedido impresso (folha A4)</strong>
                                <div class="text-muted small">Sem valor fiscal. Abre a folha do pedido pronta para imprimir; o cupom térmico fica disponível na venda gerada.</div>
                            </span>
                        </label>
                        <label class="list-group-item d-flex gap-2 align-items-start {{ $fiscalPedido['nfce_ok'] ? '' : 'bg-light' }}">
                            <input class="form-check-input mt-1" type="radio" name="documento" value="cupom_fiscal"
                                   @disabled(! $fiscalPedido['nfce_ok'])>
                            <span>
                                <strong>Cupom Fiscal (NFC-e)</strong>
                                @if($fiscalPedido['nfce_ok'])
                                    <div class="text-muted small">Emitido na hora via SEFAZ.</div>
                                @else
                                    <span class="badge bg-warning text-dark ms-1">indisponível</span>
                                    <div class="text-danger small">Falta: {{ implode(' · ', $fiscalPedido['faltas_nfce']) }} —
                                        <a href="{{ route('app.configuracao-fiscal.edit') }}">resolver na Configuração Fiscal</a></div>
                                @endif
                            </span>
                        </label>
                        <label class="list-group-item d-flex gap-2 align-items-start {{ $fiscalPedido['nfe_ok'] ? '' : 'bg-light' }}">
                            <input class="form-check-input mt-1" type="radio" name="documento" value="nota_fiscal"
                                   @disabled(! $fiscalPedido['nfe_ok'])>
                            <span>
                                <strong>Nota Fiscal (NF-e — "nota grande")</strong>
                                @if($fiscalPedido['nfe_ok'])
                                    <div class="text-muted small">DANFE mod. 55, enviada para autorização. XML + DANFE vão por e-mail ao cliente após autorizar. Exige cliente com endereço completo.</div>
                                @else
                                    <span class="badge bg-warning text-dark ms-1">indisponível</span>
                                    <div class="text-danger small">Falta: {{ implode(' · ', $fiscalPedido['faltas_nfe']) }} —
                                        <a href="{{ route('app.configuracao-fiscal.edit') }}">resolver na Configuração Fiscal</a></div>
                                @endif
                            </span>
                        </label>
                        <label class="list-group-item d-flex gap-2 align-items-start">
                            <input class="form-check-input mt-1" type="radio" name="documento" value="nenhum">
                            <span>
                                <strong>Nenhum documento agora</strong>
                                <div class="text-muted small">Só fatura (baixa estoque). Documentos podem ser emitidos depois pela venda gerada.</div>
                            </span>
                        </label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                    <button type="submit" class="btn btn-info text-white" id="faturarEnviar"><i class="bi bi-check-lg me-1"></i> Faturar</button>
                </div>
            </form>
        </div>
    </div>
    <script>
    (function () {
        var forma = document.getElementById('faturarForma');
        var box = document.getElementById('faturarParcelasBox');
        if (!forma || !box) return;
        var valeBox = document.getElementById('faturarValeBox');
        var comp = document.getElementById('faturarComplemento');
        // O select manda a chave do botão; o comportamento vem de data-forma/data-tipo (14/11/2026)
        function codigo(sel) { var o = sel.options[sel.selectedIndex]; return o ? (o.dataset.forma || o.value) : ''; }
        function mostrar() {
            var ehVale = codigo(forma) === 'vale';
            valeBox.style.display = ehVale ? '' : 'none';
            var credito = ehVale ? codigo(comp) === 'cartao_credito' : codigo(forma) === 'cartao_credito';
            box.style.display = credito ? '' : 'none';
        }
        forma.addEventListener('change', mostrar);
        comp.addEventListener('change', mostrar);
        var info = document.getElementById('faturarValeInfo');
        var total = {{ (float) $pedido->total }};
        document.getElementById('faturarValeConsultar').addEventListener('click', function () {
            var cod = document.getElementById('faturarValeCodigo').value.trim();
            if (!cod) { info.textContent = 'Digite o código.'; return; }
            info.textContent = 'Consultando...';
            fetch('{{ url('/app/pdv/vale') }}/' + encodeURIComponent(cod), {headers: {'Accept': 'application/json'}})
                .then(function (r) { return r.json().then(function (j) { return {ok: r.ok, j: j}; }); })
                .then(function (x) {
                    if (!x.ok) { info.innerHTML = '<span class="text-danger"></span>'; info.firstChild.textContent = x.j.error || 'Vale indisponível.'; return; }
                    var saldo = Number(x.j.saldo), f = function (v) { return v.toLocaleString('pt-BR', {style: 'currency', currency: 'BRL'}); };
                    info.textContent = 'Saldo ' + f(saldo) + (x.j.validade ? ' · válido até ' + x.j.validade : '') +
                        (saldo + 0.005 < total ? ' — falta ' + f(total - saldo) + ': escolha a forma do restante.' : ' — cobre o pedido.');
                })
                .catch(function () { info.textContent = 'Não consegui consultar agora.'; });
        });
        mostrar();

        // Pagamento dividido (24/11/2026): as linhas viram pagamentos[i][forma|valor|parcelas]
        var dividir = document.getElementById('faturarDividir');
        var unicaBox = document.getElementById('faturarUnicaBox');
        var divBox = document.getElementById('faturarDivididoBox');
        var linhas = document.getElementById('faturarLinhas');
        var modelo = document.getElementById('faturarLinhaModelo');
        var faltaEl = document.getElementById('faturarFalta');
        var enviar = document.getElementById('faturarEnviar');
        var brl = function (v) { return v.toLocaleString('pt-BR', {style: 'currency', currency: 'BRL'}); };
        function num(txt) {
            var s = String(txt || '').replace(/[^\d,.-]/g, '');
            if (s.indexOf(',') >= 0) s = s.replace(/\./g, '').replace(',', '.');
            var n = parseFloat(s); return isNaN(n) ? 0 : n;
        }
        function renomear() {
            linhas.querySelectorAll('[data-linha]').forEach(function (l, i) {
                l.querySelectorAll('[data-campo]').forEach(function (c) { c.name = 'pagamentos[' + i + '][' + c.dataset.campo + ']'; });
            });
        }
        function soma() {
            var s = 0;
            linhas.querySelectorAll('[data-campo="valor"]').forEach(function (c) { s += num(c.value); });
            return Math.round(s * 100) / 100;
        }
        function conferir() {
            if (dividir.value !== '1') { faltaEl.textContent = ''; enviar.disabled = false; return; }
            linhas.querySelectorAll('[data-linha]').forEach(function (l) {
                var sel = l.querySelector('[data-campo="forma"]'), o = sel.options[sel.selectedIndex];
                l.querySelector('[data-parcelas-box]').style.display = (o && o.dataset.forma === 'cartao_credito') ? '' : 'none';
            });
            var dif = Math.round((total - soma()) * 100) / 100;
            if (Math.abs(dif) < 0.01) {
                faltaEl.className = 'small text-success fw-semibold';
                faltaEl.textContent = 'Fechou ' + brl(total);
            } else {
                faltaEl.className = 'small text-danger fw-semibold';
                faltaEl.textContent = dif > 0 ? 'Falta ' + brl(dif) : 'Passou ' + brl(-dif);
            }
            enviar.disabled = Math.abs(dif) >= 0.01;
        }
        function addLinha(dados) {
            var l = modelo.content.firstElementChild.cloneNode(true);
            if (dados) {
                l.querySelector('[data-campo="forma"]').value = dados.forma || '';
                l.querySelector('[data-campo="valor"]').value = dados.valor || '';
                if (dados.parcelas) l.querySelector('[data-campo="parcelas"]').value = dados.parcelas;
            }
            linhas.appendChild(l);
            renomear(); conferir();
            return l;
        }
        linhas.addEventListener('input', conferir);
        linhas.addEventListener('change', conferir);
        linhas.addEventListener('click', function (e) {
            var b = e.target.closest('[data-remover]');
            if (!b) return;
            if (linhas.querySelectorAll('[data-linha]').length <= 2) { b.closest('[data-linha]').querySelectorAll('input,select').forEach(function (c) { c.value = c.tagName === 'SELECT' && c.dataset.campo === 'parcelas' ? '1' : ''; }); }
            else { b.closest('[data-linha]').remove(); }
            renomear(); conferir();
        });
        document.getElementById('faturarLinhaAdd').addEventListener('click', function () {
            if (linhas.querySelectorAll('[data-linha]').length >= 6) return;
            var l = addLinha(), dif = Math.round((total - soma()) * 100) / 100;
            if (dif > 0) l.querySelector('[data-campo="valor"]').value = dif.toFixed(2).replace('.', ',');
            conferir();
            l.querySelector('[data-campo="forma"]').focus();
        });
        function abrir(on) {
            dividir.value = on ? '1' : '0';
            unicaBox.style.display = on ? 'none' : '';
            divBox.style.display = on ? '' : 'none';
            forma.required = !on;
            if (on && !linhas.children.length) {
                var atual = codigo(forma) !== 'vale' ? forma.value : '';
                addLinha({forma: atual}); addLinha();
                linhas.querySelector('[data-campo="valor"]').focus();
            }
            if (!on) mostrar();
            conferir();
        }
        document.getElementById('faturarDividirAbrir').addEventListener('click', function () { abrir(true); });
        document.getElementById('faturarDividirFechar').addEventListener('click', function () { abrir(false); });
        @if($dividirOld)
            @foreach($linhasOld as $l)
                addLinha(@json(['forma' => (string) ($l['forma'] ?? ''), 'valor' => (string) ($l['valor'] ?? ''), 'parcelas' => $l['parcelas'] ?? null]));
            @endforeach
            abrir(true);
        @endif
    })();
    </script>
    @endif
@endif

<div class="row g-4">
    {{-- Informacoes --}}
    <div class="col-lg-6">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-transparent fw-semibold">
                <i class="bi bi-info-circle me-1"></i> Informações do Pedido
            </div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-6">
                        <small class="text-muted d-block">Número</small>
                        <span class="fw-bold">#{{ $pedido->numero }}</span>
                    </div>
                    <div class="col-6">
                        <small class="text-muted d-block">Data de Criacao</small>
                        <span>{{ $pedido->created_at->format('d/m/Y H:i') }}</span>
                    </div>
                    <div class="col-6">
                        <small class="text-muted d-block">Cond. Pagamento</small>
                        <span>{{ app(\App\Services\FormaPagamentoService::class)->rotuloCondicao((int) $pedido->empresa_id, $pedido->condicao_pagamento) }}</span>
                    </div>
                    <div class="col-6">
                        <small class="text-muted d-block">Loja de saída</small>
                        <span><i class="bi bi-shop me-1"></i>{{ $pedido->unidade->nome ?? '-' }}</span>
                        @if($pedido->estoque)
                            <small class="d-block text-muted"><i class="bi bi-box-seam me-1"></i>Sai de: <strong>{{ $pedido->estoque->nome }}</strong></small>
                        @endif
                    </div>
                    <div class="col-6">
                        <small class="text-muted d-block">Canal da venda</small>
                        @if($pedido->canal)
                            <span class="badge bg-{{ $pedido->canal->color() }}"><i class="bi {{ $pedido->canal->icone() }} me-1"></i>{{ $pedido->canal->label() }}</span>
                        @else
                            <span class="text-muted">-</span>
                        @endif
                    </div>
                    <div class="col-6">
                        <small class="text-muted d-block">Status</small>
                        <span class="badge rounded-pill bg-{{ $pedido->status->color() }}">{{ $pedido->status->label() }}</span>
                    </div>
                    @if($pedido->orcamento)
                        <div class="col-12">
                            <small class="text-muted d-block">Origem</small>
                            <a href="{{ route('app.orcamentos.show', $pedido->orcamento) }}" class="fw-semibold text-decoration-none">
                                <i class="bi bi-link-45deg me-1"></i>Orçamento #{{ $pedido->orcamento->numero }}
                            </a>
                        </div>
                    @endif
                    @if($pedido->venda)
                        <div class="col-12">
                            <small class="text-muted d-block">Venda Gerada</small>
                            <a href="{{ route('app.vendas.show', $pedido->venda) }}" class="fw-semibold text-decoration-none">
                                <i class="bi bi-link-45deg me-1"></i>Venda #{{ $pedido->venda->numero }}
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
                        <span class="fw-bold">{{ $pedido->cliente->nome_razao_social ?? '-' }}</span>
                    </div>
                    <div class="col-6">
                        <small class="text-muted d-block">CPF/CNPJ</small>
                        <span>{{ $pedido->cliente->cpf_cnpj ?? '-' }}</span>
                    </div>
                    <div class="col-6">
                        <small class="text-muted d-block">Telefone</small>
                        <span>{{ $pedido->cliente->telefone ?? '-' }}</span>
                    </div>
                    <div class="col-6">
                        <small class="text-muted d-block">E-mail</small>
                        <span>{{ $pedido->cliente->email ?? '-' }}</span>
                    </div>
                    <div class="col-6">
                        <small class="text-muted d-block">Vendedor</small>
                        <span>{{ $pedido->vendedor->name ?? '-' }}</span>
                        {{-- Trocar vendedor (03/11/2026): só dono/gerente, pedido ainda não faturado --}}
                        @if($vendedoresTroca->isNotEmpty())
                            <button type="button" class="btn btn-sm btn-outline-primary mt-1 d-block" data-bs-toggle="modal" data-bs-target="#modalTrocarVendedor">
                                <i class="bi bi-person-gear me-1"></i>Trocar vendedor
                            </button>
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
                <i class="bi bi-list-ul me-1"></i> Itens do Pedido
                <span class="badge bg-secondary ms-1">{{ $pedido->itens->count() }}</span>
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
                        @foreach($pedido->itens as $i => $item)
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
                            <strong>R$ {{ number_format($pedido->subtotal, 2, ',', '.') }}</strong>
                        </div>
                        @if($pedido->desconto_valor > 0)
                            <div class="d-flex justify-content-between py-1 text-danger">
                                <span>
                                    Desconto
                                    @if($pedido->desconto_percentual > 0)
                                        ({{ number_format($pedido->desconto_percentual, 1, ',', '.') }}%)
                                    @endif
                                    :
                                </span>
                                <strong>- R$ {{ number_format($pedido->desconto_valor, 2, ',', '.') }}</strong>
                            </div>
                        @endif
                        @if(($pedido->frete_valor ?? 0) > 0)
                            <div class="d-flex justify-content-between py-1">
                                <span class="text-muted">Entrega ({{ $pedido->frete_provedor === 'melhor_envio' ? (($pedido->frete_servico_nome ?: 'Melhor Envio') . ($pedido->frete_prazo_dias ? ', até ' . $pedido->frete_prazo_dias . ' dias úteis' : '')) : 'Uber' }}):</span>
                                <strong>+ R$ {{ number_format($pedido->frete_valor, 2, ',', '.') }}</strong>
                            </div>
                        @endif
                        <hr class="my-2">
                        <div class="d-flex justify-content-between py-1">
                            <span class="fs-5 fw-bold">TOTAL:</span>
                            <span class="fs-5 fw-bold text-success">R$ {{ number_format($pedido->total, 2, ',', '.') }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Observacoes --}}
    @if($pedido->observacoes_internas || $pedido->observacoes_externas)
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-transparent fw-semibold">
                    <i class="bi bi-chat-text me-1"></i> Observações
                </div>
                <div class="card-body">
                    <div class="row g-4">
                        @if($pedido->observacoes_internas)
                            <div class="col-md-6">
                                <div class="bg-light rounded-3 p-3">
                                    <h6 class="text-muted mb-2"><i class="bi bi-lock me-1"></i> Internas</h6>
                                    <p class="mb-0">{{ $pedido->observacoes_internas }}</p>
                                </div>
                            </div>
                        @endif
                        @if($pedido->observacoes_externas)
                            <div class="col-md-6">
                                <div class="bg-info bg-opacity-10 rounded-3 p-3">
                                    <h6 class="text-muted mb-2"><i class="bi bi-envelope me-1"></i> Para o Cliente</h6>
                                    <p class="mb-0">{{ $pedido->observacoes_externas }}</p>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

@if($vendedoresTroca->isNotEmpty())
<div class="modal fade" id="modalTrocarVendedor" tabindex="-1" aria-labelledby="modalTrocarVendedorLabel" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('app.pedidos.trocar-vendedor', $pedido) }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title" id="modalTrocarVendedorLabel"><i class="bi bi-person-gear me-1"></i>Trocar vendedor</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fechar"></button>
            </div>
            <div class="modal-body">
                <p class="mb-2">Pedido no nome de <strong>{{ $pedido->vendedor->name ?? '—' }}</strong>.</p>
                <label for="vendedor_id" class="form-label">Vendedor correto</label>
                <select name="vendedor_id" id="vendedor_id" class="form-select" required>
                    <option value="">Escolha…</option>
                    @foreach($vendedoresTroca as $v)
                        @continue((int) $v->id === (int) $pedido->vendedor_id)
                        <option value="{{ $v->id }}">{{ $v->name }} ({{ $v->perfil instanceof \App\Enums\Perfil ? $v->perfil->label() : $v->perfil }})</option>
                    @endforeach
                </select>
                <small class="text-muted d-block mt-2">
                    Muda só o vendedor. Itens e valores continuam iguais; ao faturar, a venda sai com este vendedor.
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
