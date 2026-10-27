<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <!-- CSRF Token -->
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>@yield('title')</title>
    <link rel="shortcut icon" href="{{ URL::asset('build/resources/imagens/dabb.jpeg') }}" type="image/x-icon">
    <!-- Fonts -->
    <link rel="dns-prefetch" href="//fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=Nunito" rel="stylesheet">

    <!-- Scripts -->
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
    @include('layouts.head-css')
    @livewireStyles
</head>
<body>
    <div class="d-flex min-vh-100">
        @include('sidebar')

        <div class="flex-grow-1 d-flex flex-column" style="min-width: 0">
            <main class="flex-grow-1 p-4">
                @yield('content')
            </main>
        </div>
    </div>
    @livewireScripts
    @stack('script')
</body>
</html>