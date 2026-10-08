# Mover CaféSIGEV a otro equipo

Estado documentado el 2026-10-07. Los pasos de instalación detallados (BD, DataSource, driver, zona horaria) están en `README.md`; este archivo cubre **qué hay que llevarse** y **qué no viaja con el código**.

## 1. Qué copiar

El proyecto **no es un repositorio git**, así que no hay `git clone` que lo traiga todo. Hay que copiar a mano estas dos carpetas conservando las rutas (o ajustar las rutas de `CLAUDE.md` si cambian):

| Carpeta | Contenido | Obligatoria |
|---|---|---|
| `D:\Desarrollo\ADSO_Tiendavirtual\Cafe-tales\` | Código (`src/`, `pom.xml`, `mvnw`, `README.md`, `CLAUDE.md`, este archivo). `target/` se puede omitir: se regenera con `./mvnw clean package`. | Sí |
| `D:\Desarrollo\DevAI\APP-CafeSIGEV\` | Toda la especificación: `Reglas-Tecnicas.md`, un RT/BR/Sustentación por módulo, `Dependencias-Modulos.md`, `Fase3-Construccion/`, y **`MySQL/cafesigev-mysql.sql` (fuente de verdad del esquema)**. | Sí |

Recomendación: inicializar git en ambas carpetas antes de mover (`git init` + commit) o, al menos, comprimirlas en un `.zip`. Sin git no hay historial ni forma de ver qué cambió. El `.gitignore` del proyecto ya existe.

## 2. Qué NO viaja con el código (hay que rehacerlo)

1. **Credenciales y `server.xml` de Tomcat.** El `<Resource name="jdbc/cafesigev">` con usuario y clave vive en `conf/server.xml` de Tomcat, fuera del repositorio. Bloque en `README.md` §3. Con NetBeans, es el `server.xml` de la instancia (Catalina Base), no el de la carpeta de instalación.
2. **Datos de la base.** El script `.sql` recrea el esquema y siembra datos base, pero **no** los usuarios/resoluciones que hayas creado probando. Si quieres conservarlos: `mysqldump -u root -p cafesigev > respaldo.sql` en el equipo viejo y restaurarlo en el nuevo (después del script de esquema, o en lugar de él).
3. **Hash real del administrador.** El script siembra un marcador; ver `README.md` §2.
4. **Usuario `cafesigev_app` de MySQL** y su clave (`README.md` §1).
5. **Driver `mysql-connector-j`** en `lib/` de Tomcat (`README.md` §4).
6. **Dependencias Maven** (`~/.m2`): se descargan solas con `./mvnw`; hace falta internet la primera vez.
7. **Configuración de Claude Code:** `~/.claude/` (CLAUDE.md global, skills como graphify) y la memoria del proyecto en `~/.claude/projects/...`. Son opcionales para compilar, pero sin ellos se pierde el contexto de trabajo con el asistente.

## 3. Versiones requeridas

| Pieza | Versión |
|---|---|
| JDK | 21 |
| Tomcat | 10.1.x (en este equipo: 10.1.57, en `D:\Desarrollo\apache-tomcat-10.1.57`) |
| MySQL | 8.0.16 o superior (antes, los `CHECK` no se aplican) |
| Driver | `mysql-connector-j` 8.4.0 |
| NetBeans | 25 (opcional) |
| Maven | wrapper incluido (`mvnw`) |
| Zona horaria | `America/Bogota` en servidor y MySQL |

## 4. Orden de instalación en el equipo nuevo

1. Instalar JDK 21, MySQL 8, Tomcat 10.1 (y NetBeans si se usa).
2. Copiar las dos carpetas de la sección 1.
3. Ejecutar el script SQL, crear `cafesigev_app`, poner el hash del admin (`README.md` §1–2).
4. Editar `server.xml`, copiar el driver, reiniciar Tomcat (`README.md` §3–4).
5. `./mvnw clean package` y desplegar `target/cafesigev.war`.

## 5. Verificación posterior a la mudanza

- `./mvnw test` → debe terminar sin fallos (en el equipo viejo pasaba: `ReglasAccesoTest`, `UsuarioValidadorTest`, `ResolucionValidadorTest`).
- `http://localhost:8080/cafesigev/` carga el login.
- Entrar como `admin@cafesigev.com`; el menú debe mostrar Usuarios, Roles y permisos, Resoluciones.
- Como Vendedor, `/facturacion/resoluciones` debe dar 403.

## 6. Estado del proyecto al momento de mudar

| Paso | Estado |
|---|---|
| 0 Esqueleto | Hecho |
| 1 `USR-REQ-001` (login, registro, CRUD usuarios, permisos) | Hecho, verificado contra MySQL |
| 2 `FAC-REQ-001` (resoluciones de facturación) | **Código listo** (servlet, DAO, validador, JSP, filtro, menú, pruebas unitarias). **Falta probarlo contra MySQL** (CA-1 a CA-7 de `FAC-REQ-001`). Estado en DevAI: 🔧 Implementado |
| `/facturacion/empresa` (`EMP_ADMINISTRAR`) | En el filtro y en el RT, **sin servlet ni JSP**; fuera de `FAC-REQ-001` |
| `tomarSiguienteConsecutivo()` | Se implementa en `FAC-REQ-002` junto con la venta |
| Siguientes | CAT → ETQ → FIN → PRO → CLI → INV → VTA → RPT → OPI/INS/MSG |
| Despliegue EC2 | Sin definir (MySQL, HTTPS, zona horaria); solo cambia el `server.xml` de destino |

Primer paso al retomar: levantar el entorno, probar FAC contra MySQL y luego avanzar con CAT.

## 7. Problemas conocidos de este equipo

- Bajo memoria, comandos Bash largos (`mvnw`, `find`) se colgaron o el sistema los terminó. `mvnw.cmd` desde PowerShell funcionó bien.
