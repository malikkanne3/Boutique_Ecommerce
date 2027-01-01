<?php
namespace App\Http\Controllers\Vendeur;

use App\Http\Controllers\Controller;
use App\Services\ProductImporter;
use App\Support\Activity;
use App\Support\SpreadsheetReader;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/** Import de produits par fichier Excel / CSV (vendeurs avec beaucoup d'articles). */
class ProductImportController extends Controller
{
    public function index()
    {
        return view('vendeur.import', ['categories' => \App\Models\Category::orderBy('name')->pluck('name')]);
    }

    public function template()
    {
        return response(ProductImporter::template(), 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="modele-import-produits.csv"',
        ]);
    }

    /** Étape 1 : lecture du fichier et vérification ligne par ligne (rien n'est créé). */
    public function preview()
    {
        request()->validate(['file' => 'required|file|max:5120'], [
            'file.required' => 'Choisissez un fichier Excel (.xlsx) ou CSV.', 'file.max' => 'Fichier trop volumineux (5 Mo maximum).',
        ]);
        $file = request()->file('file');
        $ext  = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, ['xlsx', 'xlsm', 'csv', 'txt'], true)) {
            return back()->with('error', 'Format non pris en charge : utilisez un fichier .xlsx ou .csv (l\'ancien format .xls doit d\'abord être enregistré en .xlsx).');
        }

        try {
            $table = SpreadsheetReader::read($file->getRealPath(), $ext);
        } catch (\Throwable $e) {
            return back()->with('error', $e instanceof \RuntimeException ? $e->getMessage() : 'Le fichier n\'a pas pu être lu. Vérifiez son format.');
        }
        if (count($table) < 2) {
            return back()->with('error', 'Le fichier ne contient aucun produit (il faut une ligne d\'en-têtes puis au moins une ligne).');
        }

        $res = ProductImporter::parse($table, auth()->user());
        if ($res['missing']) {
            return back()->with('error', 'Colonne(s) obligatoire(s) introuvable(s) : ' . implode(', ', $res['missing']) . '. Téléchargez le modèle pour voir les bons en-têtes.');
        }
        if (! $res['rows']) {
            return back()->with('error', 'Aucune ligne de produit trouvée dans le fichier.');
        }

        $token = (string) Str::uuid();
        Cache::put('import:' . $token, ['user' => auth()->id(), 'rows' => $res['rows']], now()->addMinutes(30));

        return view('vendeur.import-preview', ['token' => $token, 'res' => $res, 'filename' => $file->getClientOriginalName()]);
    }

    /** Étape 2 : création des produits validés. */
    public function confirm()
    {
        $data = request()->validate(['token' => 'required|string|size:36']);
        $cached = Cache::get('import:' . $data['token']);
        if (! $cached || (int) $cached['user'] !== (int) auth()->id()) {
            return redirect()->route('vendeur.import.index')->with('error', 'Cet aperçu a expiré (30 minutes). Envoyez à nouveau votre fichier.');
        }

        $result = ProductImporter::create($cached['rows'], auth()->user(), request()->boolean('publish'), request()->boolean('duplicates'));
        Cache::forget('import:' . $data['token']);
        Activity::log('product.import', "Import de produits : {$result['created']} créé(s), {$result['skipped']} ignoré(s)", auth()->user());

        $msg = "{$result['created']} produit(s) importé(s)." . ($result['skipped'] ? " {$result['skipped']} ligne(s) ignorée(s) (erreurs ou doublons)." : '')
             . (request()->boolean('publish') ? '' : ' Ils sont enregistrés comme « masqués » : ajoutez leurs photos puis publiez-les.');

        return redirect()->route('vendeur.products.index')->with('success', $msg);
    }
}
