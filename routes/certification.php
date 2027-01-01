<?php
use App\Models\User;
use App\Services\Certification;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () use ($portal) {
    Route::middleware('role:vendeur')->get($portal['vendeur'] . '/certification', function () {
        $u = auth()->user();
        abort_unless($u->role === 'vendeur', 403);
        Certification::watch($u);
        return view('certification.seller', ['u' => $u, 'a' => Certification::analyse($u), 'row' => Certification::row($u->id)]);
    })->name('vendeur.certification');

    Route::middleware('role:admin')->get($portal['admin'] . '/certifications', function () {
        abort_unless(auth()->user()->role === 'admin', 403);
        $sellers = User::where('role', 'vendeur')->get()->each(fn ($s) => Certification::watch($s))
            ->map(fn ($s) => ['u' => $s, 'a' => Certification::analyse($s), 'row' => Certification::row($s->id)])
            ->sortByDesc(fn ($x) => [count($x['a']['alerts']), $x['row']->status === 'pending', $x['a']['met']]);
        return view('certification.admin', compact('sellers'));
    })->name('admin.certifications');

    Route::middleware('role:admin')->post($portal['admin'] . '/certifications/{seller}', function (User $seller) {
        abort_unless(auth()->user()->role === 'admin' && $seller->role === 'vendeur', 403);
        $d = request()->validate(['action' => 'required|in:approve,refuse,revoke', 'reason' => 'required_unless:action,approve|nullable|string|max:500'], ['reason.required_unless' => 'Indiquez le motif.']);
        $ok = $d['action'] === 'approve';
        $seller->forceFill(['is_verified' => $ok, 'verified_at' => $ok ? now() : null])->save();
        Certification::save($seller->id, ['status' => ['approve' => 'approved', 'refuse' => 'refused', 'revoke' => 'revoked'][$d['action']], 'reason' => $ok ? null : $d['reason']]);
        \App\Services\Notifier::notify($seller->id, $ok ? 'Boutique certifiée 🎉' : 'Certification non accordée', $ok ? 'Votre certificat est disponible.' : $d['reason'], 'patch-check', 'primary', route('vendeur.certification'));
        return back()->with('success', 'Décision enregistrée.');
    })->name('admin.certifications.decide');
});
