<?php
declare(strict_types=1);
/* Platform brand: navy monogram mark + brand_name() wordmark.
 * Web pages use the HTML/SVG version (styled in assets/tw-input.css); e-mails use a PNG drawn with GD. */

const PL_BRAND_MARK_SVG = '<svg viewBox="0 0 32 32" class="pl-mark" aria-hidden="true" focusable="false"><rect width="32" height="32" rx="8" fill="#1e3a8a"/><path d="M11.5 23.5v-15h6a4.75 4.75 0 0 1 0 9.5h-6" fill="none" stroke="#fff" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round"/><path d="M19.6 24.4 24.2 19.8m0 0h-3.5m3.5 0v3.5" fill="none" stroke="#a9bff0" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/></svg>';

function brand_wordmark_html(string $cls = 'pl-wm-md', bool $plane = true, string $tid = 'brand-wordmark', string $planeTid = ''): string {
    $t = '';
    foreach (preg_split('/\s+/', trim(brand_name())) ?: [brand_name()] as $i => $w) $t .= '<span class="pl-wm-word pl-wm-c' . ($i === 0 ? 0 : 1) . '">' . h($w) . '</span>';
    $mark = $plane ? '<span class="pl-mark-wrap"' . ($planeTid !== '' ? ' data-testid="' . $planeTid . '"' : '') . '>' . PL_BRAND_MARK_SVG . '</span>' : '';
    return '<span class="pl-wordmark ' . $cls . '" data-testid="' . $tid . '">' . $mark . '<span class="pl-wm-text">' . $t . '</span></span>';
}

/* Draws the mark (navy tile, white P, light-blue up-arrow) at $x,$y with side $s on a truecolor image. */
function brand_mark_draw($im, int $x, int $y, int $s, bool $rounded = true): void {
    $navy = imagecolorallocate($im, 30, 58, 138);
    if ($rounded) {
        $r = (int)round($s * 0.25);
        imagefilledrectangle($im, $x + $r, $y, $x + $s - $r - 1, $y + $s - 1, $navy);
        imagefilledrectangle($im, $x, $y + $r, $x + $s - 1, $y + $s - $r - 1, $navy);
        foreach ([[$x + $r, $y + $r], [$x + $s - $r - 1, $y + $r], [$x + $r, $y + $s - $r - 1], [$x + $s - $r - 1, $y + $s - $r - 1]] as [$cx, $cy]) imagefilledellipse($im, $cx, $cy, $r * 2, $r * 2, $navy);
    } else {
        imagefilledrectangle($im, $x, $y, $x + $s - 1, $y + $s - 1, $navy);
    }
    $white = imagecolorallocate($im, 255, 255, 255);
    $blue = imagecolorallocate($im, 169, 191, 240);
    $u = $s / 32;
    $P = fn(float $v): int => (int)round($v * $u);
    $dot = function (float $cx, float $cy, float $r, int $c) use ($im, $x, $y, $u): void {
        imagefilledellipse($im, (int)round($x + $cx * $u), (int)round($y + $cy * $u), (int)round(2 * $r * $u), (int)round(2 * $r * $u), $c);
    };
    $seg = function (float $x1, float $y1, float $x2, float $y2, float $w, int $c) use ($im, $x, $y, $u, $dot): void {
        $dx = $x2 - $x1; $dy = $y2 - $y1; $l = sqrt($dx * $dx + $dy * $dy) ?: 1.0; $nx = -$dy / $l * $w / 2; $ny = $dx / $l * $w / 2;
        imagefilledpolygon($im, array_map(fn($v, $i) => (int)round(($i % 2 ? $y : $x) + $v * $u), [$x1 + $nx, $y1 + $ny, $x2 + $nx, $y2 + $ny, $x2 - $nx, $y2 - $ny, $x1 - $nx, $y1 - $ny], range(0, 7)), $c);
        $dot($x1, $y1, $w / 2, $c); $dot($x2, $y2, $w / 2, $c);
    };
    $w = 2.6;
    // P bowl: white ring, inner hole and left half filled back with navy, then the straight strokes on top.
    $dot(17.5, 13.25, 4.75 + $w / 2, $white);
    $dot(17.5, 13.25, 4.75 - $w / 2, $navy);
    imagefilledrectangle($im, $P(11.5) + $x, $y + $P(13.25 - 4.75 - $w), $x + $P(17.5) - 1, $y + $P(13.25 + 4.75 + $w), $navy);
    $seg(11.5, 8.5, 11.5, 23.5, $w, $white);
    $seg(11.5, 8.5, 17.5, 8.5, $w, $white);
    $seg(11.5, 18, 17.5, 18, $w, $white);
    $seg(19.6, 24.4, 24.2, 19.8, 2.0, $blue);
    $seg(20.7, 19.8, 24.2, 19.8, 2.0, $blue);
    $seg(24.2, 19.8, 24.2, 23.3, 2.0, $blue);
}

/* Square PNG of the mark ($rounded = transparent rounded corners), drawn 4x and scaled down for smooth edges. */
function brand_mark_png(int $size, bool $rounded): string {
    $big = $size * 4;
    $im = imagecreatetruecolor($big, $big);
    imagealphablending($im, false); imagesavealpha($im, true);
    imagefill($im, 0, 0, imagecolorallocatealpha($im, 0, 0, 0, 127));
    imagealphablending($im, true);
    brand_mark_draw($im, 0, 0, $big, $rounded);
    $out = imagecreatetruecolor($size, $size);
    imagealphablending($out, false); imagesavealpha($out, true);
    imagefill($out, 0, 0, imagecolorallocatealpha($out, 0, 0, 0, 127));
    imagecopyresampled($out, $im, 0, 0, 0, 0, $size, $size, $big, $big);
    ob_start(); imagepng($out); $png = (string)ob_get_clean();
    imagedestroy($im); imagedestroy($out);
    return $png;
}

/* PNG of the wordmark (mark + letters), cached per brand name. */
function brand_wordmark_png(): string {
    $brand = brand_name();
    $file = DATA_DIR . '/cache/brand-wordmark-' . md5($brand . '|v3') . '.png';
    if (is_file($file)) return $file;
    @mkdir(dirname($file), 0775, true);
    foreach (glob(DATA_DIR . '/cache/brand-wordmark-*.png') ?: [] as $old) @unlink($old);
    $font = APP_ROOT . '/assets/fonts/Poppins-SemiBold.ttf';
    $S = 4; $H = 96 * $S; $mark = 72 * $S; $pad = 12 * $S; $gap = 18 * $S; $size = 30 * $S; $space = (int)($size * 0.38);
    $words = preg_split('/\s+/', trim($brand)) ?: [$brand];
    $boxes = []; $tw = 0; $top = 0; $bot = 0;
    foreach ($words as $w) { $b = imagettfbbox($size, 0, $font, $w); $boxes[] = $b; $tw += $b[2] - $b[0]; $top = min($top, $b[7]); $bot = max($bot, $b[1]); }
    $tw += $space * (count($words) - 1);
    $W = $pad * 2 + $mark + $gap + $tw;
    $im = imagecreatetruecolor($W, $H);
    imagealphablending($im, false); imagesavealpha($im, true);
    imagefill($im, 0, 0, imagecolorallocatealpha($im, 0, 0, 0, 127));
    imagealphablending($im, true);
    brand_mark_draw($im, $pad, (int)(($H - $mark) / 2), $mark, true);
    $cols = [imagecolorallocate($im, 15, 23, 42), imagecolorallocate($im, 30, 58, 138)];
    $x = $pad + $mark + $gap;
    $base = (int)(($H - ($bot - $top)) / 2) - $top;
    foreach ($words as $i => $w) {
        imagettftext($im, $size, 0, $x - $boxes[$i][0], $base, $cols[$i === 0 ? 0 : 1], $font, $w);
        $x += ($boxes[$i][2] - $boxes[$i][0]) + $space;
    }
    $out = imagecreatetruecolor((int)($W / $S), (int)($H / $S));
    imagealphablending($out, false); imagesavealpha($out, true);
    imagefill($out, 0, 0, imagecolorallocatealpha($out, 0, 0, 0, 127));
    imagecopyresampled($out, $im, 0, 0, 0, 0, (int)($W / $S), (int)($H / $S), $W, $H);
    imagepng($out, $file);
    imagedestroy($im); imagedestroy($out);
    return $file;
}

/* Wordmark for e-mails (data URI - the mailer turns it into an inline CID image). */
function brand_wordmark_email(int $h = 46): string {
    try { $png = (string)file_get_contents(brand_wordmark_png()); } catch (\Throwable $e) { $png = ''; }
    if ($png === '') return '<div style="font-family:Arial,Helvetica,sans-serif;font-size:24px;font-weight:bold;color:#1e3a8a">' . h(brand_name()) . '</div>';
    return '<img src="data:image/png;base64,' . base64_encode($png) . '" alt="' . h(brand_name()) . '" height="' . $h . '" style="height:' . $h . 'px;width:auto;display:block;border:0">';
}

function brand_email_head(): string {
    return '<div style="margin:0 0 20px;padding-bottom:16px;border-bottom:1px solid #e2e8f0">' . brand_wordmark_email() . '</div>';
}
