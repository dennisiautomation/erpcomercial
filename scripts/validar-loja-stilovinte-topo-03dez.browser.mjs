// Validação no NAVEGADOR das duas versões do TOPO da STILO VINTE (03/12/2026) — ✅/❌ por item, no ambiente descartável sv-*.
// A troca é feita PELO EDITOR (Editor visual → Formas → "Topo da página"), como a lojista vai fazer; no fim descarta o rascunho.
// BASE=http://10.213.93.4 CHROME=... NODE_PATH=... node scripts/validar-loja-stilovinte-topo-03dez.browser.mjs
import { createRequire } from 'module';
const require = createRequire(import.meta.url);
const puppeteer = require('puppeteer-core');
const BASE = process.env.BASE || 'http://10.213.93.4', L = '/loja/' + (process.env.SLUG || 'stilo-vinte');
let ok = 0, ruim = 0; const erros = [];
const diz = (c, t, d = '') => { c ? ok++ : ruim++; console.log((c ? '✅ ' : '❌ ') + t + (d ? ' — ' + d : '')); };
const espera = ms => new Promise(r => setTimeout(r, ms));
const b = await puppeteer.launch({ executablePath: process.env.CHROME, args: ['--no-sandbox'] });
const p = await b.newPage();
p.on('pageerror', e => erros.push(e.message));
await p.setViewport({ width: 1366, height: 900 });
await p.goto(BASE + '/login', { waitUntil: 'networkidle0' });
await p.type('input[name=email]', process.env.EMAIL || 'dono-sv@teste.local'); await p.type('input[name=password]', process.env.SENHA || 'teste123');
await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
if (await p.$('form button[type=submit]') && (await p.title()).toLowerCase().includes('unidade')) await Promise.all([p.waitForNavigation(), p.click('form button[type=submit]')]);

const topo = async (url) => { await p.goto(BASE + url, { waitUntil: 'networkidle2' }); await espera(1700);
  return p.evaluate(() => { const cs = s => getComputedStyle(document.querySelector(s)); const img = document.querySelector('.lj-topo .lj-marca img'); const sl = document.querySelector('.lj-slide');
    return { versao: document.body.dataset.topo, topo: cs('.lj-topo').backgroundColor, nav: cs('.lj-topo__nav').backgroundColor, capa: cs('.lj-slide').backgroundColor, logo: getComputedStyle(img).content,
      alinhado: cs('.lj-slide__dentro').textAlign, h1: cs('.lj-slide h1').color, h1Visivel: cs('.lj-slide h1').opacity, botao: cs('.lj-slide .lj-btn').backgroundColor,
      lateral: document.documentElement.scrollWidth - window.innerWidth, tituloLargura: document.querySelector('.lj-slide h1').getBoundingClientRect().width, capaLargura: sl.getBoundingClientRect().width }; }); };

// 1. versão 1 (o que está publicado na cópia)
const v1 = await topo(L);
diz(v1.versao === 'rosa' && v1.topo === 'rgb(235, 155, 184)' && v1.capa === 'rgb(235, 155, 184)', 'Versão 1 continua igual: topo e capa no rosa', JSON.stringify({ topo: v1.topo, capa: v1.capa }));
diz(v1.logo === 'normal' || v1.logo === 'none', 'Versão 1 usa o logo dourado do tema', v1.logo);

// 2. editor: a opção existe e é a primeira das Formas
await p.goto(BASE + '/app/loja-online/editor', { waitUntil: 'networkidle2' }); await espera(1200);
const ed = await p.evaluate(() => { const s = document.querySelector('#ed_topo'); const rot = document.querySelector('label[for=ed_topo]');
  return s ? { rotulo: rot && rot.textContent, opcoes: [...s.options].map(o => o.value + '=' + o.textContent), valor: s.value, primeiro: document.querySelector('#edFormas select').id } : null; });
diz(!!ed && ed.rotulo === 'Topo da página' && ed.opcoes.length === 2 && ed.valor === 'rosa', 'Editor mostra "Topo da página" com as 2 versões', ed ? ed.opcoes.join(' | ') : 'não achei o campo');
diz(!!ed && ed.primeiro === 'ed_topo', 'A escolha do topo é a primeira das Formas');

// 3. escolher a versão 2: o rascunho salva sozinho e a prévia do editor muda
const blocosAntes = await p.evaluate(() => fetch(location.origin + '/loja/stilo-vinte?rascunho=1').then(r => r.text()).then(t => (t.match(/class="lj-secao/g) || []).length));
// (03/12, depois do pedido do Dennis "cadê a segunda versão?") a escolha também fica na aba MODELO, embaixo do cartão do modelo em uso
const aba = await p.evaluate(() => { const g = document.querySelector('#edModelos .ed-versoes'); return g ? { visivel: g.getBoundingClientRect().height > 0, botoes: [...g.querySelectorAll('.ed-versao')].map(b => b.dataset.versao + '=' + b.getAttribute('aria-checked')),
  depoisDoModeloEmUso: g.previousElementSibling && g.previousElementSibling.getAttribute('aria-pressed') === 'true' } : null; });
diz(!!aba && aba.visivel && aba.botoes.join(',') === 'topo:rosa=true,topo:vinho=false' && aba.depoisDoModeloEmUso, 'Aba Modelo mostra as 2 versões embaixo do modelo em uso', aba ? aba.botoes.join(' | ') : 'não achei');
await p.click('#edModelos [data-versao="topo:vinho"]'); await espera(2600);
const sinc = await p.evaluate(() => ({ select: document.querySelector('#ed_topo').value, marcado: document.querySelector('#edModelos [data-versao="topo:vinho"]').getAttribute('aria-checked') }));
diz(sinc.select === 'vinho' && sinc.marcado === 'true', 'Clicar na versão 2 na aba Modelo marca e acerta o campo das Formas', JSON.stringify(sinc));
if (process.env.PRINTS) await p.screenshot({ path: process.env.PRINTS + '/editor-aba-modelo-versoes.jpg', quality: 82, type: 'jpeg' });
const v2 = await topo(L + '?rascunho=1');
diz(v2.versao === 'vinho', 'Prévia do rascunho passa para a versão 2', v2.versao);
diz(v2.topo === 'rgb(255, 250, 251)' && v2.nav === 'rgb(90, 20, 40)', 'Versão 2: cabeçalho claro e barra de categorias vinho', JSON.stringify({ topo: v2.topo, nav: v2.nav }));
diz(/stilovinte-logo-vinho\.png/.test(v2.logo), 'Versão 2: logo em vinho no cabeçalho claro', v2.logo.slice(-40));
diz(v2.capa === 'rgb(74, 16, 33)' && v2.alinhado === 'center', 'Versão 2: capa vinho com o texto no centro', JSON.stringify({ capa: v2.capa, alinhado: v2.alinhado }));
diz(v2.h1 === 'rgb(255, 247, 240)' && v2.h1Visivel === '1' && v2.botao === 'rgb(244, 223, 174)', 'Versão 2: título claro visível e botão dourado', JSON.stringify({ h1: v2.h1, botao: v2.botao }));
const logoAbre = await p.evaluate(async () => { const m = getComputedStyle(document.querySelector('.lj-topo .lj-marca img')).content.match(/url\("(.+?)"\)/); return m ? (await fetch(m[1])).status : 0; });
diz(logoAbre === 200, 'Arquivo do logo em vinho abre', 'status ' + logoAbre);
const blocosDepois = await p.evaluate(() => (document.documentElement.innerHTML.match(/class="lj-secao/g) || []).length);
diz(blocosAntes === blocosDepois && blocosDepois > 0, 'A página montada não muda ao trocar o topo', blocosAntes + ' → ' + blocosDepois + ' seções');
const pub = await topo(L);
diz(pub.versao === 'rosa', 'Sem publicar, a loja segue na versão 1', pub.versao);

// 3b. o logo não encosta na busca nem nos botões, nas larguras da prévia do editor e de notebook
for (const w of [1024, 1100, 1170, 1240, 1366]) {
  await p.setViewport({ width: w, height: 800 });
  for (const [u, n] of [[L, 'versão 1'], [L + '?rascunho=1', 'versão 2']]) {
    await p.goto(BASE + u, { waitUntil: 'networkidle2' });
    const r = await p.evaluate(() => { const q = s => { const x = document.querySelector(s).getBoundingClientRect(); return [x.left, x.right]; }; const l = q('.lj-topo .lj-marca'), a = q('.lj-topo .lj-acoes'), b = q('.lj-topo .lj-busca'); return { acoes: l[1] - a[0], busca: b[1] - l[0] }; });
    diz(r.acoes <= 0 && r.busca <= 0, 'Cabeçalho ' + w + ' px, ' + n + ': logo livre da busca e dos botões', r.acoes > 0 ? 'logo sobre os botões ' + Math.round(r.acoes) + ' px' : (r.busca > 0 ? 'busca sobre o logo' : ''));
  }
}
await p.setViewport({ width: 1366, height: 900 });

// 4. celular: versão 2 sem rolagem lateral e com o título dentro da tela
await p.setViewport({ width: 390, height: 844, deviceScaleFactor: 2 });
const c2 = await topo(L + '?rascunho=1');
diz(c2.lateral <= 1 && c2.tituloLargura <= c2.capaLargura, 'Celular 390 px: versão 2 sem rolagem lateral', c2.lateral > 1 ? 'sobra ' + c2.lateral + ' px' : '');
const c1 = await topo(L);
diz(c1.lateral <= 1, 'Celular 390 px: versão 1 sem rolagem lateral');
await p.setViewport({ width: 1366, height: 900 });

// 5. volta ao que estava: descarta o rascunho
await p.goto(BASE + '/app/loja-online/editor', { waitUntil: 'networkidle2' });
const desc = await p.evaluate(async () => { const r = await fetch('/app/loja-online/editor/descartar', { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json' } }); return r.status; });
const fim = await topo(L + '?rascunho=1');
diz(desc === 200 && fim.versao === 'rosa', 'Descartar o rascunho volta para a versão 1', 'status ' + desc + ', ' + fim.versao);
diz(erros.length === 0, 'Nenhum erro de JavaScript', erros.slice(0, 3).join(' | '));
console.log('----\n' + ok + ' ✅ / ' + ruim + ' ❌');
await b.close();
process.exit(ruim ? 1 : 0);
