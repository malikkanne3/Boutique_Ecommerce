@extends('layouts.dashboard')
@section('title', 'Nouveau code promo')

@section('content')
<x-page-head title="Nouveau code promo" subtitle="Ex : TABASKI26 → -20 % jusqu'au 30 juin.">
    <x-slot:actions><a href="{{ route('admin.coupons.index') }}" class="btn btn-ghost"><i class="bi bi-arrow-left me-1"></i>Retour</a></x-slot:actions>
</x-page-head>
@include('admin.coupons._form', ['action' => route('admin.coupons.store'), 'method' => 'POST'])
@endsection
