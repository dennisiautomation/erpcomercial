// Validação no NAVEGADOR do cartão da promoção (04/12/2026) — ✅/❌ por item, em ambiente descartável (cópia do banco).
// Produto novo entra com o cartão "Não muda"; a promoção salva baixa só o à vista; o PDV cobra o cartão normal.
// BASE=http://10.213.93.6 CHROME=... NODE_PATH=... node scripts/validar-promocao-cartao-04dez.browser.mjs
import { createRequire } from 'module';
const require = createRequire(import.meta.url);
const puppeteer = require('puppeteer-core');
const BASE = process.env.BASE || 'http://10.213.93.6';
// MODO=padrao (não mexe no cartão) | regra (escolhe "Regra da loja"); PRODUTO/CODIGO = peça usada; AVISTA = preço da promoção
const MODO = process.env.MODO || 'padrao', PRODUTO = process.env.PRODUTO || 'Biquini Beach Gloss', CODIGO = process.env.CODIGO || '000008', AVISTA = process.env.AVISTA || '40';
const brl = v => 'R$ ' + Number(v).toLocaleString('pt-BR', { minimumFractionDigits: 2 });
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

await p.goto(BASE + '/app/promocoes/nova', { waitUntil: 'networkidle2' });
const nome = 'Teste navegador ' + Date.now();
const hoje = await p.evaluate(() => new Date(Date.now() - 3 * 3600e3).toISOString().slice(0, 10));
// passo 1
await p.type('#promo-nome, input[name=nome]', nome);
await p.evaluate(h => { for (const s of ['#promo-inicio', '#promo-fim', 'input[name=data_inicio]', 'input[name=data_fim]']) { const e = document.querySelector(s); if (e) { e.value = h; e.dispatchEvent(new Event('input', { bubbles: true })); e.dispatchEvent(new Event('change', { bubbles: true })); } } }, hoje);
const ir = async n => { await p.click(`#promo-passos button[data-ir="${n}"]`); await espera(400); };
// passo 2: todas as lojas
await ir(2); await p.click('#promo-todas-lojas'); await espera(200);
// passo 3: busca o Biquini Beach Gloss (R$ 50 / R$ 55 no cartão) e adiciona
await ir(3);
const campo = await p.$('#promo-busca, #promo-q, input[type=search]');
await campo.type(PRODUTO); await espera(1800);
await p.click('[data-add]'); await espera(300);
// passo 4
await ir(4);
const l = () => p.evaluate(() => { const s = document.querySelector('[data-cartao-tipo="0"]'); return { tipo: s.value, rotulo: s.selectedOptions[0].textContent, opcoes: [...s.options].map(o => o.textContent).join('|'),
  valorDesligado: document.querySelector('[data-cartao-valor="0"]').disabled, fica: document.querySelector('[data-cartao-final="0"]').textContent.trim(),
  normal: document.querySelector('#promo-tabela-precos tr td:nth-child(6)').textContent.trim(), produto: document.querySelector('#promo-tabela-precos tr td').textContent.trim() }; });
let a = await l();
const NORMAL = Number(a.normal.replace(/[^0-9,]/g, '').replace(',', '.'));
diz(a.tipo === 'normal' && a.rotulo === 'Não muda', 'Produto novo entra com o cartão em "Não muda"', a.produto + ' → ' + a.rotulo + ' (' + a.opcoes + ')');
diz(a.valorDesligado && a.fica === a.normal, 'Cartão "Fica por" = preço normal do cartão', a.fica + ' × normal ' + a.normal);
await p.select('[data-tipo="0"]', 'preco'); await p.type('[data-valor="0"]', AVISTA); await espera(200);
a = await l();
diz(a.fica === a.normal && a.tipo === 'normal', 'Digitar o à vista não mexe no cartão', a.fica);
await p.click('#promo-cartao-regra'); await espera(200); a = await l();
diz(a.tipo === '' && /regra da loja/.test(a.fica), 'Botão "regra da loja em todos" troca', a.fica);
await p.click('#promo-cartao-normal'); await espera(200); a = await l();
diz(a.tipo === 'normal' && a.fica === a.normal, 'Botão "Cartão não muda em todos" volta', a.fica);
if (MODO === 'regra') { await p.select('[data-cartao-tipo="0"]', ''); await espera(200); a = await l(); diz(a.tipo === '', 'Escolhi "Regra da loja" no cartão', a.fica); }
// passo 5 e salvar
await ir(5);
const rev = await p.evaluate(() => document.querySelector('#promo-revisao').innerText.replace(/\s+/g, ' '));
diz(rev.includes(brl(AVISTA)), 'Revisão mostra o à vista ' + brl(AVISTA), rev.slice(-200));
const salvar = await p.$('#promo-salvar');
await Promise.all([p.waitForNavigation({ waitUntil: 'networkidle2' }), salvar.click()]);
const det = await p.evaluate(() => ({ url: location.pathname, txt: document.body.innerText.replace(/\s+/g, ' ') }));
diz(/\/app\/promocoes\/\d+$/.test(det.url) && det.txt.includes(nome), 'Salvou e abriu o detalhe', det.url);
// PDV: o que o caixa recebe ao bipar a peça (é o que ele cobra em cada forma)
const pdv = await p.evaluate(async c => { const r = await fetch('/app/pdv/produto/' + c, { headers: { Accept: 'application/json' } }); const j = await r.json(); return j[0] || j; }, CODIGO);
const pr = pdv.precos || {};
diz(Number(pr.dinheiro_pix) === Number(AVISTA), 'PDV: Dinheiro/PIX = preço da promoção', JSON.stringify(pr));
diz(Number(pr.credito) === NORMAL && Number(pr.debito) === NORMAL, 'PDV: Débito e Crédito = preço normal do cartão (' + brl(NORMAL) + ')', 'débito ' + pr.debito + ' · crédito ' + pr.credito);
diz(!!pdv.promocao, 'PDV avisa a promoção', String(pdv.promocao));
diz(erros.length === 0, 'Nenhum erro de JavaScript nem alerta', erros.join(' | '));
console.log('ID=' + det.url.split('/').pop());
console.log(`----\n${ok} ✅ / ${ruim} ❌`);
await b.close(); process.exit(ruim ? 1 : 0);
