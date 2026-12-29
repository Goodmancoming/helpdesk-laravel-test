@extends('layouts.app')

@section('title', 'Dukungan pelanggan')

@section('content')
<section class="hero-panel p-4 p-md-5 mb-5">
    <div class="row align-items-center g-4">
        <div class="col-lg-7">
            <span class="eyebrow">PUSAT BANTUAN</span>
            <h1 class="display-5 fw-bold mt-3 mb-3">Ada yang bisa kami bantu?</h1>
            <p class="lead text-secondary mb-4">Temukan jawaban lebih cepat dengan asisten AI, atau hubungi petugas melalui tiket bantuan.</p>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-primary btn-lg px-4" href="{{ route('register') }}">Mulai sekarang</a>
                <a class="btn btn-outline-dark btn-lg px-4" href="{{ route('login') }}">Masuk ke akun</a>
            </div>
        </div>
        <div class="col-lg-5 d-none d-lg-block">
            <div class="hero-illustration">
                <div class="hero-orbit orbit-one"></div>
                <div class="hero-orbit orbit-two"></div>
                <div class="hero-bubble"><span class="bubble-dot"></span><span class="bubble-dot"></span><span class="bubble-dot"></span></div>
                <div class="hero-card"><span class="mini-check">✓</span><div><strong>Butuh bantuan?</strong><small>Tim kami siap membantu</small></div></div>
            </div>
        </div>
    </div>
</section>

<section class="row g-4">
    <div class="col-md-4">
        <article class="feature-card h-100">
            <span class="feature-icon icon-primary">✦</span>
            <h2 class="h5 mt-3">Chat dengan AI</h2>
            <p class="text-secondary mb-0">Dapatkan panduan awal, lalu teruskan percakapan menjadi tiket jika perlu bantuan petugas.</p>
        </article>
    </div>
    <div class="col-md-4">
        <article class="feature-card h-100">
            <span class="feature-icon icon-blue">＋</span>
            <h2 class="h5 mt-3">Pantau tiket</h2>
            <p class="text-secondary mb-0">Kirim masalah secara manual dan ikuti status serta balasan petugas dari akun Anda.</p>
        </article>
    </div>
    <div class="col-md-4">
        <article class="feature-card h-100">
            <span class="feature-icon icon-green">▤</span>
            <h2 class="h5 mt-3">Analisis dokumen</h2>
            <p class="text-secondary mb-0">Minta AI merangkum dokumen. Hasilnya tetap perlu diverifikasi oleh petugas.</p>
        </article>
    </div>
</section>
@endsection
