@extends('layouts.dashboard')
@section('title', 'Nouvelle affiche')

@section('content')
<x-page-head title="Nouvelle affiche" subtitle="Elle s'affichera en haut de la page d'accueil des clients.">
    <x-slot:actions><a href="{{ route('admin.posters.index') }}" class="btn btn-ghost"><i class="bi bi-arrow-left me-1"></i>Retour</a></x-slot:actions>
</x-page-head>
@include('admin.posters._form', ['action' => route('admin.posters.store'), 'method' => 'POST'])
@endsection
