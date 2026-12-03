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
@endphp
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
</style>
