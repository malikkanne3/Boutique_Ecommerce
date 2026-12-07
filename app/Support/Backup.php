<?php
namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Sauvegardes de la base SQLite (et, en option, des photos).
 * Stockées dans storage/app/backups (jamais accessibles publiquement).
 *   eshop-db-AAAA-MM-JJ_HHMMSS.sqlite  → base seule (rapide, légère)
 *   eshop-full-AAAA-MM-JJ_HHMMSS.zip   → base + photos (storage/app/public)
 */
class Backup
{
    public const KEEP_DB   = 10;
    public const KEEP_FULL = 3;
    private const PATTERN  = '/^eshop-(db|full)-\d{4}-\d{2}-\d{2}_\d{6}\.(sqlite|zip)$/';

    public static function dir(): string
    {
        $d = storage_path('app/backups');
        if (! is_dir($d)) {
            @mkdir($d, 0775, true);
        }
        return $d;
    }

    public static function supported(): bool
    {
        return config('database.default') === 'sqlite' && is_file(self::dbPath());
    }

    public static function zipSupported(): bool
    {
        return class_exists(\ZipArchive::class);
    }

    public static function dbPath(): string
    {
        $p = (string) config('database.connections.sqlite.database');
        // Chemin absolu Linux (/...), Windows (C:\... ou C:/...) ou réseau (\\...) : tel quel ; sinon relatif au dossier database/
        $absolute = $p !== '' && ($p[0] === '/' || $p[0] === chr(92) || (isset($p[1]) && $p[1] === ':' && ctype_alpha($p[0])));

        return $absolute ? $p : database_path(ltrim($p, '/' . chr(92)));
    }

    public static function validName(string $name): bool
    {
        return (bool) preg_match(self::PATTERN, $name);
    }

    public static function path(string $name): ?string
    {
        if (! self::validName($name)) {
            return null;
        }
        $p = self::dir() . DIRECTORY_SEPARATOR . $name;
        return is_file($p) ? $p : null;
    }

    /** Copie cohérente de la base dans $target (VACUUM INTO, sinon copie du fichier). */
    private static function snapshotDb(string $target): void
    {
        @unlink($target);
        try {
            DB::connection()->getPdo()->exec("VACUUM INTO '" . str_replace("'", "''", $target) . "'");
        } catch (\Throwable $e) {
            // SQLite ancien : copie simple du fichier
        }
        if (! is_file($target) || filesize($target) === 0) {
            if (! @copy(self::dbPath(), $target)) {
                throw new \RuntimeException('Impossible de copier la base de données.');
            }
        }
    }

    /** Crée une sauvegarde et retourne son nom de fichier. */
    public static function create(bool $withPhotos = false): string
    {
        if (! self::supported()) {
            throw new \RuntimeException('Les sauvegardes automatiques ne fonctionnent qu\'avec SQLite.');
        }
        $stamp = now()->format('Y-m-d_His');

        if (! $withPhotos) {
            $name = "eshop-db-{$stamp}.sqlite";
            self::snapshotDb(self::dir() . DIRECTORY_SEPARATOR . $name);
        } else {
            if (! self::zipSupported()) {
                throw new \RuntimeException('L\'extension PHP « zip » est absente : sauvegarde complète impossible.');
            }
            $name = "eshop-full-{$stamp}.zip";
            $tmp  = self::dir() . DIRECTORY_SEPARATOR . 'tmp-' . $stamp . '.sqlite';
            self::snapshotDb($tmp);

            $zip = new \ZipArchive();
            if ($zip->open(self::dir() . DIRECTORY_SEPARATOR . $name, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
                @unlink($tmp);
                throw new \RuntimeException('Impossible de créer l\'archive.');
            }
            $zip->addFile($tmp, 'database.sqlite');
            $photos = storage_path('app/public');
            if (is_dir($photos)) {
                foreach (File::allFiles($photos) as $f) {
                    $zip->addFile($f->getPathname(), 'photos/' . str_replace('\\', '/', $f->getRelativePathname()));
                }
            }
            $zip->close();
            @unlink($tmp);
        }

        self::prune();
        return $name;
    }

    /** @return array<int,array{name:string,type:string,size:int,time:\Illuminate\Support\Carbon}> */
    public static function list(): array
    {
        $out = [];
        foreach (glob(self::dir() . DIRECTORY_SEPARATOR . 'eshop-*') ?: [] as $file) {
            $name = basename($file);
            if (! self::validName($name)) {
                continue;
            }
            $out[] = [
                'name' => $name,
                'type' => str_contains($name, '-full-') ? 'full' : 'db',
                'size' => (int) filesize($file),
                'time' => \Illuminate\Support\Carbon::createFromTimestamp(filemtime($file)),
            ];
        }
        usort($out, fn ($a, $b) => $b['time']->timestamp <=> $a['time']->timestamp);
        return $out;
    }

    public static function delete(string $name): bool
    {
        $p = self::path($name);
        return $p ? @unlink($p) : false;
    }

    private static function prune(): void
    {
        foreach (['db' => self::KEEP_DB, 'full' => self::KEEP_FULL] as $type => $keep) {
            $files = array_values(array_filter(self::list(), fn ($b) => $b['type'] === $type));
            foreach (array_slice($files, $keep) as $old) {
                self::delete($old['name']);
            }
        }
    }

    public static function latest(): ?array
    {
        return self::list()[0] ?? null;
    }

    /** Sauvegarde « opportuniste » : si la dernière a plus de $hours heures, on en crée une. Ne plante jamais. */
    public static function runIfDue(int $hours = 24): void
    {
        try {
            if (! self::supported()) {
                return;
            }
            $db = array_values(array_filter(self::list(), fn ($b) => $b['type'] === 'db'));
            if ($db && $db[0]['time']->gt(now()->subHours($hours))) {
                return;
            }
            if (! Cache::add('backup-running', 1, 120)) {
                return; // une sauvegarde est déjà en cours
            }
            self::create(false);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public static function humanSize(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1, ',', ' ') . ' Mo';
        }
        return number_format(max($bytes, 1) / 1024, 0, ',', ' ') . ' Ko';
    }
}
