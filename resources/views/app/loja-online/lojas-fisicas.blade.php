@extends('layouts.app')

@section('title', 'Loja online — Lojas físicas')

@section('content')
<x-erp.page-header title="Loja online" icon="geo-alt" subtitle="Lojas físicas: quais aparecem no site, o mapa e onde a cliente pode retirar">
    <a href="{{ $loja->enderecoInterno() }}" target="_blank" rel="noopener" class="btn btn-outline-secondary"><i class="bi bi-box-arrow-up-right me-1"></i> {{ $loja->noAr() ? 'Abrir a loja' : 'Ver prévia' }}</a>
</x-erp.page-header>

@include('app.loja-online._abas')

@php
    $pode = auth()->user()->hasPermission('loja_online', 'editar');
    $comPonto = $lojas->filter(fn ($l) => $l['lat'] !== null)->count();
    $comRetirada = $lojas->where('retirada', true)->count();
@endphp

@if(! $loja->opcao('retirada'))
    <div class="alert alert-warning d-flex gap-2 align-items-start"><i class="bi bi-exclamation-triangle mt-1"></i>
        <div>A <strong>retirada na loja está desligada</strong> em <a href="{{ route('app.loja-online.configuracoes') }}">Configurações</a>. As lojas marcadas aqui só passam a aceitar retirada depois que você ligar lá.</div></div>
@endif

<form method="POST" action="{{ route('app.loja-online.lojas-fisicas.salvar') }}" id="formLojas" enctype="multipart/form-data">
    @csrf @method('PUT')
    <div class="row g-3">
        <div class="col-lg-6 order-lg-2">
            <div class="lf-mapa-caixa">
                <x-erp.card title="Mapa das lojas" icon="map" class="mb-0">
                    <p class="small text-muted mb-2" id="lfDica">Escolha uma loja na lista e <strong>clique no mapa</strong> para marcar onde ela fica. Depois dá para arrastar o pino.</p>
                    <div id="lfMapa" class="lf-mapa" role="application" aria-label="Mapa para marcar o ponto de cada loja">Carregando o mapa…</div>
                    <div class="form-text">Mapa: © OpenStreetMap. O endereço e o telefone vêm do cadastro de cada loja no ERP.</div>
                </x-erp.card>
            </div>
        </div>

        <div class="col-lg-6 order-lg-1">
            <x-erp.card class="mb-3">
                <div class="d-flex flex-wrap gap-3 small">
                    <span><strong>{{ $lojas->where('mostrar', true)->count() }}</strong> de {{ $lojas->count() }} aparecem no site</span>
                    <span><strong>{{ $comRetirada }}</strong> com retirada</span>
                    <span><strong>{{ $comPonto }}</strong> com ponto no mapa</span>
                </div>
                <div class="form-text mb-0">Com retirada em mais de uma loja, a cliente escolhe a unidade ao fechar o pedido. O pedido nasce nessa unidade e é o estoque dela que baixa no faturamento, por isso só aparecem as lojas que têm todas as peças.</div>
            </x-erp.card>

            @foreach($lojas as $l)
                @php $semEst = in_array($l['id'], $semEstoque, true); @endphp
                <div class="card mb-3 lf-loja" data-loja="{{ $l['id'] }}" data-nome="{{ $l['nome'] }}">
                    <div class="card-body">
                        <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                            <div>
                                <h6 class="mb-0">{{ $l['nome_erp'] }} @if($l['origem'])<span class="badge text-bg-primary fw-normal ms-1">loja de origem do site</span>@endif</h6>
                                <div class="small text-muted">{{ $l['endereco'] ?: 'Sem endereço no cadastro' }}@if($l['fone_tela']) · {{ $l['fone_tela'] }}@endif</div>
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-secondary flex-shrink-0 btn-toque" data-lf-escolher="{{ $l['id'] }}" aria-pressed="false"><i class="bi bi-cursor me-1"></i>Marcar no mapa</button>
                        </div>

                        <div class="row g-2">
                            <div class="col-sm-6">
                                <label class="form-label small mb-1" for="lf-nome-{{ $l['id'] }}">Nome no site</label>
                                <input type="text" class="form-control @error('lojas.' . $l['id'] . '.nome') is-invalid @enderror" id="lf-nome-{{ $l['id'] }}" name="lojas[{{ $l['id'] }}][nome]" maxlength="60"
                                       value="{{ old('lojas.' . $l['id'] . '.nome', (($loja->config ?? [])['lojas_fisicas'][$l['id']]['nome'] ?? '')) }}" placeholder="{{ $l['nome'] }}" @disabled(! $pode)>
                                @error('lojas.' . $l['id'] . '.nome')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label small mb-1" for="lf-hor-{{ $l['id'] }}">Horário</label>
                                <input type="text" class="form-control @error('lojas.' . $l['id'] . '.horario') is-invalid @enderror" id="lf-hor-{{ $l['id'] }}" name="lojas[{{ $l['id'] }}][horario]" maxlength="120"
                                       value="{{ old('lojas.' . $l['id'] . '.horario', $l['horario']) }}" placeholder="Seg a sáb, 8h às 18h" @disabled(! $pode)>
                                @error('lojas.' . $l['id'] . '.horario')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-3 mt-3">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" id="lf-m-{{ $l['id'] }}" name="lojas[{{ $l['id'] }}][mostrar]" value="1" @checked(old('lojas.' . $l['id'] . '.mostrar', $l['mostrar'])) @disabled(! $pode)>
                                <label class="form-check-label" for="lf-m-{{ $l['id'] }}">Aparece no site</label>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" id="lf-r-{{ $l['id'] }}" name="lojas[{{ $l['id'] }}][retirada]" value="1" @checked(old('lojas.' . $l['id'] . '.retirada', $l['retirada']) && ! $semEst) @disabled(! $pode || $semEst)>
                                <label class="form-check-label" for="lf-r-{{ $l['id'] }}">Aceita retirada</label>
                            </div>
                        </div>
                        @if($semEst)<div class="form-text">Esta loja não tem estoque de venda, então não dá para retirar nela.</div>@endif

                        {{-- 05/12/2026: foto da fachada, mostrada no bloco "Nossas lojas" do site --}}
                        <div class="d-flex align-items-center gap-3 mt-3">
                            @if($l['foto_url'] !== '')
                                <img src="{{ $l['foto_url'] }}" alt="Foto atual da loja {{ $l['nome'] }}" width="96" height="64" style="object-fit:cover;border-radius:6px" loading="lazy">
                            @endif
                            <div class="flex-grow-1">
                                <label class="form-label small mb-1" for="lf-foto-{{ $l['id'] }}">{{ $l['foto_url'] !== '' ? 'Trocar a foto da loja' : 'Foto da loja (fachada)' }}</label>
                                <input type="file" class="form-control form-control-sm @error('fotos.' . $l['id']) is-invalid @enderror" id="lf-foto-{{ $l['id'] }}" name="fotos[{{ $l['id'] }}]" accept="image/jpeg,image/png,image/webp" @disabled(! $pode)>
                                @error('fotos.' . $l['id'])<div class="invalid-feedback">{{ $message }}</div>@enderror
                                @if($l['foto_url'] !== '')
                                    <div class="form-check mt-1">
                                        <input class="form-check-input" type="checkbox" id="lf-tf-{{ $l['id'] }}" name="lojas[{{ $l['id'] }}][tirar_foto]" value="1" @disabled(! $pode)>
                                        <label class="form-check-label small" for="lf-tf-{{ $l['id'] }}">Tirar a foto</label>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <input type="hidden" name="lojas[{{ $l['id'] }}][lat]" value="{{ old('lojas.' . $l['id'] . '.lat', $l['lat']) }}" data-lf-lat>
                        <input type="hidden" name="lojas[{{ $l['id'] }}][lng]" value="{{ old('lojas.' . $l['id'] . '.lng', $l['lng']) }}" data-lf-lng>
                        <div class="d-flex flex-wrap align-items-center gap-2 mt-2 small">
                            <span data-lf-situacao class="{{ $l['lat'] !== null ? 'text-success' : 'text-muted' }}"><i class="bi bi-{{ $l['lat'] !== null ? 'geo-alt-fill' : 'geo-alt' }}"></i> {{ $l['lat'] !== null ? 'Ponto marcado no mapa' : 'Sem ponto no mapa' }}</span>
                            @if($pode && $l['busca'] !== '')<button type="button" class="btn btn-link btn-sm p-0" data-lf-achar="{{ route('app.loja-online.lojas-fisicas.localizar', $l['id']) }}">Achar pelo endereço</button>@endif
                            <button type="button" class="btn btn-link btn-sm p-0 text-danger" data-lf-tirar @if($l['lat'] === null) hidden @endif>Tirar o ponto</button>
                        </div>
                    </div>
                </div>
            @endforeach

            <div class="erp-acoes">
                <button type="submit" class="btn btn-primary" @disabled(! $pode)><i class="bi bi-check-lg me-1"></i> Salvar lojas físicas</button>
            </div>
            @unless($usaMapa)
                <div class="form-text mt-2">A sua página inicial ainda não tem o bloco de lojas com mapa. A retirada por loja funciona mesmo assim, no fechamento do pedido.</div>
            @endunless
        </div>
    </div>
</form>
@endsection

@push('styles')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.min.css">
<style>
.lf-mapa-caixa{position:sticky;top:5rem}
.lf-mapa{height:min(62vh,560px);min-height:340px;border-radius:.5rem;background:#f1f5f9;display:grid;place-items:center;color:#64748b;font-size:.9rem}
.lf-mapa.leaflet-container{display:block;font:inherit}
.lf-loja{border:1.5px solid var(--border,#e2e8f0);transition:border-color .15s ease}
.lf-loja[data-escolhida]{border-color:var(--primary,#4f46e5);box-shadow:0 0 0 3px var(--primary-light,#eef2ff)}
.lf-pino{display:grid;place-items:center;width:32px;height:32px;border-radius:50% 50% 50% 4px;rotate:-45deg;background:#475569;color:#fff;border:2px solid #fff;box-shadow:0 2px 8px rgb(15 23 42/.35);font-weight:700;font-size:.8rem}
.lf-pino span{rotate:45deg}
.lf-pino[data-escolhida]{background:var(--primary,#4f46e5);scale:1.2}
.lf-mapa[data-marcando]{cursor:crosshair}
@media (max-width:991.98px){.lf-mapa-caixa{position:static}.lf-mapa{height:46vh}}
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.min.js"></script>
<script>
(function () {
    var el = document.getElementById('lfMapa');
    if (!window.L) { el.textContent = 'Não foi possível carregar o mapa. Confira a internet e recarregue a página.'; return; }
    el.textContent = '';
    var pode = @json($pode), azulejos = @json(config('loja_online.mapa_azulejos'));
    var mapa = L.map(el, {scrollWheelZoom: true});
    mapa.attributionControl.setPrefix(false);
    L.tileLayer(azulejos, {maxZoom: 19, attribution: '&copy; OpenStreetMap'}).addTo(mapa);
    var cartoes = {}, marcas = {}, escolhida = null, ordem = 0;
    document.querySelectorAll('.lf-loja').forEach(function (c) { cartoes[c.dataset.loja] = {el: c, n: ++ordem}; });

    function campos(id) { var c = cartoes[id].el; return {lat: c.querySelector('[data-lf-lat]'), lng: c.querySelector('[data-lf-lng]'), sit: c.querySelector('[data-lf-situacao]'), tirar: c.querySelector('[data-lf-tirar]')}; }
    function icone(id) {
        return L.divIcon({html: '<div class="lf-pino"' + (String(escolhida) === String(id) ? ' data-escolhida' : '') + '><span>' + cartoes[id].n + '</span></div>', className: '', iconSize: [32, 32], iconAnchor: [16, 32]});
    }
    function pintar(id, tem) {
        var f = campos(id);
        f.sit.className = tem ? 'text-success' : 'text-muted';
        f.sit.innerHTML = tem ? '<i class="bi bi-geo-alt-fill"></i> Ponto marcado no mapa (salve para valer)' : '<i class="bi bi-geo-alt"></i> Sem ponto no mapa';
        f.tirar.hidden = !tem;
    }
    function por(id, lat, lng, centrar) {
        var f = campos(id);
        f.lat.value = Number(lat).toFixed(6); f.lng.value = Number(lng).toFixed(6);
        if (marcas[id]) marcas[id].setLatLng([lat, lng]);
        else {
            marcas[id] = L.marker([lat, lng], {icon: icone(id), draggable: pode, title: cartoes[id].el.dataset.nome}).addTo(mapa);
            marcas[id].on('dragend', function () { var p = marcas[id].getLatLng(); f.lat.value = p.lat.toFixed(6); f.lng.value = p.lng.toFixed(6); pintar(id, true); });
            marcas[id].on('click', function () { escolher(id); });
        }
        if (centrar) mapa.setView([lat, lng], Math.max(mapa.getZoom(), 16));
    }
    function tirar(id) {
        var f = campos(id); f.lat.value = ''; f.lng.value = '';
        if (marcas[id]) { mapa.removeLayer(marcas[id]); delete marcas[id]; }
        pintar(id, false);
    }
    function escolher(id) {
        escolhida = String(escolhida) === String(id) ? null : id;
        Object.keys(cartoes).forEach(function (k) {
            var on = String(k) === String(escolhida);
            cartoes[k].el.toggleAttribute('data-escolhida', on);
            var b = cartoes[k].el.querySelector('[data-lf-escolher]');
            b.setAttribute('aria-pressed', on ? 'true' : 'false');
            b.classList.toggle('btn-primary', on); b.classList.toggle('btn-outline-secondary', !on);
            if (marcas[k]) marcas[k].setIcon(icone(k));
        });
        el.toggleAttribute('data-marcando', escolhida !== null && pode);
        document.getElementById('lfDica').innerHTML = escolhida !== null
            ? 'Marcando <strong>' + cartoes[escolhida].el.querySelector('h6').firstChild.textContent.trim() + '</strong>: clique no mapa onde a loja fica, ou arraste o pino dela.'
            : 'Escolha uma loja na lista e <strong>clique no mapa</strong> para marcar onde ela fica. Depois dá para arrastar o pino.';
        if (escolhida !== null && marcas[escolhida]) mapa.setView(marcas[escolhida].getLatLng(), Math.max(mapa.getZoom(), 16));
    }

    var pontos = [];
    Object.keys(cartoes).forEach(function (id) {
        var f = campos(id);
        if (f.lat.value !== '' && f.lng.value !== '') { por(id, Number(f.lat.value), Number(f.lng.value), false); pontos.push([Number(f.lat.value), Number(f.lng.value)]); }
    });
    if (pontos.length > 1) mapa.fitBounds(L.latLngBounds(pontos), {padding: [40, 40], maxZoom: 16});
    else if (pontos.length === 1) mapa.setView(pontos[0], 15);
    else mapa.setView([-14.2, -51.9], 4); // Brasil inteiro até o primeiro ponto

    if (pode) mapa.on('click', function (ev) { if (escolhida !== null) { por(escolhida, ev.latlng.lat, ev.latlng.lng, false); pintar(escolhida, true); } });

    document.getElementById('formLojas').addEventListener('click', function (ev) {
        var b = ev.target.closest('[data-lf-escolher]');
        if (b) { escolher(b.dataset.lfEscolher); return; }
        var cartao = ev.target.closest('.lf-loja'); if (!cartao) return;
        var id = cartao.dataset.loja;
        if (ev.target.closest('[data-lf-tirar]')) { tirar(id); return; }
        var achar = ev.target.closest('[data-lf-achar]');
        if (achar) {
            achar.disabled = true; var antes = achar.textContent; achar.textContent = 'Procurando…';
            fetch(achar.dataset.lfAchar, {method: 'POST', headers: {'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json'}})
                .then(function (r) { return r.json().then(function (j) { return {ok: r.ok, j: j}; }); })
                .then(function (r) {
                    if (r.ok && r.j.ok) {
                        por(id, r.j.lat, r.j.lng, true); pintar(id, true);
                        if (String(escolhida) !== String(id)) escolher(id);
                        ERP.toast('Achamos o endereço. Confira o pino e arraste até a porta da loja, se precisar.', 'success');
                    } else {
                        if (String(escolhida) !== String(id)) escolher(id);
                        ERP.toast(r.j.erro || r.j.message || 'Não achamos este endereço. Clique no mapa para marcar o ponto.', 'warning');
                    }
                })
                .catch(function () { ERP.toast('Não foi possível procurar agora. Clique no mapa para marcar o ponto.', 'warning'); })
                .finally(function () { achar.disabled = false; achar.textContent = antes; });
        }
    });
})();
</script>
@endpush
