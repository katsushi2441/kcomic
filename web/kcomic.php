<?php
/**
 * Kurage Comic（kcomic）
 *
 * 商品の事実だけで、4コマか8コマの漫画を作る。せりふの数は、選んだ事実の1行と見比べる。文字と吹き出しは、絵の上にシステムが重ねる。
 *
 *   ?p=          きょうすること   ?p=goods 商品と事実   ?p=goods_edit 商品を直す
 *   ?p=comics    漫画の一覧   ?p=comic_new 1本作る   ?p=comic 1本の漫画（台本・絵・点検・見本・承認）
 *   ?p=see       組んだ見本（画像）   ?p=out 承認した画像を取り出す   ?p=picts 絵と写真   ?p=img 絵1枚
 *   ?p=rules     会社   ?p=users 使う人   ?p=settings 設定の確かめ
 *   ?p=mcp       AI の入口（MCP。合言葉つき。事実を直す・絵を入れる・承認する・画像を取り出す・消す命令は無い）
 *
 * 置くもの: kcomic.php / kcomic_boot.php / kcomic_lib.php / kcomic_core.php / kcomic_draw.php / kcomic_user.php / kcomic_pages.php / kcomic_mcp.php / font/ / kcomic-mascot.png / kcomic_config.php / .htaccess
 * データ : kcomic_data/（SQLite と画像。初回に .htaccess で外から読めないようにする）
 * 必要  : PHP 8.1 以上・PDO SQLite・mbstring・intl・GD（FreeType 入り。画面の AI を使うなら curl）
 *
 * MIT License / (c) 株式会社エクスブリッジ
 */
declare(strict_types=1);
require __DIR__ . '/kcomic_boot.php';
if (PHP_SAPI !== 'cli' || getenv('KCM_WEB_TEST')) kcm_main();

function kcm_main(): void
{
    header('Referrer-Policy: same-origin'); $p = kcm_get_s('p'); $id = kcm_get_i('id');
    if ($p === 'mcp') { require __DIR__ . '/kcomic_mcp.php'; kcm_mcp_main(); return; }
    kcm_session_start();
    if (KCM_DEMO && isset(kcm_roles()[kcm_get_s('as')])) $_SESSION['kcm_demo_role'] = kcm_get_s('as');
    if (KCM_DEMO && $p === 'role') { if (kcm_post() && kcm_csrf_ok() && isset(kcm_roles()[kcm_post_s('role')])) $_SESSION['kcm_demo_role'] = kcm_post_s('role'); kcm_go(kcm_u()); return; }
    if (!kcm_me()) { kcm_page_login(); return; }
    if (kcm_post() && !kcm_csrf_ok()) { kcm_404(empty($_POST) && (int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 1000000 ? '画像が、このサーバーで受け取れる大きさを超えています。小さくしてから入れてください' : '画面が古くなっています。前の画面を開き直して、もう一度送ってください', 400); return; }
    $ok = in_array($p, array('', 'goods', 'goods_edit', 'comics', 'comic', 'comic_new', 'see', 'out', 'img', 'act', 'picts', 'logout', 'password'), true) || (kcm_admin() && in_array($p, array('rules', 'users', 'user_edit', 'settings'), true));
    if (KCM_DEMO && in_array($p, array('user_edit', 'password', 'logout'), true)) $ok = false;
    if (!$ok) { kcm_404(); return; }
    ('kcm_page_' . ($p === '' ? 'home' : $p))($id);
}
