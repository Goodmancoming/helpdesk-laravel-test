@extends('layouts.app')

@section('title', 'Masuk')

@section('content')
<div class="auth-wrap">
    <div class="auth-card">
        <span class="eyebrow">SELAMAT DATANG KEMBALI</span>
        <h1 class="h2 fw-bold mt-2">Masuk ke akun</h1>
        <p class="text-secondary mb-4">Kelola tiket bantuan dan percakapan Anda.</p>
        <form method="POST" action="{{ route('login.store') }}">
            @csrf
            <div class="mb-3">
                <label class="form-label" for="email">Email</label>
                <input class="form-control form-control-lg" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required autofocus>
            </div>
            <div class="mb-3">
                <label class="form-label" for="password">Kata sandi</label>
                <input class="form-control form-control-lg" id="password" name="password" type="password" autocomplete="current-password" required>
            </div>
            <div class="form-check mb-4">
                <input class="form-check-input" id="remember" name="remember" type="checkbox" value="1">
                <label class="form-check-label text-secondary" for="remember">Ingat saya di perangkat ini</label>
            </div>
            <button class="btn btn-primary btn-lg w-100" type="submit">Masuk</button>
        </form>
        <p class="text-center text-secondary mt-4 mb-0">Belum punya akun? <a href="{{ route('register') }}">Daftar</a></p>
    </div>
</div>
@endsection
