#!/usr/bin/env python3
"""デモの入口に出す画面の絵を、試験で撮った画像から作る: 先に tests/e2e.py --demo（outputs/shots に c2・c3 と m3 が出る）→ /usr/bin/python3 scripts/make_gamen.py"""
import pathlib
from PIL import Image
O = pathlib.Path(__file__).resolve().parent.parent / "outputs"; S = O / "shots"; c = Image.new("RGB", (1500, 1000), "#f3e3d2")
a = Image.open(S / "c3.png").convert("RGB"); b = Image.open(S / "c2.png").convert("RGB"); m = Image.open(S / "m3.png").convert("RGB")
def put(i, x, w, h): c.paste(i.resize((w, round(i.height * w / i.width)), Image.LANCZOS).crop((0, 0, w, h)), (x, 30))
put(a, 30, 543, 940); put(b, 593, 425, 940); put(m.crop((0, 255, 390, 1100)), 1038, 434, 940)
c.save(O / "kcomic-gamen.png", optimize=True)
