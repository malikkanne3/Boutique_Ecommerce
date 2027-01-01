{{-- Questions & réponses sur un produit : $product, $questions --}}
@php $meId = auth()->id(); $isOwner = auth()->check() && $product->seller_id && (int) $product->seller_id === $meId; @endphp
<div class="card-ui p-4 mt-4" id="questions">
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
        <h4 class="fw-bold mb-0"><i class="bi bi-question-circle me-2 text-accent"></i>Questions &amp; réponses <span class="text-muted fs-6 fw-normal">({{ $questions->count() }})</span></h4>
    </div>

    @auth
        @unless($isOwner)
            <form action="{{ route('questions.store', $product) }}" method="POST" class="qa-ask mb-4">
                @csrf
                <label class="visually-hidden" for="q-input">Votre question</label>
                <textarea id="q-input" name="question" rows="2" minlength="5" maxlength="500" class="form-control @error('question') is-invalid @enderror" placeholder="Une question sur ce produit ? (taille, matière, disponibilité, livraison…)" required>{{ old('question') }}</textarea>
                @error('question')<div class="invalid-feedback">{{ $message }}</div>@enderror
                <button class="btn btn-primary mt-2"><i class="bi bi-send me-1"></i>Poser ma question</button>
            </form>
        @endunless
    @else
        <div class="alert alert-info small"><a href="{{ route('login') }}" class="fw-bold">Connectez-vous</a> pour poser une question au vendeur.</div>
    @endauth

    @forelse($questions as $q)
        <div class="qa-item">
            <div class="qa-q"><i class="bi bi-person-circle"></i>
                <div class="min-w-0"><b>{{ $q->user ? \Illuminate\Support\Str::before($q->user->name, ' ') : 'Client' }}</b> <small class="text-muted">· {{ $q->created_at->diffForHumans() }}</small>
                    <div class="qa-text">{{ $q->question }}</div></div>
                @if(auth()->check() && (auth()->user()->isAdmin() || $q->user_id === $meId || $isOwner))
                    <form action="{{ route('questions.destroy', $q) }}" method="POST" data-confirm="Supprimer cette question ?" class="ms-auto">@csrf @method('DELETE')<button class="btn btn-sm btn-link text-danger p-0" aria-label="Supprimer la question"><i class="bi bi-trash3"></i></button></form>
                @endif
            </div>
            @if($q->answer)
                <div class="qa-a"><i class="bi bi-shop"></i><div class="min-w-0"><b>{{ $product->seller_name }}</b> <small class="text-muted">· {{ optional($q->answered_at)->diffForHumans() }}</small><div class="qa-text">{{ $q->answer }}</div></div></div>
            @elseif($isOwner || (auth()->check() && auth()->user()->isAdmin()))
                <form action="{{ route('questions.answer', $q) }}" method="POST" class="qa-a-form">@csrf
                    <input type="text" name="answer" class="form-control form-control-sm" placeholder="Votre réponse…" maxlength="1000" required><button class="btn btn-sm btn-primary">Répondre</button></form>
            @else
                <div class="qa-wait"><i class="bi bi-hourglass-split me-1"></i>En attente de la réponse du vendeur</div>
            @endif
        </div>
    @empty
        <div class="empty"><i class="bi bi-chat-dots"></i><p class="mb-0">Aucune question pour le moment. Posez la première !</p></div>
    @endforelse
</div>
