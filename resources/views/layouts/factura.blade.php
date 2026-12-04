{{-- resources/views/layouts/factura.blade.php --}}
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('titulo', 'Factura')</title>
    {{-- Hoja propia, sin marca.css: la factura impresa debe quedar igual
         que antes de aplicar la identidad de marca (ver bitácora
         2026-12-04, sección 6 — marca.css se filtraba vía app.css). --}}
    @vite(['resources/css/factura.css'])
    <style>
        @media print {
            .no-print { display: none !important; }
            body { margin: 0; }
        }
        body { font-family: Arial, sans-serif; font-size: 13px; }
    </style>
</head>
<body class="p-4">
    @yield('contenido')
</body>
</html>
