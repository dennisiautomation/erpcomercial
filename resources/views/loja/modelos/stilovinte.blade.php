{{--
  MODELO EXCLUSIVO — STILO VINTE por Jamily Sousa (02/12/2026). Só carrega quando a loja usa o modelo "stilovinte"
  (layout.blade.php → $modeloLoja). Tudo aqui é preso a [data-modelo=stilovinte]: não vaza para os outros modelos.
  A estrutura segue a loja de referência que a cliente passou (logo no centro, barra de categorias, capa, vantagens,
  lançamentos, categorias, lojas físicas, novidades por e-mail); a identidade é a da Stilo Vinte.
--}}
@php
    // 03/12/2026: o monograma da capa é VETOR (marca.svg) — o PNG ampliado do logo de 1083 px ficava serrilhado no tamanho da capa.
    $svMarca = \App\Services\LojaOnline\Exclusivos\StiloVinte::arquivo($loja, 'marca.svg');
    $svLogoDourada = \App\Services\LojaOnline\Exclusivos\StiloVinte::arquivo($loja, 'logo-dourada.png');
    // Versão 2 do topo (tema.topo = vinho): cabeçalho claro pede o logo em vinho — só quando o logo ainda é o do modelo.
    $svLogoVinho = \App\Services\LojaOnline\Exclusivos\StiloVinte::arquivo($loja, 'logo-vinho.png');
    $svTrocaLogo = \App\Services\LojaOnline\Exclusivos\StiloVinte::logoDoModelo($tema['logo'] ?? null);
    // 05/12/2026: abertura (o SV se desenha em dourado e a página abre pelo traço do V) — só na página inicial,
    // uma vez por visita, com movimento "completo" e sem "reduzir movimento" no aparelho; nunca dentro do editor.
    $svAbertura = request()->routeIs('loja.home');
    $svTopoVinho = ($tema['topo'] ?? 'rosa') === 'vinho';
@endphp
@if($svAbertura)
<script>(function(){try{var h=document.documentElement;if(h.dataset.movimento!=='completo'||matchMedia('(prefers-reduced-motion: reduce)').matches||window.top!==window.self||sessionStorage.getItem('sv-abriu'))return;h.classList.add('sv-abre')}catch(e){}})()</script>
@endif
<!--
  STILO VINTE — contrato de direção (02/12/2026)
  THESIS: a loja inteira é o próprio logo aberto em página: campo rosa da marca, dourado e o TRAÇO inclinado do "SV".
          Recusa o e-commerce de moda bege com barra preta e a boutique rosa-pálido de arcos.
  OWN-WORLD: rosa #eb9bb8 em campos inteiros (topo, capa, novidades); vinho #5a1428 do veludo do provador como tinta e
          como campo (mapa das lojas, rodapé); dourado #c9a45c só em fio e monograma; Bodoni Moda (o SV) + Montserrat em
          caixa alta espaçada (o "STILO VINTE"); todo corte de painel segue a inclinação do traço do V.
  STORY: a Stilover reconhece a marca do Instagram, vê as novidades, escolhe e retira na loja mais perto, vista no mapa.
  FIRST VIEWPORT: topo rosa com o logo dourado no centro; capa rosa com "Moda, amor e preço" em Bodoni vinho à esquerda e
          botão vinho; à direita um painel vinho cortado na diagonal com o monograma SV dourado gigante.
  FORM: capa tipográfica com monograma (sem foto, até a loja mandar as dela); movimento único = o painel entra pelo traço.
-->
<style>
[data-modelo=stilovinte]{--sv-rosa:#eb9bb8;--sv-rosa-claro:#fbe9ef;--sv-vinho:#5a1428;--sv-vinho-fundo:#4a1021;--sv-tinta:#3a0f1c;--sv-ouro:#c9a45c;--sv-ouro-claro:#f4dfae;
  --sv-linha:color-mix(in oklab,var(--sv-tinta) 16%,transparent);--sv-corte:18%;--sv-sai:cubic-bezier(.16,1,.3,1)}
[data-modelo=stilovinte] h1,[data-modelo=stilovinte] h2,[data-modelo=stilovinte] h3{font-weight:500;letter-spacing:-.012em;text-wrap:balance}

/* ── topo: campo rosa da marca, logo dourado no centro, navegação como o "STILO VINTE" ── */
[data-modelo=stilovinte] .lj-util{background:var(--sv-vinho-fundo);color:var(--sv-ouro-claro);letter-spacing:.05em}
[data-modelo=stilovinte] .lj-util a{color:inherit}
[data-modelo=stilovinte] .lj-util a:hover{color:#fff}
[data-modelo=stilovinte] .lj-topo{background:var(--sv-rosa);box-shadow:none;border-bottom:1px solid var(--sv-linha)}
[data-modelo=stilovinte] .lj-topo .lj-marca img{max-height:78px}
[data-modelo=stilovinte] .lj-topo__nav{border-top:1px solid var(--sv-linha)}
[data-modelo=stilovinte] .lj-nav{justify-content:center}
[data-modelo=stilovinte] .lj-nav > a,[data-modelo=stilovinte] .lj-mega__botao{text-transform:uppercase;letter-spacing:.16em;font-size:.74rem;font-weight:600}
@media (max-width:899px){[data-modelo=stilovinte] .lj-topo .lj-marca img{max-height:46px}}

/* ── faixa: vinho com dourado claro ── */
[data-modelo=stilovinte] .lj-faixa{background:var(--sv-vinho-fundo);color:var(--sv-ouro-claro);text-transform:uppercase;letter-spacing:.2em;font-weight:600;font-size:.7rem;padding-block:.7rem}

/* ── títulos de seção: Bodoni com o traço dourado na frente ── */
[data-modelo=stilovinte] .lj-secao__topo h2,[data-modelo=stilovinte] .lj-faq h2,[data-modelo=stilovinte] .lj-par h2{font-family:var(--fonte-titulo);font-size:clamp(1.9rem,3.6vw,2.9rem);line-height:1.05}
[data-modelo=stilovinte] .lj-secao__topo h2::before,[data-modelo=stilovinte] .lj-faq h2::before,[data-modelo=stilovinte] .lj-mapa__cabeca h2::before{content:"";display:inline-block;width:2px;height:.82em;margin-right:.5em;background:var(--sv-ouro);transform:skewX(-20deg);vertical-align:-.04em}

/* ── capa: campo rosa, título em Bodoni vinho, painel vinho cortado no traço com o SV dourado ── */
[data-modelo=stilovinte] .lj-carrossel{--alt:620px}
[data-modelo=stilovinte] .lj-slide,[data-modelo=stilovinte] .lj-slide[data-tom=cor][data-n]{background:var(--sv-rosa);color:var(--sv-tinta)}
[data-modelo=stilovinte] .lj-slide:not(.lj-slide--foto)::before{content:"";position:absolute;inset:0 0 0 auto;width:min(48%,760px);background:var(--sv-vinho);
  clip-path:polygon(var(--sv-corte) 0,100% 0,100% 100%,0 100%)}
[data-modelo=stilovinte] .lj-slide:not(.lj-slide--foto)::after{content:"";position:absolute;top:0;bottom:0;right:0;width:min(48%,760px);
  background:url("{{ $svMarca }}") 58% 50%/min(62%,400px) auto no-repeat;pointer-events:none}
[data-modelo=stilovinte] .lj-slide[data-tom=cor][data-n="1"]{background:var(--sv-rosa-claro)}
[data-modelo=stilovinte] .lj-slide[data-tom=cor][data-n="2"]{background:var(--sv-vinho);color:var(--sv-ouro-claro)}
[data-modelo=stilovinte] .lj-slide[data-tom=cor][data-n="2"]:not(.lj-slide--foto)::before{background:var(--sv-rosa)}
[data-modelo=stilovinte] .lj-slide__dentro{width:100%}
[data-modelo=stilovinte] .lj-slide__texto{max-width:min(36rem,100%)}
[data-modelo=stilovinte] .lj-slide--foto .lj-slide__texto{max-width:min(36rem,46%)}
[data-modelo=stilovinte] .lj-slide__texto::before{content:"Stilo Vinte por Jamily Sousa";display:block;font-size:.72rem;font-weight:600;text-transform:uppercase;letter-spacing:.26em;margin-bottom:1.3rem}
[data-modelo=stilovinte] .lj-slide h1,[data-modelo=stilovinte] .lj-slide h2{font-family:var(--fonte-titulo);font-weight:500;font-size:clamp(2.8rem,6.2vw,5.4rem);letter-spacing:-.025em;line-height:.98}
[data-modelo=stilovinte] .lj-slide p{font-size:clamp(1rem,1.5vw,1.15rem);opacity:1;color:color-mix(in oklab,currentColor 88%,transparent)}
[data-modelo=stilovinte] .lj-slide .lj-btn,[data-modelo=stilovinte] .lj-slide[data-tom=cor][data-n="0"] .lj-btn,[data-modelo=stilovinte] .lj-slide[data-tom=cor][data-n="1"] .lj-btn,[data-modelo=stilovinte] .lj-slide--foto[data-tom] .lj-btn{background:var(--sv-vinho);border-color:var(--sv-vinho);color:#fff}
[data-modelo=stilovinte] .lj-slide[data-tom=cor][data-n="2"] .lj-btn{background:var(--sv-ouro-claro);border-color:var(--sv-ouro-claro);color:var(--sv-tinta)}
/* com foto da loja: a foto ocupa o painel cortado no traço */
[data-modelo=stilovinte] .lj-slide--foto::after{display:none}
[data-modelo=stilovinte] .lj-slide__img{inset:0 0 0 auto;width:min(48%,760px);clip-path:polygon(var(--sv-corte) 0,100% 0,100% 100%,0 100%)}
[data-modelo=stilovinte] .lj-carrossel__pontos{color:var(--sv-tinta);mix-blend-mode:normal;justify-content:flex-start;left:max(16px,calc((100vw - 1320px)/2 + 16px));bottom:24px}
[data-modelo=stilovinte] .lj-carrossel__seta{background:#fff;border-color:transparent;color:var(--sv-tinta)}
/* setas na borda da tela: em tela larga a seta da direita caía em cima do SV (o painel vai até a borda) */
[data-modelo=stilovinte] .lj-carrossel__seta{left:16px}
[data-modelo=stilovinte] .lj-carrossel__seta[data-d="1"]{left:auto;right:16px}
@media (max-width:859px){
  [data-modelo=stilovinte] .lj-carrossel,[data-modelo=stilovinte] .lj-carrossel[data-altura=alta]{--alt:auto}
  [data-modelo=stilovinte] .lj-slide{flex-direction:column;align-items:stretch}
  [data-modelo=stilovinte] .lj-slide:not(.lj-slide--foto)::before{position:relative;inset:auto;order:2;width:100%;height:210px;clip-path:polygon(0 26%,100% 0,100% 100%,0 100%)}
  [data-modelo=stilovinte] .lj-slide:not(.lj-slide--foto)::after{top:auto;bottom:0;width:100%;height:210px;background-position:50% 66%;background-size:auto 54%;z-index:1}
  [data-modelo=stilovinte] .lj-slide__img{position:relative;inset:auto;order:2;width:100%;height:300px;clip-path:polygon(0 18%,100% 0,100% 100%,0 100%)}
  [data-modelo=stilovinte] .lj-slide__texto,[data-modelo=stilovinte] .lj-slide--foto .lj-slide__texto{max-width:none}
  [data-modelo=stilovinte] .lj-slide__dentro{padding-block:2.2rem 1.6rem}
  [data-modelo=stilovinte] .lj-slide h1,[data-modelo=stilovinte] .lj-slide h2{font-size:clamp(2.5rem,12vw,3.4rem)}
  [data-modelo=stilovinte] .lj-carrossel__pontos{left:16px;bottom:14px;color:var(--sv-ouro-claro)}
  [data-modelo=stilovinte] .lj-carrossel__seta{display:none}
}

/* ── vantagens: uma linha só, separadas pelo traço ── */
[data-modelo=stilovinte] .lj-vantagens{background:var(--sv-rosa-claro);border-radius:0;gap:0;padding-block:.4rem}
[data-modelo=stilovinte] .lj-vantagens > div{padding:1.1rem 1.4rem;position:relative}
[data-modelo=stilovinte] .lj-vantagens > div i{color:var(--sv-vinho);font-size:1.5rem}
[data-modelo=stilovinte] .lj-vantagens strong{font-family:var(--fonte-texto);text-transform:uppercase;letter-spacing:.1em;font-size:.76rem;font-weight:700}
[data-modelo=stilovinte] .lj-vantagens span{color:color-mix(in oklab,var(--sv-tinta) 78%,var(--sv-rosa-claro))}
@media (min-width:760px){[data-modelo=stilovinte] .lj-vantagens > div + div::before{content:"";position:absolute;left:0;top:24%;bottom:24%;width:1px;background:var(--sv-ouro);transform:skewX(-20deg)}}

/* ── cartão: foto em pé, nome sóbrio, preço em vinho ── */
[data-modelo=stilovinte] .lj-card__foto{background:var(--sv-rosa-claro);border-radius:4px}
[data-modelo=stilovinte] .lj-card__nome{font-weight:500}
[data-modelo=stilovinte] .lj-card__cat{text-transform:uppercase;letter-spacing:.14em;font-size:.66rem;font-weight:600;color:color-mix(in oklab,var(--sv-tinta) 70%,#fff)}
[data-modelo=stilovinte] .lj-preco b{color:var(--sv-vinho)}
[data-modelo=stilovinte] .lj-fav{background:#fff;color:var(--sv-vinho)}
[data-modelo=stilovinte] .lj-mais{background:var(--sv-vinho);color:#fff;text-transform:uppercase;letter-spacing:.12em;font-size:.72rem;font-weight:600}
[data-modelo=stilovinte] .lj-selo--novo{background:var(--sv-ouro-claro);color:var(--sv-tinta)}
[data-modelo=stilovinte] .lj-selo--exemplo{background:#fff;color:var(--sv-tinta)}

/* ── categorias em círculo: anel rosa ── */
[data-modelo=stilovinte] .lj-circulo{background:var(--sv-rosa-claro);outline-color:var(--sv-rosa)}
[data-modelo=stilovinte] .lj-circulos strong{font-weight:600;text-transform:uppercase;letter-spacing:.12em;font-size:.72rem}

/* ── Nossas lojas: campo vinho de ponta a ponta, mapa tingido, lista em dourado claro ── */
[data-modelo=stilovinte] .lj-mapa{position:relative;isolation:isolate;padding-block:clamp(3rem,7vw,5.5rem);color:var(--sv-ouro-claro);margin-top:clamp(2rem,5vw,4rem)}
[data-modelo=stilovinte] .lj-mapa::before{content:"";position:absolute;inset:0 calc(50% - 50vw);background:var(--sv-vinho-fundo);z-index:-1}
[data-modelo=stilovinte] .lj-mapa__cabeca h2{font-family:var(--fonte-titulo);font-size:clamp(2.2rem,4.6vw,3.6rem);line-height:1;color:#fff}
[data-modelo=stilovinte] .lj-mapa__cabeca p{color:var(--sv-ouro-claro);font-size:1.05rem;max-width:36rem}
[data-modelo=stilovinte] .lj-mapa__tela{border-radius:4px;background:#3c0d1b}
[data-modelo=stilovinte] .lj-mapa .leaflet-tile-pane{filter:grayscale(1) sepia(.5) hue-rotate(293deg) saturate(1.35) brightness(1.03) contrast(.96)}
[data-modelo=stilovinte] .lj-mapa .leaflet-container{background:#f3dbe3}
[data-modelo=stilovinte] .lj-mapa .leaflet-popup-content{color:var(--sv-tinta)}
[data-modelo=stilovinte] .lj-mapa__espera{color:var(--sv-ouro-claro)}
[data-modelo=stilovinte] .lj-pino{background:var(--sv-vinho);color:var(--sv-ouro-claro);border-color:var(--sv-ouro-claro)}
[data-modelo=stilovinte] .lj-pino[data-ativo]{background:var(--sv-rosa);color:var(--sv-tinta);border-color:#fff}
[data-modelo=stilovinte] .lj-mapa__lista{gap:0}
[data-modelo=stilovinte] .lj-mapa__loja{background:none;border:0;border-radius:0;border-top:1px solid color-mix(in oklab,var(--sv-ouro-claro) 26%,transparent);padding:1.05rem .9rem 1.05rem .2rem;transition:background .25s var(--sv-sai)}
[data-modelo=stilovinte] .lj-mapa__loja:first-child{border-top:0}
[data-modelo=stilovinte] .lj-mapa__loja[data-ativa]{background:color-mix(in oklab,var(--sv-rosa) 14%,transparent)}
[data-modelo=stilovinte] .lj-mapa__n{font-family:var(--fonte-titulo);font-style:italic;font-size:1.7rem;color:var(--sv-ouro);opacity:1}
[data-modelo=stilovinte] .lj-mapa__loja h3{font-family:var(--fonte-titulo);font-size:1.45rem;color:#fff}
[data-modelo=stilovinte] .lj-mapa__loja p{color:color-mix(in oklab,var(--sv-ouro-claro) 86%,var(--sv-vinho-fundo))}
[data-modelo=stilovinte] .lj-mapa__selo{color:var(--sv-rosa);text-transform:none;letter-spacing:0;font-size:.86rem;font-weight:600}
[data-modelo=stilovinte] .lj-mapa__acoes a{color:#fff}
[data-modelo=stilovinte] .lj-mapa__acoes a:hover{color:var(--sv-rosa)}
[data-modelo=stilovinte] button.lj-mapa__foco:hover{color:var(--sv-rosa)}
[data-modelo=stilovinte] button.lj-mapa__foco:focus-visible{outline-color:var(--sv-ouro-claro)}
@media (min-width:900px){[data-modelo=stilovinte] .lj-mapa__corpo[data-com-mapa] .lj-mapa__lista{scrollbar-color:var(--sv-ouro) transparent;scrollbar-width:thin}}

/* ── perguntas: fio rosa ── */
[data-modelo=stilovinte] .lj-faq details{border-color:var(--sv-linha)}
[data-modelo=stilovinte] .lj-faq summary{font-weight:600}

/* ── receber novidades: campo rosa da marca ── */
[data-modelo=stilovinte] .lj-novidades{background:var(--sv-rosa);color:var(--sv-tinta);border-radius:4px}
[data-modelo=stilovinte] .lj-novidades h2{font-family:var(--fonte-titulo);font-size:clamp(1.8rem,3.2vw,2.6rem);line-height:1.05}
[data-modelo=stilovinte] .lj-novidades .lj-btn{background:var(--sv-vinho);border-color:var(--sv-vinho);color:#fff}
[data-modelo=stilovinte] .lj-novidades a{color:inherit}

/* ── botões: Montserrat em caixa alta espaçada ── */
[data-modelo=stilovinte] .lj-btn{text-transform:uppercase;letter-spacing:.14em;font-size:.78rem;font-weight:600}

/* ── rodapé: vinho, com o logo dourado ── */
[data-modelo=stilovinte] .lj-rodape__marca .lj-marca{display:block;width:min(100%,230px);aspect-ratio:893/346;font-size:0;color:transparent;background:url("{{ $svLogoDourada }}") left center/contain no-repeat}

/* ── fechamento: a loja da retirada escolhida ganha o fio vinho ── */
[data-modelo=stilovinte] .lj-retirar__loja:has(input:checked){border-color:var(--sv-vinho);box-shadow:inset 0 0 0 1px var(--sv-vinho);background:var(--sv-rosa-claro)}

/* ── movimento (um momento só): o painel entra pelo traço e o SV assenta ── */
@media (prefers-reduced-motion:no-preference){
  html:not([data-movimento=nenhum]) [data-modelo=stilovinte] .lj-slide:first-child:not(.lj-slide--foto)::before,
  html:not([data-movimento=nenhum]) [data-modelo=stilovinte] .lj-slide:first-child .lj-slide__img{animation:sv-painel 1s var(--sv-sai) both}
  html:not([data-movimento=nenhum]) [data-modelo=stilovinte] .lj-slide:first-child:not(.lj-slide--foto)::after{animation:sv-marca 1.1s var(--sv-sai) .25s both}
  @keyframes sv-painel{from{clip-path:polygon(118% 0,118% 0,100% 100%,100% 100%)}to{clip-path:polygon(var(--sv-corte) 0,100% 0,100% 100%,0 100%)}}
  @keyframes sv-marca{from{opacity:0;filter:blur(10px);translate:0 18px}to{opacity:1;filter:blur(0);translate:0 0}}
}
@media (prefers-reduced-motion:no-preference) and (max-width:859px){
  html:not([data-movimento=nenhum]) [data-modelo=stilovinte] .lj-slide:first-child:not(.lj-slide--foto)::before,
  html:not([data-movimento=nenhum]) [data-modelo=stilovinte] .lj-slide:first-child .lj-slide__img{animation-name:sv-painel-cel}
  @keyframes sv-painel-cel{from{clip-path:polygon(0 100%,100% 100%,100% 100%,0 100%)}to{clip-path:polygon(0 26%,100% 0,100% 100%,0 100%)}}
}

/* ═══════════ TOPO — VERSÃO 2 (tema.topo = vinho, 03/12/2026) ═══════════
   A loja escolhe em Editor visual → Formas → "Topo da página". Muda SÓ cabeçalho, faixa e capa; o resto da página é o mesmo.
   THESIS: a vitrine clássica que a cliente trouxe de referência (cabeçalho claro, barra de categorias escura, capa de ponta a
           ponta com o texto no centro), dita no vinho e no dourado da Stilo Vinte em vez de preto e bege.
   FIRST VIEWPORT: linha rosa de utilidades; cabeçalho claro com o logo em vinho no centro; barra de categorias vinho com letras
           douradas; capa vinho de ponta a ponta, monograma SV em marca-d'água, título em Bodoni claro no centro, botão dourado.
   FORM: capa centrada; com foto da loja, a foto cobre a capa inteira sob um véu vinho. Movimento único = o texto sobe em sequência. */
[data-modelo=stilovinte][data-topo=vinho] .lj-util{background:var(--sv-rosa);color:var(--sv-tinta)}
[data-modelo=stilovinte][data-topo=vinho] .lj-util a:hover{color:var(--sv-vinho)}
[data-modelo=stilovinte][data-topo=vinho] .lj-topo{--topo:#fffafb;--sobre-topo:var(--sv-tinta);background:var(--topo);color:var(--sobre-topo);border-bottom:0}
@if($svTrocaLogo)
[data-modelo=stilovinte][data-topo=vinho] .lj-topo .lj-marca img{content:url("{{ $svLogoVinho }}")}
@endif
[data-modelo=stilovinte][data-topo=vinho] .lj-topo .lj-marca img{max-height:84px}
[data-modelo=stilovinte][data-topo=vinho] .lj-topo__nav{--topo:var(--sv-vinho);--sobre-topo:var(--sv-ouro-claro);background:var(--sv-vinho);color:var(--sv-ouro-claro);border-top:0}
[data-modelo=stilovinte][data-topo=vinho] .lj-nav > a:hover,[data-modelo=stilovinte][data-topo=vinho] .lj-nav > a[aria-current]{color:#fff}
[data-modelo=stilovinte][data-topo=vinho] .lj-faixa{background:var(--sv-vinho-fundo);color:var(--sv-ouro-claro);box-shadow:inset 0 1px 0 color-mix(in oklab,var(--sv-ouro) 30%,transparent)}
@media (max-width:899px){[data-modelo=stilovinte][data-topo=vinho] .lj-topo .lj-marca img{max-height:48px}}

/* capa: vinho de ponta a ponta, tudo no centro */
[data-modelo=stilovinte][data-topo=vinho] .lj-carrossel{--alt:600px}
[data-modelo=stilovinte][data-topo=vinho] .lj-slide,[data-modelo=stilovinte][data-topo=vinho] .lj-slide[data-tom=cor][data-n]{background:var(--sv-vinho-fundo);color:var(--sv-ouro-claro)}
[data-modelo=stilovinte][data-topo=vinho] .lj-slide:not(.lj-slide--foto)::before{inset:0;width:auto;clip-path:none;
  background:
    linear-gradient(110deg,transparent calc(8% - 1px),var(--sv-ouro) calc(8% - 1px),var(--sv-ouro) 8%,transparent 8%),
    linear-gradient(110deg,transparent calc(92% - 1px),var(--sv-ouro) calc(92% - 1px),var(--sv-ouro) 92%,transparent 92%),
    radial-gradient(ellipse 70% 90% at 50% 45%,#6d1a33 0%,var(--sv-vinho) 45%,var(--sv-vinho-fundo) 100%)}
[data-modelo=stilovinte][data-topo=vinho] .lj-slide:not(.lj-slide--foto)::after{inset:0;width:auto;background:url("{{ $svMarca }}") 50% 50%/auto 88% no-repeat;opacity:.08}
[data-modelo=stilovinte][data-topo=vinho] .lj-slide[data-tom=cor][data-n="1"]{background:var(--sv-rosa);color:var(--sv-tinta)}
[data-modelo=stilovinte][data-topo=vinho] .lj-slide[data-tom=cor][data-n="1"]:not(.lj-slide--foto)::before{background:
    linear-gradient(110deg,transparent calc(8% - 1px),var(--sv-vinho) calc(8% - 1px),var(--sv-vinho) 8%,transparent 8%),
    linear-gradient(110deg,transparent calc(92% - 1px),var(--sv-vinho) calc(92% - 1px),var(--sv-vinho) 92%,transparent 92%),var(--sv-rosa)}
[data-modelo=stilovinte][data-topo=vinho] .lj-slide[data-tom=cor][data-n="1"]:not(.lj-slide--foto)::after{opacity:.3}
[data-modelo=stilovinte][data-topo=vinho] .lj-slide[data-tom=cor][data-n="2"]:not(.lj-slide--foto)::before{background:
    linear-gradient(110deg,transparent calc(8% - 1px),var(--sv-ouro) calc(8% - 1px),var(--sv-ouro) 8%,transparent 8%),
    linear-gradient(110deg,transparent calc(92% - 1px),var(--sv-ouro) calc(92% - 1px),var(--sv-ouro) 92%,transparent 92%),
    radial-gradient(ellipse 70% 90% at 50% 45%,#6d1a33 0%,var(--sv-vinho) 45%,var(--sv-vinho-fundo) 100%)}
[data-modelo=stilovinte][data-topo=vinho] .lj-slide__dentro,[data-modelo=stilovinte][data-topo=vinho] .lj-slide:not(.lj-slide--foto) .lj-slide__dentro{display:block;text-align:center}
[data-modelo=stilovinte][data-topo=vinho] .lj-slide__texto,[data-modelo=stilovinte][data-topo=vinho] .lj-slide--foto .lj-slide__texto{max-width:min(46rem,100%);margin-inline:auto}
[data-modelo=stilovinte][data-topo=vinho] .lj-slide__texto::before{color:var(--sv-ouro);letter-spacing:.3em}
[data-modelo=stilovinte][data-topo=vinho] .lj-slide[data-tom=cor][data-n="1"] .lj-slide__texto::before{color:var(--sv-vinho)}
[data-modelo=stilovinte][data-topo=vinho] .lj-slide h1,[data-modelo=stilovinte][data-topo=vinho] .lj-slide h2{color:#fff7f0;font-size:clamp(2.8rem,6.6vw,5.6rem)}
[data-modelo=stilovinte][data-topo=vinho] .lj-slide[data-tom=cor][data-n="1"] h1,[data-modelo=stilovinte][data-topo=vinho] .lj-slide[data-tom=cor][data-n="1"] h2{color:var(--sv-tinta)}
[data-modelo=stilovinte][data-topo=vinho] .lj-slide p{margin-inline:auto;color:inherit}
[data-modelo=stilovinte][data-topo=vinho] .lj-slide .lj-btn,[data-modelo=stilovinte][data-topo=vinho] .lj-slide[data-tom=cor][data-n="0"] .lj-btn,[data-modelo=stilovinte][data-topo=vinho] .lj-slide[data-tom=cor][data-n="2"] .lj-btn,[data-modelo=stilovinte][data-topo=vinho] .lj-slide--foto[data-tom] .lj-btn{background:var(--sv-ouro-claro);border-color:var(--sv-ouro-claro);color:var(--sv-tinta)}
[data-modelo=stilovinte][data-topo=vinho] .lj-slide[data-tom=cor][data-n="1"] .lj-btn{background:var(--sv-vinho);border-color:var(--sv-vinho);color:#fff}
/* com foto da loja: a foto cobre a capa, sob um véu vinho que mantém o texto legível */
[data-modelo=stilovinte][data-topo=vinho] .lj-slide__img{inset:0;width:100%;height:100%;clip-path:none}
[data-modelo=stilovinte][data-topo=vinho] .lj-slide--foto::after{display:block;content:"";position:absolute;inset:0;background:linear-gradient(180deg,rgb(74 16 33/.5),rgb(74 16 33/.72))}
[data-modelo=stilovinte][data-topo=vinho] .lj-carrossel__pontos{color:var(--sv-ouro-claro);justify-content:center;left:0;right:0;bottom:22px}
@media (max-width:859px){
  [data-modelo=stilovinte][data-topo=vinho] .lj-slide{min-height:460px;justify-content:center}
  [data-modelo=stilovinte][data-topo=vinho] .lj-slide:not(.lj-slide--foto)::before{position:absolute;inset:0;order:0;height:auto;clip-path:none}
  [data-modelo=stilovinte][data-topo=vinho] .lj-slide:not(.lj-slide--foto)::after{inset:0;width:auto;height:auto;background-position:50% 50%;background-size:88% auto;z-index:0}
  [data-modelo=stilovinte][data-topo=vinho] .lj-slide__img{position:absolute;inset:0;order:0;height:100%;clip-path:none}
  [data-modelo=stilovinte][data-topo=vinho] .lj-slide__dentro{padding-block:3rem 3.6rem}
  [data-modelo=stilovinte][data-topo=vinho] .lj-carrossel__pontos{left:0;bottom:16px}
}
@media (prefers-reduced-motion:no-preference){
  html:not([data-movimento=nenhum]) [data-modelo=stilovinte][data-topo=vinho] .lj-slide:first-child:not(.lj-slide--foto)::before,
  html:not([data-movimento=nenhum]) [data-modelo=stilovinte][data-topo=vinho] .lj-slide:first-child .lj-slide__img{animation:none}
  html:not([data-movimento=nenhum]) [data-modelo=stilovinte][data-topo=vinho] .lj-slide:first-child:not(.lj-slide--foto)::after{animation:sv-agua 1.4s var(--sv-sai) both}
  html:not([data-movimento=nenhum]) [data-modelo=stilovinte][data-topo=vinho] .lj-slide:first-child .lj-slide__texto > *{animation:sv-sobe .9s var(--sv-sai) both}
  html:not([data-movimento=nenhum]) [data-modelo=stilovinte][data-topo=vinho] .lj-slide:first-child .lj-slide__texto > :nth-child(2){animation-delay:.12s}
  html:not([data-movimento=nenhum]) [data-modelo=stilovinte][data-topo=vinho] .lj-slide:first-child .lj-slide__texto > :nth-child(3){animation-delay:.24s}
  @keyframes sv-agua{from{opacity:0;scale:1.08}to{opacity:.08;scale:1}}
  @keyframes sv-sobe{from{opacity:0;translate:0 22px;filter:blur(6px)}to{opacity:1;translate:0 0;filter:blur(0)}}
}

/* ═══════════ FOTOS DAS LOJAS + ABERTURA + MOVIMENTO (05/12/2026) ═══════════
   THESIS: a Stilo Vinte é a loja de rua de Teresina: a capa mostra as FACHADAS de verdade (tratadas) e tudo entra pela
           inclinação do traço do V. Um momento autoral só: na primeira visita o SV se desenha em dourado, gira para a
           frente em 3D e a página abre pelo traço. Ao rolar, títulos e fachadas são "cortados" para dentro pela mesma
           diagonal; a foto da capa desliza dentro do painel quando o banner troca.
   BUDGET: abertura 1 vez por visita (sessionStorage), ~2,1 s, pula com clique/tecla/rolagem; o resto é CSS
           (scroll-driven, com o conteúdo visível onde o navegador não suporta). Nada roda com "reduzir movimento". */

/* capa versão 1 com foto: a foto ocupa o painel cortado; fio dourado no corte; os 3 banners alternam o campo */
[data-modelo=stilovinte] .lj-slide--foto,[data-modelo=stilovinte] .lj-slide--foto[data-tom]{background:var(--sv-rosa);color:var(--sv-tinta)}
[data-modelo=stilovinte] .lj-slide--foto[data-n="1"]{background:var(--sv-rosa-claro)}
[data-modelo=stilovinte] .lj-slide--foto[data-n="2"]{background:var(--sv-vinho-fundo);color:var(--sv-ouro-claro)}
[data-modelo=stilovinte] .lj-slide--foto[data-n="2"] .lj-btn{background:var(--sv-ouro-claro)!important;border-color:var(--sv-ouro-claro)!important;color:var(--sv-tinta)!important}
[data-modelo=stilovinte] .lj-slide--foto .lj-slide__img{object-position:50% 42%}
@media (min-width:860px){
  /* a foto fica retangular (pode deslizar e crescer) e o CORTE é uma camada do campo por cima dela, com o fio dourado */
  [data-modelo=stilovinte] .lj-slide--foto{--sv-painel:min(48%,760px)}
  [data-modelo=stilovinte] .lj-slide--foto .lj-slide__img{clip-path:none}
  [data-modelo=stilovinte] .lj-slide--foto::after{display:block;content:"";position:absolute;inset:0;z-index:1;pointer-events:none;background:inherit;
    clip-path:polygon(0 0,calc(100% - var(--sv-painel) * .82) 0,calc(100% - var(--sv-painel)) 100%,0 100%)}
  [data-modelo=stilovinte] .lj-slide--foto::before{content:"";position:absolute;inset:0;z-index:1;pointer-events:none;
    background:linear-gradient(180deg,var(--sv-ouro-claro),var(--sv-ouro) 45%,#a8823c);
    clip-path:polygon(calc(100% - var(--sv-painel) * .82 - 1px) 0,calc(100% - var(--sv-painel) * .82 + 3px) 0,calc(100% - var(--sv-painel) + 3px) 100%,calc(100% - var(--sv-painel) - 1px) 100%)}
}
[data-modelo=stilovinte] .lj-slide--foto .lj-slide__dentro{position:relative;z-index:2}
/* enquadramento das fotos que vêm com o modelo (foto trocada pela loja usa o centro) */
[data-modelo=stilovinte] .lj-slide__img[src*="stilovinte-capa-1"]{object-position:80% 40%}
[data-modelo=stilovinte][data-topo=vinho] .lj-slide__img[src*="stilovinte-capa-1"]{object-position:50% 36%}
[data-modelo=stilovinte] .lj-slide__img[src*="stilovinte-capa-2"],[data-modelo=stilovinte] .lj-slide__img[src*="stilovinte-capa-3"]{object-position:50% 6%}
[data-modelo=stilovinte][data-topo=vinho] .lj-slide__img[src*="stilovinte-capa-2"],[data-modelo=stilovinte][data-topo=vinho] .lj-slide__img[src*="stilovinte-capa-3"]{object-position:50% 24%}
[data-modelo=stilovinte] .lj-mapa__fachada img[src*="stilovinte-loja-05"]{object-position:84% 50%}
@media (max-width:859px){
  [data-modelo=stilovinte] .lj-slide--foto .lj-slide__img{height:340px;object-position:50% 38%}
}

/* capa versão 2 com foto: a foto cobre tudo, véu vinho com os dois fios dourados inclinados */
[data-modelo=stilovinte][data-topo=vinho] .lj-slide--foto,[data-modelo=stilovinte][data-topo=vinho] .lj-slide--foto[data-n]{background:var(--sv-vinho-fundo);color:var(--sv-ouro-claro)}
[data-modelo=stilovinte][data-topo=vinho] .lj-slide--foto::before{display:none}
[data-modelo=stilovinte][data-topo=vinho] .lj-slide--foto::after{z-index:1;clip-path:none;background:
    linear-gradient(110deg,transparent calc(8% - 1px),var(--sv-ouro) calc(8% - 1px),var(--sv-ouro) 8%,transparent 8%),
    linear-gradient(110deg,transparent calc(92% - 1px),var(--sv-ouro) calc(92% - 1px),var(--sv-ouro) 92%,transparent 92%),
    radial-gradient(ellipse 55% 62% at 50% 52%,rgb(58 15 28/.58),rgb(58 15 28/.42) 62%,rgb(40 8 18/.55))}
[data-modelo=stilovinte][data-topo=vinho] .lj-slide--foto h1,[data-modelo=stilovinte][data-topo=vinho] .lj-slide--foto h2{color:#fff7f0;text-shadow:0 2px 30px rgb(40 8 18/.45)}
[data-modelo=stilovinte][data-topo=vinho] .lj-slide--foto .lj-slide__texto::before{color:var(--sv-ouro-claro)}
[data-modelo=stilovinte][data-topo=vinho] .lj-slide--foto .lj-btn{background:var(--sv-ouro-claro)!important;border-color:var(--sv-ouro-claro)!important;color:var(--sv-tinta)!important}
[data-modelo=stilovinte][data-topo=vinho] .lj-slide--foto .lj-slide__img{object-position:50% 45%}

/* ── Nossas lojas: fachadas em moldura com fio dourado, número em Bodoni itálico ── */
[data-modelo=stilovinte] .lj-mapa__fotos{grid-auto-columns:minmax(250px,1fr);gap:clamp(.8rem,1.6vw,1.4rem);margin-bottom:clamp(1.6rem,3vw,2.4rem);padding-bottom:.4rem;scrollbar-color:var(--sv-ouro) transparent}
[data-modelo=stilovinte] .lj-mapa__fachada{border-radius:2px;aspect-ratio:4/5;background:#3c0d1b;transform-style:preserve-3d}
[data-modelo=stilovinte] .lj-mapa__fachada::after{content:"";position:absolute;inset:10px;border:1px solid color-mix(in oklab,var(--sv-ouro-claro) 55%,transparent);pointer-events:none;z-index:2}
[data-modelo=stilovinte] .lj-mapa__fachada img{transition:scale .9s var(--sv-sai)}
[data-modelo=stilovinte] .lj-mapa__legenda{z-index:1;padding:4rem 1.3rem 1.3rem;background:linear-gradient(transparent,rgb(40 8 18/.55) 35%,rgb(40 8 18/.9));color:#fff}
[data-modelo=stilovinte] .lj-mapa__legenda .lj-mapa__n{font-size:1.9rem;line-height:1;color:var(--sv-ouro)}
[data-modelo=stilovinte] .lj-mapa__legenda strong{font-family:var(--fonte-titulo);font-weight:500;font-size:1.5rem;line-height:1.05}
[data-modelo=stilovinte] button.lj-mapa__ver{color:var(--sv-ouro-claro);font-size:.72rem;text-transform:uppercase;letter-spacing:.16em;text-decoration:none;margin-top:.45rem;position:relative;z-index:3}
[data-modelo=stilovinte] button.lj-mapa__ver:hover{color:#fff}
/* brilho dourado que segue o mouse (3D da moldura, só com mouse) */
[data-modelo=stilovinte] .lj-mapa__fachada[data-sv-tilt]::before{content:"";position:absolute;inset:0;z-index:2;pointer-events:none;opacity:0;transition:opacity .4s var(--sv-sai);
  background:radial-gradient(circle at var(--sv-mx,50%) var(--sv-my,30%),rgb(244 223 174/.32),transparent 55%)}
[data-modelo=stilovinte] .lj-mapa__fachada[data-sv-tilt]:hover::before{opacity:1}
[data-modelo=stilovinte] .lj-mapa__fachada:hover img{scale:1.04}

/* ── ABERTURA: cobre a página até o script montar a cena (e some sozinha em 3 s se o script falhar) ── */
html.sv-abre::after{content:"";position:fixed;inset:0;z-index:2147483000;background:{{ $svTopoVinho ? '#4a1021' : '#eb9bb8' }};animation:sv-cobre-falha .35s 3s forwards}
@keyframes sv-cobre-falha{to{opacity:0;visibility:hidden}}
.sv-abertura{position:fixed;inset:0;z-index:2147483001;display:grid;place-items:center;overflow:hidden;cursor:pointer;
  --sv-campo:{{ $svTopoVinho ? '#4a1021' : '#eb9bb8' }};--sv-nome:{{ $svTopoVinho ? '#f4dfae' : '#5a1428' }}}
.sv-abertura__lado{position:absolute;inset:0;background:var(--sv-campo)}
.sv-abertura__lado--a{clip-path:polygon(0 0,61% 0,39% 100%,0 100%)}
.sv-abertura__lado--b{clip-path:polygon(60.9% 0,100% 0,100% 100%,38.9% 100%)}
.sv-abertura__fio{position:absolute;inset:0;background:linear-gradient(180deg,#fcf6cc,#c9a45c 50%,#f4dfae);clip-path:polygon(60.85% 0,61.15% 0,39.15% 100%,38.85% 100%);transform-origin:50% 0;scale:1 0}
.sv-abertura__palco{position:relative;display:grid;justify-items:center;gap:clamp(1rem,2.4vw,1.6rem);perspective:900px}
.sv-abertura__sv{width:min(46vw,300px);height:auto;overflow:visible;transform-style:preserve-3d;filter:drop-shadow(0 18px 30px rgb(58 15 28/.22))}
.sv-abertura__traco{fill:none;stroke:url(#sv-ab-ouro);stroke-width:.9;stroke-linejoin:round;stroke-dasharray:1;stroke-dashoffset:1}
.sv-abertura__cheio{fill:url(#sv-ab-ouro);opacity:0}
.sv-abertura__nome{margin:0;font-family:var(--fonte-texto),Montserrat,sans-serif;font-weight:600;text-transform:uppercase;letter-spacing:.5em;font-size:clamp(.72rem,1.6vw,.95rem);color:var(--sv-nome);text-align:center;opacity:0}
.sv-abertura__nome small{display:block;margin-top:.5em;font-size:.68em;letter-spacing:.42em;font-weight:500;opacity:.8}
/* enquanto abre, a capa espera: a entrada dela toca quando a página aparece */
html.sv-abrindo [data-modelo=stilovinte] .lj-slide:first-child,html.sv-abrindo [data-modelo=stilovinte] .lj-slide:first-child *,
html.sv-abrindo [data-modelo=stilovinte] .lj-slide:first-child::before,html.sv-abrindo [data-modelo=stilovinte] .lj-slide:first-child::after{animation-play-state:paused!important}

/* ── capa versão 1: o texto sobe em sequência (a versão 2 já fazia) ── */
@media (prefers-reduced-motion:no-preference){
  html:not([data-movimento=nenhum]) [data-modelo=stilovinte]:not([data-topo=vinho]) .lj-slide:first-child .lj-slide__texto > *{animation:sv-sobe .9s var(--sv-sai) both}
  html:not([data-movimento=nenhum]) [data-modelo=stilovinte]:not([data-topo=vinho]) .lj-slide:first-child .lj-slide__texto > :nth-child(2){animation-delay:.12s}
  html:not([data-movimento=nenhum]) [data-modelo=stilovinte]:not([data-topo=vinho]) .lj-slide:first-child .lj-slide__texto > :nth-child(3){animation-delay:.24s}
  html:not([data-movimento=nenhum]) [data-modelo=stilovinte]:not([data-topo=vinho]) .lj-slide--foto:first-child::before{animation:sv-fio .9s var(--sv-sai) .45s both}
  @keyframes sv-fio{from{opacity:0}to{opacity:1}}
}

/* ── ao rolar: entra pelo traço do V (navegador sem "scroll-driven" mostra tudo parado) ── */
@supports (animation-timeline: view()){
  @media (prefers-reduced-motion:no-preference){
    html[data-movimento=completo] [data-modelo=stilovinte] .lj-secao__topo h2,
    html[data-movimento=completo] [data-modelo=stilovinte] .lj-mapa__cabeca h2,
    html[data-movimento=completo] [data-modelo=stilovinte] .lj-faq h2,
    html[data-movimento=completo] [data-modelo=stilovinte] .lj-novidades h2,
    html[data-movimento=completo] [data-modelo=stilovinte] .lj-par h2{animation:sv-corte linear both;animation-timeline:view();animation-range:entry 15% cover 32%}
    html[data-movimento=completo] [data-modelo=stilovinte] .lj-mapa__fachada{animation:sv-corte linear both;animation-timeline:view();
      animation-range:entry calc(10% + min(var(--i,0),4) * 9%) cover calc(36% + min(var(--i,0),4) * 9%)}
    html[data-movimento=completo] [data-modelo=stilovinte] .lj-mapa__fachada img{animation:sv-perto linear both;animation-timeline:view();animation-range:entry 0% exit 0%}
    html[data-movimento=completo] [data-modelo=stilovinte] .lj-novidades{animation:sv-corte linear both;animation-timeline:view();animation-range:entry 10% cover 35%}
    /* a foto da capa desliza dentro do painel enquanto o banner troca (linha do tempo do próprio carrossel) */
    html[data-movimento=completo] [data-modelo=stilovinte][data-topo=vinho] .lj-slide--foto .lj-slide__img,
    html[data-movimento=completo] [data-modelo=stilovinte][data-topo=vinho] .lj-slide--foto:first-child .lj-slide__img{animation:sv-desliza linear both;animation-timeline:view(inline)}
  }
}
@media (prefers-reduced-motion:no-preference) and (min-width:860px){
  /* versão 1: a foto da 1ª capa entra pelo traço; as outras deslizam quando o banner troca */
  html:not([data-movimento=nenhum]) [data-modelo=stilovinte]:not([data-topo=vinho]) .lj-slide--foto:first-child .lj-slide__img{animation:sv-revela 1.1s var(--sv-sai) both}
  @supports (animation-timeline: view()){
    html[data-movimento=completo] [data-modelo=stilovinte]:not([data-topo=vinho]) .lj-slide--foto .lj-slide__img{animation:sv-desliza linear both;animation-timeline:view(inline)}
    html[data-movimento=completo] [data-modelo=stilovinte]:not([data-topo=vinho]) .lj-slide--foto:first-child .lj-slide__img{animation:sv-revela 1.1s var(--sv-sai) both,sv-desliza linear both;animation-timeline:auto,view(inline)}
  }
}
@keyframes sv-revela{from{clip-path:polygon(118% 0,118% 0,100% 100%,100% 100%)}to{clip-path:polygon(-40% 0,118% 0,100% 100%,-40% 100%)}}
@keyframes sv-corte{from{clip-path:polygon(0 0,0 0,-22% 100%,0 100%)}to{clip-path:polygon(0 0,145% 0,123% 100%,0 100%)}}
@keyframes sv-perto{from{scale:1.18}to{scale:1}}
@keyframes sv-desliza{from{translate:-4% 0;scale:1.08}to{translate:4% 0;scale:1.08}}
</style>
@push('scripts')
<script>
/* STILO VINTE — abertura e fachadas (05/12/2026). Sem "reduzir movimento"; a abertura só roda quando o <head> marcou html.sv-abre. */
(function () {
    var h = document.documentElement, reduz = h.dataset.movimento === 'nenhum' || matchMedia('(prefers-reduced-motion: reduce)').matches;

    /* fachadas: moldura inclina levemente para o lado do mouse, com o brilho dourado acompanhando (só mouse) */
    if (!reduz && matchMedia('(hover: hover) and (pointer: fine)').matches) {
        document.querySelectorAll('[data-modelo=stilovinte] .lj-mapa__fachada').forEach(function (f) {
            f.setAttribute('data-sv-tilt', '');
            var pedido = 0;
            f.addEventListener('pointermove', function (ev) {
                var r = f.getBoundingClientRect(), x = (ev.clientX - r.left) / r.width, y = (ev.clientY - r.top) / r.height;
                cancelAnimationFrame(pedido);
                pedido = requestAnimationFrame(function () {
                    f.style.setProperty('--sv-mx', (x * 100).toFixed(1) + '%'); f.style.setProperty('--sv-my', (y * 100).toFixed(1) + '%');
                    f.style.transform = 'perspective(900px) rotateY(' + ((x - .5) * 7).toFixed(2) + 'deg) rotateX(' + ((.5 - y) * 6).toFixed(2) + 'deg)';
                });
            });
            f.addEventListener('pointerleave', function () {
                cancelAnimationFrame(pedido);
                f.animate([{transform: getComputedStyle(f).transform}, {transform: 'none'}], {duration: 500, easing: 'cubic-bezier(.16,1,.3,1)'});
                f.style.transform = '';
            });
        });
    }

    if (!h.classList.contains('sv-abre')) return;
    var feito = false;
    function fim() {
        if (feito) return; feito = true;
        try { sessionStorage.setItem('sv-abriu', '1'); } catch (e) {}
        h.classList.remove('sv-abre', 'sv-abrindo');
        var c = document.querySelector('.sv-abertura'); if (c) c.remove();
    }
    if (!document.querySelector('[data-modelo=stilovinte] .lj-carrossel') || !Element.prototype.animate) { fim(); return; }

    fetch(@json($svMarca)).then(function (r) { return r.ok ? r.text() : Promise.reject(); }).then(function (txt) {
        var doc = new DOMParser().parseFromString(txt, 'image/svg+xml'), svgOrig = doc.querySelector('svg'), caminho = doc.querySelector('path');
        if (!svgOrig || !caminho || performance.now() > 2600) return fim(); // rede lenta: a cobertura já saiu, não começa a cena
        var NS = 'http://www.w3.org/2000/svg', d = caminho.getAttribute('d');
        var cena = document.createElement('div'); cena.className = 'sv-abertura'; cena.setAttribute('aria-hidden', 'true');
        cena.innerHTML = '<div class="sv-abertura__lado sv-abertura__lado--a"></div><div class="sv-abertura__lado sv-abertura__lado--b"></div><div class="sv-abertura__fio"></div>'
            + '<div class="sv-abertura__palco"><svg class="sv-abertura__sv" xmlns="' + NS + '" viewBox="' + svgOrig.getAttribute('viewBox') + '">'
            + '<defs><linearGradient id="sv-ab-ouro" gradientUnits="userSpaceOnUse" x1="0" y1="11.9" x2="0" y2="151.9"><stop offset="0" stop-color="#fcf6cc"/><stop offset=".3" stop-color="#cdb46a"/><stop offset=".5" stop-color="#c19a51"/><stop offset=".8" stop-color="#f1eba9"/><stop offset="1" stop-color="#fef4cb"/></linearGradient>'
            + '<linearGradient id="sv-ab-luz" x1="0" x2="1"><stop offset="0" stop-color="#fff" stop-opacity="0"/><stop offset=".5" stop-color="#fff" stop-opacity=".85"/><stop offset="1" stop-color="#fff" stop-opacity="0"/></linearGradient>'
            + '<clipPath id="sv-ab-forma"><path/></clipPath></defs>'
            + '<path class="sv-abertura__cheio"/><path class="sv-abertura__traco" pathLength="1"/>'
            + '<g clip-path="url(#sv-ab-forma)"><rect class="sv-abertura__luz" x="-90" y="0" width="70" height="170" fill="url(#sv-ab-luz)" transform="skewX(-20)"/></g></svg>'
            + '<p class="sv-abertura__nome">Stilo Vinte<small>por Jamily Sousa</small></p></div>';
        cena.querySelectorAll('path').forEach(function (p) { p.setAttribute('d', d); });
        document.body.appendChild(cena);
        h.classList.add('sv-abrindo'); h.classList.remove('sv-abre');

        var q = function (s) { return cena.querySelector(s); }, sai = 'cubic-bezier(.16,1,.3,1)', entra = 'cubic-bezier(.7,0,.84,0)';
        var sv = q('.sv-abertura__sv'), anims = [
            sv.animate([{transform: 'rotateY(-42deg) rotateX(8deg) translateZ(-160px)', opacity: 0}, {opacity: 1, offset: .2}, {transform: 'rotateY(0) rotateX(0) translateZ(0)', opacity: 1}], {duration: 1300, easing: sai, fill: 'both'}),
            q('.sv-abertura__traco').animate([{strokeDashoffset: 1}, {strokeDashoffset: 0}], {duration: 1050, easing: 'cubic-bezier(.45,0,.2,1)', fill: 'both'}),
            q('.sv-abertura__cheio').animate([{opacity: 0}, {opacity: 1}], {duration: 520, delay: 720, easing: 'ease-out', fill: 'both'}),
            q('.sv-abertura__luz').animate([{transform: 'skewX(-20deg) translateX(0)'}, {transform: 'skewX(-20deg) translateX(400px)'}], {duration: 700, delay: 1050, easing: 'cubic-bezier(.4,0,.2,1)', fill: 'both'}),
            q('.sv-abertura__nome').animate([{opacity: 0, letterSpacing: '.9em'}, {opacity: 1, letterSpacing: '.5em'}], {duration: 800, delay: 650, easing: sai, fill: 'both'})
        ];
        var aberto = false;
        function abrir(rapido) {
            if (aberto) return; aberto = true;
            var t = rapido ? .45 : 1, dl = 0;
            anims.forEach(function (a) { if (rapido) a.finish(); });
            q('.sv-abertura__fio').animate([{scale: '1 0'}, {scale: '1 1'}], {duration: 380 * t, easing: sai, fill: 'both'});
            q('.sv-abertura__palco').animate([{opacity: 1, transform: 'scale(1)'}, {opacity: 0, transform: 'scale(1.06)'}], {duration: 420 * t, delay: 180 * t, easing: entra, fill: 'both'});
            h.classList.remove('sv-abrindo'); // a capa começa a entrar por baixo
            var a = q('.sv-abertura__lado--a').animate([{transform: 'translate(0,0)'}, {transform: 'translate(-62%,-28%)'}], {duration: 760 * t, delay: 300 * t + dl, easing: 'cubic-bezier(.65,0,.35,1)', fill: 'both'});
            q('.sv-abertura__lado--b').animate([{transform: 'translate(0,0)'}, {transform: 'translate(62%,28%)'}], {duration: 760 * t, delay: 300 * t + dl, easing: 'cubic-bezier(.65,0,.35,1)', fill: 'both'});
            q('.sv-abertura__fio').animate([{opacity: 1}, {opacity: 0}], {duration: 300 * t, delay: 380 * t, fill: 'forwards'});
            a.finished.then(fim, fim);
        }
        var cedo = setTimeout(function () { abrir(false); }, 1700);
        var pular = function () { clearTimeout(cedo); abrir(true); };
        cena.addEventListener('click', pular);
        ['keydown', 'wheel', 'touchstart'].forEach(function (ev) { addEventListener(ev, pular, {once: true, passive: true}); });
        setTimeout(fim, 4500); // seguro: nunca deixa a cena presa
    }).catch(fim);
})();
</script>
@endpush
