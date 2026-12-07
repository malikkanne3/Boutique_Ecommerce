<?php
namespace App\Console\Commands;

use App\Support\Backup;
use Illuminate\Console\Command;

class BackupRun extends Command
{
    protected $signature = 'backup:run {--full : Inclure aussi les photos (archive .zip)}';
    protected $description = 'Crée une sauvegarde de la base de données (et des photos avec --full)';

    public function handle(): int
    {
        try {
            $name = Backup::create((bool) $this->option('full'));
        } catch (\Throwable $e) {
            $this->error($e->getMessage());
            return self::FAILURE;
        }
        $this->info('Sauvegarde créée : storage/app/backups/' . $name);
        return self::SUCCESS;
    }
}
