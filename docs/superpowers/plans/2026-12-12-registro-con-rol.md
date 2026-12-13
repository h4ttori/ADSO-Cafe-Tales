# Registro público con elección de rol — Implementation Plan

**Goal:** Que `/registro` deje elegir entre comprador (Cliente) y vendedor (Vendedor), sin abrir la puerta al rol Administrador.

**Architecture:** Nuevo campo `tipo_cuenta` validado con `in:comprador,vendedor`; `RegistroController::store()` lo traduce a un nombre de rol y busca el rol por nombre. La vista agrega dos opciones tipo radio.

Spec de referencia: `docs/superpowers/specs/2026-12-12-registro-con-rol-design.md`

---

### Tarea 1: Pruebas

- [ ] En `tests/Feature/RegistroControllerTest.php`: agregar `tipo_cuenta` a los POST existentes; pruebas nuevas para vendedor (rol Vendedor, activo, puede loguearse), `tipo_cuenta` ausente/ inválido, y `rol_id` manipulado con `tipo_cuenta=vendedor`.
- [ ] Correr y verificar que las nuevas fallan.

### Tarea 2: Controlador

- [ ] Validar `tipo_cuenta` y mapear `comprador → Cliente`, `vendedor → Vendedor`.
- [ ] Mensaje de éxito igual al actual.

### Tarea 3: Vista

- [ ] Pasar `resources/views/auth/registro.blade.php` a `layouts.publico` (rama base: `feature/home-rediseno`).
- [ ] Dos tarjetas-radio con `old('tipo_cuenta')` y "comprador" marcado por defecto.

### Tarea 3b: Login

- [ ] Pasar `auth/login.blade.php` a `layouts.publico`, mostrar `session('exito')`, y prueba de que el aviso aparece tras registrarse.

### Tarea 4: Verificación

- [ ] `php artisan test` completo en verde.
- [ ] Revisión en local (`php artisan serve --port=8123`) registrando un comprador y un vendedor.
