#!/usr/bin/env python3
"""画面と AI の入口の通しの試験（playwright が要る）: /usr/bin/python3 tests/e2e.py [--demo だけ | --plain だけ]
サーバーは OS が貸す番号で起こし、終わりに必ず止める。KCM_TEST_API を渡すと、試験用の AI の代わりにそれを使う（デモの下書きだけ）。"""
import json, os, pathlib, re, shutil, signal, socket, subprocess, sys, tempfile, time, urllib.error, urllib.request
from playwright.sync_api import sync_playwright
ROOT = pathlib.Path(__file__).resolve().parent.parent; SHOTS = ROOT / "outputs" / "shots"; SHOTS.mkdir(parents=True, exist_ok=True); REAL = os.environ.get("KCM_TEST_API")
TMP = pathlib.Path(tempfile.mkdtemp(prefix="kcomic_e2e_")); TOKEN = "t" * 32; UA = "Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 Chrome/130 Safari/537.36"; n = 0; bad = []
def check(t, a, b=True):
    global n; n += 1
    if a != b: bad.append(t); print(f"  NG {t}: {str(a)[:300]!r}", flush=True)
def _die_with_parent(): __import__("ctypes").CDLL("libc.so.6").prctl(1, signal.SIGTERM)
procs = []
def php(d, log):
    s = socket.socket(); s.bind(("127.0.0.1", 0)); port = s.getsockname()[1]; s.close()
    procs.append(subprocess.Popen(["php", "-d", "display_errors=1", "-S", f"127.0.0.1:{port}", "-t", str(d)], env={**os.environ, "KCM_FAKE_LOG": str(TMP / "ai.txt")}, stdout=log, stderr=log, preexec_fn=_die_with_parent)); return f"http://127.0.0.1:{port}"
def serve(demo):
    d = TMP / ("demo" if demo else "plain"); d.mkdir(); ai = TMP / "ai"; ai.mkdir(exist_ok=True); shutil.copy(ROOT / "tests" / "fake_ai.php", ai); log = open(TMP / f"{d.name}.log", "w"); base = php(d, log); fake = php(ai, log) + "/fake_ai.php?x="
    for f in (ROOT / "web").iterdir():
        if f.name not in ("kcomic_config.php", "kcomic_data"): (d / f.name).symlink_to(f)
    if demo:
        (d / "demo_seed").symlink_to(ROOT / "demo" / "demo_seed"); (d / "index.php").symlink_to(ROOT / "demo" / "index.php"); c = (ROOT / "demo" / "kcomic_config.php").read_text().replace("__KCM_API_BASE__", REAL or fake).replace("__KCM_API_KEY__", "local").replace("'KCM_PERSON_HOUR', 12", "'KCM_PERSON_HOUR', 500") + f"\ndefine('KCM_DATA_DIR', '{d}/data');\n"
    else: c = f"<?php\ndefine('KCM_ORG_NAME', '試験株式会社');\ndefine('KCM_SETUP_PASS', 'setup-a');\ndefine('KCM_MCP_TOKEN', '{TOKEN}');\ndefine('KCM_API_BASE', '{fake}');\ndefine('KCM_API_KEY', 'local');\ndefine('KCM_MODEL', 'fake');\ndefine('KCM_IMG_BASE', '{fake}');\ndefine('KCM_IMG_KEY', 'local');\ndefine('KCM_DATA_DIR', '{d}/data');\n"
    (d / "kcomic_config.php").write_text(c)
    for _ in range(50):
        try: urllib.request.urlopen(base + "/kcomic-mascot.png", timeout=2); return base
        except OSError: time.sleep(.1)
    raise SystemExit("サーバーが起きない")
def http(u, data=None, head=None):
    try:
        with urllib.request.urlopen(urllib.request.Request(u, data=data, headers={"User-Agent": UA, **(head or {})}), timeout=30) as r: return r.status, r.read().decode("utf-8", "replace")
    except urllib.error.HTTPError as e: return e.code, e.read().decode("utf-8", "replace")
def ctx(b, w=1280):
    c = b.new_context(viewport={"width": w, "height": 850}, locale="ja-JP", user_agent=UA, permissions=["clipboard-read", "clipboard-write"]); g = c.new_page(); g.set_default_timeout(120000 if REAL else 12000); g.on("pageerror", lambda e: (bad.append("JS"), print("  JS", e))); g.on("dialog", lambda d: d.accept()); return c, g
def press(g, sel):
    with g.expect_navigation(): (g.locator(sel) if isinstance(sel, str) else sel).first.click()
def T(g):
    t = g.inner_text("body")
    if re.search(r"(Warning|Notice|Fatal error|Deprecated): ", t): bad.append("PHP"); print("  PHP", g.url, re.search(r"(Warning|Notice|Fatal error|Deprecated): .*", t)[0])
    return t
def shot(g, name): T(g); check(f"{name} 横にはみ出さない", g.evaluate("document.documentElement.scrollWidth <= innerWidth")); g.screenshot(path=str(SHOTS / f"{name}.png"), full_page=True)

def demo(b, base):
    U = base + "/kcomic.php"; c, g = ctx(b); g.goto(U + "?as=check"); t = T(g); check("確かめ待ち", "切れない包丁、いつ研ぐ？" in t and "手みやげに、この箱" in t); shot(g, "home")
    for p in ("goods", "comics", "picts"): g.goto(f"{U}?p={p}"); shot(g, p)
    g.goto(U + "?p=comic&id=3"); shot(g, "ok"); check("承認済み", "承認済み" in T(g)); r = c.request.get(U + "?p=out&id=1"); check("画像を取り出す", r.headers["content-type"] == "image/png" and r.body()[:4] == b"\x89PNG" and "attachment" in r.headers["content-disposition"]); check("見本の画像", c.request.get(U + "?p=see&id=1").headers["content-type"], "image/png")
    check("見本が読める", g.evaluate("document.querySelector('.mihon').naturalWidth"), 1080)
    for i in (2, 3): (SHOTS / f"c{i}.png").write_bytes(c.request.get(U + f"?p=see&id={i}").body())
    # 止まる台本を直して承認する
    g.goto(U + "?p=comic&id=1"); t = T(g); shot(g, "stop")
    for w in ("「60」という数が、選んだ事実", "お客様の声に見えます", "急がせる言葉", "6行になります"): check("止まる " + w, w in t)
    check("承認の釦が無い", g.locator("button[value=approve]").count(), 0)
    for k, x in {"k1_right": "迷いますよね", "k2_left": "席に置いてくるだけでいい", "k3_left": "30日もつなら、待てるね", "f_end_": "中身と値段は、商品のページで"}.items(): g.fill("#" + k, x)
    press(g, "button[name=save]"); t = T(g); check("直すところ0", "直すところ 0" in t); press(g, "button[value=approve]"); check("印が要る", "3つとも確かめて" in T(g))
    for k in ("read", "see", "pic"): g.locator(f"input[name={k}]").check()
    press(g, "button[value=approve]"); check("承認した", "承認しました" in T(g)); shot(g, "approved"); g.fill("#k0_left", "どう置いてこよう"); press(g, "button[name=save]"); check("直すと下書き", "直した下書き" in T(g) and "いまの下書きとは違います" in T(g))
    # 事実を変えると、承認済みの漫画に出る
    g.goto(U + "?p=goods_edit&id=1"); g.fill("#f_facts", g.input_value("#f_facts").replace("1箱に12個。", "1箱に10個。")); press(g, "button[name=save]"); check("差し替えの知らせ", "使った事実が変わりました" in T(g)); g.goto(U); check("きょうに出る", "事実が変わった漫画" in T(g)); shot(g, "stale")
    # AI の案
    g.goto(U + "?p=comic&id=2"); s = time.time(); press(g, "button[value=ai]"); check("AI", "AI が台本の案を出しました" in T(g)); print("  AI", round(time.time() - s, 1), "秒", g.locator("#ai .it").all_inner_texts() if REAL else ""); shot(g, "ai")
    if not REAL: check("案の点検", "比べる言葉" in g.inner_text("#ai")); check("無い事実は捨てる", "無い事実" in T(g), False)
    p0 = g.input_value("#k0_pict"); press(g, "button[value=use]"); check("案を使う", "台本に入れました" in T(g)); check("絵は残る", g.input_value("#k0_pict"), p0); check("ひらがなで始まる文", bool(REAL) or (g.input_value("#k0_left"), g.input_value("#k2_left")) == ("どうしようかな", "どう置こうかな")); check("デモは画像AIなし", g.locator("button[value=pict]").count(), 0)
    # 新しく作る・写す・消す
    g.goto(U + "?p=comic_new"); shot(g, "new"); g.fill("#title", "家でも研げる？"); press(g, "form.card button"); check("困りごとが要る", "1つ選んで" in T(g)); g.locator("input[name=who]").first.check(); g.fill("#title", "家でも研げる？"); g.locator("input[name=cols][value='1']").check(); press(g, "form.card button"); check("作った", "絵がありません" in T(g)); g.wait_for_timeout(400); check("縦に1つ", g.evaluate("document.querySelector('.mihon').naturalWidth"), 760); g.locator("details.box summary").first.click(); press(g, "button[value=copy]"); check("写した", "写しました" in T(g)); g.locator("details.box summary").first.click(); press(g, "button[value=del]"); check("消した", "消しました" in T(g))
    # 絵
    g.goto(U + "?p=picts"); im = ROOT / "demo" / "demo_seed" / "a1.jpg"; g.set_input_files("#file", str(im)); g.fill("#f_name", "箱"); g.select_option("#f_kind", "ai"); g.locator("#f_looks").check(); g.select_option("#f_people", "none"); g.fill("#f_ken", "試し"); press(g, "button:has-text('入れる')"); check("AIの商品の絵は入らない", "AI の絵にしません" in T(g)); g.set_input_files("#file", str(im)); g.select_option("#f_kind", "mine"); g.locator("#f_looks").uncheck(); press(g, "button:has-text('入れる')"); check("絵を入れる", "入れました" in T(g)); press(g, g.locator("button[value=pdel]").last); check("使っている絵は消せない", "消せません" in T(g))
    g.goto(U + "?p=comic&id=1&as=write"); check("作る人は承認できない", g.locator("button[value=approve]").count(), 0); g.goto(U + "?p=rules"); check("作る人は会社を変えられない", "見つかりません" in T(g))
    g.goto(U + "?as=admin&p=rules"); shot(g, "rules"); g.goto(U + "?p=settings"); shot(g, "settings"); check("字が使える", "使えない" in T(g), False); check("デモの入口は閉じる", http(U + "?p=mcp", b"{}")[0], 404)
    c2, m = ctx(b, 390)
    for i, p in enumerate(("/index.php", "/kcomic.php?as=check", "/kcomic.php?p=comics", "/kcomic.php?p=comic&id=1", "/kcomic.php?p=comic&id=2", "/kcomic.php?p=comic&id=3", "/kcomic.php?p=picts", "/kcomic.php?p=goods", "/kcomic.php?as=admin&p=rules", "/kcomic.php?p=comic_new", "/kcomic.php?p=goods_edit&id=1")): m.goto(base + p); m.wait_for_timeout(300); shot(m, f"m{i}")
    check("別の人には見えない", "どう置いてこよう" in m.goto(U + "?p=comic&id=1").text(), False); m.fill("#k0_left", "<script>alert(1)</script>"); press(m, "button[name=save]"); check("文字のまま", m.input_value("#k0_left"), "<script>alert(1)</script>"); m.goto(U + "?p=comic&id=2&as=write"); check("作る人は待つ", "確かめる人が読むのを" in T(m)); check("ほかの人の番号", m.goto(U + "?p=out&id=2").status, 404)

def plain(b, base):
    U = base + "/kcomic.php"; c, g = ctx(b); g.goto(U); check("最初の登録", "最初" in T(g)); g.fill("[name=setup]", "setup-a"); g.fill("[name=name]", "管理 一"); g.fill("[name=login]", "admin"); g.fill("[name=pass]", "nagai-aikotoba-desu"); press(g, "form button"); check("入れた", "確かめ待ち" in T(g)); shot(g, "plain")
    g.goto(U + "?p=user_edit"); g.fill("#f_name", "作る 三"); g.fill("#f_login", "san"); g.select_option("#f_role", "write"); g.fill("#pass", "nagai-aikotoba-desu"); press(g, "button.btn:has-text('保存')"); check("人を足した", "作る 三" in T(g))
    g.goto(U + "?p=rules"); g.fill("#f_color", "#ffe000"); g.fill("#f_shop", "試験の会社"); press(g, "button[name=save]"); check("明るい色は止める", "明るすぎて" in T(g)); g.fill("#f_color", "#1f5fa8"); g.fill("#f_words", "ひみつの言葉"); g.fill("#f_imgken", "2026-12-30 読んだ"); press(g, "button[name=save]"); check("会社", "保存しました" in T(g))
    g.goto(U + "?p=goods_edit"); g.fill("#f_name", "板の穴あけ"); g.fill("#f_facts", "穴は1つ単位で受ける\n図面が無くても、現物で受ける"); g.fill("#f_who", "困りごとだけ"); press(g, "button[name=save]"); check("困りごとの形", "だれ／困りごと" in T(g)); g.fill("#f_who", "機械を直す人／穴1つだけだと断られる"); press(g, "button[name=save]"); check("商品", "保存しました" in T(g))
    H = {"Authorization": "Bearer " + TOKEN, "Content-Type": "application/json"}; M = U + "?p=mcp"; call = lambda n_, **k: json.loads(http(M, json.dumps({"jsonrpc": "2.0", "id": 1, "method": "tools/call", "params": {"name": n_, "arguments": k}}).encode(), H)[1])["result"]; J = lambda r: json.loads(r["content"][0]["text"])
    check("合言葉なし", http(M, b"{}")[0], 401); check("GET", http(M, None, H)[0], 405); check("7つ", len(json.loads(http(M, b'{"jsonrpc":"2.0","id":1,"method":"tools/list"}', H)[1])["result"]["tools"]), 7); check("書かない言葉を返さない", "ひみつの言葉" in json.dumps(call("comic_rules"), ensure_ascii=False), False)
    r = J(call("comic_new", goods_id=1, who="機械を直す人／穴1つだけだと断られる", title="穴1つ、どこに頼む？", n=4)); p = r["id"]; k = [dict(fact="", scene="作業場で板を持って困る人", cap="", left="1つだけは無理か", right="") for _ in range(4)]; k[1]["scene"] = "別の形で、電話をする人"; k[2] = dict(fact="穴は1つ単位で受ける", scene="商品の写真", cap="穴は1つから", left="", right=""); r = J(call("comic_draft", id=p, rev=1, koma=k, end="持ち込みの前に、電話を")); check("絵のほかは0", [x for x in r["直すところ"] if "絵がありません" not in x], []); check("型違い", call("comic_get", id="1").get("isError"), True); check("無い引数", call("comic_draft", id=p, rev=2, facts="x").get("isError"), True)
    # 画像 AI に頼む
    g.goto(f"{U}?p=comic&id={p}"); press(g, "button[value=pict]"); check("絵が入った", "AI の絵を入れました" in T(g)); g.select_option("select[name=i]", "1"); press(g, "button[value=pict]"); check("data: の形でも入る", "2コマ目に、AI の絵" in T(g)); g.select_option("select[name=i]", "2"); press(g, "button[value=pict]"); check("商品は描かせない", "AI に描かせません" in T(g)); shot(g, "pict")
    g.goto(U + "?p=picts"); g.set_input_files("#file", str(ROOT / "demo" / "demo_seed" / "hako.jpg")); g.fill("#f_name", "穴をあけた板"); g.select_option("#f_kind", "photo"); g.locator("#f_looks").check(); g.select_option("#f_people", "none"); g.fill("#f_ken", "自社で撮った"); press(g, "button:has-text('入れる')"); g.goto(f"{U}?p=comic&id={p}"); g.select_option("#k2_pict", label="穴をあけた板（写真）"); g.select_option("#k3_pict", index=2); press(g, "button[name=save]"); check("直すところ0", "直すところ 0" in T(g))
    for x in ("read", "see", "pic"): g.locator(f"input[name={x}]").check()
    press(g, "button[value=approve]"); check("承認した", "承認しました" in T(g)); a = c.request.get(U + "?p=out&id=1").body(); J(call("comic_draft", id=p, rev=J(call("comic_get", id=p))["rev"], title="AIが変えた題")); check("AI が直しても画像は変わらない", c.request.get(U + "?p=out&id=1").body() == a)
    c2, w = ctx(b, 390); w.goto(U); w.fill("#login", "san"); w.fill("#pass", "nagai-aikotoba-desu"); press(w, "button[name=enter]"); w.goto(f"{U}?p=comic&id={p}"); g.goto(f"{U}?p=comic&id={p}"); w.fill("#f_title", "先の人"); press(w, "button[name=save]"); g.fill("#f_title", "あとの人"); press(g, "button[name=save]"); check("あとの人は止まる", "ほかの人が先に" in T(g) and g.input_value("#f_title") == "あとの人")
    g.goto(f"{U}?p=comic&id={p}"); press(g, "button[value=ai]"); log = (TMP / "ai.txt").read_text(); check("渡さない", any(x in log for x in ("ひみつの言葉", "試験の会社")), False); check("事実を渡す", "図面が無くても" in log); check("絵には商品名を渡さない", any("板の穴あけ" in l for l in log.splitlines() if l.startswith("IMG:")), False)
    check("部品を直に開けない", http(base + "/kcomic_mcp.php")[0], 404); check("印なしの送信", c.request.post(U + "?p=act", form={"do": "del", "id": str(p)}).status, 400)
    for x in (f"?p=see&id={p}", "?p=out&id=1", "?p=img&id=1"): check("入らないと見えない " + x, "id=\"login\"" in http(U + x)[1])
    g.goto(U); press(g, "button:has-text('ログアウト')"); check("出た", g.locator("#login").count(), 1)
    for _ in range(12): g.fill("#login", "admin"); g.fill("#pass", "chigau-kotoba"); press(g, "button[name=enter]")
    check("続けて間違えると止まる", "しばらく入れません" in T(g))

if __name__ == "__main__":
    try:
        with sync_playwright() as pw:
            b = pw.chromium.launch(); a = sys.argv[1:]
            if "--plain" not in a: demo(b, serve(True))
            if "--demo" not in a: plain(b, serve(False))
            b.close()
    finally:
        for p in procs: p.terminate(); p.wait()
        for f in TMP.glob("*.log"):
            for l in f.read_text(errors="replace").splitlines():
                if re.search(r"PHP (Warning|Notice|Fatal|Deprecated)|Uncaught", l): bad.append("log"); print("  LOG", l)
        shutil.rmtree(TMP, ignore_errors=True)
    print(f"NG {len(bad)} / {n}" if bad else f"OK {n}"); sys.exit(bool(bad))
