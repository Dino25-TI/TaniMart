@php
    $queueDefinition = app(\App\Services\AdminQueue::class)->definition($queueType);
    $queueAdmins = app(\App\Services\AdminQueue::class)->admins();
    $selectedStatus = request('status') ?? ($queueType === 'refunds' ? 'open' : 'all');
@endphp
@if($errors->any())<p class="notice notice-error" role="alert">Filter tidak valid. Pilih kembali nilai filter yang tersedia.</p>@endif
<form class="panel admin-queue-filters" method="GET" action="{{ url()->current() }}" aria-label="Filter antrean">
    <label>Cari<input name="search" value="{{ request('search') }}" maxlength="100" placeholder="{{ $queueDefinition['placeholder'] }}"></label>
    <label>Status<select name="status" aria-label="Status"><option value="all" @selected($selectedStatus === 'all')>Semua status</option><option value="open" @selected($selectedStatus === 'open')>Belum selesai</option>@foreach($queueDefinition['statuses'] as $value => $label)<option value="{{ $value }}" @selected($selectedStatus === $value)>{{ $label }}</option>@endforeach</select></label>
    <label>{{ $queueDefinition['ownerLabel'] }}<select name="owner" aria-label="{{ $queueDefinition['ownerLabel'] }}"><option value="">Semua admin</option><option value="unassigned" @selected(request('owner') === 'unassigned')>{{ $queueType === 'withdrawals' ? 'Belum diambil' : 'Belum ditinjau admin' }}</option><option value="mine" @selected(request('owner') === 'mine')>Saya</option>@foreach($queueAdmins as $queueAdmin)<option value="{{ $queueAdmin->id }}" @selected((string) request('owner') === (string) $queueAdmin->id)>{{ $queueAdmin->name }}</option>@endforeach</select></label>
    <label>Umur {{ $queueType === 'refunds' ? 'pesanan' : 'pengajuan' }}<select name="age" aria-label="Umur {{ $queueType === 'refunds' ? 'pesanan' : 'pengajuan' }}"><option value="">Semua umur</option><option value="today" @selected(request('age') === 'today')>Dibuat hari ini</option><option value="overdue" @selected(request('age') === 'overdue')>Terbuka ≥ {{ config('marketplace.review_reminder_hours',48) }} jam</option></select></label>
    <label>Urutan<select name="sort" aria-label="Urutan"><option value="oldest" @selected(request('sort','oldest') === 'oldest')>Paling lama dahulu</option><option value="newest" @selected(request('sort') === 'newest')>Terbaru dahulu</option></select></label>
    <div class="row-actions"><button class="action action-primary" type="submit">Terapkan</button><a class="action" href="{{ url()->current() }}">Reset</a></div>
</form>
<p class="muted queue-help">Antrean terbuka ditampilkan lebih dahulu. {{ $queueType === 'withdrawals' ? 'Penanggung jawab adalah admin yang mengambil pengajuan.' : 'Admin peninjau menunjukkan keputusan yang sudah dicatat, bukan penugasan baru.' }}@if($queueType === 'refunds') Umur dihitung sejak pesanan dibuat, bukan sejak refund diajukan.@endif</p>
