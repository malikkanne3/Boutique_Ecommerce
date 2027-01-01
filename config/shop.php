<?php

return [
    // E-mail qui reçoit les commandes de la boutique officielle (sans vendeur). Défaut : 1er admin.
    'admin_email' => env('ADMIN_EMAIL'),

    // Numéro WhatsApp de secours (format international, ex : 221771234567) pour les commandes sans vendeur
    // ou dont le vendeur n'a pas renseigné son numéro. L'admin peut aussi saisir le sien dans son profil.
    'whatsapp_number' => env('WHATSAPP_NUMBER'),

    // Numéros marchands affichés au client après sa commande (laisser vide = le livreur donne les instructions)
    'wave_number'         => env('WAVE_NUMBER'),
    'orange_money_number' => env('OM_NUMBER'),

    // Délai (en jours après la livraison) pour signaler un problème
    'dispute_days' => (int) env('DISPUTE_DAYS', 7),   // délai pour signaler un problème / demander un remboursement après la livraison

    // Rémunération du livreur par course (FCFA) : montant fixe, utilisé quand la commande n'a pas de frais de livraison (zone)
    'courier_fee' => (int) env('COURIER_FEE', 1000),

    // Quand une zone de livraison est choisie, le livreur reçoit ce pourcentage des frais payés par le client
    // (100 = tout ; 80 = la plateforme garde 20 %). Ex : livraison à 5 000 FCFA → livreur 5 000 FCFA.
    'courier_share_percent' => (int) env('COURIER_SHARE_PERCENT', 100),

    'payment_methods' => [
        // Ancien mode : n'est plus proposé (selectable = false), mais reste connu pour l'historique des anciennes commandes.
        'cash'         => ['label' => 'Espèces à la livraison', 'icon' => 'cash-coin',      'hint' => 'Vous payez le livreur en espèces à la réception.', 'selectable' => false],
        'wave'         => ['label' => 'Wave',                   'icon' => 'phone-vibrate',  'hint' => 'Vous recevez le lien de paiement du vendeur sur WhatsApp, puis payez avec Wave.'],
        'orange_money' => ['label' => 'Orange Money',           'icon' => 'phone',          'hint' => 'Vous recevez les instructions du vendeur sur WhatsApp, puis payez avec Orange Money.'],
    ],

    // Double authentification de l'administrateur par code e-mail (mettre ADMIN_2FA=false dans .env pour la couper en urgence)
    'admin_2fa' => env('ADMIN_2FA', true),

    // Double authentification des vendeurs par code e-mail (VENDEUR_2FA=false dans le .env pour la couper)
    'vendeur_2fa' => env('VENDEUR_2FA', true),
];
