@extends('layouts.dashboard')
@section('title', 'Questions des clients')

@section('content')
<x-page-head title="Questions des clients" subtitle="Répondez vite : une bonne réponse rassure et déclenche l'achat." />
<div class="row g-3">
    @forelse($questions as $q)
        <div class="col-12 rise">
            <div class="ui-card"><div class="ui-card-body">
                <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                    <img class="thumb" src="{{ $q->product->thumb_url }}" alt="" style="width:38px;height:38px">
                    <a href="{{ route('shop.show', $q->product) }}#questions" class="fw-bold min-w-0 text-truncate">{{ $q->product->name }}</a>
                    @if(! $q->answer)<span class="pill pill-warn ms-auto">À répondre</span>@else<span class="pill pill-ok ms-auto">Répondu</span>@endif
                </div>
                <div class="small text-muted mb-1">{{ $q->user ? $q->user->display_name : 'Client' }} · {{ $q->created_at->diffForHumans() }}</div>
                <div style="white-space:pre-line;overflow-wrap:anywhere">{{ $q->question }}</div>
                @if($q->answer)
                    <div class="mt-2 p-2 rounded-3" style="background:var(--accent-soft)"><small class="fw-bold">Votre réponse :</small><div style="white-space:pre-line;overflow-wrap:anywhere">{{ $q->answer }}</div></div>
                @else
                    <form action="{{ route('questions.answer', $q) }}" method="POST" class="d-flex gap-2 mt-2">@csrf
                        <input type="text" name="answer" class="form-control" placeholder="Votre réponse…" maxlength="1000" required><button class="btn btn-primary">Répondre</button></form>
                @endif
            </div></div>
        </div>
    @empty
        <div class="col-12 ui-card"><x-empty-state icon="question-circle" title="Aucune question" text="Les questions posées sur vos produits apparaîtront ici." /></div>
    @endforelse
</div>
<div class="mt-4 d-flex justify-content-center">{{ $questions->links() }}</div>
@endsection
