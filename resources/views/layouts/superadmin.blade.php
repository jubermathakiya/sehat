<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Super Admin') | Sehat</title>
    @include('partials.sehat-favicon')
    <style>html{overflow-y:auto;overflow-x:hidden;background-color:#F4F7FB}body{overflow-x:hidden;max-width:100%;background-color:#F4F7FB}</style>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    @include('partials.sehat-vendor-styles')
    <link href="{{ asset('assets/css/sehat-theme.css') }}?v=49" rel="stylesheet">
    @stack('styles')
</head>
<body class="sehat-app">
<div class="sehat-layout">
    <aside class="sehat-sidebar" id="sehatSidebar">
        <div class="sehat-sidebar-brand">
            <div class="logo-mark"><i class="bi bi-heart-pulse"></i></div>
            <div>
                <div class="brand-text">Sehat</div>
                <div class="brand-sub">Super Admin</div>
            </div>
        </div>
        <nav class="sehat-nav" aria-label="Super admin navigation">
            <div class="sehat-nav-section">Main</div>
            <a href="{{ route('superadmin.dashboard') }}" class="sehat-nav-link {{ request()->routeIs('superadmin.dashboard') || request()->is('superadmin') || request()->is('superadmin/dashboard') ? 'active' : '' }}">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>
            <a href="{{ route('superadmin.customers.index') }}" class="sehat-nav-link {{ request()->routeIs('superadmin.customers.*') ? 'active' : '' }}">
                <i class="bi bi-building"></i> Customers
            </a>
            <a href="{{ route('superadmin.plans.index') }}" class="sehat-nav-link {{ request()->routeIs('superadmin.plans.*') ? 'active' : '' }}">
                <i class="bi bi-credit-card"></i> Plans
            </a>
        </nav>
    </aside>

    <div class="sehat-main">
        <header class="sehat-topbar">
            <div class="d-flex align-items-center gap-2 min-w-0">
                <button type="button" class="btn btn-sm btn-sehat-ghost d-lg-none" data-sehat-sidebar-toggle aria-label="Toggle menu">
                    <i class="bi bi-list"></i>
                </button>
                <h1 class="sehat-topbar-title text-truncate">
                    @hasSection('page_title')
                        @yield('page_title')
                    @else
                        @yield('title', 'Dashboard')
                    @endif
                </h1>
            </div>
            @php
                $adminUser = auth('superadmin')->user();
                $adminUserName = $adminUser->name ?? 'Administrator';
                $adminUserEmail = $adminUser->email ?? '';
                $adminInitials = collect(preg_split('/\s+/', $adminUserName))
                    ->filter()
                    ->take(2)
                    ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                    ->implode('') ?: 'SA';
            @endphp
            <div class="dropdown sehat-user-menu flex-shrink-0">
                <button
                    type="button"
                    class="sehat-user-menu-toggle sehat-user-menu-toggle--icon"
                    id="superadminUserMenu"
                    data-bs-toggle="dropdown"
                    data-bs-auto-close="true"
                    aria-expanded="false"
                    aria-label="{{ $adminUserName }}"
                    title="{{ $adminUserName }}"
                >
                    <span class="sehat-user-avatar" aria-hidden="true">
                        <i class="bi bi-shield-lock-fill"></i>
                    </span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end sehat-user-dropdown" aria-labelledby="superadminUserMenu">
                    <li>
                        <div class="sehat-user-dropdown-header">
                            <span class="sehat-user-dropdown-avatar" aria-hidden="true">{{ $adminInitials }}</span>
                            <span class="sehat-user-dropdown-meta">
                                <span class="sehat-user-dropdown-name">{{ $adminUserName }}</span>
                                @if($adminUserEmail)
                                    <span class="sehat-user-dropdown-email">{{ $adminUserEmail }}</span>
                                @endif
                            </span>
                        </div>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form action="{{ route('superadmin.logout') }}" method="POST" data-sehat-confirm-logout>
                            @csrf
                            <button type="submit" class="dropdown-item sehat-dropdown-logout">
                                <i class="bi bi-box-arrow-right"></i>
                                <span>Logout</span>
                            </button>
                        </form>
                    </li>
                </ul>
            </div>
        </header>

        <main class="sehat-content sehat-fade-in">
            @if(session('success'))
                <div class="alert sehat-alert sehat-alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
            @if(session('error'))
                <div class="alert sehat-alert sehat-alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-triangle me-1"></i> {{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            @endif
            @yield('content')
        </main>
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@include('partials.sehat-vendor-scripts')
<script src="{{ asset('assets/js/sehat-app.js') }}?v=16"></script>
@stack('scripts')
</body>
</html>
