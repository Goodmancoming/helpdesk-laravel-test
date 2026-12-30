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
    <div class="app-shell" id="app-shell">
        @auth
        <aside class="app-sidebar border-right border-warning" id="app-sidebar" aria-label="Navigasi utama">
            <a class="sidebar-brand" href="{{ route('home') }}">
                <img class="brand-mark" src="{{ asset('assets/Logo_PU_25.png') }}" alt="">
                <span>HelpDesk</span>
            </a>
            <nav class="sidebar-nav" aria-label="Menu utama">
                <a class="sidebar-link" href="{{ route('profile.show') }}" aria-label="Profil" @if (request()->routeIs('profile.*')) aria-current="page" @endif>
                    <span class="sidebar-link-mark-secondary text-primary" aria-hidden="true">P</span>
                    <span class="sidebar-link-label">Profil</span>
                </a>
                @if (auth()->user()->isStaff())
                    <a class="sidebar-link" href="{{ route('dashboard.home') }}" aria-label="Dashboard" @if (request()->routeIs('dashboard.home')) aria-current="page" @endif>
                        <span class="sidebar-link-mark" aria-hidden="true">D</span>
                        <span class="sidebar-link-label">Dashboard</span>
                    </a>
                    <a class="sidebar-link" href="{{ route('documents.review') }}" aria-label="Tinjau dokumen" @if (request()->routeIs('documents.review')) aria-current="page" @endif>
                        <span class="sidebar-link-mark" aria-hidden="true">Dcs</span>
                        <span class="sidebar-link-label">Tinjau dokumen</span>
                    </a>
                @endif
                <a class="sidebar-link" href="{{ route('tickets.index') }}" aria-label="Tiket" @if (request()->routeIs('tickets.*')) aria-current="page" @endif>
                    <span class="sidebar-link-mark" aria-hidden="true">T</span>
                    <span class="sidebar-link-label">Tiket</span>
                </a>
                <a class="sidebar-link" href="{{ route('chat.index') }}" aria-label="Chat AI" @if (request()->routeIs('chat.*')) aria-current="page" @endif>
                    <span class="sidebar-link-mark" aria-hidden="true">AI</span>
                    <span class="sidebar-link-label">Chat AI</span>
                </a>
                <a class="sidebar-link" href="{{ route('documents.index') }}" aria-label="Dokumen AI" @if (request()->routeIs('documents.index', 'documents.preview', 'documents.download')) aria-current="page" @endif>
                    <span class="sidebar-link-mark" aria-hidden="true">D</span>
                    <span class="sidebar-link-label">Dokumen AI</span>
                </a>
            </nav>
        </aside>
        <button class="sidebar-backdrop" type="button" data-sidebar-close aria-label="Tutup navigasi"></button>
    @endauth
    <div class="app-main">
        @auth
            <header class="app-topbar">
                <div class="topbar-main">
                    <button class="sidebar-toggle" type="button" data-sidebar-toggle aria-controls="app-sidebar" aria-expanded="true" aria-label="Buka atau ciutkan navigasi">
                        <span class="sidebar-toggle-bars" aria-hidden="true"><span></span><span></span><span></span></span>
                    </button>
                    <span class="topbar-page-title">@yield('title', 'HelpDesk')</span>
                </div>
                <div class="topbar-user">
                    <span class="topbar-user-name">{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="btn btn-sm btn-outline-secondary btn-danger" type="submit">
                            <span class="text-dark">Log-out</span>
                        </button>
                    </form>
                </div>
            </header>
        @else
            <nav class="navbar navbar-dark border-bottom">
                <div class="container">
                    <a class="navbar-brand fw-bold d-flex align-items-center gap-2" href="{{ route('home') }}">
                        <img class="brand-mark" src="{{ asset('assets/Logo_PU_25.png') }}" alt=""> HelpDesk
                    </a>
                    <div class="navbar-nav flex-row align-items-center gap-3">
                        <a class="nav-link" href="{{ route('login') }}">Masuk</a>
                        <a class="btn btn-sm btn-primary px-3" href="{{ route('register') }}">Buat akun</a>
                    </div>
                </div>
            </nav>
        @endauth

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

        <footer class="border-top border-2 border-secondary py-4 mt-4 bg-primary">
            <div class="container d-flex flex-column flex-sm-row justify-content-between gap-2 text-light small mt-5">
                <span>HelpDesk · dukungan yang lebih mudah.</span>
                <span>Butuh bantuan? Buat tiket untuk petugas.</span>
            </div>
            <div class="container d-flex flex-column flex-sm-row justify-content-between gap-2 text-light small mt-3">
                <span>
                    <img class="brand-mark" src="{{ asset('assets/Logo_PU_25.png') }}" alt="logo">
                </span>
            </div>
            <div class="container d-flex flex-column flex-sm-row justify-content-between gap-2 text-light small mt-3 mb-5">
                <span>&copy; {{ date('Y') }} HelpDesk. Semua hak dilindungi.</span>
                <span>Versi 1.0.0</span>
            </div>
        </footer>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
