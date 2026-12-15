@extends('admin.layout')

@section('title', 'Daftar Pesanan')

@section('content')
    <h1>Daftar pesanan</h1>
    <section class="panel" aria-label="Daftar pesanan admin">
        <form action="{{ route('admin.orders.index') }}" method="GET" class="order-filters">
            <label>
                Nomor pesanan
                <input name="q" value="{{ old('q', $filters['q'] ?? '') }}" maxlength="100" placeholder="Contoh TM-P2FOMXWBIQDB">
            </label>
            <label>
                Status
                <select name="status">
                    <option value="">Semua status</option>
                    @foreach($statuses as $code => $label)
                        <option value="{{ $code }}" @selected(($filters['status'] ?? '') === $code)>{{ $label }}</option>
                    @endforeach
                </select>
            </label>
            <button class="action action-primary" type="submit">Terapkan</button>
            @if(!empty($filters['q']) || !empty($filters['status']) || $errors->any())
                <a class="action" href="{{ route('admin.orders.index') }}">Reset</a>
            @endif
        </form>
        @if($errors->any())
            <p class="order-filter-error" role="alert">Masukkan nomor pesanan dengan huruf, angka, atau tanda hubung, lalu pilih status yang tersedia.</p>
        @endif
        <div class="panel-heading"><span>{{ $orders->total() }} pesanan</span></div>
        @include('admin.orders.table', ['orders' => $orders])
        @include('admin.pagination', ['list' => $orders, 'label' => 'Pesanan'])
    </section>
@endsection
