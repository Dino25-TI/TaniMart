@extends('admin.layout')

@section('title', 'Pengajuan Penjual')

@section('content')
    <a class="back-link" href="{{ route('admin.sellers.index') }}">← Daftar pengajuan</a>
    <header class="order-heading">
        <div>
            <h1>{{ $verification->user->name }}</h1>
            <span class="badge">{{ ['pending' => 'Menunggu', 'approved' => 'Disetujui', 'rejected' => 'Ditolak'][$verification->status] }}</span>
        </div>
    </header>
    @if(session('success'))
        <p class="notice notice-success" role="status">{{ session('success') }}</p>
    @endif
    @if(session('error') || $errors->any())
        <p class="notice notice-error" role="alert">{{ session('error') ?? $errors->first() }}</p>
    @endif

    <div class="order-detail-grid">
        <section class="panel order-details">
            <h2>Identitas</h2>
            <dl>
                <dt>Email akun</dt><dd>{{ $verification->user->email }}</dd>
                <dt>Nama sesuai KTP</dt><dd>{{ $verification->legal_name }}</dd>
                <dt>Alamat</dt><dd>{{ $verification->address }}</dd>
                <dt>Tanggal pengajuan</dt><dd>{{ $verification->created_at->format('d/m/Y H:i') }}</dd>
            </dl>
            <p><a class="action" href="{{ route('admin.sellers.document', $verification) }}" target="_blank" rel="noopener noreferrer">Buka foto KTP</a></p>
        </section>
        <section class="panel order-details">
            <h2>Rekening</h2>
            <dl>
                <dt>Bank</dt><dd>{{ $verification->bank_name }}</dd>
                <dt>Pemilik rekening</dt><dd>{{ $verification->account_holder }}</dd>
                <dt>Nomor rekening</dt><dd>{{ $verification->account_number }}</dd>
            </dl>
        </section>
    </div>

    @if($verification->status === 'pending' && !$verification->user->isAdmin())
        <form class="panel order-details verification-form" action="{{ route('admin.sellers.review', $verification) }}" method="POST">
            @csrf
            <h2>Keputusan</h2>
            <label>Catatan <small>Wajib diisi jika menolak.</small>
                <textarea name="review_note" rows="3" maxlength="500">{{ old('review_note') }}</textarea>
            </label>
            <div class="row-actions">
                <button class="action action-primary" name="status" value="approved" type="submit">Setujui</button>
                <button class="action action-danger" name="status" value="rejected" type="submit">Tolak</button>
            </div>
        </form>
    @elseif($verification->reviewed_at)
        <section class="panel order-details">
            <h2>Keputusan</h2>
            <dl>
                <dt>Ditinjau oleh</dt><dd>{{ $verification->reviewer?->name ?? '–' }}</dd>
                <dt>Waktu</dt><dd>{{ $verification->reviewed_at->format('d/m/Y H:i') }}</dd>
                <dt>Catatan</dt><dd>{{ $verification->review_note ?? '–' }}</dd>
            </dl>
        </section>
    @endif
@endsection
