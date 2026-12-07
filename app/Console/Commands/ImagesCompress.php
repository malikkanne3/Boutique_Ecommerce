<?php
namespace App\Console\Commands;

use App\Support\ImageOptimizer;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

class ImagesCompress extends Command
{
    protected $signature = 'images:compress
        {--dry-run : Simulation : ne modifie rien, montre seulement le gain possible}
        {--min-kb=300 : Ne touche pas aux photos plus légères que cette taille (Ko)}
        {--no-backup : Ne garde pas de copie des originaux (économise le disque)}';
    protected $description = 'Allège toutes les photos déjà en ligne (produits, boutiques, profils) : réduction, compression WebP, miniatures';

    public function handle(): int
    {
        if (! ImageOptimizer::available()) {
            $this->error('L\'extension PHP « gd » est absente. Activez extension=gd dans php.ini, puis relancez.');
            return self::FAILURE;
        }

        $dry    = (bool) $this->option('dry-run');
        $min    = (int) $this->option('min-kb') * 1024;
        $backup = ! $this->option('no-backup') && ! $dry;
        $disk   = Storage::disk('public');

        $done = $skipped = $orphans = 0;
        $before = $after = 0;

        foreach (['products', 'shops', 'avatars'] as $dir) {
            foreach ($disk->files($dir) as $path) {
                if (! preg_match('/\.(jpe?g|png|webp)$/i', $path) || str_contains($path, '-thumb.')) {
                    continue;
                }
                $abs  = $disk->path($path);
                $size = (int) filesize($abs);

                $profile = $this->profileFor($dir, $path, $refs);
                if ($refs === 0) {
                    $orphans++;               // photo non utilisée par la base : on n'y touche pas
                    continue;
                }
                if ($size < $min) {
                    $skipped++;
                    continue;
                }

                $res = ImageOptimizer::process($abs, ImageOptimizer::PROFILES[$profile]);
                if (! $res || strlen($res['data']) >= $size) {
                    $skipped++;
                    continue;
                }

                $newPath = preg_replace('/\.\w+$/', '.' . $res['ext'], $path);
                $before += $size;
                $after  += strlen($res['data']);
                $done++;
                $this->line(sprintf(' %s  %s → %s%s', $path, $this->kb($size), $this->kb(strlen($res['data'])), $newPath !== $path ? '  (' . basename($newPath) . ')' : ''));

                if ($dry) {
                    continue;
                }

                if ($backup) {
                    $dest = storage_path('app/image-originals/' . $path);
                    File::ensureDirectoryExists(dirname($dest));
                    File::copy($abs, $dest);
                }
                $disk->put($newPath, $res['data']);
                if ($res['thumb']) {
                    $disk->put(ImageOptimizer::thumbPath($newPath), $res['thumb']);
                }
                if ($newPath !== $path) {
                    DB::transaction(function () use ($path, $newPath) {
                        DB::table('products')->where('image', $path)->update(['image' => $newPath]);
                        DB::table('product_images')->where('path', $path)->update(['path' => $newPath]);
                        foreach (['avatar', 'shop_logo', 'shop_banner'] as $col) {
                            DB::table('users')->where($col, $path)->update([$col => $newPath]);
                        }
                    });
                    $disk->delete($path);
                }
            }
        }

        $this->newLine();
        $this->info(($dry ? '[SIMULATION] ' : '') . "{$done} photo(s) allégée(s) : " . $this->kb($before) . ' → ' . $this->kb($after) . ' (économie : ' . $this->kb($before - $after) . ')');
        $this->line("Déjà légères ou non améliorables : {$skipped} · photos non utilisées (ignorées) : {$orphans}");
        if ($backup && $done) {
            $this->line('Originaux conservés dans storage/app/image-originals : supprimez ce dossier quand vous avez vérifié le résultat.');
        }
        if ($dry) {
            $this->warn('Simulation terminée. Relancez sans --dry-run pour appliquer.');
        }

        return self::SUCCESS;
    }

    /** Profil d'allègement d'une photo selon son usage ; $refs = nombre de références en base. */
    private function profileFor(string $dir, string $path, &$refs): string
    {
        $inProducts = DB::table('products')->where('image', $path)->count() + DB::table('product_images')->where('path', $path)->count();
        $isBanner   = DB::table('users')->where('shop_banner', $path)->count();
        $isAvatar   = DB::table('users')->where('avatar', $path)->orWhere('shop_logo', $path)->count();
        $refs = $inProducts + $isBanner + $isAvatar;

        return $isBanner ? 'banner' : ($inProducts ? 'product' : 'avatar');
    }

    private function kb(int $bytes): string
    {
        return $bytes >= 1048576 ? number_format($bytes / 1048576, 1, ',', ' ') . ' Mo' : number_format($bytes / 1024, 0, ',', ' ') . ' Ko';
    }
}
