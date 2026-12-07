<?php
namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Photos allégées : à l'envoi, chaque photo est
 *   - redressée (orientation EXIF du téléphone), puis réduite (jamais agrandie),
 *   - recompressée en WebP (ou JPEG si WebP indisponible),
 *   - nettoyée de ses métadonnées (lieu GPS, modèle de téléphone…),
 *   - accompagnée d'une miniature pour les listes (produits).
 * Résultat : 10 à 20 fois moins lourd, pages plus rapides, disque ménagé.
 * Si quelque chose échoue (GD absent, image trop grande pour la mémoire…), la photo d'origine est enregistrée telle quelle :
 * un envoi n'est jamais bloqué.
 */
class ImageOptimizer
{
    public const PROFILES = [
        'product' => ['max' => 1600, 'quality' => 82, 'thumb' => 480],
        'banner'  => ['max' => 1800, 'quality' => 80, 'thumb' => null],
        'avatar'  => ['max' => 600,  'quality' => 85, 'thumb' => null],
    ];

    private const MIMES = ['image/jpeg', 'image/png', 'image/webp'];
    private const MAX_PIXELS = 60000000; // au-delà : trop gros pour GD, on garde l'original

    public static function available(): bool
    {
        return extension_loaded('gd') && function_exists('imagecreatefromstring');
    }

    public static function webpAvailable(): bool
    {
        return function_exists('imagewebp');
    }

    /** Chemin de la miniature d'une photo (products/abc.webp → products/abc-thumb.webp). */
    public static function thumbPath(string $path): string
    {
        return preg_replace('/(\.\w+)$/', '-thumb$1', $path);
    }

    /** Enregistre une photo envoyée (optimisée si possible) sur le disque public et retourne son chemin. */
    public static function store(UploadedFile $file, string $dir, string $profile = 'product'): string
    {
        try {
            $mime = strtolower((string) $file->getMimeType());
            if (self::available() && in_array($mime, self::MIMES, true)) {
                $res = self::process($file->getRealPath(), self::PROFILES[$profile] ?? self::PROFILES['product']);
                if ($res) {
                    $base = trim($dir, '/') . '/' . Str::random(40);
                    $path = $base . '.' . $res['ext'];
                    Storage::disk('public')->put($path, $res['data']);
                    if ($res['thumb']) {
                        Storage::disk('public')->put(self::thumbPath($path), $res['thumb']);
                    }
                    return $path;
                }
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return $file->store($dir, 'public'); // repli : photo d'origine
    }

    /** Supprime une photo et sa miniature. Les adresses http(s) (photos externes) sont ignorées. */
    public static function delete(?string $path): void
    {
        if (! $path || filter_var($path, FILTER_VALIDATE_URL)) {
            return;
        }
        Storage::disk('public')->delete([$path, self::thumbPath($path)]);
    }

    private static array $thumbCache = [];

    /** Adresse de la miniature si elle existe, sinon null. */
    public static function thumbUrl(?string $path): ?string
    {
        if (! $path || filter_var($path, FILTER_VALIDATE_URL)) {
            return null;
        }
        $t = self::thumbPath($path);
        self::$thumbCache[$t] ??= Storage::disk('public')->exists($t);

        return self::$thumbCache[$t] ? asset('storage/' . $t) : null;
    }

    /**
     * Cœur du traitement (sans Laravel : testable seul).
     * @return array{data:string,ext:string,thumb:?string,width:int,height:int}|null  null = on garde l'original
     */
    public static function process(string $file, array $opts): ?array
    {
        $info = @getimagesize($file);
        if (! $info || ! in_array($info['mime'] ?? '', self::MIMES, true)) {
            return null;
        }
        [$w, $h] = $info;
        if ($w < 1 || $h < 1 || $w * $h > self::MAX_PIXELS || ! self::fitsInMemory($w, $h)) {
            return null;
        }

        $src = match ($info['mime']) {
            'image/jpeg' => @imagecreatefromjpeg($file),
            'image/png'  => @imagecreatefrompng($file),
            'image/webp' => function_exists('imagecreatefromwebp') ? @imagecreatefromwebp($file) : false,
        };
        if (! $src) {
            return null;
        }

        // Redresse la photo selon l'orientation enregistrée par le téléphone (puis les métadonnées disparaissent)
        if ($info['mime'] === 'image/jpeg') {
            $angle = [3 => 180, 6 => -90, 8 => 90][self::jpegOrientation($file)] ?? 0;
            if ($angle !== 0 && ($rot = imagerotate($src, $angle, 0))) {
                imagedestroy($src);
                $src = $rot;
                [$w, $h] = [imagesx($src), imagesy($src)];
            }
        }

        $main  = self::resizeEncode($src, $opts['max'], $opts['quality']);
        $thumb = ! empty($opts['thumb']) ? self::resizeEncode($src, $opts['thumb'], 75) : null;
        imagedestroy($src);

        // Jamais plus lourd que l'original : sinon on garde l'original
        if (strlen($main['data']) >= (int) filesize($file) && $main['width'] === $w && $main['height'] === $h && $info['mime'] === self::mimeOfExt($main['ext'])) {
            return null;
        }

        return ['data' => $main['data'], 'ext' => $main['ext'], 'thumb' => $thumb['data'] ?? null, 'width' => $main['width'], 'height' => $main['height']];
    }

    private static function mimeOfExt(string $ext): string
    {
        return ['webp' => 'image/webp', 'jpg' => 'image/jpeg'][$ext] ?? '';
    }

    /** @return array{data:string,ext:string,width:int,height:int} */
    private static function resizeEncode(\GdImage $src, int $max, int $quality): array
    {
        $w = imagesx($src);
        $h = imagesy($src);
        $ratio = min(1, $max / max($w, $h));          // jamais d'agrandissement
        $nw = max(1, (int) round($w * $ratio));
        $nh = max(1, (int) round($h * $ratio));

        $dst = imagecreatetruecolor($nw, $nh);
        $webp = self::webpAvailable();
        if ($webp) {                                   // WebP : on garde la transparence (logos PNG)
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            imagefill($dst, 0, 0, imagecolorallocatealpha($dst, 255, 255, 255, 127));
        } else {                                       // JPEG : fond blanc sous la transparence
            imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
            imagealphablending($dst, true);
        }
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $nw, $nh, $w, $h);

        ob_start();
        $webp ? imagewebp($dst, null, $quality) : imagejpeg($dst, null, $quality);
        $data = (string) ob_get_clean();
        imagedestroy($dst);

        return ['data' => $data, 'ext' => $webp ? 'webp' : 'jpg', 'width' => $nw, 'height' => $nh];
    }

    /** Vérifie que la mémoire PHP suffit pour décoder l'image (≈ 5 octets par pixel). */
    private static function fitsInMemory(int $w, int $h): bool
    {
        $limit = self::bytes((string) ini_get('memory_limit'));
        if ($limit < 0) {
            return true; // illimitée
        }
        $need = $w * $h * 5 + memory_get_usage(true);
        if ($need <= $limit * 0.9) {
            return true;
        }
        @ini_set('memory_limit', '768M'); // on tente d'augmenter, sans garantie

        $limit = self::bytes((string) ini_get('memory_limit'));
        return $limit < 0 || $need <= $limit * 0.9;
    }

    private static function bytes(string $v): int
    {
        $v = trim($v);
        if ($v === '-1' || $v === '') {
            return -1;
        }
        $n = (int) $v;
        return match (strtolower(substr($v, -1))) { 'g' => $n * 1073741824, 'm' => $n * 1048576, 'k' => $n * 1024, default => $n };
    }

    /** Orientation EXIF d'un JPEG (1 à 8), lue à la main : ne dépend pas de l'extension exif. */
    public static function jpegOrientation(string $file): int
    {
        $fh = @fopen($file, 'rb');
        if (! $fh) {
            return 1;
        }
        try {
            if (fread($fh, 2) !== "\xFF\xD8") {
                return 1;
            }
            while (! feof($fh)) {
                $marker = fread($fh, 4);
                if (strlen($marker) < 4 || $marker[0] !== "\xFF") {
                    return 1;
                }
                $len = unpack('n', substr($marker, 2, 2))[1];
                if ($marker[1] === "\xE1") {                      // APP1 : EXIF
                    $seg = fread($fh, $len - 2);
                    if (substr($seg, 0, 6) !== "Exif\0\0") {
                        return 1;
                    }
                    $tiff = substr($seg, 6);
                    $le = substr($tiff, 0, 2) === 'II';
                    $u16 = fn ($o) => unpack($le ? 'v' : 'n', substr($tiff, $o, 2))[1];
                    $u32 = fn ($o) => unpack($le ? 'V' : 'N', substr($tiff, $o, 4))[1];
                    $ifd = $u32(4);
                    $n = $u16($ifd);
                    for ($i = 0; $i < $n; $i++) {
                        $e = $ifd + 2 + $i * 12;
                        if ($u16($e) === 0x0112) {
                            return max(1, min(8, $u16($e + 8)));
                        }
                    }
                    return 1;
                }
                if ($marker[1] === "\xDA") {                      // début des données image : pas d'EXIF
                    return 1;
                }
                fseek($fh, $len - 2, SEEK_CUR);
            }
        } catch (\Throwable $e) {
            return 1;
        } finally {
            fclose($fh);
        }

        return 1;
    }
}
