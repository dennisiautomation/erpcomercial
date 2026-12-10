#!/usr/bin/env python3
"""Validação ✅/❌ — filtro "Documento fiscal" nos relatórios de Vendas e de Produtos vendidos (10/12/2026).

Ambiente DESCARTÁVEL (nunca produção), banco com o seed demo + 10 vendas de dezembro/2026 (ids 101–110):
  101 NFC-e autorizada R$100 · 102 NF-e autorizada (pedido) R$200 · 103 NFS-e autorizada R$50 · 104 sem nota R$30
  105 NFC-e cancelada R$40 · 106 NFC-e recusada R$60 · 107 recusada e depois autorizada R$70
  108 VENDA cancelada com NFC-e autorizada R$500 (fica fora de tudo) · 109 NFC-e autorizada APAGADA R$80
  110 NFC-e em contingência R$90
    BASE=http://10.213.97.4 python3 scripts/validar-relatorio-fiscal-10dez.py      (branch)
    BASE=http://10.213.97.7 python3 scripts/validar-relatorio-fiscal-10dez.py      (main = antes)
"""
import http.cookiejar, io, os, re, sys, urllib.error, urllib.parse, urllib.request, zipfile

BASE = os.environ.get("BASE", "http://10.213.97.4")
OK = FAIL = 0
PERIODO = {"data_inicio": "2026-12-01", "data_fim": "2026-12-31"}


def check(nome, cond, obtido=""):
    global OK, FAIL
    OK, FAIL = (OK + 1, FAIL) if cond else (OK, FAIL + 1)
    print(("✅ " if cond else "❌ ") + nome + ("" if cond else f"  (obtido: {str(obtido)[:300]})"))


class Sessao:
    def __init__(self, email, senha, unidade=1):
        self.op = urllib.request.build_opener(urllib.request.HTTPCookieProcessor(http.cookiejar.CookieJar()))
        html = self.req("/login")[1]
        self.req("/login", {"_token": self.token(html), "email": email, "password": senha})
        html = self.req("/selecionar-unidade")[1]
        if 'name="unidade_id"' in html:
            self.req("/selecionar-unidade", {"_token": self.token(html), "unidade_id": unidade})

    def req(self, path, campos=None, binario=False):
        data = urllib.parse.urlencode(campos, doseq=True).encode() if campos is not None else None
        try:
            with self.op.open(urllib.request.Request(BASE + path, data=data)) as r:
                corpo = r.read()
                return r.status, corpo if binario else corpo.decode("utf-8", "replace")
        except urllib.error.HTTPError as e:
            return e.code, e.read().decode("utf-8", "replace")

    @staticmethod
    def token(html):
        m = re.search(r'name="_token" value="([^"]+)"', html) or re.search(r'name="csrf-token" content="([^"]+)"', html)
        return m.group(1) if m else ""


def url(rota, **extra):
    return rota + "?" + urllib.parse.urlencode({**PERIODO, **extra})


def numeros_vendas(html):
    """Números das vendas na lista 'Vendas no Período' (#101...)."""
    tabela = html.split("Vendas no Período", 1)[-1]
    return sorted(int(n) for n in re.findall(r"<strong>#(\d+)</strong>", tabela))


s = Sessao("dono@demo.com", "dono123")
print(f"== {BASE}")

# Esperado por filtro: vendas que aparecem
ESPERADO = {
    "": [101, 102, 103, 104, 105, 106, 107, 109, 110],
    "com_nota": [101, 102, 103, 107, 110],
    "nfce": [101, 107, 110],
    "nfe": [102],
    "nfse": [103],
    "sem_nota": [104, 105, 109],
    "problema": [106],
}
for filtro, esperado in ESPERADO.items():
    st, html = s.req(url("/app/relatorios/vendas", fiscal=filtro))
    obtido = numeros_vendas(html) if st == 200 else f"HTTP {st}"
    check(f"Vendas · fiscal={filtro or '(todos)'} → {esperado}", obtido == esperado, obtido)

# Quadro "Por documento fiscal" (sem filtro): linhas que não se repetem e somam o faturamento (R$ 720)
st, html = s.req(url("/app/relatorios/vendas"))
quadro = dict(re.findall(r'<tr data-doc="(\w+)">\s*<td>[^<]*</td>\s*<td class="text-end text-muted">(\d+)</td>', html))
check("Quadro por documento: NFC-e 3 · NF-e 1 · NFS-e 1 · sem nota 3 · recusada 1",
      quadro == {"nfce": "3", "nfe": "1", "nfse": "1", "sem_nota": "3", "problema": "1"}, quadro)
check("Quadro: NFC-e soma R$ 260,00", re.search(r'data-doc="nfce">.*?R\$ 260,00', html, re.S) is not None)
check("Quadro: sem nota soma R$ 150,00", re.search(r'data-doc="sem_nota">.*?R\$ 150,00', html, re.S) is not None)
check("Lista: venda 107 mostra a nota autorizada NFC-e 503", "NFC-e 503" in html)
check("Lista: venda 106 mostra Recusada/pendente", "Recusada/pendente" in html)

# Filtro + quadro juntos: com NF-e só aparece a linha NF-e com 1
st, html = s.req(url("/app/relatorios/vendas", fiscal="nfe"))
quadro = dict(re.findall(r'<tr data-doc="(\w+)">\s*<td>[^<]*</td>\s*<td class="text-end text-muted">(\d+)</td>', html))
check("Vendas · fiscal=nfe → quadro só com NF-e 1 (NFC-e 0, sem nota 0)",
      quadro.get("nfe") == "1" and quadro.get("nfce") == "0" and quadro.get("sem_nota") == "0", quadro)
check("Vendas · fiscal=nfe → cabeçalho diz 'Documento: NF-e'", "Documento: <strong>NF-e</strong>" in html)

# Valor fora da lista é ignorado (não quebra)
st, html = s.req(url("/app/relatorios/vendas", fiscal="xyz"))
# Opções que não se repetem: NFC-e + NF-e + NFS-e + sem nota + recusada = todas
soma = sorted(sum((ESPERADO[k] for k in ("nfce", "nfe", "nfse", "sem_nota", "problema")), []))
check("NFC-e + NF-e + NFS-e + sem nota + recusada = todas as vendas", soma == ESPERADO[""], soma)
st, html = s.req(url("/app/relatorios/vendas", fiscal="sem_nota"))
quadro = dict(re.findall(r'<tr data-doc="(\w+)">\s*<td>[^<]*</td>\s*<td class="text-end text-muted">(\d+)</td>', html))
check("Vendas · fiscal=sem_nota → lista e quadro batem (3 e 3)", len(numeros_vendas(html)) == 3 and quadro.get("sem_nota") == "3", (numeros_vendas(html), quadro))
st, html = s.req(url("/app/relatorios/vendas", fiscal="xyz"))
check("Vendas · fiscal=xyz → ignora e mostra as 9", numeros_vendas(html) == ESPERADO[""], numeros_vendas(html))

# Produtos vendidos
for filtro, esperado in ESPERADO.items():
    st, html = s.req(url("/app/relatorios/produtos", fiscal=filtro, ver="itens"))
    tab = html.split('id="tabela-itens"', 1)[-1]
    obtido = sorted(int(n) for n in re.findall(r'relatorios|/vendas/\d+">#(\d+)</a>', tab) if n)
    check(f"Produtos · fiscal={filtro or '(todos)'} → {esperado}", obtido == esperado, obtido if st == 200 else f"HTTP {st}")

st, html = s.req(url("/app/relatorios/produtos", ver="itens"))
check("Produtos · item a item tem a coluna Nota com 'NF-e 601'", "<th>Nota</th>" in html and "NF-e 601" in html)

st, xlsx = s.req(url("/app/relatorios/produtos", planilha=1, fiscal="nfce"), binario=True)
try:
    z = zipfile.ZipFile(io.BytesIO(xlsx))
    txt = "".join(z.read(n).decode("utf-8", "replace") for n in z.namelist() if n.startswith("xl/"))
    check("Planilha (fiscal=nfce) tem a coluna Nota e 'NFC-e 501'", ">Nota<" in txt and "NFC-e 501" in txt)
    check("Planilha (fiscal=nfce) não traz a NF-e 601", "NF-e 601" not in txt)
except zipfile.BadZipFile:
    check("Planilha abre", False, xlsx[:200])

print(f"\n{OK} ✅ / {FAIL} ❌")
sys.exit(1 if FAIL else 0)
