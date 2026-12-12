# Plan — Home pública, Productores y Contacto

Spec: `docs/superpowers/specs/2026-12-12-home-productores-contacto-design.md`
Rama: `feature/home-rediseno`

## Tarea 1 — Home con el diseño nuevo
1. Subir las fotos del diseño a R2 `comunes/home/`.
2. Reescribir `inicio.blade.php` con el diseño (hero, valores, tradición,
   proceso, llamado a la acción, pie).
3. Tests: la home muestra el diseño a invitados y conserva el menú de
   módulos para usuarios autenticados. Los tests del menú de invitado pasan
   a usar `/catalogo`, porque la home ya no usa ese menú.

## Tarea 2 — Layout público
1. Extraer `layouts/publico.blade.php` y `partials/publico-nav.blade.php`.
2. La home extiende el layout; los enlaces de Productores y Contacto apuntan
   a sus rutas.

## Tarea 3 — Productores
1. Test rojo: `/productores` lista solo fincas activas con productos
   activos, con conteo y enlace al catálogo filtrado.
2. `Finca::productos()`, `ProductorController@index`, vista.
3. Test rojo: `/catalogo?finca=X` filtra; finca inactiva → 404.
4. Filtro en `CatalogoController@index` y encabezado en la vista.

## Tarea 4 — Contacto público
1. Test rojo: el formulario guarda, valida y descarta el campo trampa.
2. Migración `contactos`, modelo `Contacto`, `ContactoController`
   (`formulario`, `enviar`), vista.

## Tarea 5 — Bandeja de contacto
1. Test rojo: sin `CON_ATENDER` → 403; el Administrador ve la lista y
   marca atendido.
2. Migración del permiso, acciones `bandeja` y `atender`, vista, ítem del
   menú con conteo de pendientes.

## Tarea 6 — Catálogo con el estilo de la home
1. Subir a R2 `comunes/catalogo/cabecera-saco.jpg` y `sin-foto.jpg`.
2. Tests rojos: cabecera con la foto, foto común en lugar de ☕, bloque de
   origen en la ficha; los tests de menú de invitado pasan a la cabecera
   pública.
3. Reescribir `catalogo/index` y `catalogo/ficha` sobre `layouts.publico`.

## Tarea 7 — Verificación
`php artisan test` completo y revisión visual en local (escritorio y
celular).
