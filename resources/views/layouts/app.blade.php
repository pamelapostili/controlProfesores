<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title', config('app.name', 'Consulta Universitaria'))</title>

<meta name="app-user-id" content="{{ auth()->id() }}">

<!-- Configuración PWA -->
<link rel="manifest" href="{{ asset('manifest.json') }}">

<meta name="theme-color" content="#6f7e49">
<meta name="mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-capable" content="yes">
<meta name="apple-mobile-web-app-status-bar-style" content="default">
<meta name="apple-mobile-web-app-title" content="ControlProf">

<link rel="apple-touch-icon" href="{{ asset('icons/utp.png') }}">
    {{-- Tipografía --}}
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=figtree:400,500,600,700,800&display=swap"
          rel="stylesheet">

    {{-- Bootstrap --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    {{-- Iconos de Bootstrap --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css"
          rel="stylesheet">

    {{-- CSS y JavaScript de Laravel --}}
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>


@auth
    {{-- Ejemplo 1: Mostrar solo si el usuario NO tiene perfil de profesor --}}
    @if(!auth()->user()->profesor)
        <x-chat-asistente />
    @endif
@endauth


<body>
    <div class="min-vh-100">
        @include('layouts.navigation')

        @hasSection('header')
            <header class="bg-white shadow-sm">
                <div class="container py-4">
                    @yield('header')
                </div>
            </header>
        @endif

        <main>
            @yield('content')
        </main>
    </div>

    {{-- JavaScript de Bootstrap --}}
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
