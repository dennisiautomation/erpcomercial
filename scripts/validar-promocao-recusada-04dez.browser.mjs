// Validação no NAVEGADOR do "Salvar promoção" recusado (04/12/2026) — ✅/❌ por item, em ambiente descartável (cópia do banco).
// Monta a promoção A e salva; monta a B com a mesma peça nos mesmos dias (recusada): o que foi montado tem de ficar
// guardado como rascunho, com o motivo na tela; encerrando a A, o mesmo rascunho salva e vira a promoção.
// BASE=http://10.213.93.6 CHROME=... NODE_PATH=... node scripts/validar-promocao-recusada-04dez.browser.mjs
import { createRequire } from 'module';
const require = createRequire(import.meta.url);
const puppeteer = require('puppeteer-core');
const BASE = process.env.BASE || 'http://10.213.93.6';
const PRODUTO = process.env.PRODUTO || 'Biquini Beach Gloss', AVISTA = process.env.AVISTA || '40';
let ok = 0, ruim = 0; const erros = [];
const diz = (c, t, d = '') => { c ? ok++ : ruim++; console.log((c ? '✅ ' : '❌ ') + t + (d ? ' — ' + d : '')); };
const espera = ms => new Promise(r => setTimeout(r, ms));
const b = await puppeteer.launch({ executablePath: process.env.CHROME, args: ['--no-sandbox'] });
const p = await b.newPage();
p.on('pageerror', e => erros.push(e.message));
p.on('dialog', d => { erros.push('alerta: ' + d.message()); d.accept(); });
await p.setViewport({ width: 1440, height: 900 });
await p.goto(BASE + '/login', { waitUntil: 'networkidle0' });
await p.type('input[name=email]', process.env.EMAIL || 'dono-sv@teste.local'); await p.type('input[name=password]', process.env.SENHA || 'teste123');
await Promise.all([p.waitForNavigation(), p.click('button[type=submit]')]);
if (await p.$('form button[type=submit]') && (await p.title()).toLowerCase().includes('unidade')) await Promise.all([p.waitForNavigation(), p.click('form button[type=submit]')]);

const hoje = await p.evaluate(() => new Date(Date.now() - 3 * 3600e3).toISOString().slice(0, 10));
const ir = async n => { await p.click(`#promo-passos button[data-ir="${n}"]`); await espera(400); };
const linha = () => p.evaluate(() => { const s = document.querySelector('[data-cartao-tipo="0"]'); return s ? { cartao: s.value, valor: document.querySelector('[data-valor="0"]').value,
  tipo: document.querySelector('[data-tipo="0"]').value, produto: document.querySelector('#promo-tabela-precos tr td').textContent.trim(), linhas: document.querySelectorAll('[data-cartao-tipo]').length } : null; });
const montar = async nome => {
  await p.goto(BASE + '/app/promocoes/nova', { waitUntil: 'networkidle2' });
  await p.type('#promo-nome, input[name=nome]', nome);
  await p.evaluate(h => { for (const s of ['#promo-inicio', '#promo-fim', 'input[name=data_inicio]', 'input[name=data_fim]']) { const e = document.querySelector(s); if (e) { e.value = h; e.dispatchEvent(new Event('input', { bubbles: true })); e.dispatchEvent(new Event('change', { bubbles: true })); } } }, hoje);
  await ir(2); await p.click('#promo-todas-lojas'); await espera(200);
  await ir(3); const campo = await p.$('#promo-busca, #promo-q, input[type=search]'); await campo.type(PRODUTO); await espera(1800); await p.click('[data-add]'); await espera(300);
  await ir(4); await p.select('[data-tipo="0"]', 'preco'); await p.type('[data-valor="0"]', AVISTA); await espera(200);
  await ir(5);
  await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle2' }), (await p.$('#promo-salvar')).click()]);
  return p.evaluate(() => ({ url: location.pathname, txt: document.body.innerText.replace(/\s+/g, ' ') }));
};

const s = Date.now(), nomeA = 'Teste A ' + s, nomeB = 'Teste B ' + s;
const a = await montar(nomeA);
diz(/\/app\/promocoes\/\d+$/.test(a.url), 'Promoção A salva (a peça fica em promoção hoje)', a.url);
const idA = a.url.split('/').pop();

const r = await montar(nomeB);
const idB = (r.url.match(/\/app\/promocoes\/(\d+)\/editar$/) || [])[1];
diz(!!idB, 'Promoção B recusada volta para o rascunho guardado (não para a tela vazia)', r.url);
diz(r.txt.includes('NÃO está valendo') && r.txt.includes('ficou guardado como rascunho'), 'Tela avisa que NÃO está valendo e que ficou guardado');
diz(r.txt.includes(nomeA) && r.txt.toUpperCase().includes(PRODUTO.toUpperCase()), 'Tela diz o motivo: a peça já está na promoção A');
await espera(8500);
diz(await p.evaluate(() => document.body.innerText.includes('NÃO está valendo')), 'O aviso continua na tela depois de 8 segundos');
let l = await linha();
diz(!!l && l.linhas === 1 && l.tipo === 'preco' && Number(l.valor) === Number(AVISTA) && l.cartao === 'normal', 'Rascunho abre com a peça, o preço digitado e o cartão "Não muda"', JSON.stringify(l));
diz(await p.evaluate(n => document.querySelector('#promo-nome, input[name=nome]').value === n, nomeB), 'Nome da promoção B está no rascunho');

// Lista mostra a B como rascunho
await p.goto(BASE + '/app/promocoes', { waitUntil: 'networkidle2' });
diz(await p.evaluate(n => [...document.querySelectorAll('tr')].some(t => t.innerText.includes(n) && /Rascunho/.test(t.innerText)), nomeB), 'Lista de promoções mostra a B como Rascunho');
// Encerra a A (o motivo da recusa) e salva o rascunho de novo
const enc = await p.evaluate(async id => { const t = document.querySelector('meta[name=csrf-token]')?.content || document.querySelector('input[name=_token]')?.value;
  const f = await fetch('/app/promocoes/' + id + '/encerrar', { method: 'POST', headers: { 'X-CSRF-TOKEN': t, 'Content-Type': 'application/x-www-form-urlencoded' }, body: '_token=' + encodeURIComponent(t) }); return f.status; }, idA);
diz(enc === 200, 'Promoção A encerrada', 'HTTP ' + enc);
await p.goto(BASE + '/app/promocoes/' + idB + '/editar', { waitUntil: 'networkidle2' });
await ir(5);
await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle2' }), (await p.$('#promo-salvar')).click()]);
const fim = await p.evaluate(() => ({ url: location.pathname, txt: document.body.innerText.replace(/\s+/g, ' ') }));
diz(fim.url === '/app/promocoes/' + idB && fim.txt.includes(nomeB) && !/Rascunho/.test(fim.txt.slice(0, 600)), 'Sem o motivo da recusa, o MESMO rascunho salva e vira a promoção', fim.url);
diz(erros.length === 0, 'Nenhum erro de JavaScript nem alerta', erros.join(' | '));
console.log('IDS=' + idA + ',' + idB);
console.log(`----\n${ok} ✅ / ${ruim} ❌`);
await b.close(); process.exit(ruim ? 1 : 0);
