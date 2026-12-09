@extends('layouts.app')

@section('title', 'Pengolah dokumen AI')

@section('content')
<div class="mb-4">
    <span class="eyebrow">AGEN PEMROSES DOKUMEN</span>
    <h1 class="h2 fw-bold mt-2 mb-1">Analisis dokumen</h1>
    <p class="text-secondary mb-0">Unggah PDF, gambar, atau TXT untuk mendapat ringkasan dan poin penting.</p>
</div>
<div class="row g-4">
    <div class="col-lg-5">
        <section class="content-card p-4">
            <h2 class="h5 fw-bold">Unggah dokumen</h2>
            <p class="small text-secondary">Maksimal 10 MB. File disimpan privat dan dikirim ke Google Gemini untuk dianalisis.</p>
            <form method="POST" action="{{ route('documents.store') }}" enctype="multipart/form-data">
                @csrf
                <label class="form-label" for="document">Pilih file</label>
                <input class="form-control mb-3" id="document" name="document" type="file" accept=".pdf,.png,.jpg,.jpeg,.txt,application/pdf,image/png,image/jpeg,text/plain" required>
                <div class="form-text mb-3">Hasil AI perlu diverifikasi dan bukan pengganti pemeriksaan petugas.</div>
                <button class="btn btn-primary" type="submit">Analisis dokumen</button>
            </form>
        </section>
        <div class="privacy-note mt-3"><strong>Privasi dokumen</strong><br>Dokumen hanya dapat dilihat oleh akun Anda. Jangan unggah kata sandi, data pembayaran, atau dokumen yang tidak berhak Anda bagikan.</div>
    </div>
    <div class="col-lg-7">
        <section class="content-card">
            <div class="p-4 pb-2"><h2 class="h5 fw-bold mb-0">Riwayat analisis</h2></div>
            @forelse ($documents as $document)
                <article class="document-entry px-4 py-3">
                    <div class="d-flex justify-content-between gap-3">
                        <div class="min-w-0"><strong class="text-break">{{ $document->original_name }}</strong><div class="small text-secondary">{{ $document->created_at->format('d M Y, H:i') }} · {{ strtoupper(pathinfo($document->original_name, PATHINFO_EXTENSION)) }}</div><a class="small" href="{{ route('documents.download', $document) }}">Unduh file asli</a></div>
                        <div class="d-flex flex-column align-items-end gap-1"><span class="status-pill status-{{ $document->status }}">{{ str($document->status)->title() }}</span><span class="status-pill status-{{ $document->review_status }}">{{ str($document->review_status)->replace('_', ' ')->title() }}</span></div>
                    </div>
                    @if ($document->analysis)
                        <div class="analysis-result mt-3">{!! nl2br(e($document->analysis)) !!}</div>
                    @elseif ($document->error)
                        <p class="small text-danger mt-3 mb-0">{{ $document->error }}</p>
                    @endif
                </article>
            @empty
                <div class="empty-state py-5"><span class="feature-icon icon-green">▤</span><p class="text-secondary mt-3 mb-0">Belum ada dokumen yang dianalisis.</p></div>
            @endforelse
            @if ($documents->hasPages())<div class="p-3">{{ $documents->links() }}</div>@endif
        </section>
    </div>
</div>
@endsection
