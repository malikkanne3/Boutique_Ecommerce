@extends('layouts.dashboard')
@section('title', 'Modifier l\'affiche')

@section('content')
<x-page-head title="Modifier l'affiche" :subtitle="$poster->title">
    <x-slot:actions><a href="{{ route('admin.posters.index') }}" class="btn btn-ghost"><i class="bi bi-arrow-left me-1"></i>Retour</a></x-slot:actions>
</x-page-head>
@include('admin.posters._form', ['action' => route('admin.posters.update', $poster), 'method' => 'PUT'])
@endsection
