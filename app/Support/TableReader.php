<?php
namespace App\Support;

/**
 * Lecture d'un tableau (CSV ou Excel .xlsx) sans bibliothèque externe.
 * Retourne la liste des lignes, chaque ligne étant un tableau de textes ; la 1re ligne contient les en-têtes.
 */
class TableReader
{
    public const MAX_ROWS = 2000;
    public const MAX_COLS = 40;

    /** @return array<int, array<int, string>> */
    public static function read(string $path, string $originalName): array
    {
        $ext = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));
        if ($ext === 'xlsx' || $ext === 'xlsm') {
            return self::xlsx($path);
        }
        if ($ext === 'xls') {
            throw new \RuntimeException('Le format Excel ancien (.xls) n\'est pas pris en charge : enregistrez le fichier en .xlsx ou en .csv.');
        }

        return self::csv($path);
    }

    /* ------------------------------------------------------------------ CSV */
    private static function csv(string $path): array
    {
        $raw = (string) file_get_contents($path);
        if (str_starts_with($raw, "\xEF\xBB\xBF")) {
            $raw = substr($raw, 3);
        }
        if (! mb_check_encoding($raw, 'UTF-8')) {
            $raw = mb_convert_encoding($raw, 'UTF-8', 'Windows-1252');   // fichier enregistré par Excel en « ANSI »
        }
        $firstLine = strtok($raw, "\n") ?: '';
        $best = ';';
        $max = -1;
        foreach ([';' => ';', ',' => ',', "\t" => "\t", '|' => '|'] as $d) {
            $n = substr_count($firstLine, $d);
            if ($n > $max) {
                $max = $n;
                $best = $d;
            }
        }

        $h = fopen('php://temp', 'r+');
        fwrite($h, $raw);
        rewind($h);
        $rows = [];
        while (($r = fgetcsv($h, 0, $best, '"', '\\')) !== false) {
            if ($r === [null] || count(array_filter($r, fn ($c) => trim((string) $c) !== '')) === 0) {
                continue;   // ligne vide
            }
            $rows[] = array_map(fn ($c) => trim((string) $c), array_slice($r, 0, self::MAX_COLS));
            if (count($rows) > self::MAX_ROWS + 1) {
                break;
            }
        }
        fclose($h);

        return $rows;
    }

    /* ----------------------------------------------------------------- XLSX */
    private static function xlsx(string $path): array
    {
        if (! class_exists(\ZipArchive::class)) {
            throw new \RuntimeException('Le serveur ne peut pas lire les fichiers Excel (extension zip absente) : enregistrez le fichier en .csv.');
        }
        $zip = new \ZipArchive();
        if ($zip->open($path) !== true) {
            throw new \RuntimeException('Fichier Excel illisible ou corrompu.');
        }

        // Textes partagés
        $shared = [];
        if (($xml = $zip->getFromName('xl/sharedStrings.xml')) !== false) {
            $sx = @simplexml_load_string($xml);
            if ($sx) {
                foreach ($sx->si as $si) {
                    $t = '';
                    if (isset($si->t)) {
                        $t = (string) $si->t;
                    } else {
                        foreach ($si->r as $run) {
                            $t .= (string) $run->t;
                        }
                    }
                    $shared[] = $t;
                }
            }
        }

        // Première feuille (selon le classeur, sinon la première trouvée)
        $sheetPath = null;
        $wb = $zip->getFromName('xl/workbook.xml');
        $rels = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if ($wb !== false && $rels !== false && ($w = @simplexml_load_string($wb)) && ($r = @simplexml_load_string($rels))) {
            $w->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
            $first = $w->xpath('//m:sheets/m:sheet');
            if ($first) {
                $rid = (string) $first[0]->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
                foreach ($r->Relationship as $rel) {
                    if ((string) $rel['Id'] === $rid) {
                        $target = ltrim((string) $rel['Target'], '/');
                        $sheetPath = str_starts_with($target, 'xl/') ? $target : 'xl/' . $target;
                    }
                }
            }
        }
        if (! $sheetPath || $zip->getFromName($sheetPath) === false) {
            for ($i = 0; $i < $zip->numFiles; $i++) {
                $n = $zip->getNameIndex($i);
                if (preg_match('#^xl/worksheets/sheet\d+\.xml$#', $n)) {
                    $sheetPath = $n;
                    break;
                }
            }
        }
        $sheet = $sheetPath ? $zip->getFromName($sheetPath) : false;
        $zip->close();
        if ($sheet === false || ! ($sx = @simplexml_load_string($sheet))) {
            throw new \RuntimeException('Aucune feuille lisible dans ce fichier Excel.');
        }

        $rows = [];
        foreach ($sx->sheetData->row ?? [] as $row) {
            $cells = [];
            foreach ($row->c as $c) {
                $ref = (string) $c['r'];
                $col = self::colIndex(preg_replace('/\d+/', '', $ref));
                if ($col >= self::MAX_COLS) {
                    continue;
                }
                $type = (string) $c['t'];
                if ($type === 's') {
                    $val = $shared[(int) $c->v] ?? '';
                } elseif ($type === 'inlineStr') {
                    $val = (string) ($c->is->t ?? '');
                } elseif ($type === 'b') {
                    $val = ((string) $c->v) === '1' ? 'oui' : 'non';
                } else {
                    $val = (string) $c->v;
                    if ($val !== '' && is_numeric($val) && str_contains($val, '.') && abs((float) $val - round((float) $val)) < 1e-9) {
                        $val = (string) (int) round((float) $val);        // 15000.0 → 15000
                    } elseif ($val !== '' && str_contains(strtoupper($val), 'E')) {
                        $val = rtrim(rtrim(number_format((float) $val, 6, '.', ''), '0'), '.');
                    }
                }
                $cells[$col] = trim($val);
            }
            if (! $cells || count(array_filter($cells, fn ($v) => $v !== '')) === 0) {
                continue;
            }
            $max = max(array_keys($cells));
            $line = [];
            for ($i = 0; $i <= $max; $i++) {
                $line[] = $cells[$i] ?? '';
            }
            $rows[] = $line;
            if (count($rows) > self::MAX_ROWS + 1) {
                break;
            }
        }

        return $rows;
    }

    private static function colIndex(string $letters): int
    {
        $n = 0;
        foreach (str_split(strtoupper($letters)) as $ch) {
            $n = $n * 26 + (ord($ch) - 64);
        }

        return $n - 1;
    }
}
