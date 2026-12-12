{{-- resources/views/catalogo/_estilos.blade.php — estilos compartidos del catálogo público --}}
@push('estilos')
<style>
    .publico .catalogo-cabecera {
        background-color: #1E160F;
        background-image:
            linear-gradient(180deg, rgba(18,13,9,.75) 0%, rgba(18,13,9,0) 34%),
            linear-gradient(90deg, #120E0A 0%, #120E0A 38%, rgba(18,13,9,.55) 62%, rgba(18,13,9,.05) 100%),
            url('{{ \Illuminate\Support\Facades\Storage::disk('r2')->url('comunes/catalogo/cabecera-saco.jpg') }}');
        background-size: cover, cover, auto 240%;
        background-position: center, center, right -40px center;
        background-repeat: no-repeat;
        border-bottom: 1px solid rgba(233,185,124,.18);
    }
    .publico .cafe { background: #1E160F; border: 1px solid rgba(233,185,124,.18); border-radius: 18px; overflow: hidden; display: flex; flex-direction: column; height: 100%; }
    .publico .cafe-foto { position: relative; aspect-ratio: 4 / 3; background: #120E0A; overflow: hidden; display: block; }
    .publico .cafe-foto img { width: 100%; height: 100%; object-fit: cover; display: block; transition: transform .35s ease; }
    .publico .cafe-foto:hover img { transform: scale(1.04); }
    .publico .cafe-foto.sin-foto img { filter: sepia(.35) brightness(.7); }
    .publico .cafe-unidad { position: absolute; top: 12px; right: 12px; background: rgba(18,13,9,.82); color: #F1E6D8; font-size: 13px; font-weight: 600; padding: 4px 10px; border-radius: 999px; }
    .publico .cafe-cuerpo { padding: 20px 22px 22px; display: flex; flex-direction: column; gap: 10px; flex-grow: 1; }
    .publico .cafe-nombre { margin: 0; font-family: Lora, Georgia, serif; font-size: 21px; font-weight: 600; line-height: 1.25; color: #FFFBF6; }
    .publico .cafe-nombre a { color: inherit; text-decoration: none; }
    .publico .cafe-nombre a:hover { color: #E9B97C; }
    .publico .cafe-calificacion { font-size: 15px; color: #D9CBB9; }
    .publico .etiquetas { display: flex; flex-wrap: wrap; gap: 6px; }
    .publico .catalogo-tag { font-size: 13px; color: #F1E6D8; border: 1px solid rgba(233,185,124,.4); border-radius: 999px; padding: 2px 10px; }
    .publico .cafe-precio { margin: auto 0 0; padding-top: 6px; }
    .publico .catalogo-price { font-family: Lora, Georgia, serif; font-size: 22px; font-weight: 600; color: #E9B97C; }
    .publico .catalogo-unit { color: #BFAF9C; font-size: 15px; }
    .publico .estrella { color: #E9B97C; }

    @media (max-width: 768px) {
        .publico .catalogo-cabecera {
            background-image:
                linear-gradient(rgba(18,13,9,.82), rgba(18,13,9,.82)),
                url('{{ \Illuminate\Support\Facades\Storage::disk('r2')->url('comunes/catalogo/cabecera-saco.jpg') }}');
            background-size: cover, cover;
            background-position: center, center 40%;
        }
    }
</style>
@endpush
