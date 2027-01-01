<?php
namespace App\Support;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Support\Str;

/** Import de produits depuis un fichier Excel / CSV : lecture, contrôle ligne par ligne, création. */
class ProductImporter
{
    public const MAX_ROWS = 500;

    /** Noms de colonnes acceptés (sans accents, en minuscules). */
    private const ALIASES = [
        'name'        => ['nom', 'nom du produit', 'produit', 'name', 'titre', 'designation', 'libelle'],
        'description' => ['description', 'details', 'detail', 'desc'],
        'price'       => ['prix', 'price', 'prix fcfa', 'prix (fcfa)', 'tarif', 'montant'],
        'category'    => ['categorie', 'category', 'rayon', 'famille'],
        'stock'       => ['quantite', 'stock', 'qty', 'quantity', 'quantite en stock'],
        'available'   => ['disponible', 'available', 'dispo', 'en stock'],
        'active'      => ['visible', 'actif', 'active', 'publie', 'en ligne'],
        'sizes'       => ['tailles', 'taille', 'sizes', 'size', 'pointures'],
        'colors'      => ['couleurs', 'couleur', 'colors', 'color'],
        'discount'    => ['promo %', 'promo', 'remise', 'remise %', 'reduction', 'discount', 'promotion', 'promo_pourcentage'],
        'disc_start'  => ['promo debut', 'debut promo', 'promo_debut', 'discount start'],
        'disc_end'    => ['promo fin', 'fin promo', 'promo_fin', 'discount end'],
    ];

    public const COLUMNS_HELP = [
        ['Nom', 'obligatoire', 'Robe wax été'],
        ['Prix', 'obligatoire (FCFA)', '15000'],
        ['Catégorie', 'obligatoire, doit exister', 'Mode'],
        ['Description', 'facultatif', 'Tissu 100 % coton'],
        ['Quantité', 'facultatif : vide = illimitée', '25'],
        ['Disponible', 'oui / non (défaut : oui)', 'oui'],
        ['Visible', 'oui / non (défaut : oui)', 'oui'],
        ['Tailles', 'séparées par , ou /', 'S, M, L'],
        ['Couleurs', 'séparées par , ou /', 'Rouge, Bleu'],
        ['Promo %', '1 à 90, facultatif', '20'],
        ['Promo début', 'date, facultatif', '2026-12-20'],
        ['Promo fin', 'date, facultatif', '2026-12-31'],
    ];

    public static function norm(string $s): string
    {
        $s = mb_strtolower(trim($s));
        $s = strtr($s, ['à' => 'a', 'â' => 'a', 'ä' => 'a', 'é' => 'e', 'è' => 'e', 'ê' => 'e', 'ë' => 'e', 'î' => 'i', 'ï' => 'i', 'ô' => 'o', 'ö' => 'o', 'ù' => 'u', 'û' => 'u', 'ü' => 'u', 'ç' => 'c', 'œ' => 'oe', "'" => ' ', '’' => ' ', '_' => ' ']);

        return preg_replace('/\s+/', ' ', $s);
    }

    /** Fichier de démonstration (CSV « ; » avec BOM : s'ouvre directement dans Excel). */
    public static function templateCsv(): string
    {
        $lines = [
            'Nom;Prix;Catégorie;Description;Quantité;Disponible;Visible;Tailles;Couleurs;Promo %;Promo début;Promo fin',
            'Robe wax été;15000;Mode;Tissu 100 % coton, coupe droite;25;oui;oui;S, M, L;Rouge, Bleu;20;2026-12-20;2026-12-31',
            'Sac en cuir;12500;Accessoires;Sac à main fait main;;oui;oui;;Noir, Marron;;;',
            'Huile de karité 250 ml;3000;Beauté;Pure, pressée à froid;100;oui;oui;;;;;',
        ];

        return "\xEF\xBB\xBF" . implode("\r\n", $lines) . "\r\n";
    }

    /**
     * @param  array<int, array<int, string>>  $rows  lignes brutes (la première = en-têtes)
     * @return array{rows: array, headers: array, missing: array, total: int}
     */
    public static function analyse(array $rows, int $sellerId): array
    {
        $header = array_shift($rows) ?: [];
        $map = [];
        foreach ($header as $i => $h) {
            $n = self::norm((string) $h);
            foreach (self::ALIASES as $field => $names) {
                if (in_array($n, $names, true) && ! isset($map[$field])) {
                    $map[$field] = $i;
                }
            }
        }
        $missing = array_values(array_filter(['name' => 'Nom', 'price' => 'Prix', 'category' => 'Catégorie'], fn ($label, $f) => ! isset($map[$f]), ARRAY_FILTER_USE_BOTH));

        $cats = Category::all();
        $byName = $cats->mapWithKeys(fn ($c) => [self::norm($c->name) => $c])->all();
        $bySlug = $cats->keyBy('slug')->all();
        $existing = Product::where('seller_id', $sellerId)->pluck('name')->map(fn ($n) => self::norm($n))->flip()->all();

        $out = [];
        $seen = [];
        $total = 0;
        foreach ($rows as $k => $row) {
            if ($total >= self::MAX_ROWS) {
                break;
            }
            $total++;
            $line = $k + 2;     // numéro de ligne dans le fichier (en-têtes = ligne 1)
            $get = fn (string $f) => isset($map[$f]) ? trim((string) ($row[$map[$f]] ?? '')) : '';
            $errors = [];
            $warn = [];

            $name = $get('name');
            if ($name === '') {
                $errors[] = 'Nom manquant.';
            } elseif (mb_strlen($name) > 255) {
                $errors[] = 'Nom trop long (255 caractères maximum).';
            }
            $key = self::norm($name);
            if ($name !== '' && isset($existing[$key])) {
                $errors[] = 'Un produit portant ce nom existe déjà dans votre boutique.';
            } elseif ($name !== '' && isset($seen[$key])) {
                $errors[] = 'Doublon : ce nom apparaît déjà à la ligne ' . $seen[$key] . '.';
            }
            if ($name !== '') {
                $seen[$key] = $seen[$key] ?? $line;
            }

            // Prix
            $priceRaw = preg_replace('/(fcfa|cfa|f\s*cfa|xof)/i', '', $get('price'));
            $priceRaw = str_replace(["\u{00A0}", "\u{202F}", ' '], '', (string) $priceRaw);
            if (preg_match('/^\d{1,3}(\.\d{3})+(,\d+)?$/', $priceRaw)) {
                $priceRaw = str_replace('.', '', $priceRaw);                // 12.500 → 12500
            }
            $priceRaw = str_replace(',', '.', $priceRaw);
            $price = is_numeric($priceRaw) ? (float) $priceRaw : null;
            if ($price === null) {
                $errors[] = $get('price') === '' ? 'Prix manquant.' : 'Prix invalide : « ' . $get('price') . ' ».';
            } elseif ($price < 0 || $price > 100000000) {
                $errors[] = 'Prix hors limites.';
            }

            // Catégorie
            $catName = $get('category');
            $cat = $catName === '' ? null : ($byName[self::norm($catName)] ?? $bySlug[Str::slug($catName)] ?? null);
            if ($catName === '') {
                $errors[] = 'Catégorie manquante.';
            } elseif (! $cat) {
                $errors[] = 'Catégorie inconnue : « ' . $catName . ' ».';
            }

            // Quantité (vide = illimitée)
            $stock = null;
            if ($get('stock') !== '') {
                $q = str_replace([' ', "\u{00A0}"], '', $get('stock'));
                if (! ctype_digit($q) && ! (is_numeric($q) && (float) $q == (int) $q && (float) $q >= 0)) {
                    $errors[] = 'Quantité invalide : « ' . $get('stock') . ' » (nombre entier ou vide).';
                } else {
                    $stock = min(100000, (int) $q);
                }
            }

            $available = self::bool($get('available'), true);
            $active    = self::bool($get('active'), true);
            if ($available === null) { $errors[] = 'Colonne « Disponible » : écrivez oui ou non.'; $available = true; }
            if ($active === null)    { $errors[] = 'Colonne « Visible » : écrivez oui ou non.'; $active = true; }
            if ($stock === 0) {
                $available = false;
                $warn[] = 'Quantité à 0 : le produit sera marqué en rupture.';
            }

            // Tailles / couleurs → variantes
            $sizes  = self::list($get('sizes'));
            $colors = self::list($get('colors'));
            $variants = [];
            if ($sizes && $colors) {
                foreach ($sizes as $s) { foreach ($colors as $c) { $variants[] = ['size' => $s, 'color' => $c]; } }
            } elseif ($sizes) {
                foreach ($sizes as $s) { $variants[] = ['size' => $s, 'color' => null]; }
            } elseif ($colors) {
                foreach ($colors as $c) { $variants[] = ['size' => null, 'color' => $c]; }
            }
            if (count($variants) > 60) {
                $errors[] = 'Trop de combinaisons taille/couleur (60 maximum).';
            }

            // Promotion
            $disc = null; $dStart = null; $dEnd = null;
            if ($get('discount') !== '') {
                $d = str_replace(['%', ' '], '', $get('discount'));
                if (! ctype_digit($d) || (int) $d < 1 || (int) $d > 90) {
                    $errors[] = 'Promo % invalide : « ' . $get('discount') . ' » (de 1 à 90).';
                } else {
                    $disc = (int) $d;
                    $dStart = self::date($get('disc_start'), $errors, 'Promo début');
                    $dEnd   = self::date($get('disc_end'), $errors, 'Promo fin');
                    if ($dStart && $dEnd && $dEnd < $dStart) {
                        $errors[] = 'Promo fin avant promo début.';
                    }
                }
            }

            $out[] = [
                'line'   => $line,
                'errors' => $errors,
                'warn'   => $warn,
                'data'   => [
                    'name' => $name, 'description' => mb_substr($get('description'), 0, 5000), 'price' => $price, 'category_id' => $cat?->id, 'category' => $cat?->name ?? $catName,
                    'stock_qty' => $stock, 'is_available' => $available, 'is_active' => $active, 'variants' => $variants,
                    'discount_percent' => $disc, 'discount_starts_at' => $dStart, 'discount_ends_at' => $dEnd,
                ],
            ];
        }

        return ['rows' => $out, 'headers' => $header, 'missing' => $missing, 'total' => $total];
    }

    private static function bool(string $v, bool $default): ?bool
    {
        $n = self::norm($v);
        if ($n === '') {
            return $default;
        }
        if (in_array($n, ['oui', 'o', 'yes', 'y', '1', 'vrai', 'true', 'x', 'disponible', 'en stock', 'actif', 'visible'], true)) {
            return true;
        }
        if (in_array($n, ['non', 'n', 'no', '0', 'faux', 'false', 'rupture', 'epuise', 'inactif', 'masque'], true)) {
            return false;
        }

        return null;
    }

    private static function list(string $v): array
    {
        return array_values(array_unique(array_filter(array_map(fn ($x) => mb_substr(trim($x), 0, 40), preg_split('/[,;\/|]+/u', $v)))));
    }

    private static function date(string $v, array &$errors, string $label): ?string
    {
        if ($v === '') {
            return null;
        }
        if ($d = SpreadsheetReader::excelDate($v)) {
            return $d;
        }
        foreach (['Y-m-d', 'd/m/Y', 'd-m-Y', 'd.m.Y', 'Y/m/d'] as $fmt) {
            $dt = \DateTime::createFromFormat('!' . $fmt, $v);
            if ($dt && $dt->format($fmt) === $v) {
                return $dt->format('Y-m-d');
            }
        }
        $errors[] = $label . ' invalide : « ' . $v . ' » (exemple : 2026-12-31 ou 31/12/2026).';

        return null;
    }

    /** Crée les produits des lignes valides. @return int nombre de produits créés */
    public static function import(array $rows, int $sellerId): int
    {
        $n = 0;
        foreach ($rows as $r) {
            if ($r['errors']) {
                continue;
            }
            $d = $r['data'];
            $p = Product::create([
                'seller_id' => $sellerId, 'category_id' => $d['category_id'], 'name' => $d['name'], 'slug' => Str::slug($d['name']) . '-' . uniqid(),
                'description' => $d['description'] ?: null, 'price' => $d['price'], 'is_active' => $d['is_active'], 'is_available' => $d['is_available'],
                'stock_qty' => $d['stock_qty'], 'discount_percent' => $d['discount_percent'], 'discount_starts_at' => $d['discount_starts_at'], 'discount_ends_at' => $d['discount_ends_at'],
            ]);
            foreach ($d['variants'] as $v) {
                ProductVariant::create(['product_id' => $p->id, 'size' => $v['size'], 'color' => $v['color'], 'is_available' => true]);
            }
            $n++;
        }

        return $n;
    }
}
