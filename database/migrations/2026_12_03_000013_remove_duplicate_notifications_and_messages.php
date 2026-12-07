<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Nettoie les doublons déjà enregistrés :
 *  - notifications identiques (même destinataire, titre, texte, lien) créées à moins de 30 s d'écart ;
 *  - messages texte identiques (même expéditeur, destinataire, texte) envoyés à moins de 10 s d'écart.
 * On garde toujours le premier de chaque série. Aucune donnée n'est modifiée, seuls les doublons sont supprimés.
 */
return new class extends Migration {
    public function up(): void
    {
        $this->dedupe(
            'notifications',
            ['user_id', 'title', 'body', 'link'],
            30,
            fn ($q) => $q
        );

        $this->dedupe(
            'messages',
            ['sender_id', 'receiver_id', 'body'],
            10,
            fn ($q) => $q->where('type', 'text')
        );

        if (\Illuminate\Support\Facades\Schema::hasTable('group_messages')) {
            $this->dedupe(
                'group_messages',
                ['group_id', 'sender_id', 'body'],
                10,
                fn ($q) => $q->where('type', 'text')
            );
        }
    }

    public function down(): void
    {
        // Les doublons supprimés ne sont pas restaurables (et n'ont pas lieu de l'être).
    }

    private function dedupe(string $table, array $keys, int $windowSeconds, \Closure $scope): void
    {
        $query = $scope(DB::table($table));
        foreach ($keys as $k) {
            $query->orderBy($k);
        }
        $rows = $query->orderBy('created_at')->orderBy('id')
            ->get(array_merge(['id', 'created_at'], $keys));

        $delete = [];
        $lastKey = null;
        $lastTime = null;

        foreach ($rows as $r) {
            $key = implode("\x1f", array_map(fn ($k) => (string) $r->$k, $keys));
            $time = strtotime((string) $r->created_at);

            if ($key === $lastKey && $lastTime !== null && ($time - $lastTime) <= $windowSeconds) {
                $delete[] = $r->id;      // doublon d'un enregistrement gardé juste avant
                continue;                // on compare toujours au dernier enregistrement GARDÉ
            }
            $lastKey = $key;
            $lastTime = $time;
        }

        foreach (array_chunk($delete, 500) as $chunk) {
            DB::table($table)->whereIn('id', $chunk)->delete();
        }
    }
};
