@extends('layouts.app')

@section('title', 'Chat AI')

@section('content')
<div class="row justify-content-center">
    <div class="col-xl-9">
        <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-4">
            <div>
                <span class="eyebrow">ASISTEN VIRTUAL</span>
                <h1 class="h2 fw-bold mt-2 mb-1">Chat bantuan</h1>
                <p class="text-secondary mb-0">Tanyakan kendala Anda. Jangan kirim kata sandi, OTP, atau informasi sensitif.</p>
            </div>
            <form method="POST" action="{{ route('chat.store') }}">
                @csrf
                <button class="btn btn-primary btn-outline-secondary fw-bold" type="submit">Chat baru</button>
            </form>
        </div>
        <section class="content-card chat-card" id="helpdesk-chat" data-send-url="{{ route('chat.send', $conversation) }}">
            <div class="chat-topline"><span class="online-dot"></span> Asisten HelpDesk <span class="ms-auto small text-secondary">AI · Bahasa Indonesia</span></div>
            <div class="chat-layout">
                <aside class="chat-history" aria-label="Riwayat percakapan">
                    <div class="chat-history-heading">Riwayat chat</div>
                    <nav class="chat-history-list">
                        @foreach ($conversations as $historyConversation)
                            <a class="chat-history-item {{ $historyConversation->id === $conversation->id ? 'active' : '' }}"
                               href="{{ route('chat.show', $historyConversation) }}"
                               @if ($historyConversation->id === $conversation->id) aria-current="page" @endif>
                                <span class="chat-history-title">{{ $historyConversation->title }}</span>
                                <span class="chat-history-date">{{ $historyConversation->updated_at->format('d M Y, H:i') }}</span>
                            </a>
                        @endforeach
                    </nav>
                </aside>
                <!-- 
                a quick brown fox jumps over a lazy dog
                -->
                <div class="chat-main">
                    <div class="chat-messages" id="chat-messages" aria-live="polite">
                        @forelse ($conversation->messages as $message)
                            <div class="chat-message {{ $message->role === 'assistant' ? 'assistant-message' : 'user-message' }}">
                                <span class="chat-avatar">{{ $message->role === 'assistant' ? 'H' : 'S' }}</span>
                                <div class="chat-content"><div class="chat-name">{{ $message->role === 'assistant' ? 'Asisten' : 'Anda' }}</div><div class="chat-bubble">{!! nl2br(e($message->content)) !!}</div></div>
                            </div>
                        @empty
                            <div class="chat-welcome" id="chat-welcome">
                                <div class="welcome-spark">✦</div>
                                <h2 class="h5 fw-bold">Halo, {{ auth()->user()->name }}!</h2>
                                <p class="text-secondary mb-0">Ceritakan masalah Anda. Saya akan mencoba membantu atau mengarahkan ke petugas.</p>
                            </div>
                        @endforelse
                    </div>
                    <div class="chat-error alert alert-danger mx-4 mb-0 d-none" id="chat-error" role="alert"></div>
                    <form class="chat-compose" id="chat-form">
                        <input class="d-none" type="file" id="chat-document" accept=".pdf,.png,.jpg,.jpeg,.txt" aria-label="Lampirkan dokumen">
                        <button class="btn btn-outline-secondary chat-attach" id="chat-attach" type="button" title="Lampirkan dokumen" aria-label="Lampirkan dokumen">📎</button>
                        <label class="visually-hidden" for="chat-input">Pesan Anda</label>
                        <textarea class="form-control" id="chat-input" rows="1" maxlength="2000" placeholder="Tulis pesan..." required></textarea>
                        <button class="btn btn-primary" id="chat-submit" type="submit">kirim <span aria-hidden="true fw-bold">→</span></button>
                    </form>
                    <div class="chat-attachment d-none mx-4 mb-3" id="chat-attachment">
                        <span id="chat-attachment-name"></span>
                        <button class="btn-close ms-auto" id="chat-attachment-remove" type="button" aria-label="Hapus lampiran"></button>
                    </div>
                    <div class="px-4 pb-3 small text-secondary">AI dapat keliru. Verifikasi informasi penting kepada petugas.</div>
                </div>
            </div>
        </section>
        <section class="content-card p-4 mt-3 d-none" id="create-ticket-panel">
            <h2 class="h5 fw-bold">Masih butuh bantuan?</h2>
            <p class="text-secondary">Teruskan ringkasan percakapan ini kepada petugas dengan membuat tiket.</p>
            <form method="POST" action="{{ route('chat.ticket', $conversation) }}" class="row g-3">
                @csrf
                <div class="col-lg-6"><label class="form-label" for="chat-subject">Subjek tiket</label><input class="form-control" id="chat-subject" name="subject" maxlength="160" required value="Bantuan dari percakapan AI"></div>
                <div class="col-sm-6 col-lg-3"><label class="form-label" for="chat-category">Kategori</label><select class="form-select" id="chat-category" name="category"><option value="technical">Teknis</option><option value="account">Akun</option><option value="access">Akses</option><option value="billing">Tagihan</option><option value="general">Lainnya</option></select></div>
                <div class="col-sm-6 col-lg-3"><label class="form-label" for="chat-priority">Prioritas</label><select class="form-select" id="chat-priority" name="priority"><option value="normal">Normal</option><option value="low">Rendah</option><option value="high">Tinggi</option></select></div>
                <div class="col-12"><button class="btn btn-outline-primary" type="submit">Buat tiket dari chat</button></div>
            </form>
        </section>
    </div>
</div>
@endsection
