{{--
  Nossas lojas COM MAPA (02/12/2026, bloco de modelo exclusivo). Quais lojas aparecem, o nome, o horário, o ponto no mapa
  e se aceitam retirada vêm de Loja online → Lojas físicas (LojasFisicas); endereço e telefone, do cadastro da loja no ERP.
  O mapa (Leaflet + OpenStreetMap) só é baixado quando a seção chega perto da tela; sem ponto marcado, fica só a lista.
--}}
@php
    $lojasBloco = $bloco['lojas'] ?? collect();
    $comPonto = $lojasBloco->filter(fn ($l) => $l['lat'] !== null)->values();
    $idBloco = 'lj-mapa-' . ($bloco['id'] ?? 'x');
    $ordemLoja = $lojasBloco->pluck('id')->flip();
    $pontosJson = json_encode($comPonto->map(fn ($l) => [
        'id' => $l['id'], 'n' => $ordemLoja[$l['id']] + 1, 'nome' => $l['nome'], 'endereco' => $l['endereco'], 'lat' => $l['lat'], 'lng' => $l['lng'],
    ])->all(), JSON_UNESCAPED_UNICODE);
@endphp
@if($lojasBloco->isNotEmpty())
<section class="lj-caixa lj-secao lj-mapa" aria-labelledby="{{ $idBloco }}-t" data-lj-mapa>
    <div class="lj-mapa__cabeca">
        <h2 id="{{ $idBloco }}-t">{{ $bloco['titulo'] ?: 'Nossas lojas' }}</h2>
        @if(filled($bloco['texto'] ?? ''))<p>{{ $bloco['texto'] }}</p>@endif
    </div>
    @php($comFoto = $lojasBloco->filter(fn ($l) => ($l['foto_url'] ?? '') !== '')->values())
    @if($comFoto->isNotEmpty())
        {{-- 05/12/2026: fachadas das lojas (foto enviada em Loja online → Lojas físicas) --}}
        <ul class="lj-mapa__fotos" aria-label="Fotos das lojas">
            @foreach($comFoto as $l)
                <li class="lj-mapa__fachada" style="--i:{{ $loop->index }}">
                    <img src="{{ $l['foto_url'] }}" alt="Fachada da loja {{ $l['nome'] }}" loading="lazy" decoding="async">
                    <div class="lj-mapa__legenda">
                        <span class="lj-mapa__n" aria-hidden="true">{{ str_pad((string) ($ordemLoja[$l['id']] + 1), 2, '0', STR_PAD_LEFT) }}</span>
                        <strong>{{ $l['nome'] }}</strong>
                        @if($l['lat'] !== null)<button type="button" class="lj-mapa__ver" data-lj-mapa-foco="{{ $l['id'] }}" data-lj-mapa-rolar>Ver no mapa <i class="bi bi-arrow-down-right" aria-hidden="true"></i></button>@endif
                    </div>
                </li>
            @endforeach
        </ul>
    @endif
    <div class="lj-mapa__corpo" @if($comPonto->isNotEmpty()) data-com-mapa @endif>
        @if($comPonto->isNotEmpty())
            <div class="lj-mapa__tela">
                <div class="lj-mapa__espera" data-lj-mapa-tela
                     data-azulejos="{{ config('loja_online.mapa_azulejos') }}"
                     data-pontos="{{ $pontosJson }}"
                     role="application" aria-label="Mapa com as lojas">Carregando o mapa…</div>
            </div>
        @endif
        <ol class="lj-mapa__lista">
            @foreach($lojasBloco as $l)
                <li class="lj-mapa__loja" data-lj-mapa-loja="{{ $l['id'] }}">
                    <span class="lj-mapa__n" aria-hidden="true">{{ str_pad((string) ($loop->index + 1), 2, '0', STR_PAD_LEFT) }}</span>
                    <h3>@if($l['lat'] !== null)<button type="button" class="lj-mapa__foco" data-lj-mapa-foco="{{ $l['id'] }}">{{ $l['nome'] }}</button>@else{{ $l['nome'] }}@endif</h3>
                    @if($l['endereco'] !== '')<p>{{ $l['endereco'] }}</p>@endif
                    @if($l['horario'] !== '')<p><i class="bi bi-clock" aria-hidden="true"></i> {{ $l['horario'] }}</p>@endif
                    @if($l['retirada'] && $loja->opcao('retirada'))<p class="lj-mapa__selo"><i class="bi bi-bag-check" aria-hidden="true"></i> Retire aqui a compra do site</p>@endif
                    <p class="lj-mapa__acoes">
                        @if($l['mapa'] !== '')<a href="{{ $l['mapa'] }}" target="_blank" rel="noopener"><i class="bi bi-geo-alt" aria-hidden="true"></i> Como chegar</a>@endif
                        @if($l['fone'] !== '')<a href="https://wa.me/55{{ $l['fone'] }}" target="_blank" rel="noopener"><i class="bi bi-whatsapp" aria-hidden="true"></i> {{ $l['fone_tela'] }}</a>@endif
                    </p>
                </li>
            @endforeach
        </ol>
    </div>
</section>
@once
@push('scripts')
<script>
(function () {
    var CSS = 'https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.min.css', JS = 'https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.min.js';
    var pronto = null;
    function baixar() {
        return pronto || (pronto = new Promise(function (ok, erro) {
            var l = document.createElement('link'); l.rel = 'stylesheet'; l.href = CSS; document.head.appendChild(l);
            var s = document.createElement('script'); s.src = JS; s.onload = ok; s.onerror = erro; document.head.appendChild(s);
        }));
    }
    function montar(secao) {
        var tela = secao.querySelector('[data-lj-mapa-tela]');
        if (!tela) return;
        var pontos = JSON.parse(tela.dataset.pontos || '[]'), marcas = {};
        baixar().then(function () {
            tela.textContent = ''; tela.classList.remove('lj-mapa__espera');
            var mapa = L.map(tela, {scrollWheelZoom: false, zoomControl: true, attributionControl: true});
            mapa.attributionControl.setPrefix(false);
            L.tileLayer(tela.dataset.azulejos, {maxZoom: 19, attribution: '&copy; <a href="https://www.openstreetmap.org/copyright" target="_blank" rel="noopener">OpenStreetMap</a>'}).addTo(mapa);
            function ativar(id, voar) {
                secao.querySelectorAll('[data-lj-mapa-loja]').forEach(function (li) { li.toggleAttribute('data-ativa', li.dataset.ljMapaLoja === String(id)); });
                Object.keys(marcas).forEach(function (k) { var e = marcas[k].getElement(); if (e) e.firstChild.toggleAttribute('data-ativo', k === String(id)); });
                if (voar && marcas[id]) { mapa.flyTo(marcas[id].getLatLng(), Math.max(mapa.getZoom(), 15), {duration: .6}); marcas[id].openPopup(); }
            }
            pontos.forEach(function (p) {
                var pino = document.createElement('div'); pino.className = 'lj-pino';
                var n = document.createElement('span'); n.textContent = p.n; pino.appendChild(n);
                var m = L.marker([p.lat, p.lng], {icon: L.divIcon({html: pino.outerHTML, className: '', iconSize: [34, 34], iconAnchor: [17, 34], popupAnchor: [0, -32]}), title: p.nome, alt: p.nome}).addTo(mapa);
                var caixa = document.createElement('div'), t = document.createElement('strong'), e = document.createElement('span');
                t.textContent = p.nome; e.textContent = p.endereco; caixa.appendChild(t); caixa.appendChild(e);
                m.bindPopup(caixa);
                m.on('click', function () {
                    ativar(p.id, false);
                    var li = secao.querySelector('[data-lj-mapa-loja="' + p.id + '"]');
                    if (li && li.parentNode.scrollHeight > li.parentNode.clientHeight) li.parentNode.scrollTo({top: li.offsetTop - li.parentNode.offsetTop, behavior: 'smooth'});
                });
                marcas[p.id] = m;
            });
            if (pontos.length === 1) mapa.setView([pontos[0].lat, pontos[0].lng], 15);
            else mapa.fitBounds(L.latLngBounds(pontos.map(function (p) { return [p.lat, p.lng]; })), {padding: [36, 36], maxZoom: 15});
            mapa.on('click', function () { mapa.scrollWheelZoom.enable(); });
            secao.addEventListener('click', function (ev) {
                var b = ev.target.closest('[data-lj-mapa-foco]');
                if (b) {
                    ativar(b.dataset.ljMapaFoco, true);
                    if (b.hasAttribute('data-lj-mapa-rolar')) tela.scrollIntoView({behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth', block: 'center'});
                }
            });
        }).catch(function () { tela.textContent = 'Não foi possível carregar o mapa agora. Use “Como chegar” em cada loja.'; });
    }
    document.querySelectorAll('[data-lj-mapa]').forEach(function (secao) {
        if (!('IntersectionObserver' in window)) { montar(secao); return; }
        var o = new IntersectionObserver(function (es) { if (es.some(function (e) { return e.isIntersecting; })) { o.disconnect(); montar(secao); } }, {rootMargin: '500px 0px'});
        o.observe(secao);
    });
})();
</script>
@endpush
@endonce
@endif
