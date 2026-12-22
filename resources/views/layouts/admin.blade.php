<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <title>@yield('title') · Admin Courtside</title>
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:wght@600;700;800&family=Public+Sans:wght@400;500;600&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
  @stack('head')
</head>
<body data-user-id="{{ auth()->id() }}">
@php($me = auth()->user()->loadMissing('role'))
<div class="shell">
  <aside class="side">
    <a href="{{ route('admin.dashboard') }}" class="brand">
      <x-logo :size="36" />
      <span class="brand-name">Courtside</span>
    </a>

    <nav class="nav" aria-label="Menu admin">
      <a href="{{ route('admin.dashboard') }}" @if(request()->routeIs('admin.dashboard')) aria-current="page" @endif>Dashboard</a>
      <a href="{{ route('admin.users') }}" @if(request()->routeIs('admin.users')) aria-current="page" @endif>Pengguna</a>
      <a href="{{ route('admin.venues') }}" @if(request()->routeIs('admin.venues')) aria-current="page" @endif>Lapangan</a>
      <a href="{{ route('admin.master') }}" @if(request()->routeIs('admin.master')) aria-current="page" @endif>Master Data</a>
      <a href="{{ route('admin.vouchers') }}" @if(request()->routeIs('admin.vouchers')) aria-current="page" @endif>Voucher</a>
      <a href="{{ route('admin.events') }}" @if(request()->routeIs('admin.events')) aria-current="page" @endif>Event</a>
      <a href="{{ route('venues.index') }}">Lihat katalog</a>
    </nav>

    <div class="side-user">
      <strong>{{ $me->name }}</strong>
      <span>{{ $me->role->label }}</span>
      <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button type="submit" class="btn btn-outline btn-sm">Keluar</button>
      </form>
    </div>
  </aside>

  <main class="main">
    @yield('content')
  </main>
</div>

<script src="{{ asset('js/admin.js') }}"></script>
@stack('scripts')
</body>
</html>
