#!/usr/bin/env python3
"""デモの見本の絵を、社内の画像 AI（ERNIE-Image-Turbo・384×384・4 steps）で1枚ずつ作る。
  KCM_ERNIE=http://…/image/generate /usr/bin/python3 scripts/make_koma.py [名前の頭] [--seed 数]
できた絵は outputs/koma/ に入る。1枚ずつ開いて見て、よいものだけを demo/demo_seed/ に写す。絵に文字は描かせない（文字はシステムが重ねる）。"""
import base64, json, os, pathlib, sys, time, urllib.request
OUT = pathlib.Path(__file__).resolve().parent.parent / "outputs" / "koma"; OUT.mkdir(parents=True, exist_ok=True)
STYLE = "simple clean Japanese manga illustration, flat soft colors, thick black outlines, plain light background, single scene, no text, no letters, no speech bubbles, no logo. "
SAKI = "an adult Japanese office woman in her thirties with short black bob hair, round glasses, mustard yellow cardigan and white blouse, "
KEN = "an adult Japanese man in his forties with short black hair, a light beard, navy blue apron over a gray shirt, "
K = {
 "a1": STYLE + SAKI + "sitting at an office desk, looking troubled, one hand on her cheek, upper body",
 "a2": STYLE + SAKI + "standing in an office, surprised, holding an empty white plate with both hands, coworkers in the far background",
 "a4": STYLE + SAKI + "standing in a bright office, smiling gently, holding a small plain paper pouch in both hands, upper body",
 "b1": STYLE + KEN + "in a small restaurant kitchen, frowning at a ripe tomato on a cutting board, arms at his sides, upper body",
 "b2": STYLE + KEN + "in a small restaurant kitchen, sighing, eyes closed, one hand on his forehead, upper body",
 "b3": STYLE + "a plain flat cardboard mailing box on a wooden kitchen counter, a rolled cloth beside it, no people",
 "b4": STYLE + KEN + "sitting at a restaurant table at night, looking down at an open laptop computer, curious expression, hands hidden behind the laptop, upper body",
 "b5": STYLE + "a craftsman's workbench with a round wet grinding stone and a water bucket, tidy workshop, no people, no knives",
 "b6": STYLE + KEN + "at the front door of a small restaurant receiving a plain cardboard box, smiling, upper body",
 "b7": STYLE + "two adults talking in a small restaurant kitchen: on the left " + KEN + "on the right an adult Japanese woman in her twenties with brown ponytail and a green apron, facing each other, arms down, upper body",
 "c1": STYLE + "an adult Japanese woman in her twenties with brown ponytail, white long sleeve shirt and a green apron, asking a question with a tilted head, small friendly smile, one simple small restaurant kitchen background, arms down, upper body, one person only",
 "b8": STYLE + KEN + "standing in a small restaurant kitchen, calm smile, arms crossed, upper body",
}
def main():
    a = [x for x in sys.argv[1:] if not x.startswith("--")]; seed = int(sys.argv[sys.argv.index("--seed") + 1]) if "--seed" in sys.argv else 11; a = [x for x in a if x != str(seed)]
    for k, p in K.items():
        if a and not any(k.startswith(x) for x in a): continue
        t = time.time(); b = json.dumps({"prompt": p, "width": 384, "height": 384, "num_inference_steps": 4, "use_pe": False, "seed": seed}).encode()
        with urllib.request.urlopen(urllib.request.Request(os.environ["KCM_ERNIE"], data=b, headers={"Content-Type": "application/json"}), timeout=900) as r: raw = r.read(); ct = r.headers.get("content-type", "")
        if ct.startswith("image/"): d = raw
        else:
            j = json.loads(raw); s = j.get("image_base64") or j.get("image") or (j.get("images") or j.get("data") or [""])[0]; s = s if isinstance(s, str) else s.get("b64_json") or s.get("url") or ""; d = base64.b64decode(s.split(",")[-1])
        (OUT / f"{k}-{seed}.png").write_bytes(d); print(k, seed, round(time.time() - t, 1), "秒", len(d), flush=True)
main()
