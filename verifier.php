<?php
// Vérifie que les derniers changements sont installés : php verifier.php
$f = fn ($p) => file_exists(__DIR__ . '/' . $p) ? file_get_contents(__DIR__ . '/' . $p) : '';
$checks = [
    'Tableaux de bord plein écran (style)' => str_contains($f('public/css/pages.css'), 'pleine largeur'),
    'Tableaux de bord plein écran (gabarit)' => str_contains($f('resources/views/layouts/dashboard.blade.php'), 'pages.css'),
    'Boutique : nouvelles rangées' => str_contains($f('resources/views/shop/_more.blade.php'), 'sm-perks') && str_contains($f('resources/views/shop/_top.blade.php'), 'shop._more'),
    'Boutique : page reliée' => str_contains($f('resources/views/shop/index.blade.php'), 'shop._top'),
    'Temps réel à 3 secondes' => str_contains($f('public/js/smart.js'), 'check,3000'),
];
foreach ($checks as $label => $ok) {
    echo ($ok ? '[OK]     ' : '[MANQUE] ') . $label . PHP_EOL;
}
