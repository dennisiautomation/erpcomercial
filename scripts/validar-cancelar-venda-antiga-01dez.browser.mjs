// Validação ✅/❌ no NAVEGADOR — cancelar venda antiga sem abrir caixa (01/12/2026).
// Ambiente DESCARTÁVEL (banco novo com o seed demo; nunca produção nem homologação).
// O roteiro monta o cenário no banco (um caixa fechado há 2 dias com 3 vendas) e usa as telas:
//   BASE=http://127.0.0.1:8197 APP=erp-teste-cancelar-01dez-app MYSQL=erp-teste-cancelar-01dez-mysql BANCO=erp_cancelar_tela \
//   CHROME=/caminho/chrome-headless-shell NODE_PATH=/home/ubuntu/caixa-v2/node_modules PRINTS=/pasta \
//   node scripts/validar-cancelar-venda-antiga-01dez.browser.mjs
import { createRequire } from 'module';
import { execFileSync } from 'child_process';
const require = createRequire(process.env.NODE_PATH + '/');
const puppeteer = require('puppeteer-core');

const BASE = process.env.BASE || 'http://127.0.0.1:8197';
const APP = process.env.APP || 'erp-teste-cancelar-01dez-app';
const MYSQL = process.env.MYSQL || 'erp-teste-cancelar-01dez-mysql';
const BANCO = process.env.BANCO || 'erp_cancelar_tela';
const PRINTS = process.env.PRINTS || '';
let ok = 0, fail = 0;
const check = (nome, cond, obtido = '') => { cond ? ok++ : fail++; console.log((cond ? '✅ ' : '❌ ') + nome + (cond ? '' : `  (obtido: ${String(obtido).slice(0, 300)})`)); };
const nav = (page, acao) => Promise.all([page.waitForNavigation({ waitUntil: 'networkidle2' }), acao()]);
const print = async (page, nome) => { if (PRINTS) await page.screenshot({ path: `${PRINTS}/${nome}.png`, fullPage: true }); };
const sql = q => execFileSync('docker', ['exec', '-i', MYSQL, 'mysql', '--default-character-set=utf8mb4', '-uerp_user', '-perp_password', BANCO, '-N', '-B'], { input: q, stdio: ['pipe', 'pipe', 'ignore'] }).toString().trim();
const sleep = ms => new Promise(r => setTimeout(r, ms));

// ── Cenário: caixa nº 7 da Ana (caixa), fechado há 2 dias, com 3 vendas do Carlos (vendedor)
const cenario = `
$limpa = \\App\\Models\\Venda::withoutGlobalScopes()->whereIn('numero', [9001, 9002, 9003])->pluck('id');
\\App\\Models\\MovimentacaoCaixa::withoutGlobalScopes()->whereIn('venda_id', $limpa)->forceDelete();
\\App\\Models\\Comissao::withoutGlobalScopes()->whereIn('venda_id', $limpa)->forceDelete();
\\App\\Models\\EstoqueMovimentacao::withoutGlobalScopes()->where('origem_tipo', \\App\\Models\\Venda::class)->whereIn('origem_id', $limpa)->delete();
\\App\\Models\\Venda::withoutGlobalScopes()->whereIn('id', $limpa)->forceDelete();
\\App\\Models\\Caixa::withoutGlobalScopes()->where('numero_caixa', 7)->delete();
$quando = now()->subDays(2)->setTime(10, 0);
$cx = \\App\\Models\\Caixa::withoutGlobalScopes()->create(['empresa_id' => 1, 'unidade_id' => 1, 'user_id' => 5, 'numero_caixa' => 7,
    'valor_abertura' => 100, 'status' => 'fechado', 'aberto_em' => $quando, 'fechado_em' => $quando->copy()->addHours(8),
    'valor_esperado' => 210, 'valor_fechamento' => 210,
    'conferencia' => ['dinheiro' => ['esperado' => 210, 'contado' => 210, 'diferenca' => 0]]]);
$p = \\App\\Models\\Produto::withoutGlobalScopes()->where('empresa_id', 1)->orderBy('id')->skip(1)->first();
$vender = function (int $numero, array $pagamentos, bool $comissaoPaga = false) use ($cx, $p, $quando) {
    $total = array_sum($pagamentos);
    $v = \\App\\Models\\Venda::withoutGlobalScopes()->create(['empresa_id' => 1, 'unidade_id' => 1, 'vendedor_id' => 4, 'caixa_id' => $cx->id,
        'numero' => $numero, 'subtotal' => $total, 'total' => $total, 'forma_pagamento' => count($pagamentos) > 1 ? 'misto' : array_key_first($pagamentos),
        'pagamento_detalhes' => collect($pagamentos)->map(fn ($valor, $forma) => ['forma' => $forma, 'valor' => $valor])->values()->all(),
        'status' => 'concluida', 'tipo' => 'pdv', 'canal' => 'presencial']);
    \\App\\Models\\VendaItem::create(['venda_id' => $v->id, 'produto_id' => $p->id, 'descricao' => $p->descricao, 'quantidade' => 1, 'preco_unitario' => $total, 'total' => $total]);
    foreach ($pagamentos as $forma => $valor) {
        \\App\\Models\\MovimentacaoCaixa::withoutGlobalScopes()->create(['empresa_id' => 1, 'unidade_id' => 1, 'caixa_id' => $cx->id, 'venda_id' => $v->id,
            'tipo' => 'venda', 'valor' => $valor, 'forma_pagamento' => $forma, 'descricao' => "Venda #{$numero}", 'user_id' => 5]);
    }
    \\App\\Models\\Comissao::withoutGlobalScopes()->create(['empresa_id' => 1, 'unidade_id' => 1, 'user_id' => 4, 'venda_id' => $v->id, 'valor_venda' => $total,
        'percentual' => 5, 'valor_comissao' => round($total * 0.05, 2), 'status' => $comissaoPaga ? 'paga' : 'pendente', 'pago_em' => $comissaoPaga ? now() : null]);
    \\Illuminate\\Support\\Facades\\DB::table('vendas')->where('id', $v->id)->update(['created_at' => $quando]);
};
$vender(9001, ['dinheiro' => 60, 'pix' => 40]);
$vender(9002, ['pix' => 80], true);
$vender(9003, ['dinheiro' => 50]);
echo 'CENARIO_OK caixa=' . $cx->id;
`;
const saida = execFileSync('docker', ['exec', '-e', 'XDG_CONFIG_HOME=/tmp', APP, 'php', 'artisan', 'tinker', '--execute', cenario]).toString();
check('cenário montado (caixa nº 7 fechado há 2 dias, vendas 9001/9002/9003)', /CENARIO_OK/.test(saida), saida);
const caixaId = (saida.match(/caixa=(\d+)/) || [])[1];
const idDe = numero => sql(`SELECT id FROM vendas WHERE numero=${numero} ORDER BY id DESC LIMIT 1`);
const [v1, v2, v3] = [idDe(9001), idDe(9002), idDe(9003)];
const caixaAberto = sql("SELECT id FROM caixas WHERE status='aberto' AND unidade_id=1 ORDER BY id LIMIT 1");
const saldoAntes = Number(sql(`SELECT COALESCE(SUM(quantidade),0) FROM estoque_movimentacoes WHERE origem_tipo LIKE '%Venda' AND origem_id=${v1}`));

const browser = await puppeteer.launch({ executablePath: process.env.CHROME, args: ['--no-sandbox'] });
const erros = [];
async function entrar(email, senha, largura = 1366) {
    const page = await (await browser.createBrowserContext()).newPage();
    await page.setViewport({ width: largura, height: 900 });
    page.on('pageerror', e => erros.push(email + ' ' + e.message));
    page.on('console', m => { if (m.type() === 'error' && !/favicon|ERR_|Failed to load resource/.test(m.text())) erros.push(email + ' ' + m.text()); });
    await page.goto(BASE + '/login', { waitUntil: 'networkidle2' });
    await page.type('input[name=email]', email);
    await page.type('input[name=password]', senha);
    await nav(page, () => page.click('button[type=submit]'));
    return page;
}
const texto = page => page.evaluate(() => document.body.innerText);
const janelaAberta = page => page.evaluate(() => document.getElementById('modalCancelarVenda')?.classList.contains('show') === true);
// Espera a janela terminar de abrir (a animação do Bootstrap devolve o foco no fim)
const abrirJanela = async page => { await page.click('[data-bs-target="#modalCancelarVenda"]'); await page.waitForFunction(() => document.getElementById('modalCancelarVenda')?.classList.contains('show')); await sleep(700); };
const visivel = (page, sel) => page.evaluate(s => { const e = document.querySelector(s); return !!e && e.offsetParent !== null; }, sel);

// ── A. Gerente: da lista de vendas para a janela
const g = await entrar('gerente@demo.com', 'gerente123');
await g.goto(BASE + '/app/vendas', { waitUntil: 'networkidle2' });
const link = await g.$(`a[href*="/app/vendas/${v1}?cancelar=1"]`);
check('A1 lista de vendas tem o botão de cancelar da venda 9001', !!link);
check('A2 a lista não tem mais o cancelar direto (sem motivo)', await g.evaluate(() => !document.querySelector('form[action*="/app/vendas/"] input[name="_method"][value="DELETE"]')));
await nav(g, () => link.click());
await g.waitForFunction(() => document.getElementById('modalCancelarVenda')?.classList.contains('show'));
await sleep(700);
check('A3 a janela de cancelar abre sozinha vindo da lista', await janelaAberta(g));
let t = await texto(g);
check('A4 a janela avisa que o caixa já foi fechado e que não precisa abrir caixa', /O caixa desta venda já foi fechado/.test(t) && /não precisa abrir caixa/.test(t), t.slice(0, 400));
check('A5 a janela pergunta do dinheiro com o valor certo (R$ 60,00)', /R\$ 60,00 em dinheiro/.test(t) && /devolvido da gaveta agora/.test(t));
check('A6 a janela avisa que o sistema não devolve PIX/cartão', /não devolve o dinheiro ao cliente/.test(t));
check('A7 a escolha do caixa fica escondida até marcar "Sim"', !(await visivel(g, '#caixa_gaveta_id')));
await print(g, 'A-janela-cancelar');

// Sem motivo e sem resposta o navegador não envia
await g.click('#modalCancelarVenda button[type=submit]');
await sleep(400);
check('A8 sem motivo e sem resposta nada é enviado', (await janelaAberta(g)) && sql(`SELECT status FROM vendas WHERE id=${v1}`) === 'concluida');

await g.click('#gavetaSim');
check('A9 marcar "Sim" mostra de qual caixa aberto sai o dinheiro', await visivel(g, '#caixa_gaveta_id'));
check('A10 a lista traz o caixa aberto da loja com o nome do operador', /Caixa nº 1 — Ana Costa/.test(await g.$eval('#caixa_gaveta_id', e => e.innerText)));
await print(g, 'A-janela-dinheiro-da-gaveta');
await g.type('#cancelarMotivo', 'Cliente devolveu a peça dois dias depois');
await nav(g, () => g.click('#modalCancelarVenda button[type=submit]'));
t = await texto(g);
check('A11 venda mista cancelada, com a mensagem do que foi feito', /Venda cancelada/.test(t) && /Canceladas depois do fechamento/.test(t) && /R\$ 60,00 em dinheiro saíram do caixa nº 1/.test(t), t.slice(0, 500));
check('A12 a venda mostra quem cancelou e o motivo', /Cancelada em \d{2}\/\d{2}\/\d{4} \d{2}:\d{2} por Maria Santos/.test(t) && /Cliente devolveu a peça dois dias depois/.test(t));
check('A13 o botão de cancelar some da venda cancelada', !(await g.$('[data-bs-target="#modalCancelarVenda"]')));
await print(g, 'A-venda-cancelada');
const movs = sql(`SELECT CONCAT(forma_pagamento,':',caixa_id,':',apos_fechamento,':',valor) FROM movimentacoes_caixa WHERE venda_id=${v1} AND tipo='estorno' ORDER BY forma_pagamento`).split('\n');
check('A14 banco: dinheiro saiu do caixa aberto, PIX ficou no caixa do dia marcado', movs.join(' ') === `dinheiro:${caixaAberto}:0:60.00 pix:${caixaId}:1:40.00`, movs.join(' '));
check('A15 banco: comissão pendente da venda foi cancelada', sql(`SELECT status FROM comissoes WHERE venda_id=${v1}`) === 'cancelada');
const saldoDepois = Number(sql(`SELECT COALESCE(SUM(quantidade),0) FROM estoque_movimentacoes WHERE origem_tipo LIKE '%Venda' AND origem_id=${v1} AND tipo='devolucao'`));
check('A16 banco: a peça voltou ao estoque (1 unidade)', saldoDepois === 1 && saldoAntes === 0, `${saldoAntes} → ${saldoDepois}`);

// ── B. Venda só no PIX com comissão já paga: sem pergunta de gaveta, com aviso
await g.goto(`${BASE}/app/vendas/${v2}`, { waitUntil: 'networkidle2' });
await abrirJanela(g);
t = await texto(g);
check('B1 venda só no PIX não pergunta da gaveta', (await janelaAberta(g)) && !(await g.$('input[name=dinheiro_da_gaveta]')));
check('B2 avisa que a comissão (R$ 4,00) já foi paga', /R\$ 4,00/.test(t) && /já foi paga/.test(t));
await print(g, 'B-janela-pix-comissao-paga');
await g.type('#cancelarMotivo', 'Venda lançada em dobro');
await nav(g, () => g.click('#modalCancelarVenda button[type=submit]'));
t = await texto(g);
check('B3 cancelou e a mensagem manda acertar a comissão com o vendedor', /Venda cancelada/.test(t) && /comissão de R\$ 4,00/.test(t) && /acerte com o vendedor/.test(t), t.slice(0, 400));
check('B4 banco: comissão paga continua paga', sql(`SELECT status FROM comissoes WHERE venda_id=${v2}`) === 'paga');

// ── C. Venda em dinheiro lançada errada: "Não" — nenhum caixa de hoje é mexido
const movsAbertoAntes = sql(`SELECT COUNT(*) FROM movimentacoes_caixa WHERE caixa_id=${caixaAberto}`);
await g.goto(`${BASE}/app/vendas/${v3}`, { waitUntil: 'networkidle2' });
await abrirJanela(g);
await g.click('#gavetaNao');
await g.type('#cancelarMotivo', 'Venda lançada errada');
await nav(g, () => g.click('#modalCancelarVenda button[type=submit]'));
check('C1 cancelou a venda em dinheiro lançada errada', sql(`SELECT status FROM vendas WHERE id=${v3}`) === 'cancelada');
check('C2 banco: o caixa aberto de hoje não recebeu nenhum lançamento', sql(`SELECT COUNT(*) FROM movimentacoes_caixa WHERE caixa_id=${caixaAberto}`) === movsAbertoAntes);
check('C3 banco: a saída ficou no caixa do dia, marcada', sql(`SELECT CONCAT(caixa_id,':',apos_fechamento,':',valor) FROM movimentacoes_caixa WHERE venda_id=${v3} AND tipo='estorno'`) === `${caixaId}:1:50.00`);

// ── D. Caixa fechado: linha separada e fechamento intocado
await g.goto(`${BASE}/app/caixa/${caixaId}`, { waitUntil: 'networkidle2' });
t = await texto(g);
check('D1 o caixa do dia mostra "Canceladas depois do fechamento" com R$ 170,00', /Canceladas depois do fechamento\s*R\$ 170,00/.test(t), t.slice(0, 900));
// 100 de abertura + 60 + 50 em dinheiro = 210: cartão do topo (conta de hoje), esperado, contado e conferência (gravados no dia)
check('D2 a gaveta do dia continua R$ 210,00 no esperado, no contado e na conta de hoje', (t.match(/R\$ 210,00/g) || []).length >= 4 && /Confere/.test(t) && sql(`SELECT CONCAT(valor_esperado,'/',valor_fechamento) FROM caixas WHERE id=${caixaId}`) === '210.00/210.00', (t.match(/R\$ 210,00/g) || []).length);
check('D3 o total vendido do caixa passou a R$ 60,00 (só o dinheiro da 9001, que saiu de outro caixa)', /R\$ 60,00/.test(t));
await print(g, 'D-caixa-do-dia');
await g.goto(`${BASE}/app/caixa/${caixaId}/comprovante`, { waitUntil: 'networkidle2' });
check('D4 o comprovante do caixa mostra a mesma linha', /Canceladas depois do fechamento/.test(await texto(g)));
await print(g, 'D-comprovante');

// ── E. Comissões: a cancelada aparece marcada e não soma
await g.goto(`${BASE}/app/comissoes`, { waitUntil: 'networkidle2' });
t = await texto(g);
check('E1 a tela de comissões abre e mostra a cancelada', /Cancelada/.test(t), t.slice(0, 300));
check('E2 o filtro tem a opção "Cancelada"', !!(await g.$('select[name=status] option[value=cancelada]')));

// ── F. Celular: a janela cabe em 390 px
const cel = await entrar('dono@demo.com', 'dono123', 390);
sql(`UPDATE vendas SET status='concluida', cancelada_em=NULL, cancelada_por=NULL, cancelamento_motivo=NULL WHERE id=${v2}`);
await cel.goto(`${BASE}/app/vendas/${v2}?cancelar=1`, { waitUntil: 'networkidle2' });
await sleep(700);
check('F1 celular: a janela abre', await janelaAberta(cel));
check('F2 celular: sem rolagem para o lado', await cel.evaluate(() => document.documentElement.scrollWidth <= window.innerWidth + 1), await cel.evaluate(() => document.documentElement.scrollWidth));
await print(cel, 'F-celular');

// ── G. Vendedor e caixa não veem o botão; gerente com venda de 31 dias vê o botão desligado
const vend = await entrar('vendedor@demo.com', 'vendedor123');
await vend.goto(`${BASE}/app/vendas/${v2}`, { waitUntil: 'networkidle2' });
t = await texto(vend);
check('G1 vendedor abre a venda e não vê "Cancelar Venda"', /Venda #9002/.test(t) && !/Cancelar Venda/.test(t) && !(await vend.$('#modalCancelarVenda')), t.slice(0, 200));
sql(`UPDATE vendas SET created_at = NOW() - INTERVAL 31 DAY WHERE id=${v2}`);
await g.goto(`${BASE}/app/vendas/${v2}`, { waitUntil: 'networkidle2' });
check('G2 gerente com venda de 31 dias: botão desligado e sem janela', await g.evaluate(() => { const b = [...document.querySelectorAll('button')].find(x => /Cancelar Venda/.test(x.innerText)); return !!b && b.disabled && !document.getElementById('modalCancelarVenda'); }));
await cel.goto(`${BASE}/app/vendas/${v2}`, { waitUntil: 'networkidle2' });
check('G3 dono com a mesma venda de 31 dias: botão ligado', !!(await cel.$('[data-bs-target="#modalCancelarVenda"]')));

check('console do navegador sem erro de JavaScript', erros.length === 0, erros.join(' | '));
await browser.close();
console.log(`----\n${ok} ✅ / ${fail} ❌`);
process.exit(fail ? 1 : 0);
