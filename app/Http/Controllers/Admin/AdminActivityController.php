<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Support\Activity;

/** Journal d'activité : qui a fait quoi, et quand (lecture seule). */
class AdminActivityController extends Controller
{
    public function index()
    {
        $q = ActivityLog::with('user')->latest('id');

        if ($family = request('type')) {
            $q->where('action', 'like', $family . '%');
        }
        if ($who = request('admin')) {
            $q->where('user_id', $who);
        }
        if ($s = trim((string) request('search'))) {
            $q->where('description', 'like', '%' . $s . '%');
        }
        if ($from = request('from')) {
            $q->whereDate('created_at', '>=', $from);
        }
        if ($to = request('to')) {
            $q->whereDate('created_at', '<=', $to);
        }

        $logs   = $q->paginate(25)->withQueryString();
        $admins = User::where('role', 'admin')->orderBy('name')->get(['id', 'name']);

        $families = [
            'user' => 'Comptes & rôles', 'product' => 'Produits', 'order' => 'Commandes', 'dispute' => 'Litiges',
            'announcement' => 'Annonces', 'category' => 'Catégories', 'zone' => 'Zones de livraison', 'backup' => 'Sauvegardes', 'review' => 'Avis',
        ];

        return view('admin.activity.index', compact('logs', 'admins', 'families'));
    }
}
