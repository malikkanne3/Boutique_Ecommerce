<?php
namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Import de produits depuis un fichier CSV / Excel : vérification ligne par ligne, puis création. */
class ProductImporter
{
    public const MAX_ROWS = 500;

    /** En-tête normalisé → champ interne. */
    private const SYNONYMS = [
        'name'      => ['nom', 'name', 'produit', 'titre', 'article', 'designation', 'libelle'],
        'category'  => ['categorie', 'category', 'rayon', 'famille'],
        'price'     => ['prix', 'price', 'prixfcfa', 'prixttc', 'tarif', 'montant'],
        'description' => ['description', 'desc', 'details', 'detail'],
        'available' => ['disponible', 'dispo', 'available', 'disponibilite', 'enstock'],
        'qty'       => ['quantite', 'qte', 'stock', 'quantity', 'quantitedisponible'],
        'sizes'     => ['tailles', 'taille', 'sizes', 'size', 'pointures', 'pointure'],
        'colors'    => ['couleurs', 'couleur', 'colors', 'color'],
        'image'     => ['image', 'imageurl', 'photo', 'photourl', 'lienimage', 'urlimage', 'urlphoto', 'lienphoto'],
        'discount'  => ['reduction', 'reductionpourcent', 'promo', 'promotion', 'remise', 'discount', 'reductionpct'],
        'discount_end' => ['finreduction', 'finderreduction', 'finpromo', 'findelapromo', 'reductionfin', 'promofin', 'discountend', 'datefinpromo'],
    ];

    public static function norm(string $s): string
    {
        $s = mb_strtolower(trim($s));
        $s = strtr($s, ['à' => 'a', 'â' => 'a', 'ä' => 'a', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ö' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c', 'œ' => 'oe', 'ñ' => 'n']);

        return preg_replace('/[^a-z0-9]/', '', $s);
    }

    /** Fichier modèle (CSV ; séparateur point-virgule, UTF-8 avec BOM : s'ouvre correctement dans Excel). */
    public static function template(): string
    {
        $cats = Category::orderBy('name')->limit(3)->pluck('name')->all() + [0 => 'Mode', 1 => 'Beauté', 2 => 'Maison'];
        $rows = [
            ['Nom', 'Catégorie', 'Prix', 'Description', 'Disponible', 'Quantité', 'Tailles', 'Couleurs', 'Image', 'Réduction %', 'Fin de la réduction'],
            ['Robe wax été', $cats[0], 15000, 'Robe légère en tissu wax', 'oui', 20, 'S, M, L, XL', 'Rouge, Bleu', 'https://exemple.com/photos/robe.jpg', 10, '31/12/2026'],
            ['Savon au karité', $cats[1], 1500, 'Savon artisanal 100 g', 'oui', '', '', '', '', '', ''],
            ['Lampe de chevet', $cats[2], '12 500', '', 'non', 0, '', 'Blanc', '', '', ''],
        ];
        $h = fopen('php://temp', 'r+');
        foreach ($rows as $r) {
            fputcsv($h, $r, ';', '"', '\\');
        }
        rewind($h);
        $csv = stream_get_contents($h);
        fclose($h);

        return "\xEF\xBB\xBF" . $csv;
    }

    /** @return array{rows: array, valid: int, invalid: int, duplicates: int, headers_found: array, missing: array, truncated: bool} */
    public static function parse(array $table, User $seller): array
    {
        $header = array_shift($table) ?? [];
        $map = [];
        foreach ($header as $i => $h) {
            $n = self::norm((string) $h);
            foreach (self::SYNONYMS as $field => $syn) {
                if (in_array($n, $syn, true) && ! isset($map[$field])) {
                    $map[$field] = $i;
                }
            }
        }
        $missing = array_values(array_diff(['name', 'category', 'price'], array_keys($map)));
        $labels  = ['name' => 'Nom', 'category' => 'Catégorie', 'price' => 'Prix'];
        if ($missing) {
            return ['rows' => [], 'valid' => 0, 'invalid' => 0, 'duplicates' => 0, 'headers_found' => array_keys($map),
                    'missing' => array_map(fn ($m) => $labels[$m], $missing), 'truncated' => false];
        }

        $cats = [];
        foreach (Category::all() as $c) {
            $cats[self::norm($c->name)] = $c;
            $cats[self::norm($c->slug)] = $cats[self::norm($c->slug)] ?? $c;
        }
        $existing = Product::where('seller_id', $seller->id)->pluck('name')->map(fn ($n) => mb_strtolower(trim($n)))->flip();

        $truncated = count($table) > self::MAX_ROWS;
        $table = array_slice($table, 0, self::MAX_ROWS);
        $get = fn (array $r, string $f) => isset($map[$f]) ? trim((string) ($r[$map[$f]] ?? '')) : '';

        $rows = [];
        $seen = [];
        foreach ($table as $idx => $r) {
            if (implode('', array_map('strval', $r)) === '') {
                continue;
            }
            $errors = [];
            $warn = [];
            $name = $get($r, 'name');
            if ($name === '') { $errors[] = 'Nom manquant'; }
            elseif (mb_strlen($name) > 255) { $errors[] = 'Nom trop long (255 caractères maximum)'; }

            $catRaw = $get($r, 'category');
            $cat = $cats[self::norm($catRaw)] ?? null;
            if ($catRaw === '') { $errors[] = 'Catégorie manquante'; }
            elseif (! $cat) { $errors[] = 'Catégorie inconnue « ' . $catRaw . ' »'; }

            $price = self::price($get($r, 'price'));
            if ($price === null) { $errors[] = 'Prix invalide'; }

            $desc = $get($r, 'description');
            if (mb_strlen($desc) > 5000) { $desc = mb_substr($desc, 0, 5000); $warn[] = 'Description raccourcie'; }

            $avail = self::bool($get($r, 'available'));
            $qtyRaw = $get($r, 'qty');
            $qty = null;
            if ($qtyRaw !== '') {
                if (preg_match('/^\d{1,6}$/', preg_replace('/\s+/', '', $qtyRaw))) { $qty = (int) preg_replace('/\s+/', '', $qtyRaw); }
                else { $warn[] = 'Quantité ignorée (illimitée)'; }
            }
            if ($qty === 0) { $avail = false; }

            $sizes  = self::list($get($r, 'sizes'));
            $colors = self::list($get($r, 'colors'));
            if (count($sizes) * max(1, count($colors)) > 60) { $errors[] = 'Trop de combinaisons taille × couleur (60 maximum)'; }

            $img = $get($r, 'image');
            if ($img !== '' && ! preg_match('#^https?://#i', $img)) { $warn[] = 'Image ignorée (le lien doit commencer par http)'; $img = ''; }

            $disc = null;
            $discRaw = preg_replace('/[^0-9]/', '', $get($r, 'discount'));
            if ($discRaw !== '') {
                $disc = (int) $discRaw;
                if ($disc < 1 || $disc > 90) { $warn[] = 'Réduction ignorée (1 à 90 %)'; $disc = null; }
            }
            $discEnd = $disc ? self::date($get($r, 'discount_end')) : null;
            if ($disc && $get($r, 'discount_end') !== '' && ! $discEnd) { $warn[] = 'Date de fin de réduction ignorée'; }

            $key = mb_strtolower($name);
            $dup = false;
            if ($name !== '') {
                if (isset($existing[$key])) { $dup = true; $warn[] = 'Un produit du même nom existe déjà dans votre boutique'; }
                elseif (isset($seen[$key])) { $dup = true; $warn[] = 'Nom en double dans le fichier'; }
                $seen[$key] = true;
            }

            $rows[] = [
                'line' => $idx + 2, 'errors' => $errors, 'warnings' => $warn, 'duplicate' => $dup,
                'data' => [
                    'name' => $name, 'category_id' => $cat?->id, 'category' => $cat?->name ?? $catRaw, 'price' => $price, 'description' => $desc ?: null,
                    'is_available' => $avail, 'stock_qty' => $qty, 'sizes' => $sizes, 'colors' => $colors, 'image' => $img ?: null,
                    'discount_percent' => $disc, 'discount_ends_at' => $discEnd,
                ],
            ];
        }

        $valid = count(array_filter($rows, fn ($r) => ! $r['errors']));

        return ['rows' => $rows, 'valid' => $valid, 'invalid' => count($rows) - $valid, 'duplicates' => count(array_filter($rows, fn ($r) => $r['duplicate'] && ! $r['errors'])),
                'headers_found' => array_keys($map), 'missing' => [], 'truncated' => $truncated];
    }

    /** Crée les produits des lignes valides. @return array{created: int, skipped: int} */
    public static function create(array $rows, User $seller, bool $publish, bool $withDuplicates): array
    {
        $created = 0;
        $skipped = 0;
        DB::transaction(function () use ($rows, $seller, $publish, $withDuplicates, &$created, &$skipped) {
            foreach ($rows as $r) {
                if ($r['errors'] || ($r['duplicate'] && ! $withDuplicates)) {
                    $skipped++;
                    continue;
                }
                $d = $r['data'];
                $product = Product::create([
                    'name' => $d['name'], 'category_id' => $d['category_id'], 'description' => $d['description'], 'price' => $d['price'],
                    'slug' => Str::slug($d['name']) . '-' . uniqid(), 'seller_id' => $seller->id,
                    'is_active' => $publish, 'is_available' => $d['is_available'], 'stock_qty' => $d['stock_qty'],
                    'image' => $d['image'],
                    'discount_percent' => $d['discount_percent'], 'discount_starts_at' => null, 'discount_ends_at' => $d['discount_ends_at'],
                ]);
                $sizes = $d['sizes'] ?: [null];
                $colors = $d['colors'] ?: [null];
                if ($d['sizes'] || $d['colors']) {
                    foreach ($sizes as $s) {
                        foreach ($colors as $c) {
                            $product->variants()->create(['size' => $s, 'color' => $c, 'is_available' => true]);
                        }
                    }
                }
                $created++;
            }
        });

        return ['created' => $created, 'skipped' => $skipped];
    }

    /* ------------------------------------------------------------ outils ---- */
    private static function price(string $v): ?int
    {
        if (preg_match('/^\s*-/', $v)) {
            return null;                                                     // prix négatif : invalide
        }
        $v = preg_replace('/(fcfa|cfa|f\s*cfa|xof|f)\b/i', '', $v);
        $v = trim(preg_replace('/[^\d.,\s]/u', '', $v));
        if ($v === '') {
            return null;
        }
        if (preg_match('/^\d{1,3}([ .,]\d{3})+$/', $v)) {                  // 15 000 · 15.000 · 15,000 → séparateur de milliers
            $v = preg_replace('/[ .,]/', '', $v);
        } else {
            $v = str_replace([' ', ','], ['', '.'], $v);                   // 1500,5 → 1500.5
        }

        return is_numeric($v) && (float) $v >= 0 && (float) $v < 1e9 ? (int) round((float) $v) : null;
    }

    private static function bool(string $v): bool
    {
        return ! in_array(self::norm($v), ['non', 'no', '0', 'faux', 'false', 'rupture', 'indisponible', 'n'], true);
    }

    private static function list(string $v): array
    {
        return array_slice(array_values(array_unique(array_filter(array_map(fn ($x) => mb_substr(trim($x), 0, 40), preg_split('/[,;|\/]+/u', $v))))), 0, 12);
    }

    private static function date(string $v): ?Carbon
    {
        $v = trim($v);
        if ($v === '') {
            return null;
        }
        try {
            if (is_numeric($v) && (float) $v > 20000 && (float) $v < 80000) {         // numéro de série Excel
                return Carbon::create(1899, 12, 30)->addDays((int) $v)->endOfDay();
            }
            if (preg_match('#^(\d{1,2})[/.-](\d{1,2})[/.-](\d{2,4})$#', $v, $m)) {
                return Carbon::create((int) ($m[3] < 100 ? 2000 + $m[3] : $m[3]), (int) $m[2], (int) $m[1])->endOfDay();
            }

            return Carbon::parse($v)->endOfDay();
        } catch (\Throwable $e) {
            return null;
        }
    }
}
