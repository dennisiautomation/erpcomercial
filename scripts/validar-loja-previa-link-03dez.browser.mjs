import { createRequire } from 'module'; import fs from 'fs';
const require = createRequire(import.meta.url);
const puppeteer = require('puppeteer-core');
const L = JSON.parse(fs.readFileSync(process.env.LINKS, 'utf8'));
let ok = 0, ruim = 0; const diz = (c, t, d = '') => { c ? ok++ : ruim++; console.log((c ? '✅ ' : '❌ ') + t + (d ? ' — ' + d : '')); };
const b = await puppeteer.launch({ executablePath: process.env.CHROME, args: ['--no-sandbox'] });
const erros = [];
for (const [nome, link, versao, largura] of [['versão 1', L.v1, 'rosa', 1366], ['versão 2', L.v2, 'vinho', 1366], ['versão 2 no celular', L.v2, 'vinho', 390], ['versão 1 no celular', L.v1, 'rosa', 390]]) {
  const ctx = await b.createBrowserContext(); const p = await ctx.newPage(); p.on('pageerror', e => erros.push(e.message));
  await p.setViewport({ width: largura, height: 844, deviceScaleFactor: largura < 500 ? 2 : 1 });
  const semLink = await p.goto(new URL(link).origin + new URL(link).pathname, { waitUntil: 'domcontentloaded' });
  if (largura === 1366) diz(semLink.status() === 503, nome + ': sem o link, quem não tem login não vê a loja', 'status ' + semLink.status());
  const r = await p.goto(link, { waitUntil: 'networkidle2' }); await new Promise(x => setTimeout(x, 1800));
  const d = await p.evaluate(() => ({ topo: document.body.dataset.topo, faixa: (document.querySelector('.lj-previa') || {}).textContent || '', lateral: document.documentElement.scrollWidth - innerWidth, robos: (document.querySelector('meta[name=robots]') || {}).content }));
  diz(r.status() === 200 && d.topo === versao, nome + ': o link abre sem login na versão certa', d.topo);
  diz(/Prévia da loja/.test(d.faixa) && /Você está vendo: Versão/.test(d.faixa) && !/logado no ERP/.test(d.faixa), nome + ': a faixa explica que é prévia e qual versão', d.faixa.trim().slice(0, 90));
  diz(d.lateral <= 1 && /noindex/.test(d.robos || ''), nome + ': sem rolagem lateral e fora dos buscadores');
  if (process.env.PRINTS) await p.screenshot({ path: `${process.env.PRINTS}/previa-link-${versao}-${largura}.jpg`, quality: 78, type: 'jpeg' });
  if (largura === 1366) {
    await p.goto(new URL(link).origin + new URL(link).pathname + '/produtos', { waitUntil: 'networkidle2' });
    diz(await p.evaluate(v => document.body.dataset.topo === v, versao), nome + ': passear pelas páginas continua na mesma versão');
    const st = await p.evaluate(async () => { const r = await fetch(location.pathname.replace('/produtos', '/contato'), { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, 'Accept': 'application/json', 'Content-Type': 'application/json' }, body: JSON.stringify({ email: 'x@y.com', aceite: 1 }) }); return r.status; });
    diz(st === 403, nome + ': a prévia não grava cadastro (novidades por e-mail)', 'status ' + st);
  }
  await ctx.close();
}
diz(erros.length === 0, 'Nenhum erro de JavaScript', erros.slice(0, 2).join(' | '));
console.log('----\n' + ok + ' ✅ / ' + ruim + ' ❌'); await b.close(); process.exit(ruim ? 1 : 0);
