<?php
namespace App\Console\Commands;

use App\Support\Backup;
use Illuminate\Console\Command;

class BackupRestore extends Command
{
    protected $signature = 'backup:restore {file : Nom du fichier de sauvegarde (voir storage/app/backups)} {--force : Ne pas demander de confirmation}';
    protected $description = 'Restaure la base (et les photos si c\'est une sauvegarde complète). Une copie de sécurité de l\'état actuel est faite avant.';

    public function handle(): int
    {
        $name = (string) $this->argument('file');
        $path = Backup::path(basename($name));
        if (! $path) {
            $this->error('Sauvegarde introuvable. Fichiers disponibles :');
            foreach (Backup::list() as $b) {
                $this->line(' - ' . $b['name'] . ' (' . $b['time']->format('d/m/Y H:i') . ')');
            }
            return self::FAILURE;
        }
        if (! $this->option('force') && ! $this->confirm('Cela REMPLACE les données actuelles par celles de la sauvegarde. Continuer ?')) {
            return self::FAILURE;
        }

        try {
            $safety = Backup::create(false);
            $this->line('Copie de sécurité de l\'état actuel : ' . $safety);
        } catch (\Throwable $e) {
            $this->warn('Copie de sécurité impossible : ' . $e->getMessage());
        }

        $db = Backup::dbPath();
        if (str_ends_with($path, '.zip')) {
            $zip = new \ZipArchive();
            if ($zip->open($path) !== true) {
                $this->error('Archive illisible.');
                return self::FAILURE;
            }
            $tmp = Backup::dir() . DIRECTORY_SEPARATOR . 'restore-tmp';
            @mkdir($tmp, 0775, true);
            $zip->extractTo($tmp);
            $zip->close();
            copy($tmp . DIRECTORY_SEPARATOR . 'database.sqlite', $db);
            $photos = $tmp . DIRECTORY_SEPARATOR . 'photos';
            if (is_dir($photos)) {
                \Illuminate\Support\Facades\File::copyDirectory($photos, storage_path('app/public'));
            }
            \Illuminate\Support\Facades\File::deleteDirectory($tmp);
        } else {
            copy($path, $db);
        }

        $this->info('Restauration terminée. Lancez « php artisan optimize:clear » puis rechargez le site.');
        return self::SUCCESS;
    }
}
