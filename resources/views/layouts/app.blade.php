<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        @include('partials.theme-boot')
        <meta name="csrf-token" content="{{ csrf_token() }}">
        @auth
            <meta name="user-id" content="{{ auth()->id() }}">
        @endauth

        <title>{{ config('app.name', 'Laravel') }}</title>

        <link rel="icon" href="{{ asset('favicon.ico') }}?v={{ time() }}" type="image/x-icon">
        <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v={{ time() }}" type="image/x-icon">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700&display=swap" rel="stylesheet" />

        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @stack('styles')
    </head>
    <body class="sj-app sj-has-nav sj-has-sidebar sj-form-compact font-sans antialiased">
        <div class="sj-shell">
            <div class="sj-fixed-header">
                @if (session('wcodex_support') && session('wcodex_return_url'))
                    <div class="sj-page-shell sj-page-shell--wide" style="padding:8px 16px;background:#241c14;color:#f6f3ee;display:flex;justify-content:space-between;gap:12px;align-items:center;">
                        <span>{{ __('Sesión de soporte WCodex') }}</span>
                        <a href="{{ session('wcodex_return_url') }}" style="color:#f0e2cc;">{{ __('Volver a WCodex') }}</a>
                    </div>
                @endif
                @include('layouts.navigation')

                <!-- Page Heading -->
                @if (isset($header))
                    <header @class(['sj-page-header', 'sj-page-header--compact' => $headerCompact])>
                        <div class="sj-page-shell sj-page-shell--wide py-1">
                            {{ $header }}
                        </div>
                    </header>
                @endif
            </div>

            <!-- Page Content -->
            <main class="sj-content">
                {{ $slot }}
            </main>
            @include('partials.developer-mark')
        </div>
        @include('partials.confirm-dialog')
        @stack('scripts')
    </body>
</html>
