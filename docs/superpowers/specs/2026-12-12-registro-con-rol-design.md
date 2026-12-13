# Registro público con elección de rol (Comprador / Vendedor) — diseño

Fecha de aprobación: 2026-12-12

Complementa (no reemplaza) la §5 de
`docs/superpowers/specs/2026-11-28-usr-usuarios-design.md`, que dejaba el
auto-registro limitado al rol Cliente.

## Contexto

El formulario de administración (`/usuarios/crear`) ya permite elegir el rol.
El registro público (`/registro`) no: siempre crea Clientes. Luis pidió que
quien se registra pueda decir si entra como **comprador** (Cliente) o como
**vendedor** (caficultor, rol Vendedor).

## Decisiones

| Tema | Decisión |
|---|---|
| Opciones en el formulario | Dos: "Quiero comprar café" → Cliente; "Soy caficultor y quiero vender" → Vendedor. |
| Campo enviado | `tipo_cuenta` con valores `comprador` o `vendedor` (no `rol_id`). |
| Validación | `required`, `in:comprador,vendedor`. Cualquier otro valor falla validación. |
| Rol Administrador | Nunca alcanzable desde `/registro`. `rol_id` en la petición se sigue ignorando. |
| Resolución del rol | Por nombre (`Cliente` / `Vendedor`), no por id, igual que la spec original. |
| Estado del Vendedor recién registrado | **Activo de inmediato** (decisión de Luis, 2026-12-12). Entra con los permisos del rol Vendedor sin aprobación del Administrador. |
| Diseño de la página | Usa `layouts.publico` y la cabecera `partials.publico-nav` de la home rediseñada (spec 2026-12-12-home-productores-contacto). Las dos opciones son tarjetas seleccionables (radios accesibles). |
| Login | También pasa a `layouts.publico` (pedido de Luis, 2026-12-12) y ahora muestra el mensaje de éxito que deja el registro, que antes se perdía. Estilos de campos compartidos en `auth/_estilos.blade.php`. |
| Tras registrarse | Igual que antes: redirige a `/login` con mensaje de éxito, sin auto-login. |

## Riesgo aceptado

Con el Vendedor activo de inmediato, cualquier persona puede crearse una
cuenta con permisos de venta (registrar productos, entradas de inventario,
ventas). Luis lo eligió frente a la alternativa de dejarlo inactivo hasta
aprobación. El Administrador conserva la opción de desactivarlo desde
Usuarios.

## Testing (Pest)

- Registro como comprador → rol Cliente.
- Registro como vendedor → rol Vendedor, estado `activo`, y puede iniciar sesión.
- Enviar `rol_id` de Administrador junto con `tipo_cuenta` no cambia el rol.
- Falta `tipo_cuenta` o trae un valor distinto (ej. `administrador`) → error de validación.
- El formulario muestra las dos opciones.
