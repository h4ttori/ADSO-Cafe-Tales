# CLAUDE.md

Guía para Claude Code al trabajar en este repositorio de **código** de CaféSIGEV.

## Qué es este proyecto

CaféSIGEV — Sistema de Gestión Empresarial de Ventas e Inventario, ambientado como tienda de cafés tradición con una capa social (opiniones, insignia de "Barista verificado", mensajería). Proyecto de grado del Tecnólogo ADSO (SENA), desarrollo individual. El aplicativo **emite facturas** (numeración propia con resolución DIAN, sin XML UBL ni transmisión a la DIAN).

## Dónde está la documentación (DevAI)

Este repositorio solo contiene código. Toda la especificación vive en:

```
D:\Desarrollo\DevAI\APP-CafeSIGEV\
```

**Cargar contexto antes de escribir código** (principio DevAI: solo lo necesario, ~4.000 tokens iniciales):

```bash
# L0 — siempre
cat D:/Desarrollo/DevAI/APP-CafeSIGEV/Reglas-Tecnicas.md
# L1 — el módulo en el que trabajas
cat D:/Desarrollo/DevAI/APP-CafeSIGEV/{NN-COD-Modulo}/RT-{Modulo}.md
# L4 — la tarea (cada REQ trae su propio bloque `cat`)
cat D:/Desarrollo/DevAI/APP-CafeSIGEV/{NN-COD-Modulo}/Requerimientos/{COD}-REQ-001-{fecha}.md
# L2 — solo si la lógica de negocio es compleja
cat D:/Desarrollo/DevAI/APP-CafeSIGEV/{NN-COD-Modulo}/BR-{Modulo}.md
# L3 — solo con dependencia cruzada (✦ RT completo, ◇ solo §Interfaz Pública)
cat D:/Desarrollo/DevAI/APP-CafeSIGEV/Dependencias-Modulos.md
```

Plan de construcción y prompts por paso: `Fase3-Construccion/Plan-y-Prompts.md`. Esqueleto: `Fase3-Construccion/00-Esqueleto.md`. Esquema real de la BD: `MySQL/cafesigev-mysql.sql` (fuente de verdad; cualquier cambio de estructura va primero ahí, luego en el RT del módulo).

**Si el código propone un nombre distinto al del RT, gana el RT** — o se actualiza el RT primero, en la misma tarea.

## Stack

Java 21 · Jakarta EE 10 (`jakarta.servlet`) · Tomcat 10.1 · Servlets + JDBC + JSP/JSTL, MVC manual (Servlet → DAO → POJO → JSP). **Sin frameworks tipo Spring, sin JPA, sin CDI, sin JAX-RS.** MySQL 8.0.16+ (InnoDB; antes de 8.0.16 los `CHECK` no se aplican). NetBeans 25 · Maven (`mvnw`).

## Reglas que no se negocian

- `jakarta.servlet.*` para servlets, pero **`javax.sql.DataSource` y `javax.naming.*` siguen siendo `javax`**.
- **Conexión por JNDI** (`jdbc/cafesigev`, `java:comp/env/jdbc/cafesigev`) vía `ConexionBD`. Ninguna credencial en `.java`, `web.xml`, `context.xml` ni `.properties` del repositorio: el `<Resource>` con usuario y clave vive en el `conf/server.xml` de Tomcat.
- Con pool, `close()` devuelve la conexión: restablecer `setAutoCommit(true)` **antes de cerrar** en toda operación transaccional.
- `PreparedStatement` siempre; nunca concatenar SQL con datos del usuario.
- **Autorización por permiso, nunca por nombre de rol.** Los códigos del rol se cargan una vez al iniciar sesión (`PermisoDAO.codigosDeRol`) en `HttpSession` como `Set<String>`; filtro, servlets y JSP usan `tienePermiso("CODIGO")`.
- Toda ruta nueva se agrega a la lista de zonas de `01-USR-Usuarios/RT-Usuarios.md` §Observaciones Técnicas (única fuente de verdad) **en la misma tarea**. Una ruta no listada queda sin proteger.
- Todo dato obligatorio se valida en el navegador **y** en el servidor.
- Contenido de usuario (opiniones, mensajes, motivos) se escapa al renderizar: `<c:out>` o `fn:escapeXml`.
- Nada asociado a ventas/compras se elimina: se desactiva (`estado`).
- Totales, IVA e importes siempre calculados en el servidor y en `BigDecimal` (nunca `double`). El IVA sale **por diferencia** (`total - base`), no multiplicando.
- Los DAO transaccionales reciben la **misma `Connection`**; ninguno abre la suya dentro de una transacción (ver `VTA-REQ-001`: `tomarSiguienteConsecutivo()` va primero, con `SELECT ... FOR UPDATE`).
- El servidor y MySQL van en `America/Bogota`: las fechas son `DATETIME` sin zona.
- **Cada módulo termina con su documento de sustentación** (`{NN-COD-Modulo}/Sustentacion-{Modulo}.md` en DevAI), escrito en la misma tarea que el código: explica clase por clase qué hace y por qué, para quien no ha usado Java en años (sintaxis de Java 21 incluida), con defensas de seguridad, pruebas faltantes y preguntas probables. Modelo: `01-USR-Usuarios/Sustentacion-Usuarios.md`. Si cambias código de un módulo, actualiza su documento.
- Login: mensaje genérico ("Usuario o contraseña incorrectos") sin revelar si el correo existe; `request.changeSessionId()` al autenticar; sin permiso → 403, no 404.

## Nomenclatura

| Elemento | Convención |
|---|---|
| Paquete base | `com.cafesigev` (`util`, `filter`, `controller`, `dao`, `model`) |
| Tablas | snake_case, español, plural |
| POJO / DAO / Servlet | `Producto` / `ProductoDAO` / `ProductoController` |
| JSP | `WEB-INF/views/{modulo}/{accion}.jsp` |
| Commits | `feat(vta): ...`, `docs(opi): ...` (convención DevAI), directo a `main` |

`doGet` consulta/muestra; `doPost` registra/actualiza/procesa.

## Comandos

```bash
./mvnw clean package          # genera target/cafesigev.war
./mvnw test                   # pruebas unitarias (reglas de acceso)
```

Base de datos nueva: `mysql -u root -p < D:/Desarrollo/DevAI/APP-CafeSIGEV/MySQL/cafesigev-mysql.sql` (elimina y recrea `cafesigev`). El hash del administrador sembrado es un marcador; hay que generar uno real (ver README).

## Estado

Fase 3 (construcción). **Hecho:** paso 0 (esqueleto) y paso 1 (`USR-REQ-001`: login, auto-registro, CRUD de usuarios, matriz de permisos), verificados de punta a punta contra MySQL. `FAC-REQ-001` (resoluciones de facturación: servlet, DAO, JSP, filtro, menú y pruebas unitarias listos; falta probarlo contra MySQL; `/facturacion/empresa` aún sin implementar, fuera de este REQ). **Siguiente:** probar FAC contra MySQL → CAT → ETQ → FIN → PRO → CLI → INV → VTA → RPT → OPI/INS/MSG.

Cada ruta nueva se agrega en `ReglasAcceso` (filtro) **y** en la lista de `RT-Usuarios.md`; el menú (`layout/menu.jsp`) muestra cada opción según su permiso. `ReglasAccesoTest` debe seguir pasando. Si el tiempo aprieta se recorta desde MSG hacia atrás, **nunca FAC**.

Pendiente de definir: despliegue en EC2 (dónde vive MySQL, HTTPS, zona horaria de la instancia); no bloquea la construcción, solo cambia el `server.xml` de destino.

## Dónde va la conexión a la base

`D:\Desarrollo\apache-tomcat-10.1.57\conf\server.xml`, dentro de `<GlobalNamingResources>`: el `<Resource name="jdbc/cafesigev" ...>` (bloque completo en `README.md`). El driver `mysql-connector-j` va en `D:\Desarrollo\apache-tomcat-10.1.57\lib`. Reiniciar Tomcat tras editarlo.
