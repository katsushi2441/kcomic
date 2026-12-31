<?php
/** Kurage Comic — 組む。絵の上に、吹き出しと文字を重ねて、1枚の画像にする（絵の中に文字は描かせない）。MIT License / (c) 株式会社エクスブリッジ */
declare(strict_types=1);

/** 並べ方ごとの大きさ（点）。say はせりふの字の大きさ。 */
const KCM_SIZE = array(2 => array('W' => 1080, 'ih' => 500, 'say' => 35, 'cap' => 30, 'title' => 50, 'foot' => 27), 1 => array('W' => 760, 'ih' => 520, 'say' => 34, 'cap' => 29, 'title' => 42, 'foot' => 24));
const KCM_GAP = 18;
const KCM_SAY_LINES = 3;
const KCM_CAP_LINES = 2;

function kcm_tw(string $s, int $px): int { if ($s === '') return 0; $b = imagettfbbox($px * 0.75, 0, KCM_FONT, $s); return $b ? max($b[2], $b[4]) - min($b[0], $b[6]) : 0; }
/** 幅に合わせて折る。数と単位、カタカナの語、短い漢字の語は切らない。行の頭に「、。」や小さい字を置かない。最後に、行の数を変えずに、文の切れ目のよい所へ折り直す。 */
function kcm_wrap(string $s, int $px, int $w): array { $l = kcm_wrap0($s, $px, $w); return ($n = count($l)) < 2 || $n > 4 ? $l : kcm_wrap_nice($s, $px, $w, $n) ?? $l; }
/** 折る場所の悪さ。読点のあと＝0、ひらがなの次に漢字やカタカナが来る所＝1、それ以外＝大きい。null は折れない所。 */
function kcm_brk(string $a, string $b): ?int
{
    if (preg_match('/[、。，．！？!?）)」』】…ー・ぁぃぅぇぉっゃゅょァィゥェォッャュョ]/u', $b) || preg_match('/[「『（(]/u', $a) || preg_match('/^[0-9０-９a-zA-Z.,]{2}$/u', $a . $b) || preg_match('/^[0-9０-９][\p{Han}%％]$/u', $a . $b) || preg_match('/^[ァ-ヶー]{2}$/u', $a . $b)) return null;
    if (preg_match('/[、。！？!?…」』）)]/u', $a)) return 0; if (preg_match('/^[のをがはにでともへ][^ぁ-ん]$/u', $a . $b)) return 1; if (preg_match('/^[ぁ-ん][^ぁ-ん]$/u', $a . $b)) return 2; if (preg_match('/^[るただいな][だかけまなのとよ]$/u', $a . $b)) return 4; return preg_match('/^\p{Han}{2}$/u', $a . $b) ? 12 : (preg_match('/^[をがは][ぁ-ん]$/u', $a . $b) ? 4 : 9);
}
function kcm_wrap_nice(string $s, int $px, int $w, int $n): ?array
{
    $c = mb_str_split($s); $N = count($c); if ($N > 90) return null; $best = array(0 => array(0 => array(0.0, array()))); $tw = array();
    for ($k = 1; $k <= $n; $k++) for ($j = $k; $j <= $N; $j++) { $x = $j === $N ? 0 : kcm_brk($c[$j - 1], $c[$j]); if ($x === null || ($k === $n) !== ($j === $N)) continue; for ($i = $j - 1; $i >= 0; $i--) { if (!isset($best[$k - 1][$i])) continue; $t = implode('', array_slice($c, $i, $j - $i)); $q = $tw[$i . '-' . $j] ??= kcm_tw($t, $px); if ($q > $w) break; $v = $best[$k - 1][$i][0] + $x + 8 * (1 - $q / $w) ** 2 + ($j - $i < 3 ? 8 : 0); if (!isset($best[$k][$j]) || $v < $best[$k][$j][0]) $best[$k][$j] = array($v, array_merge($best[$k - 1][$i][1], array($t))); } }
    return $best[$n][$N][1] ?? null;
}
function kcm_wrap0(string $s, int $px, int $w): array
{
    preg_match_all('/[0-9０-９][0-9０-９,，.．]*(?:[a-zA-Z%％]+|[\p{Han}])?|[A-Za-z][A-Za-z0-9.\/:_-]*|[ァ-ヶー]{2,8}|\p{Han}{2,4}|./u', $s, $m); $o = array(); $l = '';
    foreach ($m[0] as $t) {
        if (kcm_tw($l . $t, $px) <= $w || $l === '') { $l .= $t; if (kcm_tw($l, $px) <= $w) continue; $a = mb_str_split($l); $l = ''; foreach ($a as $c) { if ($l !== '' && kcm_tw($l . $c, $px) > $w) { $o[] = $l; $l = ''; } $l .= $c; } continue; }
        if (preg_match('/^[、。，．！？!?）)」』】…ー・ぁぃぅぇぉっゃゅょァィゥェォッャュョ]/u', $t)) { $e = mb_substr($l, -1); if (mb_strlen($l) > 1 && kcm_tw($l . $t, $px) > $w + $px * 0.6) { $o[] = mb_substr($l, 0, -1); $l = $e . $t; } else $l .= $t; continue; }
        if (preg_match('/[「『（(]$/u', $l) && mb_strlen($l) > 1) { $e = mb_substr($l, -1); $o[] = mb_substr($l, 0, -1); $l = $e . $t; } else { $o[] = $l; $l = $t; }
    }
    if ($l !== '') $o[] = $l; return $o;
}
/** 1コマの幅と、せりふの折れる幅。せりふが2つのときは、しっぽの通る分だけ狭い。 */
function kcm_pw(int $cols): int { $z = KCM_SIZE[$cols]; return intdiv($z['W'] - KCM_GAP * ($cols + 1), $cols); }
function kcm_say_w(int $cols): int { return kcm_pw($cols) - 28 - 62 - 44; }
function kcm_fit_koma(string $w, array $k, int $cols): array
{
    $o = array(); $z = KCM_SIZE[$cols]; foreach (array('left', 'right') as $f) if (($n = count(kcm_wrap($k[$f], $z['say'], kcm_say_w($cols)))) > KCM_SAY_LINES) $o[] = $w . 'の' . KCM_K[$f][0] . 'が長く、' . $n . '行になります。' . KCM_SAY_LINES . '行に収まるよう、短くしてください（いま' . mb_strlen($k[$f]) . '字）';
    if (($n = count(kcm_wrap($k['cap'], $z['cap'], kcm_pw($cols) - 40))) > KCM_CAP_LINES) $o[] = $w . 'の説明の文が長く、' . $n . '行になります。' . KCM_CAP_LINES . '行に収まるよう、短くしてください'; return $o;
}
/** 文字がはみ出さないかを、実際の字の幅で測る。 */
function kcm_fit(array $s): array
{
    if (!function_exists('imagettfbbox') || !is_file(KCM_FONT)) return array('このサーバーでは字を描けません（GD の FreeType と、font フォルダの字を確かめてください）'); $o = array(); $z = KCM_SIZE[$s['cols']]; if (count(kcm_wrap($s['title'], $z['title'], $z['W'] - 80)) > 2) $o[] = '題が長く、2行に収まりません'; if (count(kcm_wrap($s['end'], $z['foot'] + 9, $z['W'] - 80)) > 2) $o[] = '最後の一言が長く、2行に収まりません'; foreach ($s['koma'] as $i => $k) $o = array_merge($o, kcm_fit_koma(($i + 1) . 'コマ目', $k, $s['cols'])); return $o;
}
function kcm_col(GdImage $m, string $hex): int { return (int)imagecolorallocate($m, (int)hexdec(substr($hex, 1, 2)), (int)hexdec(substr($hex, 3, 2)), (int)hexdec(substr($hex, 5, 2))); }
/** 字を置く。y は行の上の端。 */
function kcm_text(GdImage $m, array $lines, int $px, int $x, int $y, int $c, string $al = 'l', int $w = 0): void { foreach ($lines as $i => $l) { $dx = $al === 'c' ? intdiv($w - kcm_tw($l, $px), 2) : 0; imagettftext($m, $px * 0.75, 0, $x + $dx, $y + (int)round($i * $px * 1.38 + $px * 1.02), $c, KCM_FONT, $l); } }
function kcm_th(int $n, int $px): int { return (int)round($n * $px * 1.38); }
function kcm_round(GdImage $m, int $x1, int $y1, int $x2, int $y2, int $r, int $c): void { imagefilledrectangle($m, $x1 + $r, $y1, $x2 - $r, $y2, $c); imagefilledrectangle($m, $x1, $y1 + $r, $x2, $y2 - $r, $c); foreach (array(array($x1 + $r, $y1 + $r), array($x2 - $r, $y1 + $r), array($x1 + $r, $y2 - $r), array($x2 - $r, $y2 - $r)) as $p) imagefilledellipse($m, $p[0], $p[1], $r * 2, $r * 2, $c); }
/** 吹き出し。3倍の大きさで描いてから縮める（線をなめらかにするため）。tx はしっぽの付け根、tl はしっぽの長さ。 */
function kcm_balloon(GdImage $m, int $x, int $y, int $w, int $h, int $tx, int $tl): void
{
    $k = 3; $t = imagecreatetruecolor(($w + 2) * $k, ($h + $tl + 2) * $k); imagealphablending($t, false); imagefill($t, 0, 0, (int)imagecolorallocatealpha($t, 255, 255, 255, 127)); $b = kcm_col($t, '#1f1a17'); $o = kcm_col($t, '#ffffff'); $r = min(34, intdiv($h, 2)) * $k; $q = 4 * $k; $W = $w * $k; $H = $h * $k; $a = ($tx - $x) * $k;
    kcm_round($t, 0, 0, $W, $H, $r, $b); imagefilledpolygon($t, array($a - 15 * $k, $H - $q, $a + 15 * $k, $H - $q, $a + 4 * $k, $H + $tl * $k), $b); kcm_round($t, $q, $q, $W - $q, $H - $q, $r - $q, $o); imagefilledpolygon($t, array($a - 15 * $k + $q + 2, $H - $q - 2, $a + 15 * $k - $q, $H - $q - 2, $a + 4 * $k, $H + $tl * $k - $q * 2), $o);
    imagecopyresampled($m, $t, $x, $y, 0, 0, $w + 2, $h + $tl + 2, ($w + 2) * $k, ($h + $tl + 2) * $k);
}
/** 1コマの文字の場所を決める。戻り値の h は、絵の上に要る高さ。 */
function kcm_plan(array $k, int $cols): array
{
    $z = KCM_SIZE[$cols]; $pw = kcm_pw($cols); $y = 0; $o = array('cap' => null, 'say' => array());
    if ($k['cap'] !== '') { $l = kcm_wrap($k['cap'], $z['cap'], $pw - 40); $h = kcm_th(count($l), $z['cap']) + 20; $o['cap'] = array($l, $h); $y = $h + 8; } else $y = 12;
    foreach (array('left', 'right') as $f) if ($k[$f] !== '') { $l = kcm_wrap($k[$f], $z['say'], kcm_say_w($cols)); $w = max(array_map(fn($x) => kcm_tw($x, $z['say']), $l)) + 48; $w = max(96, $w); $h = kcm_th(count($l), $z['say']) + 30; $o['say'][] = array('s' => $f, 'l' => $l, 'x' => $f === 'left' ? 14 : $pw - 14 - $w, 'y' => $y, 'w' => $w, 'h' => $h); $y += $h + 10; }
    $n = count($o['say']); $o['h'] = $n ? $y + 12 : ($k['cap'] !== '' ? $y - 8 : 0);
    foreach ($o['say'] as $i => &$b) { $b['tx'] = $b['s'] === 'left' ? ($n > 1 ? $b['x'] + 34 : $b['x'] + min(70, intdiv($b['w'], 2))) : $b['x'] + $b['w'] - min(70, intdiv($b['w'], 2)); $b['tl'] = $o['h'] + 26 - $b['y'] - $b['h']; } unset($b); return $o;
}
/** 絵の上か下の端の、平均の色。 */
function kcm_edge(GdImage $m, GdImage $a, int $y): int { $t = imagecreatetruecolor(1, 1); imagecopyresampled($t, $a, 0, 0, 0, max(0, min(imagesy($a) - 4, $y)), 1, 1, imagesx($a), 4); $c = imagecolorat($t, 0, 0); return (int)imagecolorallocate($m, $c >> 16 & 255, $c >> 8 & 255, $c & 255); }
/** 1枚に組む。$draft なら「下書き」の印を重ねる。 */
function kcm_draw(array $s, bool $draft): GdImage
{
    @ini_set('memory_limit', '384M'); $cols = $s['cols']; $z = KCM_SIZE[$cols]; $W = $z['W']; $pw = kcm_pw($cols); $g = KCM_GAP; $plan = array_map(fn($k) => kcm_plan($k, $cols), $s['koma']); $rows = array_chunk($plan, $cols); $zh = array_map(fn($r) => max(array_column($r, 'h')), $rows);
    $tl = kcm_wrap($s['title'], $z['title'], $W - 80); $th = kcm_th(count($tl), $z['title']) + 34; $fp = $z['foot']; $fs = $fp - 4; $facts = array(); if ($s['showf']) foreach ($s['koma'] as $i => $k) if ($k['fact'] !== '') $facts = array_merge($facts, kcm_wrap(($i + 1) . 'コマ目：' . $k['fact'], $fs, $W - 80)); $el = kcm_wrap($s['end'], $fp + 9, $W - 80);
    $ai = (bool)array_filter($s['koma'], fn($k) => ($k['pict']['kind'] ?? '') === 'ai'); $note = kcm_wrap('この漫画の人物と出来事は、架空のものです。' . ($ai ? '人物などの絵に、AI で作ったものがあります。' : ''), $fs, $W - 80); $co = array_filter(array($s['shop'], $s['url']), fn($x) => $x !== '');
    $H = $th + $g; foreach ($zh as $h) $H += $h + $z['ih'] + $g; $fh = ($facts ? kcm_th(count($facts), $fs) + kcm_th(1, $fs) + 18 : 0) + kcm_th(count($note), $fs) + 24; $eh = ($el || $co ? kcm_th(count($el), $fp + 9) + kcm_th(count($co), $fp) + 40 : 0); $H += $fh + $eh;
    $m = imagecreatetruecolor($W, $H); $wh = kcm_col($m, '#ffffff'); $ink = kcm_col($m, '#1f1a17'); $mut = kcm_col($m, '#5c5049'); $bc = kcm_col($m, $s['color']); $cr = kcm_col($m, '#fff1d8'); imagefill($m, 0, 0, $wh); imagefilledrectangle($m, 0, 0, $W, $th, $bc); kcm_text($m, $tl, $z['title'], 40, 15, $wh, 'c', $W - 80);
    $y = $th + $g; $i = 0;
    foreach ($rows as $ri => $r) {
        foreach ($r as $ci => $p) {
            $x = $g + $ci * ($pw + $g); $k = $s['koma'][$i]; $iy = $y + $zh[$ri]; imagefilledrectangle($m, $x, $y, $x + $pw, $iy + $z['ih'], $wh); $f = $k['pict'] ? kcm_pict_dir() . '/' . $k['pict']['id'] . '.jpg' : ''; $a = $f !== '' && is_file($f) ? @imagecreatefromjpeg($f) : false;
            if ($a) {
                $aw = imagesx($a); $ah = imagesy($a); imagefilledrectangle($m, $x, $y, $x + $pw, $iy + intdiv($z['ih'], 2), kcm_edge($m, $a, 0)); imagefilledrectangle($m, $x, $iy + intdiv($z['ih'], 2), $x + $pw, $iy + $z['ih'], kcm_edge($m, $a, $ah - 1));   // 絵の外の空きは、絵の端の色でつなぐ
                if ($k['pict']['looks']) { $q = min($pw / $aw, $z['ih'] / $ah); $dw = (int)round($aw * $q); $dh = (int)round($ah * $q); imagecopyresampled($m, $a, $x + intdiv($pw - $dw, 2), $iy + intdiv($z['ih'] - $dh, 2), 0, 0, $dw, $dh, $aw, $ah); }   // 商品の写真は、切らずに全部見せる
                else { $q = max($pw / $aw, $z['ih'] / $ah); $sw = (int)round($pw / $q); $sh = (int)round($z['ih'] / $q); imagecopyresampled($m, $a, $x, $iy, intdiv($aw - $sw, 2), (int)round(($ah - $sh) * 0.25), $pw, $z['ih'], $sw, $sh); }
            } else { imagefilledrectangle($m, $x, $iy, $x + $pw, $iy + $z['ih'], $cr); kcm_text($m, array('絵がありません'), $z['cap'], $x, $iy + intdiv($z['ih'], 2) - 20, $mut, 'c', $pw); }
            if ($p['cap']) { imagefilledrectangle($m, $x, $y, $x + $pw, $y + $p['cap'][1], $cr); imagefilledrectangle($m, $x, $y + $p['cap'][1], $x + $pw, $y + $p['cap'][1] + 2, $ink); kcm_text($m, $p['cap'][0], $z['cap'], $x + 20, $y + 9, $ink); }
            foreach ($p['say'] as $b) { $by = $y + $b['y'] + $zh[$ri] - $p['h']; kcm_balloon($m, $x + $b['x'], $by, $b['w'], $b['h'], $x + $b['tx'], $b['tl']); kcm_text($m, $b['l'], $z['say'], $x + $b['x'] + 24, $by + 13, $ink); }
            imagesetthickness($m, 4); imagerectangle($m, $x, $y, $x + $pw, $iy + $z['ih'], $ink); imagefilledrectangle($m, $x, $iy + $z['ih'] - 42, $x + 42, $iy + $z['ih'], $ink); kcm_text($m, array((string)($i + 1)), 28, $x, $iy + $z['ih'] - 41, $wh, 'c', 42); $i++;
        }
        $y += $zh[$ri] + $z['ih'] + $g;
    }
    if ($facts) { kcm_text($m, array('漫画に出てくる事実'), $fs, 40, $y, $bc); $y += kcm_th(1, $fs) + 4; kcm_text($m, $facts, $fs, 40, $y, $mut); $y += kcm_th(count($facts), $fs) + 14; } kcm_text($m, $note, $fs, 40, $y, $mut); $y += kcm_th(count($note), $fs) + 24;
    if ($eh) { imagefilledrectangle($m, 0, $H - $eh, $W, $H, $bc); $y = $H - $eh + 16; kcm_text($m, $el, $fp + 9, 40, $y, $wh, 'c', $W - 80); $y += kcm_th(count($el), $fp + 9) + 6; kcm_text($m, array_values($co), $fp, 40, $y, $wh, 'c', $W - 80); }
    if ($draft) { $c = (int)imagecolorallocatealpha($m, 190, 30, 30, 88); for ($q = 380; $q < $H; $q += 620) imagettftext($m, 66, 18, (int)($W * 0.14), $q + 120, $c, KCM_FONT, '下書き・使わない'); }
    return $m;
}
