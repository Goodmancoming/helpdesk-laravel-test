@extends('layouts.app')

@section('title', 'Tinjau dokumen')

@section('content')
<div class="mb-4">
    <span class="eyebrow">VERIFIKASI MANUAL</span>
    <h1 class="h2 fw-bold mt-2 mb-1">Tinjau dokumen</h1>
    <p class="text-secondary mb-0">Periksa dokumen asli dan hasil AI sebelum menandai hasil sebagai terverifikasi.</p>
</div>
<div class="d-flex flex-column gap-3">
    @forelse ($documents as $document)
        <article class="content-card p-4">
            <div class="d-flex flex-column flex-md-row justify-content-between gap-3 mb-3">
                <div>
                    <h2 class="h5 fw-bold mb-1">{{ $document->original_name }}</h2>
                    <div class="small text-secondary">Diunggah oleh {{ $document->user->name }} · {{ $document->created_at->format('d M Y, H:i') }}</div>
                </div>
                <div class="d-flex gap-2 align-items-start">
                    <span class="status-pill status-{{ $document->status }}">{{ str($document->status)->title() }}</span>
                    <span class="status-pill status-{{ $document->review_status }}">{{ str($document->review_status)->replace('_', ' ')->title() }}</span>
                </div>
            </div>
            <a class="btn btn-sm btn-outline-primary mb-3" href="{{ route('documents.download', $document) }}">Unduh file asli</a>
            @if ($document->analysis)
                <div class="analysis-result mb-3">{!! nl2br(e($document->analysis)) !!}</div>
            @else
                <p class="text-secondary mb-3">Analisis AI tidak tersedia. Periksa file asli untuk tindak lanjut.</p>
            @endif
            @if ($document->reviewed_at)
                <p class="small text-secondary">Ditinjau {{ $document->reviewed_at->format('d M Y, H:i') }} oleh {{ $document->reviewedBy?->name ?? 'Petugas' }}.</p>
            @endif
            <form method="POST" action="{{ route('documents.review.update', $document) }}" class="row g-3 align-items-end">
                @csrf @method('PATCH')
                <div class="col-sm-4">
                    <label class="form-label" for="review-status-{{ $document->id }}">Hasil peninjauan</label>
                    <select class="form-select" id="review-status-{{ $document->id }}" name="review_status" required>
                        <option value="verified" @selected($document->review_status === 'verified')>Terverifikasi</option>
                        <option value="needs_follow_up" @selected($document->review_status === 'needs_follow_up')>Perlu tindak lanjut</option>
                    </select>
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="review-note-{{ $document->id }}">Catatan internal</label>
                    <input class="form-control" id="review-note-{{ $document->id }}" name="staff_review_note" maxlength="2000" value="{{ $document->staff_review_note }}">
                </div>
                <div class="col-sm-2"><button class="btn btn-primary w-100" type="submit">Simpan</button></div>
            </form>
        </article>
    @empty
        <div class="content-card empty-state py-5"><span class="feature-icon icon-green">✓</span><h2 class="h5 mt-3">Antrean kosong</h2><p class="text-secondary mb-0">Belum ada dokumen untuk ditinjau.</p></div>
    @endforelse
    @if ($documents->hasPages())<div>{{ $documents->links() }}</div>@endif
</div>
@endsection
