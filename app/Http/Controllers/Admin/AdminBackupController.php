<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Activity;
use App\Support\Backup;

class AdminBackupController extends Controller
{
    public function index()
    {
        return view('admin.backups.index', [
            'backups'      => Backup::list(),
            'supported'    => Backup::supported(),
            'zipSupported' => Backup::zipSupported(),
            'latest'       => Backup::latest(),
        ]);
    }

    public function store()
    {
        $full = request('type') === 'full';
        try {
            $name = Backup::create($full);
        } catch (\Throwable $e) {
            return back()->with('error', 'Sauvegarde impossible : ' . $e->getMessage());
        }
        Activity::log('backup.create', ($full ? 'Sauvegarde complète' : 'Sauvegarde de la base') . " créée ({$name})");

        return back()->with('success', 'Sauvegarde créée. Téléchargez-la et gardez-en une copie hors du serveur.');
    }

    public function download(string $file)
    {
        $path = Backup::path($file);
        abort_unless($path, 404);
        Activity::log('backup.download', "Sauvegarde téléchargée ({$file})");

        return response()->download($path, $file);
    }

    public function destroy(string $file)
    {
        abort_unless(Backup::path($file), 404);
        Backup::delete($file);
        Activity::log('backup.delete', "Sauvegarde supprimée ({$file})");

        return back()->with('success', 'Sauvegarde supprimée.');
    }
}
