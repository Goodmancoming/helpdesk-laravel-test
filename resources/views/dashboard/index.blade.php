@extends('layouts.app')

@section('title', 'Dashboard petugas')

@section('content')
<div class="mb-4">
    <span class="eyebrow">RUANG KERJA PETUGAS</span>
    <h1 class="h2 fw-bold mt-2 mb-1">Dashboard</h1>
    <p class="text-secondary mb-0">Ringkasan dan antrean tiket bantuan.</p>
</div>
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3"><div class="stat-card"><span class="stat-label">Tiket aktif</span><strong>{{ $openCount }}</strong><span class="small text-secondary">Menunggu penanganan</span></div></div>
    <div class="col-sm-6 col-xl-3"><div class="stat-card"><span class="stat-label">Belum ditugaskan</span><strong>{{ $unassignedCount }}</strong><span class="small text-secondary">Perlu diambil petugas</span></div></div>
    <div class="col-sm-6 col-xl-3"><div class="stat-card"><span class="stat-label">Selesai bulan ini</span><strong>{{ $resolvedThisMonth }}</strong><span class="small text-secondary">Tiket berstatus selesai</span></div></div>
    <div class="col-sm-6 col-xl-3"><a class="stat-card text-decoration-none text-dark" href="{{ route('documents.review') }}"><span class="stat-label">Dokumen menunggu tinjauan</span><strong>{{ $pendingDocumentReviews }}</strong><span class="small text-info">Buka antrean dokumen →</span></a></div>
</div>
<div class="row g-3 mb-4">
    @foreach ([
        ['title' => 'Tiket berdasarkan status', 'chart' => $statusPieChart],
        ['title' => 'Tiket berdasarkan penugasan', 'chart' => $claimPieChart],
    ] as $index => $chartCard)
        <div class="col-lg-6">
            <section class="content-card h-100 p-4" aria-labelledby="ticket-chart-title-{{ $index }}">
                <h2 class="h5 fw-bold mb-4" id="ticket-chart-title-{{ $index }}">{{ $chartCard['title'] }}</h2>
                <div class="pie-chart-content">
                    <div class="pie-chart" role="img" aria-label="{{ $chartCard['title'] }}: {{ $chartCard['chart']['total'] }} tiket" style="background: {{ $chartCard['chart']['gradient'] }}"></div>
                    <div class="pie-chart-legend-wrap">
                        <ul class="pie-chart-legend">
                            @foreach ($chartCard['chart']['segments'] as $segment)
                                <li class="pie-chart-legend-item">
                                    <span class="pie-chart-swatch" style="background-color: {{ $segment['color'] }}" aria-hidden="true"></span>
                                    <span class="pie-chart-label">{{ $segment['label'] }}</span>
                                    <strong>{{ $segment['count'] }}</strong>
                                </li>
                            @endforeach
                        </ul>
                        <p class="pie-chart-total mb-0">Total: <strong>{{ $chartCard['chart']['total'] }}</strong></p>
                    </div>
                </div>
            </section>
        </div>
    @endforeach
</div>
<section class="content-card">
    <div class="d-flex justify-content-between align-items-center p-4 pb-3">
        <h2 class="h5 fw-bold mb-0">Tiket terbaru</h2>
        <a href="{{ route('tickets.index') }}" class="small text-decoration-none status status-pill status-in_progress">Lihat semua <span> →</span></a>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Tiket</th><th>Pemohon</th><th>Subjek</th><th>Status</th><th>Petugas</th></tr></thead>
            <tbody>
            @forelse ($tickets as $ticket)
                <tr>
                    <td class="fw-semibold text-primary">{{ $ticket->reference }}</td>
                    <td>{{ $ticket->user->name }}</td>
                    <td><a class="text-info fw-semibold" href="{{ route('tickets.show', $ticket) }}">{{ $ticket->subject }}</a></td>
                    <td><span class="status-pill status-{{ $ticket->status }}">{{ str($ticket->status)->replace('_', ' ')->title() }}</span></td>
                    <td>{{ $ticket->assignedTo?->name ?? '—' }}</td>
                </tr>
            @empty
                <tr><td class="text-center text-secondary py-5" colspan="5">Belum ada tiket masuk.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</section>
@endsection
