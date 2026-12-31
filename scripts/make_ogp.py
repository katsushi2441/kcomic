#!/usr/bin/env python3
"""デモの OGP 画像（1200×630）を作る: /usr/bin/python3 scripts/make_ogp.py → outputs/kcomic-ogp.png
看板は検索の言葉（商品 漫画 作り方）をいちばん大きく。マスコットは web/kcomic-mascot.png をそのまま（変形させない）。"""
import base64, pathlib
from playwright.sync_api import sync_playwright
ROOT = pathlib.Path(__file__).resolve().parent.parent
m = base64.b64encode((ROOT / "web" / "kcomic-mascot.png").read_bytes()).decode()
html = f"""<!doctype html><html lang="ja"><meta charset="utf-8"><style>
body{{margin:0;width:1200px;height:630px;background:#fdf8f2;font-family:"Noto Sans CJK JP","Noto Sans JP",sans-serif;color:#2a1f19}}
.w{{position:absolute;inset:0;padding:60px 70px;border-top:18px solid #a3471a}}
.k{{font-size:108px;font-weight:900;line-height:1.1;color:#8a3b12;letter-spacing:.02em}}
.s{{font-size:44px;font-weight:800;margin-top:22px;line-height:1.45}}
.t{{font-size:30px;font-weight:700;margin-top:14px;color:#5a463a}}
.b{{position:absolute;left:70px;bottom:44px;font-size:34px;font-weight:900;display:flex;flex-direction:column;gap:6px}}
.b small{{font-size:24px;font-weight:700;color:#6b5b50}}
img{{position:absolute;right:70px;bottom:48px;height:240px;width:auto}}
</style><div class="w"><div class="k">商品を伝える<br>漫画を作る</div><div class="s">事実に無い数は、承認の前に止める</div>
<div class="t">文字と吹き出しは、システムが重ねる</div>
<div class="b">Kurage Comic<small>株式会社エクスブリッジ</small></div><img src="data:image/png;base64,{m}" alt=""></div></html>"""
with sync_playwright() as p:
    b = p.chromium.launch(); pg = b.new_page(viewport={"width": 1200, "height": 630}); pg.set_content(html)
    (ROOT / "outputs").mkdir(exist_ok=True); pg.screenshot(path=str(ROOT / "outputs" / "kcomic-ogp.png")); b.close()
print(ROOT / "outputs" / "kcomic-ogp.png")
