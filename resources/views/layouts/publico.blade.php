{{-- resources/views/layouts/publico.blade.php — páginas públicas con el diseño de la home --}}
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('titulo', 'Cafe Tales')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Lora:wght@500;600;700&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body.publico { margin: 0; background: #120E0A; color: #F6EEE3; font-family: 'Source Sans 3', system-ui, sans-serif; font-size: 17px; line-height: 1.6; }
        .publico a { color: #E9B97C; }
        .publico a:hover { color: #F4D3A6; }
        .publico .serif { font-family: Lora, Georgia, serif; }
        .publico .wrap { max-width: 1320px; width: 100%; margin: 0 auto; box-sizing: border-box; padding-left: 32px; padding-right: 32px; }

        .publico .btn-miel { display: inline-flex; align-items: center; gap: 10px; background: #E9B97C; color: #2B1D12; text-decoration: none; font-weight: 700; border-radius: 999px; border: 0; }
        .publico .btn-miel:hover { background: #F4D3A6; color: #2B1D12; }
        .publico .btn-borde { display: inline-flex; align-items: center; gap: 10px; color: #FFFBF6; text-decoration: none; font-weight: 600; border-radius: 999px; border: 1.5px solid #E9B97C; background: transparent; }
        .publico .btn-borde:hover { background: rgba(233,185,124,.12); color: #FFFBF6; }

        .publico .nav-links a { color: #FFFBF6; text-decoration: none; white-space: nowrap; }
        .publico .nav-links a:hover, .publico .nav-links a[aria-current="page"] { color: #E9B97C; }

        .publico .titulo-pagina { background: linear-gradient(180deg, #1E160F 0%, #120E0A 100%); border-bottom: 1px solid rgba(233,185,124,.18); }
        .publico .tarjeta { background: #1E160F; border: 1px solid rgba(233,185,124,.18); border-radius: 18px; }

        @media (max-width: 768px) {
            .publico .wrap { padding-left: 20px; padding-right: 20px; }
        }
    </style>
    @stack('estilos')
</head>
<body class="publico">

@auth
    {{-- El personal autenticado conserva su menú de módulos --}}
    @include('partials.menu')
@endauth

@yield('contenido')

<footer id="contacto-pie" style="background: #120E0A; color: #BFAF9C; font-size: 15px; border-top: 1px solid rgba(233,185,124,.18)">
    <div class="wrap" style="padding-top: 30px; padding-bottom: 30px; display: flex; flex-wrap: wrap; justify-content: space-between; gap: 12px">
        <span class="serif" style="color: #FFFBF6; font-size: 18px">Café Tales &copy; {{ date('Y') }}</span>
        <span style="display: flex; flex-wrap: wrap; gap: 20px">
            <a href="{{ route('contacto.formulario') }}">Escríbenos</a>
            <span>Fotografías: Unsplash</span>
        </span>
    </div>
</footer>

</body>
</html>
