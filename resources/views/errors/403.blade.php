<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>403 — Acceso denegado</title>
    @vite(['resources/css/app.css'])
</head>
<body class="d-flex align-items-center justify-content-center" style="min-height: 100vh;">
    <div class="text-center">
        <h1 class="display-4">403</h1>
        <p class="lead">No tienes permiso para acceder a esta página.</p>
        <a href="{{ url('/') }}" class="btn btn-outline-secondary">Volver al inicio</a>
    </div>
</body>
</html>
