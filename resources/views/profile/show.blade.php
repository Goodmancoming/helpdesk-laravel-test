@extends('layouts.app')

@section('title', 'Profil')

@section('content')
<div class="mb-4">
    <span class="eyebrow">AKUN SAYA</span>
    <h1 class="h2 fw-bold mt-2 mb-1">Profil</h1>
    <p class="text-secondary mb-0">{{ $user->name }} · Perbarui informasi kontak dan pantau tiket Anda.</p>
</div>

<section class="row g-3 mb-4" aria-label="Statistik tiket">
    <div class="col-12 col-sm-6">
        <article class="stat-card" aria-label="Total tiket: {{ $totalTicketCount }}">
            <span class="stat-label">Total tiket dibuat</span>
            <strong>{{ $totalTicketCount }}</strong>
        </article>
    </div>
    <div class="col-12 col-sm-6">
        <article class="stat-card" aria-label="Tiket direspons petugas: {{ $respondedTicketCount }}">
            <span class="stat-label">Direspons petugas</span>
            <strong>{{ $respondedTicketCount }}</strong>
            <span class="small text-secondary">Tiket dengan balasan publik dari petugas.</span>
        </article>
    </div>
    <div class="col-12">
        <div class="content-card p-4">
            <h2 class="h5 fw-bold mb-3">Tiket berdasarkan status</h2>
            <div class="row g-3">
                @foreach ($statusStatistics as $statistic)
                    <div class="col-12 col-sm-6 col-lg">
                        <div class="d-flex align-items-center justify-content-between gap-2 rounded border p-3" aria-label="{{ $statistic['label'] }}: {{ $statistic['count'] }}">
                            <span class="status-pill status-{{ $statistic['status'] }}">{{ $statistic['label'] }}</span>
                            <strong>{{ $statistic['count'] }}</strong>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>

<section class="content-card p-4">
    <h2 class="h5 fw-bold mb-1">Informasi akun</h2>
    <p class="text-secondary mb-4">Ubah email dan nomor telepon yang terhubung ke akun Anda.</p>
    <form method="POST" action="{{ route('profile.update') }}" class="row g-3">
        @csrf
        @method('PATCH')
        <div class="col-12 col-md-6">
            <label class="form-label" for="email">Email</label>
            <input class="form-control" id="email" name="email" type="email" value="{{ old('email', $user->email) }}" autocomplete="email" required>
        </div>
        <div class="col-12 col-md-6">
            <label class="form-label" for="phone_number">Nomor telepon</label>
            <input class="form-control" id="phone_number" name="phone_number" type="tel" value="{{ old('phone_number', $user->phone_number) }}" maxlength="20" autocomplete="tel" required>
        </div>
        <div class="col-12">
            <button class="btn btn-primary" type="submit">Simpan perubahan</button>
        </div>
    </form>
</section>
@endsection
