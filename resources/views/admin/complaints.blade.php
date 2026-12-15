@extends('admin.layout')
@section('title', 'Komplain Pesanan')
@section('content')
<h1>Komplain pesanan</h1>
@include('admin.queue-filters', ['queueType' => 'complaints'])
<p class="muted">{{ $complaints->total() }} komplain sesuai filter</p>
@forelse($complaints as $complaint)
    <article class="panel order-details">
        <h2>{{ $complaint->order->order_number }}</h2>
        <p>{{ $complaint->status_label }}</p>
        <p>Pembeli: {{ $complaint->order->user?->name ?? $complaint->order->customer_name }} · Admin peninjau: {{ $owners[$complaint->reviewed_by] ?? 'Belum ditinjau admin' }}</p>
        <p>Diajukan {{ $complaint->created_at->format('d/m/Y H:i') }} · @include('admin.queue-age', ['started'=>$complaint->created_at, 'closed'=>!in_array($complaint->status, \App\Models\OrderComplaint::OPEN), 'ended'=>in_array($complaint->status, \App\Models\OrderComplaint::OPEN) ? null : $complaint->updated_at])</p>
        <a class="action" href="{{ route('orders.resolution', $complaint->order) }}">Tangani komplain</a>
    </article>
@empty
    <p>Tidak ada komplain sesuai filter.</p>
@endforelse
@include('admin.pagination', ['list' => $complaints, 'label' => 'Komplain'])
@endsection
