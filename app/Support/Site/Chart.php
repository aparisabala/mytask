<?php

namespace App\Support\Site;

use Illuminate\Support\HtmlString;

/** Server-rendered SVG charts that use the page's colour tokens only. */
class Chart
{
    public static function niceStep(float $max): float
    {
        $raw = $max / 5;
        $mag = 10 ** floor(log10(max($raw, 1)));
        foreach ([1, 2, 2.5, 5, 10] as $f) {
            if ($raw <= $f * $mag) {
                return $f * $mag;
            }
        }

        return 10 * $mag;
    }

    /**
     * $series: [['name','color','type'=>'line'|'bar','dash'=>bool,'dots'=>bool,'data'=>[m => ?float]]], months 1..$n
     * $opt: ref => [value, label], label => aria label
     */
    public static function svg(array $series, int $n, array $opt = []): HtmlString
    {
        $W = 720;
        $H = 260;
        $L = 52;
        $R = 12;
        $T = 12;
        $B = 28;
        $max = $opt['ref'][0] ?? 0;
        foreach ($series as $s) {
            foreach ($s['data'] as $v) {
                if ($v !== null) {
                    $max = max($max, $v);
                }
            }
        }
        if ($max <= 0) {
            $max = 1000;
        }
        $step = self::niceStep($max);
        $top = ceil($max / $step) * $step;
        $bw = ($W - $L - $R) / $n;
        $x = fn ($m) => $L + ($m - 0.5) * $bw;
        $y = fn ($v) => $T + (1 - $v / $top) * ($H - $T - $B);
        $o = '';
        for ($v = 0; $v <= $top + 1e-9; $v += $step) {
            $yy = round($y($v), 1);
            $lab = money_short($v);
            $o .= "<line x1='$L' x2='".($W - $R)."' y1='$yy' y2='$yy' class='grid'/><text x='".($L - 6)."' y='".($yy + 4)."' text-anchor='end'>$lab</text>";
        }
        $every = $n <= 12 ? 1 : 6;
        for ($m = 1; $m <= $n; $m++) {
            if ($m === 1 || $m % $every === 0) {
                $o .= "<text x='".round($x($m), 1)."' y='".($H - 8)."' text-anchor='middle'>M$m</text>";
            }
        }
        if (isset($opt['ref'])) {
            $yy = round($y($opt['ref'][0]), 1);
            $o .= "<line x1='$L' x2='".($W - $R)."' y1='$yy' y2='$yy' class='ref'/>";
        }
        $bars = array_values(array_filter($series, fn ($s) => ($s['type'] ?? 'line') === 'bar'));
        $k = count($bars);
        foreach ($bars as $bi => $s) {
            $w = min(($bw * 0.72 - ($k - 1) * 2) / max($k, 1), 22);
            foreach ($s['data'] as $m => $v) {
                if ($v === null || $v <= 0) {
                    continue;
                }
                $x0 = $x($m) - ($k * $w + ($k - 1) * 2) / 2 + $bi * ($w + 2);
                $y0 = $y(0);
                $y1 = $y($v);
                $r = min(4, $w / 2, $y0 - $y1);
                $o .= sprintf("<path d='M%.1f %.1f V%.1f Q%.1f %.1f %.1f %.1f H%.1f Q%.1f %.1f %.1f %.1f V%.1f Z' fill='%s'/>",
                    $x0, $y0, $y1 + $r, $x0, $y1, $x0 + $r, $y1, $x0 + $w - $r, $x0 + $w, $y1, $x0 + $w, $y1 + $r, $y0, $s['color']);
            }
        }
        foreach ($series as $s) {
            if (($s['type'] ?? 'line') !== 'line') {
                continue;
            }
            $d = '';
            $pen = false;
            foreach ($s['data'] as $m => $v) {
                if ($v === null) {
                    $pen = false;

                    continue;
                }
                $d .= ($pen ? 'L' : 'M').round($x($m), 1).' '.round($y($v), 1).' ';
                $pen = true;
            }
            $dash = ! empty($s['dash']) ? " stroke-dasharray='6 4'" : '';
            $o .= "<path d='".trim($d)."' fill='none' stroke='{$s['color']}' stroke-width='2' stroke-linejoin='round'$dash/>";
            if (! empty($s['dots'])) {
                foreach ($s['data'] as $m => $v) {
                    if ($v !== null) {
                        $o .= "<circle cx='".round($x($m), 1)."' cy='".round($y($v), 1)."' r='4' fill='{$s['color']}' class='dot'/>";
                    }
                }
            }
        }
        // hover: one hit area per month with a native tooltip listing every series
        for ($m = 1; $m <= $n; $m++) {
            $lines = ['Month '.$m.' · '.month_label($m)];
            foreach ($series as $s) {
                if (array_key_exists($m, $s['data']) && $s['data'][$m] !== null) {
                    $lines[] = $s['name'].': '.money($s['data'][$m]);
                }
            }
            $o .= "<rect class='hit' x='".round($L + ($m - 1) * $bw, 1)."' y='$T' width='".round($bw, 1)."' height='".($H - $T - $B)."'><title>".e(implode("\n", $lines)).'</title></rect>';
        }
        $legend = '';
        foreach ($series as $s) {
            $cls = ($s['type'] ?? 'line') === 'bar' ? 'sw bar' : 'sw'.(! empty($s['dash']) ? ' dash' : '');
            $legend .= "<span><i class='$cls' style='--c:{$s['color']}'></i>".e($s['name']).'</span>';
        }
        if (isset($opt['ref'])) {
            $legend .= "<span><i class='sw ref'></i>".e($opt['ref'][1]).'</span>';
        }

        return new HtmlString("<div class='legend'>$legend</div><svg class='chart' viewBox='0 0 $W $H' role='img' aria-label='".e($opt['label'] ?? 'Chart')."'>$o</svg>");
    }
}
