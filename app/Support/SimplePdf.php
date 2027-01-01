<?php
namespace App\Support;

/**
 * Petit générateur de PDF sans dépendance (polices standard Helvetica, accents français, formes, logos).
 * Les coordonnées sont en points depuis le coin HAUT-GAUCHE de la page (A4 = 595,28 × 841,89 pt).
 */
class SimplePdf
{
    public const W = 595.28;
    public const H = 841.89;

    /** Largeurs Helvetica (1/1000 em) pour les caractères 32 à 126. */
    private const REG = [278,278,355,556,556,889,667,191,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,278,278,584,584,584,556,1015,667,667,722,722,667,611,778,722,278,500,667,556,833,722,778,667,778,722,667,611,722,667,944,667,667,611,278,278,278,469,556,333,556,556,500,556,556,278,556,556,222,222,500,222,833,556,556,556,556,333,500,278,556,500,722,500,500,500,334,260,334,584];
    /** Largeurs Helvetica-Bold. */
    private const BOLD = [278,333,474,556,556,889,722,238,333,333,389,584,278,333,278,278,556,556,556,556,556,556,556,556,556,556,333,333,584,584,584,611,975,722,722,722,722,667,611,778,722,278,556,722,611,833,722,778,667,778,722,667,611,722,667,944,667,667,611,333,278,333,584,556,333,556,611,556,611,556,333,611,611,278,278,556,278,889,611,611,611,611,389,556,333,611,556,778,556,556,500,389,280,389,584];

    private array $pages = [];
    private int $cur = -1;
    private array $images = [];   // clé => ['data' => jpeg, 'w' => px, 'h' => px]
    private string $title = '';

    public function __construct(string $title = 'Document')
    {
        $this->title = $title;
        $this->addPage();
    }

    public function addPage(): void
    {
        $this->pages[] = ['ops' => '', 'imgs' => []];
        $this->cur = count($this->pages) - 1;
    }

    public function pageCount(): int
    {
        return count($this->pages);
    }

    public function page(int $i): void
    {
        $this->cur = max(0, min($i, count($this->pages) - 1));
    }

    /* ------------------------------------------------------------ texte ---- */

    /** UTF-8 → octets Windows-1252 (accents), sans emoji ni caractères exotiques. */
    public static function enc(string $s): string
    {
        $s = preg_replace('/[\x{1F000}-\x{1FFFF}\x{2190}-\x{2BFF}\x{FE0F}\x{200B}-\x{200F}]/u', '', $s);
        $s = str_replace(["\u{00A0}", "\u{202F}", "\u{2009}"], ' ', $s);
        $s = preg_replace('/[\r\n\t]+/', ' ', $s);
        if (function_exists('mb_convert_encoding')) {
            return mb_convert_encoding($s, 'Windows-1252', 'UTF-8');
        }

        return (string) iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $s);
    }

    private static function esc(string $bytes): string
    {
        $out = '';
        for ($i = 0, $n = strlen($bytes); $i < $n; $i++) {
            $c = ord($bytes[$i]);
            if ($c === 40 || $c === 41 || $c === 92) {
                $out .= '\\' . $bytes[$i];
            } elseif ($c < 32 || $c > 126) {
                $out .= sprintf('\\%03o', $c);
            } else {
                $out .= $bytes[$i];
            }
        }

        return $out;
    }

    public function width(string $s, float $size, bool $bold = false): float
    {
        $bytes = self::enc($s);
        $tab = $bold ? self::BOLD : self::REG;
        $w = 0;
        for ($i = 0, $n = strlen($bytes); $i < $n; $i++) {
            $c = ord($bytes[$i]);
            if ($c >= 32 && $c <= 126) {
                $w += $tab[$c - 32];
            } elseif ($c >= 192 && $c <= 197) { $w += $tab[ord('A') - 32];
            } elseif ($c === 199) { $w += $tab[ord('C') - 32];
            } elseif ($c >= 200 && $c <= 203) { $w += $tab[ord('E') - 32];
            } elseif ($c >= 204 && $c <= 207) { $w += $tab[ord('I') - 32];
            } elseif ($c === 209) { $w += $tab[ord('N') - 32];
            } elseif ($c >= 210 && $c <= 214) { $w += $tab[ord('O') - 32];
            } elseif ($c >= 217 && $c <= 220) { $w += $tab[ord('U') - 32];
            } elseif ($c >= 224 && $c <= 229) { $w += $tab[ord('a') - 32];
            } elseif ($c === 231) { $w += $tab[ord('c') - 32];
            } elseif ($c >= 232 && $c <= 235) { $w += $tab[ord('e') - 32];
            } elseif ($c >= 236 && $c <= 239) { $w += 278;
            } elseif ($c === 241) { $w += $tab[ord('n') - 32];
            } elseif ($c >= 242 && $c <= 246) { $w += $tab[ord('o') - 32];
            } elseif ($c >= 249 && $c <= 252) { $w += $tab[ord('u') - 32];
            } elseif ($c === 150) { $w += 556;
            } elseif ($c === 151) { $w += 1000;
            } elseif ($c === 146 || $c === 145) { $w += 222;
            } elseif ($c === 171 || $c === 187) { $w += 556;
            } else { $w += 556; }
        }

        return $w * $size / 1000;
    }

    /** Découpe un texte en lignes qui tiennent dans $maxW (mots trop longs coupés). */
    public function wrap(string $s, float $maxW, float $size, bool $bold = false): array
    {
        $lines = [];
        foreach (preg_split('/\R/u', trim($s)) as $para) {
            $line = '';
            foreach (preg_split('/\s+/u', trim($para)) as $word) {
                if ($word === '') {
                    continue;
                }
                while ($this->width($word, $size, $bold) > $maxW) {   // mot plus long que la colonne
                    $cut = mb_strlen($word);
                    while ($cut > 1 && $this->width(mb_substr($word, 0, $cut), $size, $bold) > $maxW) {
                        $cut--;
                    }
                    if ($line !== '') {
                        $lines[] = $line;
                        $line = '';
                    }
                    $lines[] = mb_substr($word, 0, $cut);
                    $word = mb_substr($word, $cut);
                }
                $try = $line === '' ? $word : $line . ' ' . $word;
                if ($line !== '' && $this->width($try, $size, $bold) > $maxW) {
                    $lines[] = $line;
                    $line = $word;
                } else {
                    $line = $try;
                }
            }
            $lines[] = $line;
        }

        return $lines ?: [''];
    }

    private function color(array $rgb, bool $stroke = false): string
    {
        return sprintf('%.3f %.3f %.3f %s ', $rgb[0] / 255, $rgb[1] / 255, $rgb[2] / 255, $stroke ? 'RG' : 'rg');
    }

    /** Écrit une ligne de texte. $y = ligne de base (depuis le haut). $align : L, R ou C dans la largeur $w. */
    public function text(float $x, float $y, string $s, float $size = 10, bool $bold = false, array $rgb = [29, 20, 55], string $align = 'L', ?float $w = null): void
    {
        if ($s === '') {
            return;
        }
        if ($align !== 'L' && $w !== null) {
            $tw = $this->width($s, $size, $bold);
            $x += $align === 'R' ? $w - $tw : ($w - $tw) / 2;
        }
        $this->pages[$this->cur]['ops'] .= sprintf("BT %s/%s %.2f Tf %.2f %.2f Td (%s) Tj ET\n", $this->color($rgb), $bold ? 'F2' : 'F1', $size, $x, self::H - $y, self::esc(self::enc($s)));
    }

    /** Texte sur plusieurs lignes ; retourne la hauteur utilisée. */
    public function paragraph(float $x, float $y, string $s, float $w, float $size = 10, bool $bold = false, array $rgb = [74, 68, 104], float $lead = 1.35): float
    {
        $h = 0;
        foreach ($this->wrap($s, $w, $size, $bold) as $line) {
            $this->text($x, $y + $h, $line, $size, $bold, $rgb);
            $h += $size * $lead;
        }

        return $h;
    }

    /* ----------------------------------------------------------- formes ---- */

    public function rect(float $x, float $y, float $w, float $h, ?array $fill = null, ?array $stroke = null, float $lw = .6, float $r = 0): void
    {
        $py = self::H - $y - $h;
        $op = ($fill ? $this->color($fill) : '') . ($stroke ? $this->color($stroke, true) . sprintf('%.2f w ', $lw) : '');
        $paint = $fill && $stroke ? 'B' : ($fill ? 'f' : 'S');
        if ($r <= 0) {
            $this->pages[$this->cur]['ops'] .= sprintf("%s%.2f %.2f %.2f %.2f re %s\n", $op, $x, $py, $w, $h, $paint);

            return;
        }
        $r = min($r, $w / 2, $h / 2);
        $k = 0.5523 * $r;
        $x2 = $x + $w;
        $y2 = $py + $h;
        $p = sprintf('%.2f %.2f m %.2f %.2f l ', $x + $r, $py, $x2 - $r, $py)
           . sprintf('%.2f %.2f %.2f %.2f %.2f %.2f c ', $x2 - $r + $k, $py, $x2, $py + $r - $k, $x2, $py + $r)
           . sprintf('%.2f %.2f l ', $x2, $y2 - $r)
           . sprintf('%.2f %.2f %.2f %.2f %.2f %.2f c ', $x2, $y2 - $r + $k, $x2 - $r + $k, $y2, $x2 - $r, $y2)
           . sprintf('%.2f %.2f l ', $x + $r, $y2)
           . sprintf('%.2f %.2f %.2f %.2f %.2f %.2f c ', $x + $r - $k, $y2, $x, $y2 - $r + $k, $x, $y2 - $r)
           . sprintf('%.2f %.2f l ', $x, $py + $r)
           . sprintf('%.2f %.2f %.2f %.2f %.2f %.2f c h ', $x, $py + $r - $k, $x + $r - $k, $py, $x + $r, $py);
        $this->pages[$this->cur]['ops'] .= $op . $p . $paint . "\n";
    }

    public function line(float $x1, float $y1, float $x2, float $y2, array $rgb = [230, 221, 251], float $lw = .6): void
    {
        $this->pages[$this->cur]['ops'] .= sprintf("%s%.2f w %.2f %.2f m %.2f %.2f l S\n", $this->color($rgb, true), $lw, $x1, self::H - $y1, $x2, self::H - $y2);
    }

    /* ----------------------------------------------------------- images ---- */

    /** Convertit une image (png, jpg, gif, webp) en JPEG sur fond blanc, redimensionnée ; null si impossible. */
    public static function jpegFromFile(string $file, int $maxPx = 420): ?string
    {
        if (! is_file($file)) {
            return null;
        }
        $raw = (string) @file_get_contents($file);
        if ($raw === '') {
            return null;
        }
        if (! function_exists('imagecreatefromstring')) {
            return substr($raw, 0, 3) === "\xFF\xD8\xFF" ? $raw : null;   // sans GD : seuls les JPEG peuvent être intégrés tels quels
        }
        $src = @imagecreatefromstring($raw);
        if (! $src) {
            return substr($raw, 0, 3) === "\xFF\xD8\xFF" ? $raw : null;
        }
        $w = imagesx($src);
        $h = imagesy($src);
        $ratio = min(1, $maxPx / max($w, $h));
        $nw = max(1, (int) round($w * $ratio));
        $nh = max(1, (int) round($h * $ratio));
        $dst = imagecreatetruecolor($nw, $nh);
        imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);
        ob_start();
        imagejpeg($dst, null, 90);
        $jpeg = (string) ob_get_clean();
        imagedestroy($src);
        imagedestroy($dst);

        return $jpeg ?: null;
    }

    public function registerImage(string $key, ?string $jpeg): bool
    {
        if (! $jpeg) {
            return false;
        }
        $info = @getimagesizefromstring($jpeg);
        if (! $info || $info[2] !== IMAGETYPE_JPEG) {
            return false;
        }
        $this->images[$key] = ['data' => $jpeg, 'w' => $info[0], 'h' => $info[1], 'ch' => $info['channels'] ?? 3];

        return true;
    }

    public function hasImage(string $key): bool
    {
        return isset($this->images[$key]);
    }

    /** Dessine l'image enregistrée dans la boîte (x, y, w, h) ; $h = null → hauteur proportionnelle. Retourne la hauteur utilisée. */
    public function image(string $key, float $x, float $y, float $w, ?float $h = null): float
    {
        if (! isset($this->images[$key])) {
            return 0;
        }
        $img = $this->images[$key];
        $h ??= $w * $img['h'] / $img['w'];
        $this->pages[$this->cur]['imgs'][$key] = true;
        $this->pages[$this->cur]['ops'] .= sprintf("q %.2f 0 0 %.2f %.2f %.2f cm /%s Do Q\n", $w, $h, $x, self::H - $y - $h, $key);

        return $h;
    }

    /* ----------------------------------------------------------- sortie ---- */

    public function output(): string
    {
        $objs = [];
        $objs[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objs[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objs[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

        $next = 5;
        $imgObj = [];
        foreach ($this->images as $key => $img) {
            $imgObj[$key] = $next;
            $cs = ($img['ch'] ?? 3) === 1 ? '/DeviceGray' : '/DeviceRGB';
            $objs[$next++] = sprintf("<< /Type /XObject /Subtype /Image /Width %d /Height %d /ColorSpace %s /BitsPerComponent 8 /Filter /DCTDecode /Length %d >>\nstream\n%s\nendstream", $img['w'], $img['h'], $cs, strlen($img['data']), $img['data']);
        }

        $kids = [];
        foreach ($this->pages as $page) {
            $pageId = $next++;
            $contentId = $next++;
            $kids[] = $pageId . ' 0 R';

            $stream = $page['ops'];
            $filter = '';
            if (function_exists('gzcompress')) {
                $stream = gzcompress($stream, 6);
                $filter = ' /Filter /FlateDecode';
            }
            $xo = '';
            foreach (array_keys($page['imgs']) as $key) {
                $xo .= '/' . $key . ' ' . $imgObj[$key] . ' 0 R ';
            }
            $objs[$pageId] = sprintf('<< /Type /Page /Parent 2 0 R /MediaBox [0 0 %.2f %.2f] /Resources << /Font << /F1 3 0 R /F2 4 0 R >>%s >> /Contents %d 0 R >>',
                self::W, self::H, $xo ? ' /XObject << ' . $xo . '>>' : '', $contentId);
            $objs[$contentId] = sprintf("<< /Length %d%s >>\nstream\n%s\nendstream", strlen($stream), $filter, $stream);
        }
        $objs[2] = sprintf('<< /Type /Pages /Kids [%s] /Count %d >>', implode(' ', $kids), count($kids));
        $infoId = $next++;
        $objs[$infoId] = '<< /Title (' . self::esc(self::enc($this->title)) . ') /Producer (E-Shop SN) /Creator (E-Shop SN) /CreationDate (D:' . date('YmdHis') . ') >>';

        ksort($objs);
        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        foreach ($objs as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= $id . " 0 obj\n" . $body . "\nendobj\n";
        }
        $xref = strlen($pdf);
        $count = max(array_keys($objs)) + 1;
        $pdf .= "xref\n0 {$count}\n0000000000 65535 f \n";
        for ($i = 1; $i < $count; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i] ?? 0);
        }
        $pdf .= "trailer\n<< /Size {$count} /Root 1 0 R /Info {$infoId} 0 R >>\nstartxref\n{$xref}\n%%EOF";

        return $pdf;
    }
}
