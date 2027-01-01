<?php
namespace App\Support;

use Illuminate\Support\Collection;

class Stats
{
    /** Série journalière [labels, values] (chiffre d'affaires) à partir d'une collection de commandes. */
    public static function daily(Collection $orders, int $days = 14): array
    {
        return self::bucket($orders, $days, 'total_amount');
    }

    /**
     * Série journalière sur $days jours : somme d'un champ, ou nombre d'éléments si $field est null.
     * @return array{labels: array, values: array}
     */
    public static function bucket(Collection $items, int $days, ?string $field = null, string $dateField = 'created_at'): array
    {
        $byDay = $items->groupBy(fn ($o) => $o->$dateField->format('Y-m-d'));
        $labels = [];
        $values = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $day = now()->subDays($i);
            $rows = $byDay->get($day->format('Y-m-d'), collect());
            $labels[] = $day->format('d/m');
            $values[] = $field ? (float) $rows->sum($field) : $rows->count();
        }
        return ['labels' => $labels, 'values' => $values];
    }

    /** Évolution entre deux périodes : ['pct' => 12, 'dir' => 'up'|'down'|'flat']. */
    public static function trend(float $current, float $previous): array
    {
        if ($previous <= 0) {
            return ['pct' => $current > 0 ? 100 : 0, 'dir' => $current > 0 ? 'up' : 'flat'];
        }
        $pct = ($current - $previous) / $previous * 100;
        return ['pct' => (int) round(abs($pct)), 'dir' => $pct > 0.5 ? 'up' : ($pct < -0.5 ? 'down' : 'flat')];
    }

    /** Tracés SVG (ligne + aire) d'un mini-graphique sur un cadre 100 x 32. */
    public static function spark(array $values, int $w = 100, int $h = 32): array
    {
        $n = count($values);
        if ($n < 2) {
            $values = [0, 0];
            $n = 2;
        }
        $min = min($values);
        $max = max($values);
        $range = ($max - $min) ?: 1;
        $pad = 3;
        $pts = [];
        foreach ($values as $i => $v) {
            $x = round($i / ($n - 1) * $w, 2);
            $y = ($max == $min) ? $h - $pad : round($h - $pad - (($v - $min) / $range) * ($h - 2 * $pad), 2);
            $pts[] = [$x, $y];
        }
        // courbe lissée (Catmull-Rom → Bézier)
        $d = 'M' . $pts[0][0] . ',' . $pts[0][1];
        for ($i = 0; $i < $n - 1; $i++) {
            $p0 = $pts[max($i - 1, 0)];
            $p1 = $pts[$i];
            $p2 = $pts[$i + 1];
            $p3 = $pts[min($i + 2, $n - 1)];
            $c1x = round($p1[0] + ($p2[0] - $p0[0]) / 6, 2);
            $c1y = round($p1[1] + ($p2[1] - $p0[1]) / 6, 2);
            $c2x = round($p2[0] - ($p3[0] - $p1[0]) / 6, 2);
            $c2y = round($p2[1] - ($p3[1] - $p1[1]) / 6, 2);
            $d .= " C{$c1x},{$c1y} {$c2x},{$c2y} {$p2[0]},{$p2[1]}";
        }
        return ['line' => $d, 'area' => $d . " L{$w},{$h} L0,{$h} Z"];
    }

    public static function money($amount): string
    {
        return number_format((float) $amount, 0, ',', ' ') . ' FCFA';
    }

    /** Date du jour en français (« mardi 24 novembre »). */
    public static function today(): string
    {
        return now()->locale('fr')->translatedFormat('l j F');
    }
}
