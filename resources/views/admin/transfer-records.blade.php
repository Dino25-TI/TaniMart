@extends('admin.layout')
@section('title', 'Catatan Transfer')
@section('content')
<h1>Catatan transfer manual</h1>
<p>Catatan hasil pencocokan admin dengan mutasi bank dan bukti transfer.</p>
<section class="panel">
    <div class="table-scroll" tabindex="0" role="region" aria-label="Catatan transfer">
        <table><thead><tr><th>Waktu</th><th>Kasus</th><th>Nominal</th><th>Referensi</th><th>Tujuan</th><th>Bukti</th></tr></thead>
        <tbody>
        @forelse($receipts as $receipt)
            @php($recipient = json_decode(\Illuminate\Support\Facades\Crypt::decryptString($receipt->recipient), true))
            <tr>
                <td>{{ $receipt->created_at }} @if($receipt->is_sandbox)<small>Simulasi</small>@endif</td>
                <td>{{ $receipt->subject === 'refund' ? 'Refund' : 'Pencairan' }} #{{ $receipt->subject_id }}</td>
                <td>Rp {{ number_format($receipt->amount, 0, ',', '.') }}</td>
                <td>{{ $receipt->reference }}</td>
                <td>{{ $recipient['bank'] }}<small>{{ $recipient['holder'] }} · {{ $recipient['number'] }}</small></td>
                <td><a class="action" href="{{ $receipt->subject === 'refund' ? route('refund.proof', $receipt->subject_id) : route('withdrawals.proof', $receipt->subject_id) }}" target="_blank" rel="noopener">Bukti transfer</a></td>
            </tr>
        @empty
            <tr><td colspan="6">Belum ada catatan transfer manual.</td></tr>
        @endforelse
        </tbody></table>
    </div>
    @include('admin.pagination', ['list' => $receipts, 'label' => 'Transfer'])
</section>
@endsection
