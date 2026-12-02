<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Sign in') | Sehat</title>
    @include('partials.sehat-favicon')
    <style>html{overflow-y:auto;overflow-x:hidden;background-color:#F4F7FB}body{overflow-x:hidden;max-width:100%;background-color:#F4F7FB}</style>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    @include('partials.sehat-vendor-styles')
    <link href="{{ asset('assets/css/sehat-theme.css') }}?v=49" rel="stylesheet">
    @stack('styles')
</head>
<body>
<div class="sehat-auth-shell">
    <div class="sehat-auth-card">
        @yield('auth_brand')
        @if(session('success'))
            <div class="alert sehat-alert sehat-alert-success py-2 mb-3">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="alert sehat-alert sehat-alert-danger py-2 mb-3">{{ session('error') }}</div>
        @endif
        @yield('content')
    </div>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@include('partials.sehat-vendor-scripts')
<script src="{{ asset('assets/js/sehat-app.js') }}?v=16"></script>
@stack('scripts')
</body>
</html>
