<?php
/** Kurage Comic — 共通の部品（日付・入力欄・データの置き場・ログイン・画面の枠・CSV）。MIT License / (c) 株式会社エクスブリッジ */
declare(strict_types=1);
function h($s): string { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
function kcm_self(): string { return (string)strtok((string)($_SERVER['REQUEST_URI'] ?? '/kcomic.php'), '?'); }
function kcm_u(string $p = '', array $q = array()): string { $q = ($p !== '' ? array('p' => $p) : array()) + $q; return kcm_self() . ($q ? '?' . http_build_query($q) : ''); }
function kcm_https(): bool { return (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' && $_SERVER['HTTPS'] !== '') || strtolower((string)($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https'; }
function kcm_path(): string { return rtrim(str_replace('\\', '/', dirname(kcm_self())), '/') . '/'; }
function kcm_now(): string { return defined('KCM_TODAY') ? KCM_TODAY . date(' H:i:s') : date('Y-m-d H:i:s'); }
function kcm_today(): string { return defined('KCM_TODAY') ? KCM_TODAY : date('Y-m-d'); }
function kcm_days(string $from, string $to): int { return (int)round((strtotime($to . ' 12:00') - strtotime($from . ' 12:00')) / 86400); }
function kcm_add_days(string $ymd, int $n): string { return $ymd === '' ? '' : date('Y-m-d', strtotime($ymd . ' 12:00 ' . ($n >= 0 ? '+' : '') . $n . ' days')); }
function kcm_rmtree(string $d): void
{
    foreach (array_diff(@scandir($d) ?: array(), array('.', '..')) as $f) { $f = $d . '/' . $f; is_dir($f) && !is_link($f) ? kcm_rmtree($f) : @unlink($f); }
    @rmdir($d);
}
function kcm_sandbox(): string
{
    static $id = null;
    if ($id !== null) return $id;
    $id = '';
    if (!KCM_DEMO) return $id;
    $c = (string)($_COOKIE['kcm_d'] ?? '');
    if (preg_match('/^[a-f0-9]{16}$/', $c) && is_dir(KCM_DATA_DIR . '/demo/' . $c)) $id = $c;
    elseif (preg_match('/bot|crawl|spider|slurp|preview|fetch|curl|python|http|monitor/i', (string)($_SERVER['HTTP_USER_AGENT'] ?? 'bot'))) return $id = '0000000000000000';
    else $id = bin2hex(random_bytes(8));
    if ($id !== $c && PHP_SAPI !== 'cli') setcookie('kcm_d', $id, array('expires' => time() + 86400 * 2, 'path' => rtrim(str_replace('\\', '/', dirname(kcm_self())), '/') . '/', 'secure' => kcm_https(), 'httponly' => true, 'samesite' => 'Lax'));
    return $id;
}
function kcm_dir(): string
{
    $d = KCM_DATA_DIR . (KCM_DEMO ? '/demo/' . kcm_sandbox() : '');
    if (!is_dir($d)) {
        @mkdir($d, 0700, true);
        if (KCM_DEMO) kcm_demo_sweep();
    }
    if (!is_file(KCM_DATA_DIR . '/.htaccess')) @file_put_contents(KCM_DATA_DIR . '/.htaccess', "Require all denied\n");
    return $d;
}
function kcm_demo_sweep(): void { foreach (glob(KCM_DATA_DIR . '/demo/*', GLOB_ONLYDIR) ?: array() as $d) if (filemtime($d) < time() - 86400 * 2) kcm_rmtree($d); }
/** まとめて書く。途中で失敗したら、全部を元に戻す。中で呼ばれたら、外側と一緒にまとめる（PDO の inTransaction は、exec で始めた分を数えない版がある）。 */
function kcm_tx(callable $f)
{
    static $in = false; if ($in) return $f();
    $db = kcm_db(); if ($in) return $f();
    $db->exec('BEGIN IMMEDIATE'); $in = true;
    try { $r = $f(); $db->exec('COMMIT'); return $r; } catch (Throwable $e) { try { $db->exec('ROLLBACK'); } catch (Throwable $x) { } throw $e; } finally { $in = false; }
}
/** 数は数のまま渡す（文字として渡すと、式と比べたときに一致しない）。 */
function kcm_stmt(string $sql, array $a): PDOStatement { $s = kcm_db()->prepare($sql); foreach (array_values($a) as $i => $v) $s->bindValue($i + 1, $v, is_int($v) || is_bool($v) ? PDO::PARAM_INT : ($v === null ? PDO::PARAM_NULL : PDO::PARAM_STR)); $s->execute(); return $s; }
function kcm_one(string $sql, array $a = array()): ?array { return kcm_stmt($sql, $a)->fetch() ?: null; }
function kcm_all(string $sql, array $a = array()): array { return kcm_stmt($sql, $a)->fetchAll(); }
function kcm_exec(string $sql, array $a = array()): void { kcm_stmt($sql, $a); }
function kcm_count(string $sql, array $a = array()): int { return (int)array_values(kcm_one($sql, $a) ?? array(0))[0]; }
function kcm_set(string $k, ?string $v = null): string
{
    if ($v !== null) { kcm_exec('INSERT INTO settings (k, v) VALUES (?, ?) ON CONFLICT(k) DO UPDATE SET v = excluded.v', array($k, $v)); return $v; }
    return (string)(kcm_one('SELECT v FROM settings WHERE k = ?', array($k))['v'] ?? '');
}
function kcm_insert(string $table, array $v): int
{
    $v += array('created_at' => kcm_now(), 'updated_at' => kcm_now());
    kcm_exec('INSERT INTO ' . $table . ' (' . implode(', ', array_keys($v)) . ') VALUES (' . implode(', ', array_fill(0, count($v), '?')) . ')', array_values($v));
    return (int)kcm_db()->lastInsertId();
}
function kcm_update(string $table, int $id, array $v): void
{
    $v['updated_at'] = kcm_now();
    kcm_exec('UPDATE ' . $table . ' SET ' . implode(', ', array_map(fn($k) => $k . ' = ?', array_keys($v))) . ' WHERE id = ?', array_merge(array_values($v), array($id)));
}
function kcm_get(string $table, int $id): ?array { return $id ? kcm_one('SELECT * FROM ' . $table . ' WHERE id = ?', array($id)) : null; }
function kcm_new_stamp(): string { return bin2hex(random_bytes(12)); }
function kcm_session_start(): void
{
    session_name('kcomic_' . substr(hash('sha256', KCM_HOME . "\0" . KCM_DATA_DIR), 0, 12));
    ini_set('session.use_strict_mode', '1'); ini_set('session.use_only_cookies', '1'); ini_set('session.gc_maxlifetime', '28800');
    session_set_cookie_params(array('lifetime' => 0, 'path' => kcm_path(), 'secure' => kcm_https(), 'httponly' => true, 'samesite' => 'Lax'));
    session_start();
}
function kcm_in(): bool { return kcm_me() !== null; }
function kcm_enter(array $u): void { session_regenerate_id(true); $_SESSION = array('kcm_in' => array('id' => (int)$u['id'], 'fp' => kcm_fp($u))); }
/** 合言葉の決まり。戻り値はエラーの言葉。 */
function kcm_pass_check(string $p, string $login): string
{
    if (mb_strlen($p) < KCM_PASS_MIN) return '合言葉は ' . KCM_PASS_MIN . ' 文字以上にしてください。'; if (strlen($p) > 72) return '合言葉が長すぎます（72バイトまで）。';
    return $login !== '' && mb_stripos($p, $login) !== false ? '合言葉に、入るときの名前を入れないでください。' : (count(array_unique(mb_str_split($p))) < 4 ? '同じ文字の繰り返しの合言葉は使えません。' : '');
}
function kcm_csrf(): string { if (empty($_SESSION['kcm_csrf'])) $_SESSION['kcm_csrf'] = bin2hex(random_bytes(16)); return '<input type="hidden" name="csrf" value="' . h($_SESSION['kcm_csrf']) . '">'; }
function kcm_csrf_ok(): bool { return isset($_SESSION['kcm_csrf'], $_POST['csrf']) && is_string($_POST['csrf']) && hash_equals((string)$_SESSION['kcm_csrf'], $_POST['csrf']); }
function kcm_post(): bool { return ($_SERVER['REQUEST_METHOD'] ?? '') === 'POST'; }
function kcm_go(string $url): void { header('Location: ' . $url); }
function kcm_gate(string $file, string $login = '', bool $undo = false): bool
{
    $h = @fopen(kcm_dir() . '/' . $file, 'c+'); if (!$h) return false;
    flock($h, LOCK_EX); $now = time(); $keys = array('ip:' . (string)($_SERVER['REMOTE_ADDR'] ?? '') => 10); if ($login !== '') $keys['login:' . hash('sha256', mb_strtolower($login))] = 20;
    $a = json_decode((string)stream_get_contents($h), true) ?: array();
    foreach ($a as $k => $ts) { $a[$k] = array_values(array_filter((array)$ts, fn($t) => $t > $now - 600)); if (!$a[$k]) unset($a[$k]); }
    $ok = true; foreach ($keys as $k => $max) if (count($a[$k] ?? array()) >= $max) $ok = false;
    if ($undo) { foreach ($keys as $k => $_) if (!empty($a[$k])) { array_pop($a[$k]); if (!$a[$k]) unset($a[$k]); } } elseif ($ok) foreach ($keys as $k => $_) $a[$k][] = $now;
    ftruncate($h, 0); rewind($h); fwrite($h, (string)json_encode($a)); fflush($h); flock($h, LOCK_UN); fclose($h);
    return $ok;
}
function kcm_msgs(string $msg, string $err): string { return ($msg !== '' ? '<div class="ok-msg">' . h($msg) . '</div>' : '') . ($err !== '' ? '<div class="err">' . nl2br(h($err)) . '</div>' : ''); }
function kcm_tag(string $cls, string $text): string { return '<span class="lv ' . h($cls) . '">' . h($text) . '</span>'; }
function kcm_flash(?string $s = null): string { if ($s !== null) { $_SESSION['kcm_flash'] = $s; return ''; } $m = (string)($_SESSION['kcm_flash'] ?? ''); unset($_SESSION['kcm_flash']); return $m; }
function kcm_get_i(string $k): int { return is_scalar($_GET[$k] ?? 0) ? (int)($_GET[$k] ?? 0) : 0; }
function kcm_get_s(string $k): string { return is_string($_GET[$k] ?? '') ? ($_GET[$k] ?? '') : ''; }
function kcm_post_s(string $k, int $n = 300): string { return is_string($_POST[$k] ?? '') ? mb_substr(trim(mb_scrub($_POST[$k] ?? '', 'UTF-8')), 0, $n) : ''; }
function kcm_json(string $s): array { $a = json_decode($s, true); return is_array($a) ? $a : array(); }
function kcm_h1(string $t, string $btn = ''): string { return '<div class="bar" style="justify-content:space-between"><h1>' . h($t) . '</h1><div class="bar noprint">' . $btn . '</div></div>'; }
function kcm_a(string $label, string $p, array $q = array(), string $cls = 'btn ghost sm'): string { return '<a class="' . $cls . '" href="' . h(kcm_u($p, $q)) . '">' . h($label) . '</a>'; }
/** $stack=true は、スマホで1行ずつ縦に並べる（押す所が画面の外に出ないように）。 */
function kcm_table(array $head, array $rows, string $empty, bool $stack = false): string
{
    if (!$rows) return '<p class="mut">' . h($empty) . '</p>';
    $o = '<div class="scroll-x"><table' . ($stack ? ' class="stack"' : '') . '><tr>'; foreach ($head as $x) $o .= '<th>' . h($x) . '</th>'; $o .= '</tr>';
    foreach ($rows as $r) { $o .= '<tr>'; foreach ($r as $c) $o .= '<td>' . $c . '</td>'; $o .= '</tr>'; }
    return $o . '</table></div>';
}
function kcm_card(string $h, string $body): string { return '<div class="card"><h2>' . h($h) . '</h2>' . $body . '</div>'; }
function kcm_csv_out(string $name) { header('Content-Type: text/csv; charset=utf-8'); header("Content-Disposition: attachment; filename*=UTF-8''" . rawurlencode($name . '_' . date('Ymd') . '.csv')); $o = fopen('php://output', 'w'); fwrite($o, "\xEF\xBB\xBF"); return $o; }
/** 表計算で式として動く頭の文字（前に空白や改行があっても、全角でも）には ' を付ける。数だけの値はそのまま。 */
function kcm_csv_cell($x): string { $x = (string)$x; return preg_match('/^[\s\x{3000}\x00-\x1F]*[=+\-@＝＋－＠|%]/u', $x) && !preg_match('/^-?\d+(\.\d+)?$/D', $x) || preg_match('/^[\t\r\n]/', $x) ? "'" . $x : $x; }
function kcm_put($o, array $row): void { fputcsv($o, array_map('kcm_csv_cell', $row), ',', '"', ''); }
function kcm_fields(array $spec, array $v): string
{
    $o = '<div class="fg">';
    foreach ($spec as $f) {
        $k = $f['k']; $t = $f['t'] ?? 'text'; $val = (string)($v[$k] ?? ''); $w = 'w' . ($f['w'] ?? 2);
        if (!empty($f['g'])) $o .= '<h3 class="g" data-g="' . h($k) . '">' . h($f['g']) . '</h3>';
        $lab = h($f['l']) . (!empty($f['req']) ? ' <span class="req">*</span>' : ''); $help = !empty($f['help']) ? '<p class="mut" style="margin:2px 0 0">' . h($f['help']) . '</p>' : '';
        if ($t === 'check') { $o .= '<div class="' . $w . '" data-f="' . h($k) . '"><label class="c"><input type="checkbox" id="f_' . h($k) . '" name="' . h($k) . '" value="1"' . ((int)$val ? ' checked' : '') . '> <span>' . $lab . '</span></label>' . $help . '</div>'; continue; }
        $o .= '<div class="' . $w . '" data-f="' . h($k) . '"><label class="f" for="f_' . h($k) . '">' . $lab . '</label>';
        if ($t === 'select' || $t === 'ref') { $o .= '<select id="f_' . h($k) . '" name="' . h($k) . '">'; foreach ($f['o'] ?? array('' => '（なし）') as $ok => $ot) $o .= '<option value="' . h($ok) . '"' . ((string)$ok === $val ? ' selected' : '') . '>' . h($ot) . '</option>'; $o .= '</select>'; }
        elseif ($t === 'textarea') $o .= '<textarea id="f_' . h($k) . '" name="' . h($k) . '"' . (!empty($f['rows']) ? ' style="min-height:' . (int)$f['rows'] * 30 . 'px"' : '') . ' placeholder="' . h($f['ph'] ?? '') . '">' . h($val) . '</textarea>';
        else $o .= '<input type="text" id="f_' . h($k) . '" name="' . h($k) . '" value="' . h($val) . '" placeholder="' . h($f['ph'] ?? ($t === 'date' ? '2026-04-01' : '')) . '"' . ($t === 'num' ? ' inputmode="decimal"' : '') . ($t === 'date' ? ' autocomplete="off"' : '') . '>';
        $o .= $help . '</div>';
    }
    return $o . '</div>';
}

function kcm_db(): PDO
{
    static $db = null, $at = ''; $path = kcm_dir() . '/kcomic.sqlite'; if ($db !== null && $at === $path) return $db;
    $at = $path; $db = new PDO('sqlite:' . $path, null, null, array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC));
    $db->exec('PRAGMA busy_timeout=15000'); $db->exec('PRAGMA foreign_keys=ON'); $db->exec('PRAGMA secure_delete=ON');
    if ((int)$db->query('PRAGMA user_version')->fetchColumn() < KCM_SCHEMA) {   // 表を作るのは、鍵を取った1人だけ（同時に開かれてもぶつからない）
        $h = fopen(kcm_dir() . '/schema.lock', 'c'); if (!$h || !flock($h, LOCK_EX)) throw new RuntimeException('データの置き場に書けません');
        try { if ((int)$db->query('PRAGMA user_version')->fetchColumn() < KCM_SCHEMA) kcm_make_tables($db); } finally { flock($h, LOCK_UN); fclose($h); }
    }
    if (KCM_DEMO) @touch(kcm_dir());
    return $db;
}
function kcm_make_tables(PDO $db): void
{
    $db->query('PRAGMA journal_mode=' . (KCM_DEMO ? 'DELETE' : 'WAL'))->fetchAll();
    $new = !$db->query("SELECT COUNT(*) FROM sqlite_master WHERE name = 'users'")->fetchColumn();
    $id = '(id INTEGER PRIMARY KEY AUTOINCREMENT, '; $t = 'created_at TEXT, updated_at TEXT)';
    $s = fn(string $k) => $k . " TEXT NOT NULL DEFAULT '', ";
    $db->exec("CREATE TABLE IF NOT EXISTS settings (k TEXT PRIMARY KEY, v TEXT)");
    // 使う人。stamp は合言葉・役割・停止を変えるたびに作り直す印
    $db->exec("CREATE TABLE IF NOT EXISTS users $id login TEXT NOT NULL UNIQUE, name TEXT NOT NULL, role TEXT NOT NULL, hash TEXT NOT NULL, active INTEGER NOT NULL DEFAULT 1, stamp TEXT NOT NULL, $t");
    // 商品。facts は事実と記録（1行に1つ）・who は「だれ／困りごと」（1行に1つ）・special は別の決まりのある業種か
    $db->exec("CREATE TABLE IF NOT EXISTS goods $id name TEXT NOT NULL, " . $s('facts') . $s('who') . "special INTEGER NOT NULL DEFAULT 0, " . $s('by_') . $t);
    // 絵と写真。kind は photo（自社で撮った写真）・mine（自分で描いた・描いてもらった絵）・ai（AI の絵）。looks は商品が写るか・ken は使ってよいと確かめた記録
    $db->exec("CREATE TABLE IF NOT EXISTS picts $id name TEXT NOT NULL, kind TEXT NOT NULL, looks INTEGER NOT NULL DEFAULT 0, " . $s('people') . $s('ken') . "w INTEGER NOT NULL DEFAULT 0, h INTEGER NOT NULL DEFAULT 0, " . $s('sha') . $s('by_') . $t);
    // 漫画の下書き。koma はコマの並び（JSON）・who は選んだ「だれ／困りごと」の1行・cast_ は登場人物・showf は使った事実を下に出すか
    $db->exec("CREATE TABLE IF NOT EXISTS comics $id goods_id INTEGER NOT NULL, title TEXT NOT NULL, n INTEGER NOT NULL DEFAULT 4, cols INTEGER NOT NULL DEFAULT 2, " . $s('who') . $s('cast_') . $s('koma') . $s('end_') . "showf INTEGER NOT NULL DEFAULT 1, " . $s('ideas') . "rev INTEGER NOT NULL DEFAULT 1, " . $s('by_') . $t);
    // 人が確かめた漫画。snap は中身の全部、画像は out/番号.png。中身が変わると、下書きの hash と合わなくなる
    $db->exec("CREATE TABLE IF NOT EXISTS oks $id comic_id INTEGER NOT NULL, no INTEGER NOT NULL, snap TEXT NOT NULL, hash TEXT NOT NULL, w INTEGER NOT NULL, h INTEGER NOT NULL, " . $s('used') . $s('by_') . $t);
    $db->exec("CREATE TABLE IF NOT EXISTS hist $id comic_id INTEGER NOT NULL DEFAULT 0, " . $s('who') . "act TEXT NOT NULL, " . $s('body') . $t);
    $db->exec("CREATE TABLE IF NOT EXISTS logs $id who TEXT NOT NULL, act TEXT NOT NULL, $t");
    $db->exec('CREATE INDEX IF NOT EXISTS h_p ON hist(comic_id); CREATE INDEX IF NOT EXISTS o_p ON oks(comic_id)');
    if ($new && KCM_DEMO) kcm_demo_seed();
    $db->exec('PRAGMA user_version=' . KCM_SCHEMA);
}
function kcm_log(string $act): void { kcm_insert('logs', array('who' => (string)($GLOBALS['kcm_agent'] ?? '') ?: (string)(kcm_me()['name'] ?? '設定'), 'act' => mb_substr($act, 0, 300))); }

/* ================= ログイン（1人ずつ） ================= */
function kcm_roles(): array { return array('admin' => '管理', 'check' => '確かめる人', 'write' => '作る人'); }
/** 入った印。置いたフォルダ・人・役割・合言葉のハッシュ・stamp から作り、開くたびに確かめる（同じホストに複数置いても混ざらない・停止や変更ですぐ止まる）。 */
function kcm_fp(array $u): string { return hash('sha256', implode("\0", array(KCM_HOME, realpath(KCM_DATA_DIR) ?: KCM_DATA_DIR, $u['id'], $u['role'], $u['hash'], $u['stamp']))); }
function kcm_me(): ?array
{
    static $me = false, $key = '';
    $k = serialize(array($_SESSION['kcm_in'] ?? null, $_SESSION['kcm_demo_role'] ?? null));
    if ($me !== false && $k === $key) return $me;
    $key = $k;
    if (KCM_DEMO) { $r = (string)($_SESSION['kcm_demo_role'] ?? 'admin'); return $me = kcm_one('SELECT * FROM users WHERE login = ?', array('demo-' . (isset(kcm_roles()[$r]) ? $r : 'admin'))); }
    $s = $_SESSION['kcm_in'] ?? null; if (!is_array($s)) return $me = null;
    $u = kcm_get('users', (int)($s['id'] ?? 0));
    if (!$u || (int)$u['active'] !== 1 || !hash_equals(kcm_fp($u), (string)($s['fp'] ?? ''))) return $me = null;
    return $me = $u;
}
function kcm_role(): string { return (string)(kcm_me()['role'] ?? ''); }
function kcm_admin(): bool { return kcm_role() === 'admin'; }
/** 承認できる人（管理・確かめる人）か。作る人は、下書きまで。 */
function kcm_can_ok(): bool { return in_array(kcm_role(), array('admin', 'check'), true); }
function kcm_other_admin(int $id): bool { return kcm_count("SELECT COUNT(*) FROM users WHERE role = 'admin' AND active = 1 AND id <> ?", array($id)) > 0; }


/* ================= 画面 ================= */
function kcm_head(string $title, string $lang = 'ja', bool $private = true): void
{
    header('Content-Type: text/html; charset=utf-8'); header('Cache-Control: no-store'); header('X-Content-Type-Options: nosniff'); header('Referrer-Policy: same-origin'); header('X-Frame-Options: SAMEORIGIN');
    $robots = !KCM_DEMO || !$private;   // 会社の画面は検索に出さない。公開デモだけは載せる
    if ($robots) header('X-Robots-Tag: noindex');
    $c = h(KCM_BRAND_COLOR);
    echo '<!doctype html><html lang="' . h($lang) . '"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">'
       . ($robots ? '<meta name="robots" content="noindex">' : '') . '<meta name="color-scheme" content="light only"><meta name="theme-color" content="' . $c . '"><title>' . h($title) . '</title><style>'
       . ':root{--b:' . $c . ';--bd:#7a3310;--ink:#1b2329;--mut:#55626c;--line:#ecd9cc;--paper:#fdf8f3;--soft:#fbeadd}'
       . '*{box-sizing:border-box}html,body{overflow-x:hidden;max-width:100%}'
       . 'body{margin:0;background:var(--paper);color:var(--ink);font-family:-apple-system,BlinkMacSystemFont,"Segoe UI","Hiragino Sans","Noto Sans JP",Meiryo,sans-serif;line-height:1.7;-webkit-text-size-adjust:100%}'
       . 'img{max-width:100%}.wrap{max-width:1140px;margin:0 auto;padding:14px}a{color:var(--bd)}'
       . 'header.top{background:#fff;border-bottom:3px solid var(--b)}header.top .wrap{display:flex;align-items:center;gap:10px;padding:9px 14px;flex-wrap:wrap}'
       . 'a.brand{display:flex;align-items:center;gap:8px;color:var(--ink);text-decoration:none;font-weight:900;font-size:16.5px;min-width:0}a.brand img{width:32px;height:36px;object-fit:contain;flex:0 0 auto}a.brand small{display:block;font-size:11px;font-weight:400;color:var(--mut);line-height:1.2}'
       . 'nav.tabs{display:flex;gap:6px;flex-wrap:wrap;margin-left:auto;align-items:center}nav.tabs a{font-size:13px;padding:5px 11px;border:1px solid var(--line);border-radius:99px;text-decoration:none;color:var(--mut);background:#fff;white-space:nowrap}nav.tabs a.on{border-color:var(--b);color:var(--bd);font-weight:800}'
       . '.card{background:#fff;border:1px solid var(--line);border-radius:16px;padding:16px;margin:12px 0;min-width:0}'
       . 'h1{font-size:21px;margin:2px 0 8px;line-height:1.4;word-break:break-word}h2{font-size:16.5px;margin:0 0 8px}h3{font-size:15px;margin:12px 0 6px}p{margin:0 0 8px}.mut{color:var(--mut);font-size:13.5px}'
       . '.btn{display:inline-flex;align-items:center;justify-content:center;gap:6px;background:var(--b);color:#fff;border:0;border-radius:12px;padding:11px 18px;font-size:15px;font-weight:800;cursor:pointer;text-decoration:none;font-family:inherit;-webkit-appearance:none}'
       . '.btn.ghost{background:#fff;color:var(--bd);border:2px solid var(--b)}.btn.gray{background:#fff;color:var(--mut);border:2px solid #ccd7de}.btn.sm{font-size:13px;padding:6px 12px;border-radius:9px;white-space:nowrap}'
       . '.lv{display:inline-block;border-radius:7px;padding:1px 9px;font-size:12.5px;font-weight:900;max-width:100%}.lv.over,.lv.leak,.lv.trouble,.lv.notfixed,.lv.ng{background:#fdeaea;color:#a11d1d;border:1px solid #eab6b6}.lv.near,.lv.draft,.lv.unknown,.lv.hold{background:#fff4d6;color:#7a5200;border:1px solid #ecd08a}.lv.ok,.lv.fixed{background:#e7f5ea;color:#1c5e2c;border:1px solid #addcb7}.lv.gray,.lv.na{background:#eef0f2;color:#4b5563;border:1px solid #d1d5db}'
       . 'input[type=text],input[type=password],input[type=search],input[type=file],select,textarea{width:100%;font-size:16px;font-family:inherit;border:2px solid var(--line);border-radius:11px;padding:9px 12px;background:#fff;color:var(--ink)}textarea{min-height:80px;line-height:1.7}'
       . 'label.f{display:block;font-size:13px;font-weight:800;margin:10px 0 4px}label.c{display:inline-flex;gap:6px;align-items:flex-start;margin:10px 12px 2px 0;font-size:14.5px;font-weight:700}label.c input{margin-top:6px}.req{color:#b42318}'
       . '.fg{display:grid;grid-template-columns:repeat(6,minmax(0,1fr));gap:0 12px}.fg>*{min-width:0}.w1{grid-column:span 6}.w2{grid-column:span 3}.w3{grid-column:span 2}.fg h3.g{grid-column:span 6;border-top:1px dashed var(--line);padding-top:10px;margin:14px 0 0;color:var(--bd)}'
       . '.grid2{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:12px}.grid2>*{min-width:0}.grid4{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:10px}.grid4>*{min-width:0}'
       . '.scroll-x{overflow-x:auto;-webkit-overflow-scrolling:touch;max-width:100%}table{border-collapse:collapse;width:100%;font-size:13.5px}th,td{border-bottom:1px solid var(--line);padding:7px 9px;text-align:left;vertical-align:top;word-break:break-word}th{background:#fbeadd;white-space:nowrap;font-size:12.5px}td.n,th.n{text-align:right;font-variant-numeric:tabular-nums;white-space:nowrap}td.d{white-space:nowrap}'
       . 'dl.meta{display:grid;grid-template-columns:max-content minmax(0,1fr);gap:3px 14px;margin:0;font-size:13.5px}dl.meta dt{color:var(--mut)}dl.meta dd{margin:0;word-break:break-word}'
       . '.stat{background:#fff;border:1px solid var(--line);border-radius:14px;padding:12px 14px;min-width:0;display:block}.stat b{display:block;font-size:24px;line-height:1.2}.stat span{font-size:12.5px;color:var(--mut)}a.stat{text-decoration:none;color:var(--ink)}.stat b.ng{color:#a11d1d}'
       . '.note{background:#fff8e6;border:1px solid #e9c46a;color:#5e4500;border-radius:10px;padding:8px 12px;font-size:13px;margin:10px 0}.info{background:#fdf1e6;border:1px solid #e6bf9f;color:#7a3310;border-radius:10px;padding:8px 12px;font-size:13px;margin:10px 0}'
       . '.demo{background:#fff8e6;border:1px solid #e3b440;color:#6b4d00;border-radius:10px;padding:8px 12px;font-size:13px;margin:10px 0}.err{background:#fdeaea;border:1px solid #eab6b6;color:#8a2f2f;border-radius:10px;padding:8px 12px;font-size:14px;margin:10px 0}.ok-msg{background:#e7f5ea;border:1px solid #addcb7;color:#1c5e2c;border-radius:10px;padding:8px 12px;font-size:14px;margin:10px 0}'
       . '.bar{display:flex;gap:8px;align-items:center;flex-wrap:wrap}.bar select{width:auto;max-width:100%}.bar input[type=search]{max-width:320px;flex:1 1 0;min-width:0}li{overflow-wrap:anywhere}'
              . 'details.box{background:#fefaf6;border:1px solid var(--line);border-radius:12px;padding:10px 14px;margin:8px 0}'
       . '.chips{display:flex;gap:6px;flex-wrap:wrap;margin:8px 0}.chips a{font-size:13px;padding:4px 11px;border:1px solid var(--line);border-radius:99px;text-decoration:none;color:var(--mut);background:#fff}.chips a.on{border-color:var(--b);color:var(--bd);font-weight:800;background:var(--soft)}'
       . '.rw{display:block;background:#fff;border:1px solid var(--line);border-left:6px solid var(--line);border-radius:12px;padding:10px 14px;margin:8px 0;text-decoration:none;color:var(--ink)}.rw:hover{background:var(--soft)}.rw.over{border-left-color:#c23b3b}.rw.near{border-left-color:#e0a100}.rw.fin{color:var(--mut)}.rw b{font-size:16px;word-break:break-word}.rw dl{display:flex;flex-wrap:wrap;gap:1px 14px;margin:4px 0 0;font-size:13.5px}.rw dl div{display:flex;gap:5px;min-width:0}.rw dt{color:var(--mut);white-space:nowrap}.rw dd{margin:0;word-break:break-word;min-width:0}'
       . '.it{border:1px solid var(--line);border-radius:12px;padding:10px 14px;margin:10px 0;background:#fff}.it.off{background:#f3f5f7}.cf{border:2px solid #e3b440;background:#fffaf0;border-radius:12px;padding:10px 14px;margin:10px 0}.cf label{display:flex;gap:8px;align-items:flex-start;padding:7px 4px;cursor:pointer}.cf input{width:20px;height:20px;flex:0 0 auto;margin-top:3px}.cf span{min-width:0;word-break:break-word;white-space:pre-wrap}'
       . 'input[type=date]{width:100%;font-size:16px;font-family:inherit;border:2px solid var(--line);border-radius:11px;padding:8px 12px;background:#fff;color:var(--ink);min-height:46px}.nw{white-space:nowrap}.lnk{border:0;background:none;color:var(--mut);text-decoration:underline;font:inherit;cursor:pointer;padding:0}h3.g{color:var(--bd)}'
       . '.src{border-left:5px solid var(--b);background:var(--soft);border-radius:0 10px 10px 0;padding:9px 13px;margin:8px 0;word-break:break-word}.src small{display:block;color:var(--mut);font-size:12.5px}.ctx{color:var(--mut);font-size:13px;margin:4px 0}.old{text-decoration:line-through;color:#8a2f2f;background:#fdeaea}.new{background:#e7f5ea;color:#1c5e2c}'
       . '.pick{display:flex;gap:10px;align-items:flex-start;padding:8px 6px;border-bottom:1px solid var(--line);cursor:pointer}.pick:hover{background:var(--paper)}.pick input{width:20px;height:20px;margin-top:3px;flex:0 0 auto}.pick>span{min-width:0;word-break:break-word}'
       . '.ch{display:block;width:100%;text-align:left;background:#fff;border:2px solid var(--line);border-radius:14px;padding:14px 16px;margin:10px 0;font:inherit;font-size:16.5px;font-weight:700;color:var(--ink);cursor:pointer}.ch:hover,.ch:focus{border-color:var(--b);background:var(--soft)}.ql{margin:0;padding-left:1.4em}.ql li.y{font-weight:800;color:#1c5e2c}'
       . '.pg{height:10px;background:#f0dccd;border-radius:99px;overflow:hidden;margin:6px 0}.pg i{display:block;height:100%;background:var(--b)}.big{font-size:19px;font-weight:800;line-height:1.6}'
       . '[hidden]{display:none!important}footer{text-align:center;font-size:12px;color:var(--mut);padding:14px 0 calc(26px + env(safe-area-inset-bottom))}footer a{color:var(--mut)}'
       . '@media(max-width:760px){.grid2{grid-template-columns:minmax(0,1fr)}.grid4{grid-template-columns:repeat(2,minmax(0,1fr))}.w2,.w3{grid-column:span 6}nav.tabs{margin-left:0;width:100%}.scroll-x>table{min-width:680px}.scroll-x>table.stack{min-width:0}.stack,.stack tbody,.stack tr,.stack td{display:block}.stack tr:first-child{display:none}.stack tr{border-bottom:1px solid var(--line);padding:8px 0}.stack td{border:0;padding:3px 0}}'
       . '@media print{header.top,.noprint,footer,.demo,.owner-bar{display:none!important}body{background:#fff;font-size:10.5pt}.card{border:0;padding:0;margin:0 0 10px}.wrap{max-width:none;padding:0}th{background:#eee!important;-webkit-print-color-adjust:exact;print-color-adjust:exact}.scroll-x{overflow:visible}}'
       . '.koma{border-left:6px solid var(--b)}.koma .mini{width:120px;height:120px;object-fit:cover;border-radius:10px;border:1px solid var(--line);background:#fff}.mihon{display:block;width:100%;max-width:560px;margin:0 auto;border:1px solid var(--line);border-radius:10px;background:#fff}iframe.kami{width:100%;border:1px solid var(--line);border-radius:10px;background:#e8e4e1;display:block}.price{font-size:20px;font-weight:900;color:var(--bd);white-space:nowrap}.th{width:100%;height:150px;object-fit:contain;background:#f3efec;border-radius:10px}'
       . '.post{white-space:pre-wrap;overflow-wrap:anywhere;font-size:16.5px;line-height:1.85;background:#fff;border:1px solid var(--line);border-radius:14px;padding:14px 16px;margin:8px 0}.stopbar{background:#a32020;color:#fff;border-radius:12px;padding:12px 16px;font-weight:800;margin:10px 0}.btn[disabled]{opacity:.5}ul.ng li{margin:4px 0}ul.ng{margin:6px 0;padding-left:1.3em}'
       . '</style></head><body>';
}

function kcm_top(string $on = ''): void
{
    $me = $on !== 'login' ? kcm_me() : null;
    $tabs = array('' => 'きょう', 'goods' => '商品と事実', 'comics' => '漫画', 'picts' => '絵と写真') + (kcm_admin() ? array('rules' => '会社', 'users' => '使う人') : array());
    echo '<header class="top"><div class="wrap"><a class="brand" href="' . h(kcm_u()) . '"><img src="kcomic-mascot.png" width="32" height="36" alt="Kurage"><span>' . KCM_NAME . '<small>' . h(KCM_ORG_NAME) . ($me ? '・' . h($me['name'] . '（' . kcm_roles()[$me['role']] . '）') : '') . '</small></span></a>';
    if ($me && count($tabs) > 1) { echo '<nav class="tabs">'; foreach ($tabs as $p => $t) echo '<a class="' . ($p === $on ? 'on' : '') . '" href="' . h(kcm_u($p)) . '">' . h($t) . '</a>'; echo '</nav>'; }
    echo '</div></header><div class="wrap">';
    if (KCM_DEMO) {
        echo '<div class="demo bar" style="justify-content:space-between"><span>これはデモです。架空の会社の見本で、あなた専用です（ほかの人には見えません）。2日で消えます。人の顔が写った写真は入れないでください。</span><form method="post" class="bar" action="' . h(kcm_u('role')) . '">' . kcm_csrf();
        foreach (kcm_roles() as $k => $l) if ($k !== kcm_role()) echo '<button class="btn gray sm" name="role" value="' . $k . '">' . h($l) . 'の画面にする</button>';
        echo '</form></div>';
    }
}
function kcm_foot(): void
{
    $me = kcm_me();
    echo '</div><footer>' . KCM_NAME;
    if (kcm_admin()) echo '　<a href="' . h(kcm_u('settings')) . '">設定の確かめ</a>';
    if (!KCM_DEMO && $me) echo '　<a href="' . h(kcm_u('password')) . '">自分の合言葉</a>　<form method="post" action="' . h(kcm_u('logout')) . '" style="display:inline">' . kcm_csrf() . '<button class="lnk">ログアウト</button></form>';
    if (KCM_DEMO) echo '<p style="margin:6px 0">これはデモです。<a href="./#ref=kcomic-demo-foot">製品の説明を見る</a></p>';
    echo '</footer></body></html>';
}
function kcm_404(string $why = '見つかりません', int $code = 404): void { http_response_code($code); kcm_head($why . '｜' . KCM_NAME); kcm_top('x'); echo '<div class="card"><h1>' . h($why) . '</h1><a class="btn" href="' . h(kcm_u()) . '">はじめの画面へ</a></div>'; kcm_foot(); }
function kcm_begin(string $title, string $tab, string $btn = '', string $err = ''): void { kcm_head($title . '｜' . KCM_NAME); kcm_top($tab); echo kcm_msgs(kcm_flash(), $err) . kcm_h1($title, $btn); }
/** 送られた値を欄の決まりで読む。戻り値は [値, エラー]。読めない値は、黙って空にしない。 */
function kcm_read(array $spec, array $src): array
{
    $v = array(); $err = '';
    foreach ($spec as $f) {
        $k = $f['k']; $t = $f['t'] ?? 'text'; $in = $src[$k] ?? ''; $in = is_scalar($in) ? (string)$in : ''; $e = '';
        if ($t === 'check') { $v[$k] = $in !== '' && $in !== '0' ? 1 : 0; continue; }
        $raw = trim(str_replace("\r\n", "\n", mb_scrub($in, 'UTF-8'))); $max = $f['max'] ?? ($t === 'textarea' ? 4000 : 200);
        // 数と日付は、全角・コンマ・「円」が付いていても、同じ形にそろえてしまう（読めないものはそのまま残し、点検で知らせる）
        if ($t === 'num') { $x = str_replace(array(',', '、', ' '), '', mb_convert_kana($raw, 'as', 'UTF-8')); if (preg_match('/^(\d+(?:\.\d+)?)(円|時間|分|日)?$/u', $x, $m)) $raw = $m[1]; }
        if ($t === 'date' && preg_match('#^(\d{4})[-/.年](\d{1,2})[-/.月](\d{1,2})日?$#u', mb_convert_kana($raw, 'as', 'UTF-8'), $m)) $raw = sprintf('%04d-%02d-%02d', $m[1], $m[2], $m[3]);
        if (!empty($f['req']) && $raw === '') $e = $f['l'] . ($t === 'select' ? 'を選んでください。' : 'を入れてください。');
        elseif ($t === 'int') { $x = mb_convert_kana($raw, 'as', 'UTF-8'); if (!preg_match('/^\d{1,6}$/', $x)) $e = $f['l'] . 'は、数字で入れてください。'; $raw = $x; }
        elseif ($t === 'select' && !array_key_exists($raw, $f['o'])) $e = $f['l'] . 'の値が選ぶ欄にありません。';
        elseif (mb_strlen($raw) > $max) $e = $f['l'] . 'は ' . number_format($max) . ' 字までです（いま ' . number_format(mb_strlen($raw)) . ' 字）。';
        if ($e !== '' && $err === '') $err = $e;
        $v[$k] = $raw;
    }
    return array($v, $err);
}
/** 登録と直しの共通の形。 */
function kcm_edit_form(string $title, array $spec, array $v, string $err, string $tab, string $lead = '', string $extra = '', string $del = '', string $after = ''): void
{
    kcm_head($title . '｜' . KCM_NAME); kcm_top($tab);
    echo '<div class="card"><h1>' . h($title) . '</h1>' . ($lead !== '' ? '<p class="mut">' . h($lead) . '</p>' : '') . kcm_msgs(kcm_flash(), $err) . '<form method="post" enctype="multipart/form-data" id="ef">' . kcm_csrf() . kcm_fields($spec, $v) . $extra . '<p style="margin-top:14px"><button class="btn" name="save" value="1">保存する</button></p></form>'
       . ($del !== '' ? '<form method="post" onsubmit="return confirm(\'消します。元に戻せません。よろしいですか？\')">' . kcm_csrf() . '<button class="btn gray sm" name="del" value="1">' . h($del) . '</button></form>' : '') . '</div>' . $after;
    kcm_foot();
}
