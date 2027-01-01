<?php
namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\BuildsChatSidebar;
use App\Models\ChatGroup;
use App\Models\GroupMessage;
use App\Models\Message;
use App\Models\User;
use App\Services\Notifier;
use App\Support\ChatPayload;
use App\Support\ChatTime;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MessageController extends Controller
{
    use BuildsChatSidebar;

    public function index()
    {
        // L'admin ne discute avec personne : il envoie des annonces
        if (auth()->user()->isAdmin()) {
            return redirect()->route('admin.announcements.index');
        }

        return view('messages.index', $this->chatSidebar() + [
            'active' => null, 'activeGroup' => null, 'messages' => collect(),
        ]);
    }

    public function conversation(User $user)
    {
        abort_unless(auth()->user()->canMessage($user), 403);

        $me = auth()->id();
        $messages = Message::with('sender')->where(function ($q) use ($user, $me) {
            $q->where('sender_id', $me)->where('receiver_id', $user->id);
        })->orWhere(function ($q) use ($user, $me) {
            $q->where('sender_id', $user->id)->where('receiver_id', $me);
        })->oldest()->get();

        Message::where('sender_id', $user->id)->where('receiver_id', $me)->update(['is_read' => true]);

        return view('messages.index', $this->chatSidebar() + [
            'active' => $user, 'activeGroup' => null, 'messages' => $messages,
        ]);
    }

    public function send(User $user)
    {
        abort_unless(auth()->user()->canMessage($user), 403);
        request()->validate(ChatPayload::rules());

        $payload = ChatPayload::build(request());
        if (! $payload) {
            if (request()->expectsJson()) {
                return response()->json(['error' => 'Écrivez un message, joignez un fichier ou partagez votre position.'], 422);
            }
            return back()->with('error', 'Écrivez un message, joignez un fichier ou partagez votre position.');
        }

        $message = Message::create($payload + ['sender_id' => auth()->id(), 'receiver_id' => $user->id]);

        $unread = Message::where('sender_id', auth()->id())->where('receiver_id', $user->id)->where('is_read', false)->count();
        Notifier::chat($user->id, auth()->user(), $message->preview_text, '/messages/' . auth()->id(), null, $unread);

        if (request()->expectsJson()) {
            return response()->json(['message' => self::item($message->load('sender'), 'direct')]);
        }

        return redirect()->route('messages.conversation', $user);
    }

    /** Un message prêt à être affiché par le navigateur (sans recharger la page). */
    public static function item($m, string $kind): array
    {
        return [
            'id'    => $m->id,
            'mine'  => (int) $m->sender_id === (int) auth()->id(),
            'date'  => $m->created_at->toDateString(),
            'label' => ChatTime::dayLabel($m->created_at),
            'html'  => view('messages._bubble', ['m' => $m, 'kind' => $kind])->render(),
        ];
    }

    /** Mise à jour en direct d'une conversation : nouveaux messages, accusés de lecture, présence de l'interlocuteur. */
    public function poll(User $user, Request $request)
    {
        abort_unless(auth()->user()->canMessage($user), 403);
        $me    = auth()->id();
        $after = (int) $request->query('after', 0);

        $new = Message::with('sender')->where('id', '>', $after)->where(function ($q) use ($user, $me) {
            $q->where(fn ($w) => $w->where('sender_id', $me)->where('receiver_id', $user->id))
              ->orWhere(fn ($w) => $w->where('sender_id', $user->id)->where('receiver_id', $me));
        })->oldest()->get();

        Message::where('sender_id', $user->id)->where('receiver_id', $me)->where('is_read', false)->update(['is_read' => true]);

        // Messages envoyés par moi et désormais lus (✓✓ bleu)
        $read = Message::where('sender_id', $me)->where('receiver_id', $user->id)->where('is_read', true)->latest('id')->limit(60)->pluck('id');
        $user->refresh();

        return response()->json([
            'messages' => $new->map(fn ($m) => self::item($m, 'direct'))->values(),
            'read_ids' => $read,
            'presence' => ['online' => $user->is_online, 'label' => $user->last_seen_label],
        ]);
    }

    /** Liste des discussions (rafraîchie en direct sans recharger la page). */
    public function list(Request $request)
    {
        abort_if(auth()->user()->isAdmin(), 403);
        $active = $request->query('u') ? User::find($request->query('u')) : null;
        $activeGroup = $request->query('g') ? ChatGroup::find($request->query('g')) : null;

        $total = auth()->user()->unreadMessagesCount();

        return response()->json([
            'html'   => view('messages._list', $this->chatSidebar() + ['active' => $active, 'activeGroup' => $activeGroup])->render(),
            'unread' => $total,
        ]);
    }

    /** Transférer un message (texte, photo, fichier, position) à un ou plusieurs contacts / groupes. */
    public function forward(Request $request)
    {
        $targets = array_values(array_filter((array) ($request->input('targets') ?: [$request->input('target')])));
        $request->merge(['targets' => $targets]);
        $data = $request->validate([
            'kind'        => 'required|in:direct,group',
            'message_id'  => 'required|integer',
            'targets'     => 'required|array|min:1|max:10',
            'targets.*'   => ['required', 'regex:/^(user|group):\d+$/'],
        ], ['targets.required' => 'Choisissez au moins un destinataire.', 'targets.min' => 'Choisissez au moins un destinataire.', 'targets.*.regex' => 'Destinataire invalide.']);
        $me = auth()->user();

        // Message source : on doit y avoir accès
        if ($data['kind'] === 'group') {
            $source = GroupMessage::with(['sender', 'group'])->findOrFail($data['message_id']);
            abort_unless($source->group && $source->group->hasMember($me), 403);
        } else {
            $source = Message::with('sender')->findOrFail($data['message_id']);
            abort_unless((int) $source->sender_id === $me->id || (int) $source->receiver_id === $me->id, 403);
        }
        $payload = ChatPayload::forwardOf($source, optional($source->sender)->display_name ?? 'Utilisateur');

        $sent = [];
        $failed = 0;
        foreach (array_unique($data['targets']) as $target) {
            [$type, $id] = explode(':', $target);
            try {
                if ($type === 'user') {
                    $dest = User::find($id);
                    if (! $dest || ! $me->canMessage($dest)) {
                        $failed++;
                        continue;
                    }
                    $m = Message::create($payload + ['sender_id' => $me->id, 'receiver_id' => $dest->id]);
                    Notifier::chat($dest->id, $me, $m->preview_text, '/messages/' . $me->id, null, Message::where('sender_id', $me->id)->where('receiver_id', $dest->id)->where('is_read', false)->count());
                    $sent[] = $dest->display_name;
                } else {
                    $group = ChatGroup::find($id);
                    if (! $group || ! $group->hasMember($me)) {
                        $failed++;
                        continue;
                    }
                    $m = GroupMessage::create($payload + ['group_id' => $group->id, 'sender_id' => $me->id]);
                    GroupController::notifyMembers($group, $me, $m);
                    $sent[] = $group->name;
                }
            } catch (\Throwable $e) {
                report($e);
                $failed++;
            }
        }

        $text = $sent
            ? 'Message transféré à ' . implode(', ', $sent) . ($failed ? " ({$failed} échec(s))." : '.')
            : 'Le message n\'a pas pu être transféré.';

        if ($request->expectsJson()) {
            return response()->json(['ok' => (bool) $sent, 'message' => $text, 'sent' => count($sent), 'failed' => $failed], $sent ? 200 : 422);
        }

        return back()->with($sent ? 'success' : 'error', $text);
    }

    /** Sert une pièce jointe privée (photo / fichier) après vérification des droits. */
    public function attachment(string $kind, int $id)
    {
        $me = auth()->user();

        if ($kind === 'dispute') {
            $m = \App\Models\DisputeMessage::with('dispute')->findOrFail($id);
            $d = $m->dispute;
            abort_unless($d && ($me->isAdmin() || (int) $d->user_id === $me->id || ($d->seller_id && (int) $d->seller_id === $me->id)), 403);
        } elseif ($kind === 'group') {
            $m = GroupMessage::findOrFail($id);
            abort_unless($m->group && $m->group->hasMember($me), 403);
        } else {
            $m = Message::findOrFail($id);
            abort_unless((int) $m->sender_id === $me->id || (int) $m->receiver_id === $me->id, 403);
        }

        abort_unless($m->attachment_path && Storage::disk('local')->exists($m->attachment_path), 404);
        $path = Storage::disk('local')->path($m->attachment_path);

        if ($m->type === 'image') {
            return response()->file($path, ['Content-Type' => $m->attachment_mime ?: 'image/jpeg', 'X-Content-Type-Options' => 'nosniff']);
        }
        return response()->download($path, $m->attachment_name ?: basename($path));
    }
}
