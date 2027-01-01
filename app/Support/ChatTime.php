<?php
namespace App\Support;

use Carbon\Carbon;

/** Libellés de dates façon WhatsApp. */
class ChatTime
{
    private const DAYS = ['', 'Lundi', 'Mardi', 'Mercredi', 'Jeudi', 'Vendredi', 'Samedi', 'Dimanche'];
    private const MONTHS = ['', 'janvier', 'février', 'mars', 'avril', 'mai', 'juin', 'juillet', 'août', 'septembre', 'octobre', 'novembre', 'décembre'];

    /** Séparateur de jour dans la conversation : « Aujourd'hui », « Hier », « Mercredi », « 3 décembre 2026 ». */
    public static function dayLabel(Carbon $d): string
    {
        if ($d->isToday()) {
            return 'Aujourd\'hui';
        }
        if ($d->isYesterday()) {
            return 'Hier';
        }
        if ($d->gt(now()->subDays(6)->startOfDay())) {
            return self::DAYS[(int) $d->dayOfWeekIso];
        }

        return $d->day . ($d->day === 1 ? 'er ' : ' ') . self::MONTHS[(int) $d->month] . ($d->year !== now()->year ? ' ' . $d->year : '');
    }

    /** Heure dans la liste des discussions : « 14:32 », « Hier », « Mercredi », « 03/12/2026 ». */
    public static function listTime(Carbon $d): string
    {
        if ($d->isToday()) {
            return $d->format('H:i');
        }
        if ($d->isYesterday()) {
            return 'Hier';
        }
        if ($d->gt(now()->subDays(6)->startOfDay())) {
            return self::DAYS[(int) $d->dayOfWeekIso];
        }

        return $d->format('d/m/Y');
    }
}
