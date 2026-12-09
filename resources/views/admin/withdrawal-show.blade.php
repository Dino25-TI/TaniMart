@extends('admin.layout')
@section('title', 'Pencairan Penjual')
@section('content')
    <p><a class="action" href="{{ route('admin.withdrawals.index') }}">Kembali ke daftar pencairan</a></p><h1>Detail pencairan #{{ $withdrawal->id }}</h1>
    @if(session('success'))<p class="notice notice-success">{{ session('success') }}</p>@endif
    @if(session('error') || $errors->any())<p class="notice notice-error">{{ session('error') ?? $errors->first() }}</p>@endif

        <section class="panel order-details">
            <h2>{{ $withdrawal->seller->name }} · {{ $withdrawal->status_label }}</h2>
            @if($withdrawal->is_sandbox)<p class="notice notice-error">Simulasi Sandbox. Gunakan bukti simulasi.</p>@endif
            <dl>
                <dt>Nominal</dt><dd>Rp {{ number_format($withdrawal->amount, 0, ',', '.') }}</dd>
                <dt>Tanggal</dt><dd>{{ $withdrawal->created_at->format('d/m/Y H:i') }}</dd>
                <dt>Bank</dt><dd>{{ $withdrawal->bank_name }}</dd>
                <dt>Pemilik</dt><dd>{{ $withdrawal->account_holder }}</dd>
                <dt>Nomor rekening</dt><dd>{{ $withdrawal->account_number }}</dd>
            </dl>
            @if($withdrawal->status === 'pending')
                <form method="POST" action="{{ route('admin.withdrawals.claim', $withdrawal) }}">@csrf
                    <button class="action action-primary" type="submit">Ambil pengajuan</button>
                </form>
            @elseif($withdrawal->status === 'processing' && (int) $withdrawal->claimed_by === (int) auth()->id())
                @php($retry = (string) old('review_withdrawal') === (string) $withdrawal->id)
                <form class="verification-form" data-withdrawal-review action="{{ route('admin.withdrawals.review', $withdrawal) }}" method="POST" enctype="multipart/form-data" data-confirm="Pastikan keputusan dan bukti transfer sudah benar. Lanjutkan?">
                    @csrf
                    <input type="hidden" name="review_withdrawal" value="{{ $withdrawal->id }}">
                    <label>Keputusan<select name="decision" required>
                        <option value="">Pilih keputusan</option>
                        <option value="completed" @selected($retry && old('decision') === 'completed')>Transfer selesai</option>
                        <option value="rejected" @selected($retry && old('decision') === 'rejected')>Tolak pengajuan</option>
                    </select></label>
                    <div data-transfer-fields hidden>
                        <h3>Catat pencairan selesai</h3>
                        <label>Nomor referensi transfer<input name="reference" maxlength="100" value="{{ $retry ? old('reference') : '' }}"></label>
                        <label>Nominal yang benar-benar ditransfer<input type="number" name="amount" min="1" step="1" value="{{ $retry ? old('amount') : '' }}"></label>
                        <label>Bukti transfer JPG/PNG, maksimal 3 MB<input name="proof" type="file" accept="image/jpeg,image/png"></label>
                        <label style="display:flex;gap:10px;align-items:flex-start;margin:12px 0"><input style="width:auto;margin-top:4px" type="checkbox" name="recipient_confirmed" value="1" @checked($retry && old('recipient_confirmed'))> Saya sudah mencocokkan rekening tujuan dan nominal dengan bukti transfer.</label>
                        @if($retry && $errors->any())<small>Pilih ulang bukti transfer sebelum mengirim kembali.</small>@endif
                    </div>
                    <div data-rejection-fields hidden>
                        <h3>Tolak pengajuan pencairan</h3>
                        <label>Alasan penolakan<textarea name="review_note" maxlength="500" placeholder="Jelaskan alasan agar penjual tahu langkah berikutnya.">{{ $retry ? old('review_note') : '' }}</textarea></label>
                        <label style="display:flex;gap:10px;align-items:flex-start;margin:12px 0"><input style="width:auto;margin-top:4px" type="checkbox" name="not_transferred" value="1" @checked($retry && old('not_transferred'))> Saya sudah memastikan dana belum ditransfer.</label>
                    </div>
                    <button class="action action-primary" data-review-submit type="submit" disabled>Simpan keputusan</button>
                </form>
                <details style="margin-top:24px">
                <summary style="cursor:pointer">Lepaskan penanganan ke admin lain</summary>
                <form class="verification-form" method="POST" action="{{ route('admin.withdrawals.release', $withdrawal) }}">@csrf
                    <label>Alasan pelepasan<textarea name="review_note" maxlength="500" required></textarea></label>
                    <label><input name="not_transferred" type="checkbox" value="1" required> Saya sudah memastikan dana belum ditransfer. Hasil transfer yang belum pasti harus diperiksa dahulu.</label>
                    <button class="action" type="submit">Lepaskan pengajuan</button>
                </form>
                </details>
            @elseif($withdrawal->status === 'processing')
                <p>Sedang ditangani admin lain sejak {{ $withdrawal->claimed_at?->format('d/m/Y H:i') }}.</p>
                <form class="verification-form" method="POST" action="{{ route('admin.withdrawals.reassign', $withdrawal) }}">@csrf
                    <p>Pengalihan tersedia setelah {{ config('marketplace.reassignment_hours') }} jam atau saat akun penanggung jawab sudah kehilangan akses admin.</p>
                    <label>Hasil pemeriksaan dan alasan pengalihan<textarea name="review_note" maxlength="500" required></textarea></label>
                    <label><input type="checkbox" name="not_transferred" value="1" required> Saya sudah memeriksa bahwa transfer belum dilakukan.</label>
                    <button class="action" type="submit">Ambil alih penanganan</button>
                </form>
            @else
                <p>{{ $withdrawal->review_note }} {{ $withdrawal->reference }}</p>
                @if($withdrawal->proof_path)<a class="action" href="{{ route('withdrawals.proof', $withdrawal) }}" target="_blank" rel="noopener">Lihat bukti transfer</a>@endif
            @endif
        </section>




    <script>
        document.querySelectorAll('[data-withdrawal-review]').forEach(function (form) {
            const decision = form.querySelector('[name="decision"]');
            function updateFields() {
                const completed = decision.value === 'completed';
                const rejected = decision.value === 'rejected';
                form.querySelector('[data-transfer-fields]').hidden = !completed;
                form.querySelector('[data-rejection-fields]').hidden = !rejected;
                ['reference', 'amount', 'proof', 'recipient_confirmed'].forEach(function (name) {
                    const input = form.querySelector('[name="' + name + '"]');
                    input.required = completed;
                    input.disabled = !completed;
                });
                const noTransfer = form.querySelector('[name="not_transferred"]');
                noTransfer.required = rejected;
                noTransfer.disabled = !rejected;
                const note = form.querySelector('[name="review_note"]');
                note.required = rejected;
                note.disabled = !rejected;
                const submit = form.querySelector('[data-review-submit]');
                submit.disabled = !completed && !rejected;
                submit.textContent = completed ? 'Catat pencairan selesai' : rejected ? 'Tolak pengajuan' : 'Simpan keputusan';
                form.dataset.confirm = completed ? 'Catat transfer yang sudah berhasil beserta buktinya?' : 'Tolak pengajuan dan kembalikan dana cadangan ke saldo tersedia?';
            }
            decision.addEventListener('change', updateFields);
            updateFields();
        });
    </script>
@endsection
