<?php
// デモのトップ：Kurage Comic の説明。画面は kcomic.php
$url = 'https://proto.exbridge.jp/kcomic/';
$kapp = '19c8b7fd9349e512';   // Kurage App Store の商品の番号
$title = '商品を伝える4コマ・8コマ漫画を、事実と見比べながら作るシステム（Kurage Comic）';
$desc = '商品やサービスを伝える漫画を作るシステムのデモです。事実に無い数、お客様の声に見える言葉、急がせる言葉、長すぎるせりふを、承認の前に止めます。文字と吹き出しは、絵の上にシステムが重ねます。';
$share = '【Kurage Comic】商品を伝える4コマ・8コマ漫画を作るシステム。せりふの数を、選んだ事実の1行と見比べます。架空の会社の見本で試せます。';
$faq = array(
    array('絵が描けなくても作れますか？', '作れます。コマごとに、自分で用意した絵や写真を選ぶか、設定した画像 AI に頼みます。吹き出しと文字は、システムが重ねます。画像 AI の利用料は、その会社へ別に払います。'),
    array('文字まで AI に描かせないのは、なぜですか？', 'AI の絵の中の文字は、字の形がくずれたり、別の字になったりすることがあるからです。このシステムは、同梱の日本語の字で、書いたとおりに重ねます。せりふを直しても、絵は作り直しません。'),
    array('商品の絵も AI で作れますか？', '商品や仕上がりの見た目は、自社で撮った写真を使います。AI の絵として入れると、点検で止まります。実際と違って見えるおそれがあるためです。'),
    array('根拠の無い数は、どう止めますか？', '先に、商品の事実を1行に1つ書きます。コマごとに使う事実を1行選び、その1行に無い数がせりふにあると、承認できません。数を使わない言いすぎは、見つけられないことがあります。'),
    array('お客様の体験談の漫画は作れますか？', '作れません。このシステムの漫画は架空の話で、画像の下に「この漫画の人物と出来事は、架空のものです」と出ます。本当のお客様の声に見える言葉は、点検で止めます。'),
    array('できた漫画は、どこで使えますか？', 'PNG の画像で取り出します。ホームページ、チラシ、SNS に、人が載せます。投稿はしません。横に2つ並べる形（紙・ホームページ）と、縦に1つずつ並べる形（スマホ）があります。'),
    array('漫画を載せると、売れますか？', 'お約束できません。商品の事実を、読む人の困りごとと一緒に伝えるためのシステムです。'),
    array('Claude Code などの AI から使えますか？', '使えます（MCP）。事実と台本を読む、台本の案を書く、点検するところまでです。事実を直す、絵を入れる、承認する、画像を取り出す命令は作っていません。このデモでは閉じています。'),
);
$ld = array('@context' => 'https://schema.org', '@graph' => array(
    array('@type' => 'WebPage', 'name' => $title, 'url' => $url, 'description' => $desc, 'inLanguage' => 'ja'),
    array('@type' => 'SoftwareApplication', 'name' => 'Kurage Comic', 'applicationCategory' => 'BusinessApplication', 'operatingSystem' => 'Web（PHP）', 'url' => $url, 'image' => $url . 'kcomic-ogp.png', 'description' => $desc, 'publisher' => array('@type' => 'Organization', 'name' => '株式会社エクスブリッジ', 'url' => 'https://exbridge.jp/')),
    array('@type' => 'FAQPage', 'mainEntity' => array_map(fn($q) => array('@type' => 'Question', 'name' => $q[0], 'acceptedAnswer' => array('@type' => 'Answer', 'text' => $q[1])), $faq)),
    array('@type' => 'BreadcrumbList', 'itemListElement' => array(array('@type' => 'ListItem', 'position' => 1, 'name' => 'デモ一覧', 'item' => 'https://proto.exbridge.jp/'), array('@type' => 'ListItem', 'position' => 2, 'name' => 'Kurage Comic', 'item' => $url))),
));
function e($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
?><!doctype html>
<html lang="ja"><head>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($title) ?></title>
<meta name="description" content="<?= e($desc) ?>">
<link rel="canonical" href="<?= e($url) ?>">
<meta name="robots" content="index,follow,max-image-preview:large">
<meta name="color-scheme" content="light only">
<meta property="og:type" content="website"><meta property="og:site_name" content="株式会社エクスブリッジ">
<meta property="og:title" content="<?= e($title) ?>"><meta property="og:description" content="<?= e($desc) ?>">
<meta property="og:url" content="<?= e($url) ?>"><meta property="og:image" content="<?= e($url) ?>kcomic-ogp.png"><meta property="og:image:width" content="1200"><meta property="og:image:height" content="630"><meta property="og:locale" content="ja_JP">
<meta name="twitter:card" content="summary_large_image"><meta name="twitter:image" content="<?= e($url) ?>kcomic-ogp.png">
<script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
<style>
:root{--b:#a3471a;--bd:#8a3b12;--ink:#2a1f19;--mut:#6b5b50;--line:#ead9c8;--paper:#fdf8f2}
*{box-sizing:border-box}html,body{overflow-x:hidden;max-width:100%}
body{margin:0;background:var(--paper);color:var(--ink);font-family:-apple-system,BlinkMacSystemFont,"Segoe UI","Hiragino Sans","Noto Sans JP",sans-serif;line-height:1.8}
img{max-width:100%;height:auto}a{color:var(--bd)}
.wrap{width:min(1060px,calc(100% - 32px));margin:0 auto}
header{background:#fff;border-bottom:1px solid var(--line)}
header .wrap{display:flex;align-items:center;gap:10px;padding:12px 0}
header a.brand{display:flex;align-items:center;gap:9px;color:var(--ink);text-decoration:none;font-weight:900}
.brand-mark{width:32px;height:32px;object-fit:contain}
.hero{display:grid;grid-template-columns:minmax(0,1.4fr) minmax(0,.8fr);gap:28px;align-items:center;padding:36px 0 18px}
.hero>*{min-width:0}
.eyebrow{display:inline-block;background:#fbead8;color:var(--bd);border-radius:99px;padding:4px 12px;font-size:12.5px;font-weight:900}
h1{font-size:clamp(25px,5.4vw,40px);line-height:1.35;margin:12px 0}
.lead{color:var(--mut);font-size:16.5px;margin:0 0 14px}
.mascot{width:240px;height:auto;object-fit:contain;justify-self:center}
.btns{display:flex;gap:10px;flex-wrap:wrap}
.btn{display:inline-flex;align-items:center;gap:6px;background:var(--b);color:#fff;font-weight:900;text-decoration:none;padding:13px 24px;border-radius:999px;border:0;font-size:16px;font-family:inherit;cursor:pointer}
.btn.ghost{background:#fff;color:var(--bd);border:1.5px solid var(--b)}
.pshare{display:flex;gap:8px;flex-wrap:wrap;align-items:center;margin:0 0 18px}
.pshare .btn{padding:7px 15px;font-size:13.5px;background:#fff;color:var(--ink);border:1.5px solid #dcb896}
.pshare .btn.xb{background:#2a1f19;color:#fff;border-color:#2a1f19}.pshare .ok{font-size:13px;color:var(--bd);font-weight:800}
.hint{font-size:13px;color:var(--mut);margin-top:8px}
section{padding:22px 0}
h2{font-size:23px;margin:0 0 12px}
h3{font-size:17px;margin:0 0 6px}
.grid3{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
.grid2{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.card{background:#fff;border:1px solid var(--line);border-radius:16px;padding:18px 20px;box-shadow:0 1px 2px rgba(20,40,25,.04);min-width:0}
.card p{margin:0;font-size:15px;color:#3d3029}
.tag{display:inline-block;font-size:12px;font-weight:900;color:var(--bd);background:#fbead8;border-radius:99px;padding:2px 10px;margin-bottom:8px}
.rule{border-left:6px solid var(--b)}
.scroll-x{overflow-x:auto;-webkit-overflow-scrolling:touch}
table{border-collapse:collapse;width:100%;font-size:14.5px;background:#fff}th,td{border:1px solid var(--line);padding:8px 10px;text-align:left;vertical-align:top}th{background:#fbead8}
.steps{counter-reset:s;display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:14px}
.steps .card::before{counter-increment:s;content:counter(s);display:inline-flex;width:30px;height:30px;border-radius:50%;background:var(--b);color:#fff;font-weight:900;align-items:center;justify-content:center;margin-bottom:8px}
details{background:#fff;border:1px solid var(--line);border-radius:12px;padding:12px 16px;margin:0 0 10px}
summary{font-weight:800;cursor:pointer}details p{margin:8px 0 0;color:#3d3029}
footer{padding:26px 0 36px;text-align:center;font-size:13px;color:var(--mut)}footer a{color:var(--mut)}
@media(max-width:820px){.hero,.grid3,.grid2,.steps{grid-template-columns:minmax(0,1fr)}.mascot{width:150px}}</style><?php if (($_SERVER['HTTP_HOST'] ?? '') === 'proto.exbridge.jp'): ?><script>(function(){var s=document.createElement("script");s.src="https://kurage.exbridge.jp/simpletrack.php?url="+encodeURIComponent(location.href)+"&ref="+encodeURIComponent(document.referrer);s.async=true;document.head.appendChild(s)})();</script><?php endif; ?></head><body>
<header><div class="wrap"><a class="brand" href="./"><img class="brand-mark" src="https://exbridge.jp/images/logo-mark-128.png" width="32" height="32" alt="株式会社エクスブリッジ">Kurage Comic</a></div></header>
<main class="wrap">
<div class="hero">
  <div>
    <span class="eyebrow">商品やサービスの良さが、文では伝わりにくい会社へ</span>
    <h1>商品を伝える漫画を、<br>本当のことだけで作る。</h1>
    <p class="lead">商品の事実を1行ずつ書き、4コマか8コマの台本にします。事実に無い数、お客様の声に見える言葉、急がせる言葉は、承認の前に止めます。吹き出しと文字は、絵の上にシステムが重ねます。</p>
    <div class="pshare">
      <a class="btn xb" target="_blank" rel="noopener" href="https://x.com/intent/post?<?= e(http_build_query(array('text' => $share, 'url' => $url . '#ref=x-share-kcomic'))) ?>">𝕏 Xで共有</a>
      <button class="btn cp" type="button" data-copy="<?= e($share . "\n" . $url . '#ref=copy-kcomic') ?>">紹介文とURLをコピー</button>
      <span class="ok" hidden>コピーしました</span>
    </div>
    <div class="btns"><a class="btn" href="kcomic.php?as=check">作る画面を開く</a><?php if ($kapp !== ''): ?> <a class="btn ghost" href="https://kappstore.exbridge.jp/app.php?id=<?= e($kapp) ?>#ref=kcomic-demo">導入版を見る</a><?php endif; ?></div>
    <p class="hint">架空の会社の見本が入っています。あなた専用で、2日で消えます。デモの AI は回数に上限があります。</p>
  </div>
  <img class="mascot" src="kcomic-mascot.png" width="213" height="240" alt="Kurage のマスコット">
</div>
<section><h2>できる漫画と、点検の画面</h2><img src="kcomic-gamen.png" width="1500" height="1000" alt="左は、焼き菓子の箱を伝える4コマ漫画の見本。中央は、包丁の研ぎ直しを伝える8コマ漫画の前半。右は、承認の前に直すところを並べた点検の画面" style="border:1px solid var(--line);border-radius:14px;display:block"><p class="hint">見本の人物の絵は、当社の画像 AI で作りました。箱の絵は、写真の代わりに当社で描いた図です。</p></section>
<section><h2>まず試すこと</h2><div class="steps">
  <div class="card"><h3>止まる台本を直す</h3><p>「60日もつから」「みんなに喜ばれる」「今だけ」と、長すぎるせりふが入った4コマです。直すと、承認できます。</p><p style="margin-top:10px"><a href="kcomic.php?p=comic&amp;id=1&amp;as=check">止まっている漫画を開く</a></p></div>
  <div class="card"><h3>承認して、画像を取り出す</h3><p>確かめ待ちの8コマです。見本を大きく開いて読み、3つの印を付けると、PNG の画像になります。</p><p style="margin-top:10px"><a href="kcomic.php?p=comic&amp;id=2&amp;as=check">8コマを開く</a></p></div>
  <div class="card"><h3>AI に台本の案を頼む</h3><p>AI は、コマごとに使う事実を先に選んでから、せりふを書きます。案の下に、点検の結果が出ます。</p><p style="margin-top:10px"><a href="kcomic.php?p=comic&amp;id=2&amp;as=check#ai">案を頼む所を開く</a></p></div>
</div></section>
<section><h2>できること</h2><div class="grid3">
  <div class="card"><span class="tag">事実</span><h3>先に、事実を1行ずつ書く</h3><p>中身、大きさ、値段、届く時期、受けていないこと。せりふに使える数は、ここに書いた数だけです。</p></div>
  <div class="card"><span class="tag">台本</span><h3>1本で話すのは、1人の困りごと</h3><p>4コマか8コマ。コマごとに、場面、説明、左右のせりふ、使う事実を1行選びます。</p></div>
  <div class="card"><span class="tag">絵</span><h3>文字は、絵に描かせない</h3><p>自分の絵か写真、または設定した画像 AI の絵を選びます。商品そのものは、自社の写真を使います。</p></div>
  <div class="card"><span class="tag">点検</span><h3>承認の前に止める</h3><p>事実に無い数、効果の言いすぎ、お客様の声に見える言葉、急がせる言葉、吹き出しからはみ出す長さ。</p></div>
  <div class="card"><span class="tag">承認</span><h3>人が読んでから、画像になる</h3><p>承認したときの画像を版ごとに残します。使った事実があとで変わると、差し替える漫画として出ます。</p></div>
  <div class="card"><span class="tag">AI の入口</span><h3>Claude Code から使う（MCP）</h3><p>事実を読む、台本の案を書く、点検するところまで。承認するのは人です。</p></div>
</div></section>
<section><h2>できないこと</h2><div class="card rule"><p>縦書きのせりふ、コマの大きさを変えた並べ方、動く漫画は作れません。せりふは1コマに2つまでです。画像 AI の絵では、同じ人の顔や服が、コマごとに少し変わることがあります。絵に描かれているもの、数を使わない言いすぎ、実在の人やほかの作品に似ているかは、人が見て決めます。絵を使ってよいかも、使う画像 AI の利用条件を人が読んで確かめます。決まりに合っているかの判断はしません。薬、化粧品、健康食品、医療、不動産、金融、お酒の決まりの点検は入っていません。実際の会社での試験は、まだしていません。</p></div></section>
<section><h2>よくある質問</h2><?php foreach ($faq as $q): ?><details><summary><?= e($q[0]) ?></summary><p><?= e($q[1]) ?></p></details><?php endforeach; ?></section>
</main>
<footer>株式会社エクスブリッジ　<a href="https://exbridge.jp/">exbridge.jp</a></footer>
<script>document.querySelectorAll('.cp').forEach(function(b){b.addEventListener('click',function(){navigator.clipboard.writeText(b.dataset.copy).then(function(){var o=b.parentNode.querySelector('.ok');o.hidden=false;setTimeout(function(){o.hidden=true},2000)})})})</script>
</body></html>
