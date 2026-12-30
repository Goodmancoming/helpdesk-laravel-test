@extends('layouts.app')

@section('title', $ticket->reference)

@section('content')
<a href="{{ route('tickets.index') }}" class="small text-decoration-none">← Kembali ke tiket</a>
<div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-start gap-3 mt-3 mb-4">
    <div>
        <span class="eyebrow">{{ $ticket->reference }} · {{ str($ticket->category)->title() }}</span>
        <h1 class="h2 fw-bold mt-2 mb-2">{{ $ticket->subject }}</h1>
        <div class="d-flex flex-wrap gap-2 align-items-center">
            <span class="status-pill status-{{ $ticket->status }}">{{ str($ticket->status)->replace('_', ' ')->title() }}</span>
            <span class="text-secondary small">Prioritas {{ str($ticket->priority)->title() }}</span>
            <span class="text-secondary small">Dibuat {{ $ticket->created_at->format('d M Y, H:i') }}</span>
        </div>
    </div>
    @if (auth()->user()->isStaff())
        <div class="d-flex flex-wrap gap-2">
            @if ($ticket->assigned_to_id !== auth()->id())
                <form method="POST" action="{{ route('tickets.claim', $ticket) }}">@csrf<button class="btn btn-outline-primary" type="submit">Ambil tiket</button></form>
            @endif
            <form class="d-flex gap-2" method="POST" action="{{ route('tickets.status', $ticket) }}">
                @csrf @method('PATCH')
                <select class="form-select" name="status" aria-label="Status tiket">
                    @foreach (['open' => 'Terbuka', 'in_progress' => 'Diproses', 'waiting_customer' => 'Menunggu pengguna', 'resolved' => 'Selesai', 'closed' => 'Ditutup'] as $value => $label)
                        <option value="{{ $value }}" @selected($ticket->status === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <button class="btn btn-primary text-nowrap" type="submit">Perbarui</button>
            </form>
        </div>
    @endif
</div>

<div class="row g-4">
    <div class="col-lg-8">
        <section class="content-card p-4 mb-4">
            <div class="small text-secondary mb-2">Deskripsi awal · {{ $ticket->user->name }}</div>
            <p class="mb-0 text-break">{!! nl2br(e($ticket->description)) !!}</p>
        </section>
        @if ($ticket->documents->isNotEmpty())
            <section class="content-card p-4 mb-4">
                <h2 class="h6 fw-bold mb-3">Dokumen terlampir</h2>
                @foreach ($ticket->documents as $document)
                    <div class="{{ !$loop->last ? 'mb-3' : '' }}">
                        @if (in_array($document->mime_type, ['image/jpeg', 'image/png'], true))
                            <img
                                class="img-fluid rounded border mb-2"
                                src="{{ route('documents.preview', $document) }}"
                                alt="Lampiran: {{ $document->original_name }}"
                                loading="lazy"
                                decoding="async"
                            >
                        @endif
                        <div class="d-flex justify-content-between align-items-center gap-3">
                            <span class="text-break">{{ $document->original_name }}</span>
                            <a class="text-nowrap" href="{{ route('documents.download', $document) }}">Unduh</a>
                        </div>
                    </div>
                @endforeach
            </section>
        @endif
        <section class="content-card p-4">
            <h2 class="h5 fw-bold mb-4">Percakapan</h2>
            @forelse ($ticket->messages as $message)
                @if (!$message->is_internal || auth()->user()->isStaff())
                    <article class="message-entry {{ $message->is_internal ? 'internal-note' : '' }}">
                        <div class="d-flex justify-content-between gap-3 mb-2">
                            <strong class="status status-pill status-danger">{{ $message->user?->name ?? 'Pengguna dihapus' }} @if($message->user?->isStaff())<span class="staff-tag">PETUGAS</span>@endif @if($message->is_internal)<span class="internal-tag">CATATAN INTERNAL</span>@endif</strong>
                            <time class="small text-secondary text-nowrap">{{ $message->created_at->format('d M, H:i') }}</time>
                        </div>
                        <div class="text-break"><span>{!! nl2br(e($message->body)) !!}</span></div>
                    </article>
                @endif
            @empty
                <p class="text-secondary">Belum ada balasan.</p>
            @endforelse
            <form method="POST" action="{{ route('tickets.reply', $ticket) }}" class="mt-4">
                @csrf
                <label class="form-label fw-semibold" for="body">{{ auth()->user()->isStaff() ? 'Tulis balasan atau catatan' : 'Tulis balasan' }}</label>
                <textarea class="form-control mb-3" id="body" name="body" rows="4" maxlength="5000" required></textarea>
                @if (auth()->user()->isStaff())
                    <div class="form-check mb-3"><input class="form-check-input" id="is_internal" name="is_internal" type="checkbox" value="1"><label class="form-check-label" for="is_internal">Catatan internal (hanya petugas yang dapat melihat)</label></div>
                @endif
                <button class="btn btn-primary" type="submit">Kirim balasan</button>
            </form>
        </section>
    </div>
    <aside class="col-lg-4">
        <div class="content-card p-4">
            <h2 class="h6 fw-bold">Informasi tiket</h2>
            <dl class="ticket-details mb-0">
                <dt>Pemohon</dt><dd>{{ $ticket->user->name }}</dd>
                <dt>Petugas</dt><dd>{{ $ticket->assignedTo?->name ?? 'Belum ditugaskan' }}</dd>
                <dt>Kategori</dt><dd>{{ str($ticket->category)->title() }}</dd>
                <dt>Prioritas</dt><dd>{{ str($ticket->priority)->title() }}</dd>
            </dl>
        </div>
    </aside>
</div>
@endsection
