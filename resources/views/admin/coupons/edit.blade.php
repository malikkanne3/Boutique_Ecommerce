@extends('layouts.dashboard')
@section('title', 'Modifier le code promo')

@section('content')
<x-page-head title="Modifier le code promo" :subtitle="$coupon->code">
    <x-slot:actions><a href="{{ route('admin.coupons.index') }}" class="btn btn-ghost"><i class="bi bi-arrow-left me-1"></i>Retour</a></x-slot:actions>
</x-page-head>
@include('admin.coupons._form', ['action' => route('admin.coupons.update', $coupon), 'method' => 'PUT'])
@endsection
