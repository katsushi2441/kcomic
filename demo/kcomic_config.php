<?php
/** デモ（https://proto.exbridge.jp/kcomic/）の設定。架空の菓子店。訪問者ごとに別の見本データを作り、2日で消す。
 *  台本の案は当社サーバーの gemma4。つなぎ先と合言葉は配置のときに入れる（リポジトリに置かない）。
 *  画像 AI はつながない。見本の絵は、当社の画像 AI で先に作ったもの。 */
define('KCM_ORG_NAME', 'くらげ商店（見本）');
define('KCM_DEMO', true);
define('KCM_API_BASE', '__KCM_API_BASE__');
define('KCM_API_KEY', '__KCM_API_KEY__');
define('KCM_MODEL', 'gemma4:12b-it-qat');
define('KCM_JSON_MODE', 'schema');
define('KCM_EXTRA_PARAMS', array('reasoning_effort' => 'none'));
define('KCM_AI_TIMEOUT', 100);
define('KCM_DAY_MAX', 150);       // デモ全体の1日の回数（訪問者をまたいで数える）
define('KCM_PERSON_HOUR', 12);
