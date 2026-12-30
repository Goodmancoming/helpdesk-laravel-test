@extends('layouts.app')

@section('title', 'Buat akun')

@section('content')
<div class="auth-wrap">
    <div class="auth-card">
        <span class="eyebrow">MULAI DENGAN MUDAH</span>
        <h1 class="h2 fw-bold mt-2">Buat akun baru</h1>
        <p class="text-secondary mb-4">Akun baru dibuat sebagai pengguna. Akses petugas hanya dapat diberikan melalui CLI.</p>
        <form method="POST" action="{{ route('register.store') }}">
            @csrf
            <div class="mb-3">
                <label class="form-label" for="name">Nama lengkap</label>
                <input class="form-control form-control-lg" id="name" name="name" type="text" value="{{ old('name') }}" autocomplete="name" required autofocus>
            </div>
            <div class="mb-3">
                <label class="form-label" for="email">Email</label>
                <input class="form-control form-control-lg" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="email" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="phone_number">Nomor telepon</label>
                <input class="form-control form-control-lg" id="phone_number" name="phone_number" type="tel" value="{{ old('phone_number') }}" maxlength="20" autocomplete="tel" required>
            </div>
            <div class="mb-3">
                <label class="form-label" for="password">Kata sandi</label>
                <input class="form-control form-control-lg" id="password" name="password" type="password" minlength="8" autocomplete="new-password" required>
            </div>
            <div class="mb-4">
                <label class="form-label" for="password_confirmation">Ulangi kata sandi</label>
                <input class="form-control form-control-lg" id="password_confirmation" name="password_confirmation" type="password" minlength="8" autocomplete="new-password" required>
            </div>
            <button class="btn btn-primary btn-lg w-100" type="submit">Buat akun</button>
        </form>
        <p class="text-center text-secondary mt-4 mb-0">Sudah terdaftar? <a href="{{ route('login') }}">Masuk</a></p>
    </div>
</div>
@endsection
