@extends('admin.layout')
@section('title', 'Komplain Pesanan')
@section('content')
<h1>Komplain pesanan</h1>
@forelse($complaints as $complaint)
    <article class="panel order-details">
        <h2>{{ $complaint->order->order_number }}</h2>
        <p>{{ $complaint->status_label }}</p>
        <a class="action" href="{{ route('orders.resolution', $complaint->order) }}">Tangani komplain</a>
    </article>
@empty
    <p>Belum ada komplain.</p>
@endforelse
@include('admin.pagination', ['list' => $complaints, 'label' => 'Komplain'])
@endsection
