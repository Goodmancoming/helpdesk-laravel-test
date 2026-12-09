<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'HelpDesk') · HelpDesk</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-light bg-white border-bottom sticky-top">
    <div class="container">
        <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="{{ route('home') }}">
            <span class="brand-mark">H</span> HelpDesk
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-label="Buka menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <div class="navbar-nav me-auto ms-lg-4">
                @auth
                    @if (auth()->user()->isStaff())
                        <a class="nav-link" href="{{ route('dashboard.home') }}">Dashboard</a>
                        <a class="nav-link" href="{{ route('documents.review') }}">Tinjau dokumen</a>
                    @endif
                    <a class="nav-link" href="{{ route('tickets.index') }}">Tiket</a>
                    <a class="nav-link" href="{{ route('chat.index') }}">Chat AI</a>
                    <a class="nav-link" href="{{ route('documents.index') }}">Dokumen AI</a>
                @endauth
            </div>
            <div class="navbar-nav align-items-lg-center gap-lg-2">
                @auth
                    <span class="nav-link text-secondary">{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="btn btn-sm btn-outline-secondary" type="submit">Keluar</button>
                    </form>
                @else
                    <a class="nav-link" href="{{ route('login') }}">Masuk</a>
                    <a class="btn btn-sm btn-primary px-3" href="{{ route('register') }}">Buat akun</a>
                @endauth
            </div>
        </div>
    </div>
</nav>

<main class="container py-4 py-lg-5">
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger" role="alert">{{ session('error') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <div class="fw-semibold mb-1">Periksa kembali data yang dimasukkan.</div>
            <ul class="mb-0">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif
    @yield('content')
</main>

<footer class="border-top py-4 mt-4 bg-white">
    <div class="container d-flex flex-column flex-sm-row justify-content-between gap-2 text-secondary small">
        <span>HelpDesk · dukungan yang lebih mudah.</span>
        <span>Butuh bantuan? Buat tiket untuk petugas.</span>
    </div>
</footer>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
