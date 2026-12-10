#!/usr/bin/env python3
"""Validação ✅/❌ — botão "Ajuda" do canto em cima do último botão da página (10/12/2026, vídeo do Pedro, STILO VINTE).

Com a página rolada até o fim, o último botão à direita ("Avançar" do cadastro de produto, "Salvar"...) tem de ficar
clicável: o ponto do meio dele é ele mesmo (não o "Ajuda") e as duas caixas não se encostam.
Ambiente DESCARTÁVEL com AJUDA_ATIVO=true e 'ajuda_todas' ligado:
    BASES="http://10.213.97.7 http://10.213.97.4" python3 scripts/validar-ajuda-botao-espaco-10dez.py   (antes depois)
"""
import os, sys
from playwright.sync_api import sync_playwright

BASES = os.environ.get("BASES", "http://10.213.97.4").split()
TELAS = [  # (caminho, seletor do último botão visível)
    ("/app/produtos/1/edit", "#wizardStep1 .wizard-next"),
    ("/app/produtos/create", ".wizard-step:not([style*='none']) .wizard-next, .wizard-step.active .wizard-next"),
    ("/app/clientes/create", ".wizard-nav .btn-primary:visible"),
]
TAMANHOS = [(1440, 900), (1280, 720), (390, 844)]
total = {}
with sync_playwright() as p:
    b = p.chromium.launch()
    for base in BASES:
        ok = fail = 0
        print(f"== {base}")
        for w, h in TAMANHOS:
            pg = b.new_page(viewport={"width": w, "height": h})
            pg.goto(base + "/login"); pg.fill("input[name=email]", "dono@demo.com"); pg.fill("input[name=password]", "dono123")
            pg.click("button[type=submit]"); pg.wait_for_load_state()
            for caminho, sel in TELAS:
                pg.goto(base + caminho); pg.wait_for_load_state("networkidle")
                aj = pg.locator("#ajBotao")
                if not aj.is_visible():
                    print(f"❌ {w}x{h} {caminho}: botão Ajuda não apareceu"); fail += 1; continue
                # o layout rola num contêiner (não só a janela): leva TUDO que rola até o fim, como a pessoa faria
                pg.evaluate("""() => { window.scrollTo(0, document.documentElement.scrollHeight);
                    document.querySelectorAll('*').forEach(e => { if (e.scrollHeight > e.clientHeight + 2 && getComputedStyle(e).overflowY.match(/auto|scroll/)) e.scrollTop = e.scrollHeight; }); }""")
                pg.wait_for_timeout(400)
                alvo = pg.locator(sel).filter(visible=True).last
                if alvo.count() == 0:
                    print(f"❌ {w}x{h} {caminho}: botão '{sel}' não achado"); fail += 1; continue
                a, j = alvo.bounding_box(), aj.bounding_box()
                encosta = not (a["x"] + a["width"] <= j["x"] or j["x"] + j["width"] <= a["x"] or a["y"] + a["height"] <= j["y"] or j["y"] + j["height"] <= a["y"])
                # o canto direito-baixo do botão (onde o Ajuda cobria) recebe o clique?
                px, py = a["x"] + a["width"] - 6, a["y"] + a["height"] - 6
                dono = pg.evaluate("([x,y]) => { const e = document.elementFromPoint(x,y); return e && e.closest('#ajBotao') ? 'Ajuda' : (e ? (e.closest('button,a')?.innerText||e.tagName).trim().slice(0,20) : '-') }", [px, py])
                bom = (not encosta) and dono != "Ajuda"
                ok, fail = (ok + 1, fail) if bom else (ok, fail + 1)
                print(f"{'✅' if bom else '❌'} {w}x{h} {caminho}: '{alvo.inner_text().strip()[:12]}' {'livre' if not encosta else 'ENCOSTA no Ajuda'}, canto clica em '{dono}'  [botão y={a['y']:.0f}-{a['y']+a['height']:.0f} · Ajuda y={j['y']:.0f}-{j['y']+j['height']:.0f}]")
                pg.screenshot(path=f"/out/{base.split('.')[-1]}-{w}-{caminho.strip('/').replace('/', '_')}.png")
            pg.close()
        print(f"{ok} ✅ / {fail} ❌\n"); total[base] = fail
    b.close()
sys.exit(1 if total.get(BASES[-1]) else 0)
