<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Saldo Penjual | TaniMart</title>
    <link rel="stylesheet" href="{{ asset('css/tanimart.css') }}">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
</head>
<body>
@include('partials.navbar')
<main class="admin-main">
    <h1>Saldo penjual</h1>
    @if($sandbox)<p class="notice notice-error">Simulasi Sandbox. Saldo dan bukti pencairan digunakan untuk pengujian.</p>@endif
    @if(session('success'))<p class="notice notice-success" role="status">{{ session('success') }}</p>@endif
    @if($errors->any())<p class="notice notice-error" role="alert">{{ $errors->first() }}</p>@endif
    @if($balance['shortfall'] > 0)<p class="notice notice-error">Saldo perlu ditinjau admin karena ada perubahan transaksi.</p>@endif
    <dl class="metrics">
        @foreach(['held' => 'Tertahan', 'available' => 'Tersedia', 'pending' => 'Sedang dicairkan', 'paid' => 'Total dicairkan'] as $key => $label)
            <div><dt>{{ $label }}</dt><dd class="metric-currency">Rp {{ number_format($balance[$key], 0, ',', '.') }}</dd></div>
        @endforeach
    </dl>
    <section class="panel order-details">
        <h2>Ajukan pencairan</h2>
        @if($pendingAccountChange)<p class="notice" role="status">Perubahan rekening sedang ditinjau admin. Pengajuan pencairan baru masih menggunakan rekening lama yang sudah disetujui. Rekening pada pengajuan sebelumnya tetap sama.</p>@endif
        @if($account)
            <p>{{ $account->bank_name }} · {{ $account->account_holder }} · {{ $account->account_number }}</p>
            <p><a href="{{ route('seller.verification.show', ['ubah_rekening' => 1]) }}">Ajukan perubahan rekening</a></p>
            <form class="verification-form" action="{{ route('seller.withdrawals.store') }}" method="POST">
                @csrf
                <input type="hidden" name="request_key" value="{{ $requestKey }}">
                <label>Nominal pencairan<input name="amount" type="number" min="1" max="{{ $balance['available'] }}" required></label>
                <button class="action action-primary" type="submit" @disabled($balance['available'] < 1 || $balance['shortfall'] > 0)>Ajukan pencairan</button>
            </form>
        @else
            <p>Lengkapi verifikasi rekening penjual agar admin dapat menyetujui rekening tujuan.</p>
            <a class="action" href="{{ route('seller.verification.show') }}">Verifikasi rekening penjual</a>
        @endif
    </section>
    <section class="panel">
        <div class="panel-heading"><h2>Riwayat pencairan</h2></div>
        <div class="table-scroll" tabindex="0" role="region" aria-label="Riwayat pencairan">
            <table>
                <thead><tr><th>Tanggal</th><th>Nominal</th><th>Status</th><th>Catatan dan bukti</th></tr></thead>
                <tbody>
                @forelse($withdrawals as $withdrawal)
                    <tr>
                        <td>{{ $withdrawal->created_at->format('d/m/Y H:i') }}</td>
                        <td>Rp {{ number_format($withdrawal->amount, 0, ',', '.') }}</td>
                        <td>{{ $withdrawal->status_label }}</td>
                        <td>{{ $withdrawal->review_note }}
                            @if($withdrawal->proof_path)<a href="{{ route('withdrawals.proof', $withdrawal) }}" target="_blank" rel="noopener">Lihat bukti transfer</a>@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4">Belum ada pencairan.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
        @include('admin.pagination', ['list' => $withdrawals, 'label' => 'Pencairan'])
    </section>
    <section class="panel">
        <div class="panel-heading"><h2>Mutasi saldo</h2></div>
        <div class="table-scroll" tabindex="0" role="region" aria-label="Mutasi saldo">
            <table><thead><tr><th>Waktu</th><th>Keterangan</th><th>Perubahan tertahan</th><th>Perubahan tersedia</th><th>Perubahan dicairkan</th></tr></thead>
            <tbody>
            @forelse($entries as $entry)
                <tr><td>{{ $entry->created_at }}</td><td>{{ $entry->description }}</td>
                    @foreach(['held_delta', 'available_delta', 'pending_delta'] as $field)
                        <td>{{ $entry->$field > 0 ? '+' : '' }}Rp {{ number_format($entry->$field, 0, ',', '.') }}</td>
                    @endforeach
                </tr>
            @empty
                <tr><td colspan="5">Belum ada mutasi.</td></tr>
            @endforelse
            </tbody></table>
        </div>
        @include('admin.pagination', ['list' => $entries, 'label' => 'Mutasi'])
    </section>
</main>
</body>
</html>
