# Cafe Tales

**"Cada taza tiene su historia."**

Reconstrucción en Laravel 12 del proyecto de grado **CaféSIGEV** (Sistema de
Gestión Empresarial de Ventas e Inventario) — la sigla técnica interna del
sistema. "Cafe Tales" es el nombre con el que el proyecto se presenta hacia
afuera (sustentación, portafolio, este repositorio), **y también la
identidad visual ya aplicada en la aplicación** (navbar terracota, fondo
crema, tipografía Lora, texto "Cafe Tales" en navbar/login/registro/inicio);
ver `docs/MARCA.md` para la identidad de marca completa (paleta, tono,
tipografía) y el detalle de qué queda y qué no de la sigla técnica original.

La cafetería ficticia que el sistema administra en los datos semilla se llama
**Relatos de Finca**.

Este README cubre el **esqueleto** (proyecto, base de datos, login y roles) y
el **levantamiento del entorno** para desarrollo. Para el mapa completo de la
documentación del proyecto — dónde vive cada spec y plan, y las políticas
para usarlos — ver [`CLAUDE.md`](CLAUDE.md).

Módulos de negocio ya construidos sobre el esqueleto: Usuarios/Roles,
Taxonomía (Categorías/Etiquetas), Fincas, Productos, Clientes, Inventario,
Facturación (empresa + resoluciones DIAN), Ventas (carrito, facturación,
anulación con reversión de stock, listado y mis-compras) y Reportes
(productos más vendidos, ventas por vendedor, ingresos por periodo, ventas
vs. entradas) — cada uno con su spec en `docs/superpowers/specs/` y su plan
en `docs/superpowers/plans/`.

A estos se suman los tres módulos **diferenciadores** propios del proyecto
(no exigidos por el requerimiento original, aprobados por la instructora):
**Opiniones** (catálogo público con calificación/comentario por cliente,
moderación), **Insignias** (solicitud y aprobación de la insignia de
"Barista verificado", que Opiniones muestra en la ficha pública del
producto) y **Mensajería** (conversación asíncrona cliente↔tienda, con
bandeja compartida para Administrador/Vendedor y badge de no leídos en el
menú). Igual que los anteriores, cada uno tiene su spec y su plan propios.

La documentación funcional original (pre-migración, Java/JSP) vive en
`../DevAI_nw/APP-CafeSIGEV-Laravel/`.

## Levantar el proyecto

1. `composer install`
2. `npm install`
3. Copiar `.env.example` a `.env` y ajustar:
   - `DB_PASSWORD` con la clave real del usuario `cafesigev_app`.
   - `DB_PORT` si tu MySQL local no escucha en el puerto por defecto (ver
     "Problemas comunes en Windows" abajo).
4. `php artisan key:generate`
5. Crear **dos** bases de datos vacías — la de la aplicación y la de pruebas —
   y dar permisos al usuario de la aplicación sobre ambas:

   ```sql
   CREATE DATABASE cafesigev CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
   CREATE DATABASE cafesigev_testing CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
   GRANT ALL PRIVILEGES ON cafesigev.* TO 'cafesigev_app'@'%';
   GRANT ALL PRIVILEGES ON cafesigev_testing.* TO 'cafesigev_app'@'%';
   ```

6. `php artisan migrate --seed`
7. `npm run build` (o `npm run dev` en desarrollo)
8. `php artisan serve`

El seeder crea los tres roles del sistema (**Administrador**, **Vendedor**,
**Cliente**) con sus permisos, y un usuario administrador semilla:

- Usuario: `admin@cafesigev.com`
- Contraseña: `CafeSigev2026!`

**Cambia esta contraseña antes de cualquier entorno distinto a desarrollo
local.**

## Pruebas

```bash
php artisan test
```

Los tests usan la base de datos `cafesigev_testing` (configurada en
`phpunit.xml`), separada de `cafesigev`. Si no la creaste en el paso 5, los
tests fallan con un error de conexión/acceso a la base de datos.

## Notas de configuración

`.env.example` fija `SESSION_DRIVER=file`, `QUEUE_CONNECTION=sync` y
`CACHE_STORE=file` en vez de los backends de base de datos por defecto de
Laravel: el proyecto no usa colas ni cache, así que no hace falta crear
tablas de `sessions`/`cache`/`jobs`.

## Problemas comunes en Windows

Si `php artisan migrate` falla al conectar en el puerto 3306, es posible que
tengas un servicio `MySQL80` de Windows ya escuchando ahí (con una contraseña
de root que no conoces) y una instalación de MySQL distinta corriendo en otro
puerto (por ejemplo 3307) para uso de desarrollo. Revisa en qué puerto
escucha el MySQL que sí puedes administrar y ajusta `DB_PORT` en tu `.env`
en consecuencia.
