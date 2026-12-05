<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Clinic Portal') | {{ $currentTenant->clinic_name ?? 'Sehat' }}</title>
    @include('partials.sehat-favicon')
    @include('partials.sehat-head-boot')
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    @include('partials.sehat-vendor-styles')
    <link href="{{ asset('assets/css/sehat-theme.css') }}?v=62" rel="stylesheet">
    @stack('styles')
</head>
<body class="sehat-app">
<div class="sehat-layout">
    <aside class="sehat-sidebar" id="sehatSidebar">
        <div class="sehat-sidebar-brand">
            <div class="logo-mark"><i class="bi bi-hospital"></i></div>
            <div class="min-w-0">
                <div class="brand-text text-truncate">{{ $currentTenant->clinic_name ?? 'Clinic Portal' }}</div>
                <div class="brand-sub">Clinic Management</div>
            </div>
        </div>
        <nav class="sehat-nav" aria-label="Clinic navigation">
            <div class="sehat-nav-section">Overview</div>
            <a href="{{ route('tenant.dashboard') }}" class="sehat-nav-link {{ request()->routeIs('tenant.dashboard') || request()->is('clinic') || request()->is('clinic/dashboard') ? 'active' : '' }}">
                <i class="bi bi-grid"></i> Dashboard
            </a>
            <div class="sehat-nav-section">Operations</div>
            <a href="{{ route('tenant.companies.index') }}" class="sehat-nav-link {{ request()->routeIs('tenant.companies.*') ? 'active' : '' }}">
                <i class="bi bi-buildings"></i> Companies
            </a>
            <a href="{{ route('tenant.contractors.index') }}" class="sehat-nav-link {{ request()->routeIs('tenant.contractors.*') ? 'active' : '' }}">
                <i class="bi bi-person-badge"></i> Contractors
            </a>
            <a href="{{ route('tenant.patients.index') }}" class="sehat-nav-link {{ request()->routeIs('tenant.patients.*') ? 'active' : '' }}">
                <i class="bi bi-people"></i> Patients
            </a>
            <a href="{{ route('tenant.reports.index') }}" class="sehat-nav-link {{ request()->routeIs('tenant.reports.*') ? 'active' : '' }}">
                <i class="bi bi-bar-chart"></i> Reports
            </a>
            <div class="sehat-nav-section">Finance</div>
            <a href="{{ route('tenant.finance.dashboard') }}" class="sehat-nav-link {{ request()->routeIs('tenant.finance.*') ? 'active' : '' }}">
                <i class="bi bi-speedometer2"></i> Finance Dashboard
            </a>
            <a href="{{ route('tenant.payments.index') }}" class="sehat-nav-link {{ request()->routeIs('tenant.payments.*') ? 'active' : '' }}">
                <i class="bi bi-wallet2"></i> Payments
            </a>
            <a href="{{ route('tenant.patient-accounts.index') }}" class="sehat-nav-link {{ request()->routeIs('tenant.patient-accounts.*') ? 'active' : '' }}">
                <i class="bi bi-journal-text"></i> Patient Accounts
            </a>
            <a href="{{ route('tenant.expenses.index') }}" class="sehat-nav-link {{ request()->routeIs('tenant.expenses.*') || request()->routeIs('tenant.expense-categories.*') ? 'active' : '' }}">
                <i class="bi bi-cash-stack"></i> Expenses
            </a>
            <a href="{{ route('tenant.finance-reports.index') }}" class="sehat-nav-link {{ request()->routeIs('tenant.finance-reports.*') ? 'active' : '' }}">
                <i class="bi bi-pie-chart"></i> Finance Reports
            </a>
            {{-- Pharmacy menu hidden for now
            <div class="sehat-nav-section">Pharmacy</div>
            <a href="{{ route('tenant.medicines.index') }}" class="sehat-nav-link {{ request()->routeIs('tenant.medicines.*') ? 'active' : '' }}">
                <i class="bi bi-capsule"></i> Medicines
            </a>
            <a href="{{ route('tenant.medicine-inventory.dashboard') }}" class="sehat-nav-link {{ request()->routeIs('tenant.medicine-inventory.*') ? 'active' : '' }}">
                <i class="bi bi-box-seam"></i> Inventory
            </a>
            <a href="{{ route('tenant.medicine-purchases.index') }}" class="sehat-nav-link {{ request()->routeIs('tenant.medicine-purchases.*') ? 'active' : '' }}">
                <i class="bi bi-receipt"></i> Purchases
            </a>
            <a href="{{ route('tenant.medicine-suppliers.index') }}" class="sehat-nav-link {{ request()->routeIs('tenant.medicine-suppliers.*') ? 'active' : '' }}">
                <i class="bi bi-truck"></i> Suppliers
            </a>
            <a href="{{ route('tenant.pharmacy-reports.index') }}" class="sehat-nav-link {{ request()->routeIs('tenant.pharmacy-reports.*') ? 'active' : '' }}">
                <i class="bi bi-clipboard-data"></i> Pharmacy Reports
            </a>
            --}}
            {{-- Records menu hidden for now
            <div class="sehat-nav-section">Records</div>
            <a href="{{ route('tenant.prescriptions.index') }}" class="sehat-nav-link {{ request()->routeIs('tenant.prescriptions.*') ? 'active' : '' }}">
                <i class="bi bi-file-medical"></i> Prescriptions
            </a>
            <a href="{{ route('tenant.medical-histories.index') }}" class="sehat-nav-link {{ request()->routeIs('tenant.medical-histories.*') ? 'active' : '' }}">
                <i class="bi bi-journal-medical"></i> Medical History
            </a>
            --}}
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
                $tenantUser = auth('tenant')->user();
                $tenantUserName = trim(($tenantUser->first_name ?? '') . ' ' . ($tenantUser->last_name ?? '')) ?: 'Account';
                $tenantUserEmail = $tenantUser->email ?? '';
                $tenantInitials = collect(preg_split('/\s+/', $tenantUserName))
                    ->filter()
                    ->take(2)
                    ->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))
                    ->implode('') ?: 'U';
            @endphp
            <div class="d-flex align-items-center gap-2 flex-shrink-0">
                @if(!empty($financialYearLabel))
                    <a href="{{ route('tenant.financial-year.edit') }}" class="sehat-fy-chip" title="Financial year {{ $financialYearLabel }}">
                        <i class="bi bi-calendar3"></i>
                        <span>FY {{ $financialYearLabel }}</span>
                    </a>
                @endif
            <div class="dropdown sehat-user-menu flex-shrink-0">
                <button
                    type="button"
                    class="sehat-user-menu-toggle sehat-user-menu-toggle--icon"
                    id="tenantUserMenu"
                    data-bs-toggle="dropdown"
                    data-bs-auto-close="true"
                    aria-expanded="false"
                    aria-label="{{ $tenantUserName }}"
                    title="{{ $tenantUserName }}"
                >
                    <span class="sehat-user-avatar" aria-hidden="true">
                        <i class="bi bi-person-fill"></i>
                    </span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end sehat-user-dropdown" aria-labelledby="tenantUserMenu">
                    <li>
                        <div class="sehat-user-dropdown-header">
                            <span class="sehat-user-dropdown-avatar" aria-hidden="true">{{ $tenantInitials }}</span>
                            <span class="sehat-user-dropdown-meta">
                                <span class="sehat-user-dropdown-name">{{ $tenantUserName }}</span>
                                @if($tenantUserEmail)
                                    <span class="sehat-user-dropdown-email">{{ $tenantUserEmail }}</span>
                                @endif
                            </span>
                        </div>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <a class="dropdown-item {{ request()->routeIs('tenant.profile.*') || request()->routeIs('tenant.password.change*') ? 'active' : '' }}" href="{{ route('tenant.profile.edit') }}">
                            <i class="bi bi-person-circle"></i>
                            <span>Profile</span>
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item {{ request()->routeIs('tenant.financial-year.*') ? 'active' : '' }}" href="{{ route('tenant.financial-year.edit') }}">
                            <i class="bi bi-calendar3"></i>
                            <span>Financial Year</span>
                        </a>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form action="{{ route('tenant.logout') }}" method="POST" data-sehat-confirm-logout>
                            @csrf
                            <button type="submit" class="dropdown-item sehat-dropdown-logout">
                                <i class="bi bi-box-arrow-right"></i>
                                <span>Logout</span>
                            </button>
                        </form>
                    </li>
                </ul>
            </div>
            </div>
        </header>

        <main class="sehat-content sehat-fade-in">
            @if(!empty($subscriptionGraceWarning))
                <div class="sehat-grace-banner">
                    <i class="bi bi-exclamation-triangle-fill text-sehat-teal"></i>
                    <span>{{ $subscriptionGraceWarning }}</span>
                </div>
            @endif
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
<script src="{{ asset('assets/js/sehat-app.js') }}?v=43"></script>
@stack('scripts')
</body>
</html>
