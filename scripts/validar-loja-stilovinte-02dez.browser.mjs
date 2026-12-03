// Validação no NAVEGADOR da loja da STILO VINTE (02/12/2026) — ✅/❌ por item, no ambiente descartável
// (~/erp-validacao/loja-stilovinte-02dez/ambiente.sh: cópia do banco, rede sem saída; a STILO preparada por preparar.php marcar).
// BASE=http://10.213.93.4 CHROME=... NODE_PATH=... node scripts/validar-loja-stilovinte-02dez.browser.mjs
import { createRequire } from 'module';
const require = createRequire(import.meta.url);
const puppeteer = require('puppeteer-core');
const BASE = process.env.BASE || 'http://10.213.93.4', L = '/loja/' + (process.env.SLUG || 'stilo-vinte');
let ok = 0, ruim = 0; const erros = [];
const diz = (c, t, d = '') => { c ? ok++ : ruim++; console.log((c ? '✅ ' : '❌ ') + t + (d ? ' — ' + d : '')); };
const espera = ms => new Promise(r => setTimeout(r, ms));
const b = await puppeteer.launch({ executablePath: process.env.CHROME, args: ['--no-sandbox'] });

// 1. público, sem entrar no ERP: a loja está fora do ar
const anon = await (await b.createBrowserContext()).newPage();
const r0 = await anon.goto(BASE + L, { waitUntil: 'domcontentloaded' });
diz(r0.status() === 503, 'Público sem login não vê a loja (fora do ar)', 'status ' + r0.status());

const p = await b.newPage();
p.on('pageerror', e => erros.push(e.message));
await p.setViewport({ width: 1366, height: 900 });
await p.goto(BASE + '/login', { waitUntil: 'networkidle0' });
await p.type('input[name=email]', process.env.EMAIL || 'dono-sv@teste.local'); await p.type('input[name=password]', process.env.SENHA || 'teste123');
await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
if (await p.$('form button[type=submit]') && (await p.title()).toLowerCase().includes('unidade')) await Promise.all([p.waitForNavigation(), p.click('form button[type=submit]')]);

// 2. página inicial com o modelo
await p.goto(BASE + L, { waitUntil: 'networkidle2' }); await espera(1600);
const ini = await p.evaluate(() => ({ modelo: document.body.dataset.modelo, logo: (document.querySelector('.lj-topo .lj-marca img') || {}).src || '', slides: document.querySelectorAll('.lj-slide').length,
  h1: (document.querySelector('.lj-slide h1') || {}).textContent, fonte: getComputedStyle(document.querySelector('.lj-slide h1')).fontFamily, topo: getComputedStyle(document.querySelector('.lj-topo')).backgroundColor,
  marca: getComputedStyle(document.querySelector('.lj-slide'), '::after').backgroundImage }));
diz(ini.modelo === 'stilovinte', 'Página usa o modelo exclusivo', ini.modelo);
diz(/stilovinte-logo-dourada\.png/.test(ini.logo), 'Logo dourado no topo');
diz(ini.topo === 'rgb(235, 155, 184)', 'Topo no rosa da marca', ini.topo);
diz(ini.slides === 3 && ini.h1 === 'Moda, amor e preço' && /Bodoni/.test(ini.fonte), 'Capa com 3 telas, título em Bodoni', ini.h1);
diz(/stilovinte-marca\.svg/.test(ini.marca), 'Monograma SV na capa (vetor)');
const marcaOk = await p.evaluate(async () => { const m = getComputedStyle(document.querySelector('.lj-slide'), '::after').backgroundImage.match(/url\("(.+?)"\)/); const r = await fetch(m[1]); return r.status; });
diz(marcaOk === 200, 'Arquivo do monograma abre', 'status ' + marcaOk);

// 3. mapa das lojas
await p.evaluate(async () => { for (let y = 0; y < document.body.scrollHeight; y += 300) { window.scrollTo(0, y); await new Promise(r => setTimeout(r, 120)); } });
await p.waitForSelector('.lj-pino', { timeout: 15000 }).catch(() => {});
await espera(1500);
const mapa = await p.evaluate(() => ({ pinos: document.querySelectorAll('.lj-pino').length, lojas: document.querySelectorAll('[data-lj-mapa-loja]').length, azulejos: document.querySelectorAll('.leaflet-tile-loaded').length,
  selos: document.querySelectorAll('.lj-mapa__selo').length, nomes: [...document.querySelectorAll('[data-lj-mapa-loja] h3')].map(h => h.textContent.trim()) }));
diz(mapa.lojas === 7 && mapa.pinos === 7, 'Mapa com as 7 lojas que aparecem no site (o Outlet ficou de fora)', JSON.stringify({ lojas: mapa.lojas, pinos: mapa.pinos }));
diz(mapa.azulejos > 0, 'Mapa desenhado', mapa.azulejos + ' quadradinhos');
diz(mapa.selos === 6, '6 lojas com o selo de retirada', String(mapa.selos));
diz(mapa.nomes.includes('Riverside Shopping') && !mapa.nomes.includes('05 Prime Filial'), 'Nome do site no lugar do nome interno', mapa.nomes.join(' | '));
await p.evaluate(() => { const b = [...document.querySelectorAll('[data-lj-mapa-foco]')].find(x => x.textContent.trim() === 'Riverside Shopping'); b.scrollIntoView({ block: 'center', behavior: 'instant' }); b.click(); });
await espera(1500);
const foco = await p.evaluate(() => ({ ativa: (document.querySelector('[data-lj-mapa-loja][data-ativa] h3') || {}).textContent, balao: (document.querySelector('.leaflet-popup-content strong') || {}).textContent }));
diz(foco.ativa?.trim() === 'Riverside Shopping' && foco.balao === 'Riverside Shopping', 'Clicar na loja leva o mapa até ela', JSON.stringify(foco));

// 4. painel: marcar o ponto de uma loja e salvar
await p.goto(BASE + '/app/loja-online/lojas-fisicas', { waitUntil: 'networkidle2' }); await espera(1500);
const antes = await p.$eval('.lf-loja[data-loja="17"] [data-lf-lat]', i => i.value);
await p.click('.lf-loja[data-loja="17"] [data-lf-escolher]'); await espera(900);
const caixa = await (await p.$('#lfMapa')).boundingBox();
await p.mouse.click(caixa.x + caixa.width * 0.62, caixa.y + caixa.height * 0.4); await espera(500);
const depois = await p.$eval('.lf-loja[data-loja="17"] [data-lf-lat]', i => i.value);
diz(depois !== '' && depois !== antes, 'Painel: clicar no mapa muda o ponto da loja escolhida', antes + ' → ' + depois);
await p.$eval('#lf-hor-17', i => { i.value = 'Seg a sáb, 8h às 18h (teste)'; });
await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle2' }), p.click('#formLojas button[type=submit]')]);
const salvo = await p.evaluate(() => ({ aviso: document.body.innerText.includes('Lojas físicas salvas'), lat: document.querySelector('.lf-loja[data-loja="17"] [data-lf-lat]').value, hor: document.querySelector('#lf-hor-17').value }));
diz(salvo.aviso && Math.abs(Number(salvo.lat) - Number(depois)) < 0.00001 && salvo.hor.includes('(teste)'), 'Painel: salvar grava o ponto e o horário', JSON.stringify(salvo));
await p.goto(BASE + L, { waitUntil: 'networkidle2' });
diz(await p.evaluate(() => document.body.innerText.includes('Seg a sáb, 8h às 18h (teste)')), 'O horário salvo aparece na loja');

// 5. compra com retirada no Riverside
await p.goto(BASE + L + '/produtos', { waitUntil: 'networkidle2' });
const links = await p.$$eval('.lj-card__nome', as => as.slice(0, 2).map(a => a.href));
for (const h of links) { await p.goto(h, { waitUntil: 'networkidle2' }); const bt = await p.$('form[data-lj-add] button[type=submit]:not([disabled])'); if (bt) { await bt.click(); await espera(1100); } }
const retire = await p.evaluate(() => { const li = [...document.querySelectorAll('.lj-garantias li')].find(l => l.textContent.includes('Retire na loja')); return li ? li.textContent.replace(/\s+/g, ' ').trim() : ''; });
diz(/Retire na loja .*em /.test(retire), 'Página do produto diz em quais lojas dá para retirar', retire.slice(0, 110));
await p.goto(BASE + L + '/finalizar', { waitUntil: 'networkidle2' });
await p.click('input[name=entrega][value=retirada]'); await espera(400);
const lista = await p.$$eval('.lj-retirar__loja', ls => ls.map(l => ({ nome: l.querySelector('strong').textContent.trim(), ok: !l.hasAttribute('data-indisponivel'), id: l.querySelector('input').value })));
diz(lista.length === 6 && !(await p.$eval('[data-lj-retirar]', e => e.hidden)), 'Fechamento lista as 6 lojas de retirada', lista.map(l => l.nome + (l.ok ? '' : ' (sem a peça)')).join(' | '));
const alvo = lista.find(l => l.nome === 'Riverside Shopping' && l.ok) || lista.find(l => l.ok);
await p.type('#f-nome', 'Cliente de Teste'); await p.type('#f-tel', '86988887777');
if (await p.$('#f-doc[required]')) await p.type('#f-doc', '52998224725'); // a STILO pede CPF no cadastro (número de teste)
// sem escolher a loja: não fecha
await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle2' }), p.click('[data-lj-enviar]')]);
diz(p.url().endsWith('/finalizar') && await p.evaluate(() => document.body.innerText.includes('Escolha em qual loja você vai retirar')), 'Sem escolher a loja o pedido não fecha e a tela explica');
await p.click('input[name=entrega][value=retirada]'); await espera(300);
await p.click(`input[name=retirada_unidade_id][value="${alvo.id}"]`);
const pg = await p.$('input[name=pagamento][value=combinar]'); if (pg) await pg.click();
await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle2' }), p.click('[data-lj-enviar]')]);
const ped = await p.evaluate(() => ({ url: location.pathname, texto: document.body.innerText, erros: [...document.querySelectorAll('.lj-erro, .lj-aviso--erro')].map(e => e.textContent.trim()) }));
if (ped.erros.length) console.log('   a tela disse:', ped.erros.join(' | '));
diz(/\/pedido\/[a-z0-9]{32}$/.test(ped.url) && ped.texto.includes(alvo.nome), 'Pedido fechado mostra a loja escolhida para retirar', alvo.nome);
console.log('PEDIDO_TOKEN=' + ped.url.split('/').pop() + ' UNIDADE=' + alvo.id);

// 6. celular: sem rolagem lateral
await p.setViewport({ width: 390, height: 844, deviceScaleFactor: 2 });
for (const [u, n] of [[L, 'início'], [L + '/produtos', 'lista'], [L + '/carrinho', 'carrinho'], ['/app/loja-online/lojas-fisicas', 'painel Lojas físicas']]) {
  await p.goto(BASE + u, { waitUntil: 'networkidle2' }); await espera(700);
  const lat = await p.evaluate(() => document.documentElement.scrollWidth - window.innerWidth);
  diz(lat <= 1, 'Celular 390 px sem rolagem lateral: ' + n, lat > 1 ? 'sobra ' + lat + ' px' : '');
}
diz(erros.length === 0, 'Nenhum erro de JavaScript', erros.slice(0, 3).join(' | '));
console.log('----\n' + ok + ' ✅ / ' + ruim + ' ❌');
await b.close();
process.exit(ruim ? 1 : 0);
