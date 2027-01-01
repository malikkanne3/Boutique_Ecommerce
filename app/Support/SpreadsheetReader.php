<?php
namespace App\Support;

/** Lecture de fichiers CSV et Excel (.xlsx) sans bibliothèque externe. Retourne un tableau de lignes (tableaux de chaînes). */
class SpreadsheetReader
{
    public static function read(string $path, string $ext): array
    {
        $ext = strtolower($ext);

        return in_array($ext, ['xlsx', 'xlsm'], true) ? self::xlsx($path) : self::csv($path);
    }

    /* ------------------------------------------------------------- CSV ---- */
    public static function csv(string $path): array
    {
        $raw = (string) file_get_contents($path);
        $raw = preg_replace('/^\xEF\xBB\xBF/', '', $raw);                       // BOM UTF-8
        if (! mb_check_encoding($raw, 'UTF-8')) {                                // fichier enregistré depuis Excel en ANSI
            $raw = function_exists('mb_convert_encoding') ? mb_convert_encoding($raw, 'UTF-8', 'Windows-1252') : utf8_encode($raw);
        }
        $first = strtok($raw, "\n") ?: '';
        $delims = [';' => substr_count($first, ';'), ',' => substr_count($first, ','), "\t" => substr_count($first, "\t")];
        arsort($delims);
        $delim = array_key_first($delims);
        if ($delims[$delim] === 0) {
            $delim = ';';
        }

        $h = fopen('php://temp', 'r+');
        fwrite($h, $raw);
        rewind($h);
        $rows = [];
        while (($r = fgetcsv($h, 0, $delim, '"', '\\')) !== false) {
            if ($r === [null] || $r === false) {
                continue;
            }
            $rows[] = array_map(fn ($v) => trim((string) $v), $r);
        }
        fclose($h);

        return $rows;
    }

    /* ------------------------------------------------------------ XLSX ---- */
    public static function xlsx(string $path): array
    {
        if (! class_exists(\ZipArchive::class)) {
            throw new \RuntimeException('Lecture Excel indisponible sur ce serveur (extension zip manquante). Enregistrez votre fichier au format CSV.');
        }
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            throw new \RuntimeException('Fichier Excel illisible. Vérifiez qu\'il s\'agit bien d\'un fichier .xlsx.');
        }

        // Textes partagés
        $shared = [];
        if (($xml = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
            $sx = simplexml_load_string(preg_replace('/xmlns="[^"]+"/', '', $xml, 1));
            foreach ($sx->si ?? [] as $si) {
                $t = '';
                if (isset($si->t)) {
                    $t = (string) $si->t;
                } else {
                    foreach ($si->r ?? [] as $r) {
                        $t .= (string) $r->t;
                    }
                }
                $shared[] = $t;
            }
        }

        // Première feuille : on suit workbook.xml + ses relations, sinon sheet1.xml
        $sheetPath = 'xl/worksheets/sheet1.xml';
        $wb   = $zip->getFromName('xl/workbook.xml');
        $rels = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if ($wb !== false && $rels !== false && preg_match('/<sheet\b[^>]*\br:id="([^"]+)"/', $wb, $m)) {
            foreach (preg_split('/<Relationship\b/', $rels) as $rel) {
                if (str_contains($rel, 'Id="' . $m[1] . '"') && preg_match('/Target="([^"]+)"/', $rel, $t)) {
                    $target = ltrim($t[1], '/');
                    $sheetPath = str_starts_with($target, 'xl/') ? $target : 'xl/' . $target;
                    break;
                }
            }
        }
        $sheet = $zip->getFromName($sheetPath);
        $zip->close();
        if ($sheet === false) {
            throw new \RuntimeException('Aucune feuille trouvée dans le fichier Excel.');
        }

        $sx = simplexml_load_string(preg_replace('/xmlns="[^"]+"/', '', $sheet, 1));
        $rows = [];
        foreach ($sx->sheetData->row ?? [] as $row) {
            $cells = [];
            $max = -1;
            foreach ($row->c as $c) {
                $col = self::colIndex((string) $c['r']);
                $type = (string) $c['t'];
                $val = '';
                if ($type === 's') {
                    $val = $shared[(int) $c->v] ?? '';
                } elseif ($type === 'inlineStr') {
                    $val = isset($c->is->t) ? (string) $c->is->t : '';
                    if ($val === '' && isset($c->is->r)) {
                        foreach ($c->is->r as $r) {
                            $val .= (string) $r->t;
                        }
                    }
                } elseif ($type === 'b') {
                    $val = (string) $c->v === '1' ? 'oui' : 'non';
                } else {
                    $val = (string) $c->v;
                    if ($val !== '' && is_numeric($val) && str_contains($val, '.')) {
                        $val = rtrim(rtrim(number_format((float) $val, 6, '.', ''), '0'), '.');   // 1.5E3, 0.1+0.2… → nombre propre
                    }
                }
                $cells[$col] = trim($val);
                $max = max($max, $col);
            }
            if ($max < 0) {
                continue;
            }
            $line = [];
            for ($i = 0; $i <= $max; $i++) {
                $line[] = $cells[$i] ?? '';
            }
            if (implode('', $line) === '') {
                continue;
            }
            $rows[] = $line;
        }

        return $rows;
    }

    private static function colIndex(string $ref): int
    {
        preg_match('/^([A-Z]+)/i', $ref, $m);
        $n = 0;
        foreach (str_split(strtoupper($m[1] ?? 'A')) as $ch) {
            $n = $n * 26 + (ord($ch) - 64);
        }

        return $n - 1;
    }
}
