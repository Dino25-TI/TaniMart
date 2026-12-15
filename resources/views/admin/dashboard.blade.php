@extends('admin.layout')
@section('title', 'Ringkasan')
@section('content')
<section id="ringkasan" class="dashboard-intro">
    <div><h1>Selamat Datang, Admin!</h1><p>Pantau aktivitas marketplace dan kelola operasional TaniMart dalam satu dashboard.</p></div>
    <span class="admin-date">@include('admin.icon', ['icon' => 'calendar']){{ now()->timezone('Asia/Singapore')->locale('id')->translatedFormat('l, d F Y') }}</span>
</section>
@if(session('success'))<p class="notice notice-success" role="status">{{ session('success') }}</p>@endif
@if(session('error'))<p class="notice notice-error" role="alert">{{ session('error') }}</p>@endif
<dl class="metrics dashboard-metrics">
    <div><dt>Pengguna Terdaftar <span class="metric-icon">@include('admin.icon', ['icon' => 'users'])</span></dt><dd>{{ number_format($totalUsers, 0, ',', '.') }}</dd><small>{{ $buyerCount }} Pembeli · {{ $sellerCount }} Penjual · {{ $totalAdmins }} Admin</small></div>
    <div><dt>Produk di Katalog <span class="metric-icon">@include('admin.icon', ['icon' => 'box-archive'])</span></dt><dd>{{ number_format($products->total(), 0, ',', '.') }}</dd><small>Produk belum diarsipkan</small></div>
    <div><dt>Total Pesanan <span class="metric-icon">@include('admin.icon', ['icon' => 'bag-shopping'])</span></dt><dd>{{ number_format($totalOrders, 0, ',', '.') }}</dd><small>{{ $ordersToday }} pesanan hari ini</small></div>
    <div><dt>Pembayaran tercatat <span class="metric-icon">@include('admin.icon', ['icon' => 'money-bill-wave'])</span></dt><dd class="metric-currency">Rp {{ number_format($recordedPayments, 0, ',', '.') }}</dd><small>Pembayaran tercatat, di luar pembatalan</small></div>
</dl>
<div class="dashboard-queue-strip">
    @foreach([['Pesanan aktif','orders','admin.orders.index'],['Verifikasi penjual','verifications','admin.sellers.index'],['Refund tertunda','refunds','admin.refunds.index'],['Pengajuan pencairan','withdrawals','admin.withdrawals.index']] as [$label,$key,$route])
        <a href="{{ route($route) }}"><span class="queue-dot {{ $key === 'refunds' ? 'queue-dot-red' : '' }}"></span>{{ $label }}<span class="queue-count">{{ $taskCounts[$key] ?? 0 }}</span></a>
    @endforeach
</div>
<div class="dashboard-charts">
    <section class="panel transaction-chart">
        <div class="panel-heading"><div><h2>Ringkasan Transaksi</h2><p>Pembayaran tercatat dalam {{ $days }} hari terakhir</p></div><nav class="chart-periods" aria-label="Periode grafik transaksi">@foreach([7,30,90] as $period)<a href="{{ route('admin.dashboard', array_merge(request()->only('search','status'), ['days'=>$period])) }}" @if($days === $period) aria-current="true" @endif>{{ $period }}H</a>@endforeach</nav></div>
        @php
            $maxAmount = max(1, max(array_column($chart, 'amount')));
            $points = [];
            foreach($chart as $i => $day) { $points[] = round(55 + $i * 535 / max(1, count($chart)-1), 2) . ',' . round(235 - $day['amount'] / $maxAmount * 180, 2); }
            $line = implode(' ', $points);
        @endphp
        <svg class="dashboard-line-chart" viewBox="0 0 620 285" role="img" aria-label="Grafik pembayaran tercatat {{ $days }} hari, total Rp {{ number_format(array_sum(array_column($chart, 'amount')), 0, ',', '.') }}">
            <defs><linearGradient id="chart-fill" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stop-color="#3e7d5d" stop-opacity=".24"/><stop offset="100%" stop-color="#3e7d5d" stop-opacity="0"/></linearGradient></defs>
            @for($tick=0;$tick<=4;$tick++)
                <line x1="55" x2="590" y1="{{ 235-$tick*45 }}" y2="{{ 235-$tick*45 }}" stroke="#d6dfd8" stroke-dasharray="3 4"/>
                <text x="45" y="{{ 239-$tick*45 }}" text-anchor="end">{{ number_format($maxAmount*$tick/4/1000, 1, ',', '.') }}rb</text>
            @endfor
            <polygon points="55,235 {{ $line }} 590,235" fill="url(#chart-fill)"/>
            <polyline points="{{ $line }}" fill="none" stroke="#164d35" stroke-width="2.5" stroke-linejoin="round"/>
            @foreach($chart as $i=>$day)
                @if(in_array($i, [0, (int) round((count($chart)-1)/4), (int) round((count($chart)-1)/2), (int) round((count($chart)-1)*3/4), count($chart)-1], true))
                    <text x="{{ 55+$i*535/max(1,count($chart)-1) }}" y="263" text-anchor="middle">{{ $day['date'] }}</text>
                @endif
            @endforeach
        </svg>
        @if(array_sum(array_column($chart, 'amount')) === 0)<p class="chart-empty">Belum ada pembayaran tercatat pada periode ini.</p>@endif
        <details class="chart-data"><summary>Lihat data grafik</summary><div class="table-scroll"><table><thead><tr><th>Tanggal</th><th>Pembayaran tercatat</th></tr></thead><tbody>@foreach($chart as $day)<tr><td>{{ $day['date'] }}</td><td>Rp {{ number_format($day['amount'],0,',','.') }}</td></tr>@endforeach</tbody></table></div></details>
    </section>
    <section class="panel dashboard-distribution">
        <div class="panel-heading"><div><h2>Status Pesanan</h2><p>Distribusi {{ $totalOrders }} total pesanan</p></div></div>
        @php
            $segments=[]; $offset=0;
            foreach($distribution as $part) { $end=$offset+($totalOrders ? $part['count']/$totalOrders*100 : 0); $segments[]=$part['color'].' '.$offset.'% '.$end.'%'; $offset=$end; }
        @endphp
        <div class="order-donut" style="background:{{ $totalOrders ? 'conic-gradient('.implode(',',$segments).')' : '#e3eee6' }}" role="img" aria-label="Distribusi status pesanan"><div><strong>{{ $totalOrders }}</strong><small>Pesanan</small></div></div>
        <ul class="chart-legend">@foreach($distribution as $part)<li><span><i style="background:{{ $part['color'] }}"></i>{{ $part['label'] }}</span><strong>{{ $part['count'] }} <small>({{ $totalOrders ? round($part['count']/$totalOrders*100) : 0 }}%)</small></strong></li>@endforeach</ul>
    </section>
</div>
<section class="dashboard-actions"><div class="dashboard-section-title"><h2>Perlu Tindakan</h2><span>Antrean yang belum selesai</span></div><div class="dashboard-action-grid">
    @foreach([['Verifikasi Penjual Baru','Tinjau dokumen identitas dan data rekening penjual.','verifications','admin.sellers.index','shield-halved'],['Pengajuan Refund','Periksa pengembalian dana pembeli yang disetujui.','refunds','admin.refunds.index','money-bill-transfer'],['Pengajuan Pencairan Saldo','Tinjau transfer saldo penjualan ke rekening penjual.','withdrawals','admin.withdrawals.index','wallet'],['Komplain dan Retur','Tinjau kendala produk atau pengiriman.','complaints','admin.complaints.index','clipboard'],['Perlu Ditindaklanjuti','Periksa pengajuan yang melewati batas tindak lanjut.','follow-up','admin.follow-up.index','calendar-check']] as [$label,$description,$key,$route,$icon])
        <a class="panel dashboard-action-card" href="{{ route($route) }}"><div><span class="metric-icon">@include('admin.icon', ['icon' => $icon])</span><span class="queue-count">{{ $taskCounts[$key] ?? 0 }} Menunggu</span></div><h3>{{ $label }}</h3><p>{{ $description }}</p><span class="action-card-link">Lihat Detail <span aria-hidden="true">→</span></span></a>
    @endforeach
</div></section>
<section class="panel" id="pesanan">
    <div class="panel-heading"><div><h2>Pesanan Terbaru</h2><p>Daftar transaksi terbaru yang masuk ke TaniMart</p></div><form class="dashboard-order-filter" method="GET" action="{{ route('admin.dashboard') }}#pesanan"><input type="hidden" name="days" value="{{ $days }}"><label class="sr-only" for="order-search">Cari pesanan atau pembeli</label><input id="order-search" name="search" placeholder="Cari ID atau pembeli..." value="{{ $search }}" maxlength="100"><label class="sr-only" for="order-status">Status pesanan</label><select id="order-status" name="status"><option value="">Semua status</option>@foreach(['belum_bayar'=>'Belum Bayar','dikemas'=>'Menunggu Diproses','diproses'=>'Sedang Dikemas','dikirim'=>'Dikirim','selesai'=>'Selesai','dibatalkan'=>'Dibatalkan'] as $key=>$label)<option value="{{ $key }}" @selected($statusFilter===$key)>{{ $label }}</option>@endforeach</select><button class="action" type="submit">Cari</button></form><a class="action action-primary" href="{{ route('admin.orders.index') }}">Lihat semua pesanan</a></div>
    <div class="table-scroll" tabindex="0" role="region" aria-label="Pesanan terbaru"><table><thead><tr><th>ID Pesanan</th><th>Pembeli</th><th>Penjual</th><th>Tanggal</th><th>Total Pembayaran</th><th>Status Pembayaran</th><th>Status Pesanan</th><th>Tindakan</th></tr></thead><tbody>
    @forelse($recentOrders as $order)<tr><td><a href="{{ route('admin.orders.show',$order) }}">{{ $order->order_number }}</a></td><td>{{ $order->user?->name ?? $order->customer_name }}</td><td>{{ $order->items->map(fn($item)=>$item->seller?->name)->filter()->unique()->implode(', ') ?: '—' }}</td><td class="nowrap">{{ $order->created_at?->format('d/m/Y') ?? '—' }}</td><td class="nowrap">Rp {{ number_format($order->total,0,',','.') }}</td><td><span class="badge {{ $order->paid_at ? '' : 'badge-waiting' }}">{{ $order->refund_status_label ?? ($order->paid_at ? 'Lunas' : (in_array($order->status,['dibatalkan','batal']) ? 'Dibatalkan' : 'Belum Bayar')) }}</span></td><td><span class="badge {{ in_array($order->status,['dibatalkan','batal']) ? 'badge-cancelled' : '' }}">{{ $order->status_info['label'] }}</span></td><td><a class="action" href="{{ route('admin.orders.show',$order) }}">Detail</a></td></tr>@empty<tr><td colspan="8" class="empty">Belum ada pesanan yang sesuai.</td></tr>@endforelse
    </tbody></table></div>
</section>
<section class="panel dashboard-activity"><div class="panel-heading"><div><h2>Aktivitas Terbaru</h2><p>Catatan kejadian penting di platform TaniMart</p></div><a href="{{ route('admin.activity.index') }}">Lihat Semua Aktivitas</a></div><ol>
    @forelse($latestActivity as $entry)<li><span class="activity-icon">@include('admin.icon', ['icon' => 'clock-rotate-left'])</span><div><strong>{{ str_replace('-', ' ', ucfirst($entry->action)) }}</strong><p>{{ $entry->actor_name ?? 'Sistem' }} · {{ $entry->subject }} #{{ $entry->subject_id }}</p></div><time datetime="{{ $entry->created_at }}">{{ \Illuminate\Support\Carbon::parse($entry->created_at)->locale('id')->diffForHumans() }}</time></li>@empty<li><p>Belum ada aktivitas tercatat.</p></li>@endforelse
</ol></section>
@endsection
