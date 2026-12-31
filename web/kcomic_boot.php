<?php
/** Kurage Comic — 設定の読み込みと、初めの値。MIT License / (c) 株式会社エクスブリッジ */
declare(strict_types=1);
date_default_timezone_set('Asia/Tokyo'); mb_internal_encoding('UTF-8');
define('KCM_HOME', PHP_SAPI === 'cli' && !getenv('KCM_WEB_TEST') ? __DIR__ : dirname((string)($_SERVER['SCRIPT_FILENAME'] ?? __FILE__)));
if (is_file(KCM_HOME . '/kcomic_config.php')) require KCM_HOME . '/kcomic_config.php';
function kcm_def(string $k, $v): void { if (!defined($k)) define($k, $v); }
kcm_def('KCM_ORG_NAME', '株式会社サンプル');       // 画面に出す会社の名前
kcm_def('KCM_SETUP_PASS', '');                    // 最初の1人を登録するときだけ使う合言葉（空のままでは登録できない）
kcm_def('KCM_MCP_TOKEN', '');                     // AI の入口（MCP）の合言葉。24字以上。空なら閉じている
kcm_def('KCM_API_BASE', '');                      // 画面の「AI に案を頼む」に使う AI（OpenAI 互換の API）の URL。空なら使わない
kcm_def('KCM_API_KEY', '');
kcm_def('KCM_MODEL', '');
kcm_def('KCM_JSON_MODE', true);                   // 'schema'＝形まで指定する・true＝JSON とだけ指定する・false＝指定しない
kcm_def('KCM_EXTRA_PARAMS', array());
kcm_def('KCM_AI_TIMEOUT', 90);
kcm_def('KCM_DAY_MAX', 200);                      // 1日の AI の回数
kcm_def('KCM_PERSON_HOUR', 40);                   // 1人の1時間の AI の回数
kcm_def('KCM_IMG_BASE', '');                      // 画面の「AI に絵を頼む」に使う画像 AI（OpenAI 互換の /images/generations）の URL。空なら使わない
kcm_def('KCM_IMG_KEY', '');
kcm_def('KCM_IMG_MODEL', '');
kcm_def('KCM_IMG_SIZE', '1024x1024');
kcm_def('KCM_IMG_NAME', '');                     // 絵の記録に残す、画像 AI の名前
kcm_def('KCM_IMG_STYLE', '日本の漫画のような、線のはっきりした、色の少ない絵。背景は簡単に。文字、吹き出し、ロゴは入れない。');
kcm_def('KCM_IMG_TIMEOUT', 240);
kcm_def('KCM_FONT', __DIR__ . '/font/MPLUSRounded1c-Bold.ttf');
kcm_def('KCM_DATA_DIR', KCM_HOME . '/kcomic_data');
kcm_def('KCM_DEMO', false);
kcm_def('KCM_BRAND_COLOR', '#8a3b12');
const KCM_NAME = 'Kurage Comic';
const KCM_SCHEMA = 1;
const KCM_PASS_MIN = 10;
const KCM_WEEK = '月火水木金土日';
require __DIR__ . '/kcomic_lib.php';
require __DIR__ . '/kcomic_core.php';
require __DIR__ . '/kcomic_user.php';
require __DIR__ . '/kcomic_draw.php';
require __DIR__ . '/kcomic_pages.php';
if (KCM_DEMO) require KCM_HOME . '/demo_seed/seed.php';
