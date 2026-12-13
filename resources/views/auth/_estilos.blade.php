{{-- resources/views/auth/_estilos.blade.php — campos compartidos de login y registro --}}
@push('estilos')
<style>
    .publico .campo { display: flex; flex-direction: column; gap: 6px; }
    .publico .campo label { font-weight: 600; color: #F1E6D8; font-size: 16px; }
    .publico .campo input {
        background: #120E0A; color: #FFFBF6; border: 1.5px solid rgba(233,185,124,.35); border-radius: 12px;
        padding: 12px 14px; font: inherit; font-size: 16px; width: 100%; box-sizing: border-box;
    }
    .publico .campo input:focus { outline: 2px solid #E9B97C; outline-offset: 1px; border-color: #E9B97C; }
    .publico .error { color: #FFB4A8; font-size: 15px; margin: 0; }

</style>
@endpush
