<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>@yield('titulo', 'CaféSIGEV')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="d-flex flex-column" style="min-height: 100vh;">
    @include('partials.cabecera')
    @include('partials.menu')

    <main class="container-fluid flex-grow-1 py-4">
        @yield('contenido')
    </main>

    @include('partials.pie')
    @stack('scripts')
</body>
</html>
