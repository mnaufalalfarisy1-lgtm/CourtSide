<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Courtside')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;700;800&family=Public+Sans:wght@400;500;600&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/courtside.css') }}" rel="stylesheet">
</head>
<body>
@php
    $me = auth()->user();
    $isAdmin = $me && $me->hasRole('admin');
    $isOwner = $me && $me->hasRole('owner');
    $isRenter = $me && $me->hasRole('renter');
@endphp
<nav class="navbar navbar-expand-lg navbar-dark cs-navbar mb-4">
    <div class="container">
        <a class="navbar-brand" href="{{ url('/') }}">
            @include('partials.logo', ['size' => 32])
            <span>Courtside</span>
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Menu">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto mb-2 mb-lg-0">
                @if($isAdmin)
                    <li class="nav-item">
                        <a class="nav-link" href="{{ route('admin.dashboard') }}">Dashboard Admin</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('venues.*') ? 'active' : '' }}" href="{{ route('venues.index') }}">Lihat Katalog</a>
                    </li>
                @elseif($isOwner)
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('owner.venues.*') ? 'active' : '' }}" href="{{ route('owner.venues.index') }}">Lapangan Saya</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('owner.blocks.*') ? 'active' : '' }}" href="{{ route('owner.blocks.index') }}">Blokir Jadwal</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('owner.equipment.*') ? 'active' : '' }}" href="{{ route('owner.equipment.index') }}">Perlengkapan</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('owner.bookings.*') ? 'active' : '' }}" href="{{ route('owner.bookings.index') }}">Pesanan Masuk</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('venues.*') ? 'active' : '' }}" href="{{ route('venues.index') }}">Lihat Katalog</a>
                    </li>
                @else
                    <li class="nav-item">
                        <a class="nav-link {{ request()->routeIs('venues.*') ? 'active' : '' }}" href="{{ route('venues.index') }}">Cari Lapangan</a>
                    </li>
                    @if($isRenter)
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('bookings.*') ? 'active' : '' }}" href="{{ route('bookings.index') }}">Booking Saya</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('communities.*') ? 'active' : '' }}" href="{{ route('communities.index') }}">Komunitas</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('open-plays.*') ? 'active' : '' }}" href="{{ route('open-plays.index') }}">Open Play</a>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('connections.*') ? 'active' : '' }}" href="{{ route('connections.index') }}">Teman Main</a>
                        </li>
                    @endif
                @endif
            </ul>

            <div class="d-flex align-items-center gap-2 who">
                @auth
                    <span>{{ $me->name }} <span class="badge rounded-pill ms-1">{{ $me->role->label ?? $me->role->name }}</span></span>
                    <form method="POST" action="{{ route('logout') }}" class="m-0">
                        @csrf
                        <button type="submit" class="btn btn-outline-light btn-sm">Keluar</button>
                    </form>
                @else
                    <div class="dropdown">
                        <button class="btn btn-light btn-sm dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">Masuk</button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="{{ route('login.renter') }}">Sebagai Penyewa</a></li>
                            <li><a class="dropdown-item" href="{{ route('login.owner') }}">Sebagai Pemilik Lapangan</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item" href="{{ route('login.admin') }}">Sebagai Admin</a></li>
                        </ul>
                    </div>
                    <a href="{{ route('login') }}" class="btn btn-outline-light btn-sm">Daftar</a>
                @endauth
            </div>
        </div>
    </div>
</nav>

<div class="container pb-4">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $message)
                    <li>{{ $message }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @yield('content')
</div>

<footer class="cs-footer">
    <div class="container"><strong>Courtside</strong> · Semua orang berhak kursi VIP.</div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
