<?php
use App\Models\{User, Category};
use App\Services\Notifier;
use Illuminate\Support\Facades\{DB, Route, Schema};

Route::middleware('auth')->group(function () use ($portal) {
    Route::post('/support', function () {
        abort_if(auth()->user()->role === 'admin', 403);
        $d = request()->validate(['subject' => 'required|string|max:100', 'message' => 'required|string|max:1000']);
        DB::table('support_tickets')->insert($d + ['user_id' => auth()->id(), 'created_at' => now(), 'updated_at' => now()]);
        foreach (User::where('role', 'admin')->where('status', 'active')->pluck('id') as $id) {
            rescue(fn () => Notifier::notify($id, 'Support : ' . $d['subject'], auth()->user()->name . ' a signalé un problème.', 'life-preserver', 'warning', route('admin.support')));
        }
        return response()->json(['ok' => true]);
    })->middleware('throttle:5,10,t11')->name('support.send');

    Route::middleware('role:admin')->group(function () use ($portal) {
        Route::get($portal['admin'] . '/support', function () {
            abort_unless(Schema::hasTable('support_tickets'), 503, 'Lancez : php artisan migrate');
            $tickets = DB::table('support_tickets')->orderByRaw("support_tickets.status = 'open' desc")->orderByDesc('created_at')->paginate(15);
            $senders = User::whereIn('id', collect($tickets->items())->pluck('user_id'))->get()->keyBy('id');

            return view('admin.support', compact('tickets', 'senders'));
        })->name('admin.support');
        Route::post($portal['admin'] . '/support/{id}', function (int $id) {
            DB::table('support_tickets')->where('id', $id)->update(['status' => 'done', 'updated_at' => now()]);
            return back()->with('success', 'Problème marqué comme résolu.');
        })->name('admin.support.done');
    });

    // Empreinte des dernières modifications : la page ne se recharge que si elle change
    Route::get('/live/stamp', function () {
        // calcul partagé entre tous les visiteurs, au plus une fois par seconde
        $stamp = \Illuminate\Support\Facades\Cache::remember('live-stamp', 1, function () {
            $s = collect(['orders', 'products', 'disputes', 'support_tickets', 'reviews'])
                ->filter(fn ($t) => Schema::hasColumn($t, 'updated_at'))
                ->map(fn ($t) => DB::table($t)->max('updated_at') . ':' . DB::table($t)->count())->implode('|');
            return md5($s . '|' . User::count());
        });
        return response()->json(['stamp' => $stamp]);
    })->name('live.stamp');
});
