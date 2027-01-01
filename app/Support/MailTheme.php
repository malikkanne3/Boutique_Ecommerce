<?php
namespace App\Support;

use App\Models\User;

/** Donne à chaque e-mail les couleurs du tableau de bord de son destinataire. */
class MailTheme
{
    // Ordre : principal, foncé, accent, texte d'encadré, titre, fond, fond doux, fond encadré, ligne, bordure, bordure claire, bordure encadré, sous-titre
    private const BASE = ['#7c3aed', '#5b21b6', '#d946ef', '#4c1d95', '#1d1437', '#f4f0ff', '#faf7ff', '#f5f1ff', '#f0eaff', '#e6ddfb', '#e9e1fb', '#e2d6fb', '#eadcff'];

    private const ROLES = [
        'client'  => ['#7c3aed', '#5b21b6', '#d946ef', '#4c1d95', '#1d1437', '#f4f0ff', '#faf7ff', '#f5f1ff', '#f0eaff', '#e6ddfb', '#e9e1fb', '#e2d6fb', '#eadcff'],
        'vendeur' => ['#0369a1', '#075985', '#06b6d4', '#0c4a6e', '#0b2436', '#eef6fb', '#f7fbfe', '#eaf4fb', '#e0eef8', '#d3e6f3', '#dcebf6', '#bae0f5', '#dbeefa'],
        'livreur' => ['#e8431f', '#c73413', '#ff6b45', '#7c2410', '#2b0f08', '#fff4f1', '#fffaf8', '#ffebe6', '#ffe4dd', '#ffd2c7', '#ffddd4', '#ffc2b3', '#ffe2da'],
        'admin'   => ['#4f46e5', '#3730a3', '#0891b2', '#312e81', '#141b33', '#f5f7fc', '#fafbff', '#eef1fa', '#e9ecf8', '#dfe4f2', '#e3e7f4', '#c7d2fe', '#e0e7ff'],
    ];

    public static function apply(string $html, string $email): string
    {
        try {
            $role = User::where('email', $email)->value('role');
        } catch (\Throwable $e) {
            return $html; // un e-mail part toujours, même sans thème
        }
        $role = isset(self::ROLES[$role]) ? $role : 'client';
        $map = array_combine(self::BASE, self::ROLES[$role]);
        $map['#ea580c'] = self::ROLES[$role][0]; // anciens boutons orange

        if ($role === 'admin') {
            $html = self::lightHeader($html);
        }

        return strtr($html, $map);
    }

    /** Admin : en-tête clair, comme son tableau de bord (le logo blanc garde une pastille indigo). */
    private static function lightHeader(string $html): string
    {
        return strtr($html, [
            'bgcolor="#7c3aed" style="background:#7c3aed;background-image:linear-gradient(135deg,#5b21b6 0%,#7c3aed 55%,#d946ef 100%);'
                => 'bgcolor="#ffffff" style="background:#ffffff;border:1px solid #dfe4f2;border-bottom:3px solid #4f46e5;',
            'width:46px;height:46px"' => 'width:46px;height:46px;background:#4f46e5;border-radius:12px"',
            'letter-spacing:-.4px;color:#ffffff' => 'letter-spacing:-.4px;color:#141b33',
            'color:#eadcff;padding-top:3px' => 'color:#66708f;padding-top:3px',
        ]);
    }
}
