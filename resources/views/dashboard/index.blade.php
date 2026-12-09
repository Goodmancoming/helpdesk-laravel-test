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
    <div class="col-sm-6 col-xl-3"><a class="stat-card text-decoration-none text-dark" href="{{ route('documents.review') }}"><span class="stat-label">Dokumen menunggu tinjauan</span><strong>{{ $pendingDocumentReviews }}</strong><span class="small text-primary">Buka antrean dokumen →</span></a></div>
</div>
<section class="content-card">
    <div class="d-flex justify-content-between align-items-center p-4 pb-3">
        <h2 class="h5 fw-bold mb-0">Tiket terbaru</h2>
        <a href="{{ route('tickets.index') }}" class="small text-decoration-none">Lihat semua</a>
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead><tr><th>Tiket</th><th>Pemohon</th><th>Subjek</th><th>Status</th><th>Petugas</th></tr></thead>
            <tbody>
            @forelse ($tickets as $ticket)
                <tr>
                    <td class="fw-semibold text-primary">{{ $ticket->reference }}</td>
                    <td>{{ $ticket->user->name }}</td>
                    <td><a class="text-dark text-decoration-none fw-semibold" href="{{ route('tickets.show', $ticket) }}">{{ $ticket->subject }}</a></td>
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
