// Capturas da loja da STILO VINTE (02/12/2026) no ambiente descartável (~/erp-validacao/loja-stilovinte-02dez/ambiente.sh).
// BASE=http://10.213.93.4 CHROME=... NODE_PATH=... PRINTS=pasta [SO=topo,inicio,mapa,painel,compra] node scripts/loja-stilovinte-capturas.mjs
// Movimento LIGADO (como o visitante vê) e rolagem devagar: a entrada das fileiras só dispara com a seção parada na tela.
import { createRequire } from 'module';
const require = createRequire(import.meta.url);
const puppeteer = require('puppeteer-core');
const BASE = process.env.BASE || 'http://10.213.93.4';
const OUT = process.env.PRINTS || '/home/ubuntu/erp-validacao/loja-stilovinte-02dez';
const SLUG = process.env.SLUG || 'stilo-vinte';
const L = '/loja/' + SLUG;
const b = await puppeteer.launch({ executablePath: process.env.CHROME, args: ['--no-sandbox'] });
const p = await b.newPage();
const erros = [];
p.on('pageerror', e => erros.push(e.message));
const espera = ms => new Promise(r => setTimeout(r, ms));
await p.setViewport({ width: 1366, height: 900 });
await p.goto(BASE + '/login', { waitUntil: 'networkidle0' });
await p.type('input[name=email]', process.env.EMAIL || 'dono-sv@teste.local');
await p.type('input[name=password]', process.env.SENHA || 'teste123');
await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
// dono de empresa com várias lojas cai na escolha da unidade: entra na primeira
if (await p.$('form button[type=submit]') && (await p.title()).toLowerCase().includes('unidade')) await Promise.all([p.waitForNavigation(), p.click('form button[type=submit]')]);

const abrir = async (url, largura, alto) => {
  await p.setViewport({ width: largura, height: alto, deviceScaleFactor: largura < 500 ? 2 : 1 });
  await p.goto(BASE + url, { waitUntil: 'networkidle2' });
  await p.evaluate(() => { const b = document.querySelector('[data-lj-cookies] button, .lj-cookies button'); if (b) b.click(); });
};
const rolar = async () => {
  await p.evaluate(async () => { for (let y = 0; y < document.body.scrollHeight; y += 250) { window.scrollTo(0, y); await new Promise(r => setTimeout(r, 260)); } });
  await espera(2500); // quadradinhos do mapa
  await p.evaluate(() => window.scrollTo(0, 0)); await espera(500);
};
const foto = async (nome, inteira = false) => {
  const lateral = await p.evaluate(() => document.documentElement.scrollWidth > window.innerWidth + 1);
  if (inteira) { // página inteira: a janela cresce ANTES e espera — o redimensionar reinicia a animação da capa
    const v = p.viewport(); const alt = await p.evaluate(() => document.documentElement.scrollHeight);
    await p.setViewport({ ...v, height: Math.min(alt, 12000) }); await espera(2200);
    await p.screenshot({ path: `${OUT}/${nome}.jpg`, quality: 76, type: 'jpeg' });
    await p.setViewport(v);
  } else await p.screenshot({ path: `${OUT}/${nome}.jpg`, quality: 76, type: 'jpeg' });
  console.log(nome, lateral ? '❌ ROLAGEM LATERAL' : '✅ sem rolagem lateral');
};
const naTela = async sel => { await p.evaluate(s => { const e = document.querySelector(s); if (e) window.scrollTo({ top: e.getBoundingClientRect().top + window.scrollY - 20, behavior: 'instant' }); }, sel); await espera(2600); };

for (const alvo of (process.env.SO || 'topo,inicio,mapa,painel').split(',')) {
  for (const [w, h, rot] of [[1366, 900, 'computador'], [390, 844, 'celular']]) {
    if (alvo === 'topo') { await abrir(L, w, h); await espera(1800); await foto('topo-' + rot); }
    if (alvo === 'inicio') { await abrir(L, w, h); await rolar(); await foto('inicio-' + rot, true); }
    if (alvo === 'mapa') {
      await abrir(L, w, h); await rolar(); await naTela('[data-lj-mapa]'); await foto('mapa-' + rot);
      const tem = await p.evaluate(() => ({ pinos: document.querySelectorAll('.lj-pino').length, azulejos: document.querySelectorAll('.leaflet-tile-loaded').length, lojas: document.querySelectorAll('[data-lj-mapa-loja]').length }));
      console.log('  mapa', rot, JSON.stringify(tem), tem.pinos > 0 && tem.azulejos > 0 ? '✅' : '❌');
      if (rot === 'computador') { await p.click('[data-lj-mapa-foco]:nth-of-type(1)'); await espera(1800); await foto('mapa-loja-escolhida'); }
    }
    if (alvo === 'painel') { await abrir('/app/loja-online/lojas-fisicas', w, h); await espera(2500); await foto('painel-lojas-fisicas-' + rot, rot === 'celular'); }
    if (alvo === 'compra') {
      await abrir(L + '/produtos', w, h); await espera(900); await foto('produtos-' + rot);
      const links = await p.$$eval('.lj-card__nome', as => as.slice(0, 2).map(a => a.getAttribute('href')));
      for (const href of links) {
        await p.goto(new URL(href, BASE).href, { waitUntil: 'networkidle2' });
        if (href === links[0]) { await espera(600); await foto('produto-' + rot); }
        const botao = await p.$('form[data-lj-add] button[type=submit]:not([disabled]), [data-lj-comprar]:not([disabled])');
        if (botao) { await botao.click(); await espera(1200); }
      }
      await abrir(L + '/carrinho', w, h); await espera(600); await foto('carrinho-' + rot);
      await abrir(L + '/finalizar', w, h);
      const r = await p.$('input[name=entrega][value=retirada]'); if (r) { await r.click(); await espera(500); }
      await naTela('[data-lj-retirar]'); await foto('finalizar-retirada-' + rot);
      const lojas = await p.$$eval('.lj-retirar__loja', ls => ls.map(l => ({ nome: l.querySelector('strong').textContent.trim(), ok: !l.hasAttribute('data-indisponivel') })));
      console.log('  retirada', rot, JSON.stringify(lojas));
    }
  }
}
console.log('erros JS:', erros.length ? erros : 'nenhum');
await b.close();
