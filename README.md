# CaféSIGEV

Sistema de Gestión Empresarial de Ventas e Inventario — tienda de cafés tradición con capa social.
Proyecto de grado, Tecnólogo ADSO (SENA).

Java 21 · Jakarta EE 10 (Servlets + JDBC + JSP/JSTL) · Tomcat 10.1 · MySQL 8.0.16+ · Maven.

La especificación completa está en `D:\Desarrollo\DevAI\APP-CafeSIGEV\`.

## Levantarlo en una máquina nueva

Para saber qué carpetas copiar y qué no viaja con el código, ver `MIGRACION.md`.

### 1. Base de datos

```bash
mysql -u root -p < D:/Desarrollo/DevAI/APP-CafeSIGEV/MySQL/cafesigev-mysql.sql
```

Elimina y recrea `cafesigev`. Antes, comprobar `SELECT VERSION();` — con menos de 8.0.16 los `CHECK` no se aplican.

Crear el usuario de la aplicación (no `root`):

```sql
CREATE USER 'cafesigev_app'@'localhost' IDENTIFIED BY 'LA_CLAVE_REAL';
GRANT SELECT, INSERT, UPDATE, DELETE ON cafesigev.* TO 'cafesigev_app'@'localhost';
```

### 2. Contraseña del administrador

El script siembra `admin@cafesigev.com` con un hash marcador (`$2a$10$REEMPLAZAR_POR_HASH_REAL`): nadie puede entrar hasta reemplazarlo.

```powershell
.\mvnw.cmd -q compile
java -cp "target\classes;$env:USERPROFILE\.m2\repository\org\mindrot\jbcrypt\0.4\jbcrypt-0.4.jar" com.cafesigev.util.PasswordUtil MiClaveDeAdmin
```

(En Linux/macOS el separador del classpath es `:`.) Copiar el hash que imprime (empieza por `$2a$10$`) y:

```sql
UPDATE cafesigev.usuarios SET password_hash = '<hash>' WHERE email = 'admin@cafesigev.com';
```

### 3. Tomcat: el DataSource (`conf/server.xml`)

Dentro de `<GlobalNamingResources>`:

```xml
<Resource name="jdbc/cafesigev" auth="Container" type="javax.sql.DataSource"
          driverClassName="com.mysql.cj.jdbc.Driver"
          url="jdbc:mysql://localhost:3306/cafesigev?useUnicode=true&amp;characterEncoding=UTF-8&amp;serverTimezone=America/Bogota"
          username="cafesigev_app" password="LA_CLAVE_REAL"
          maxTotal="20" maxIdle="5" maxWaitMillis="10000"
          defaultAutoCommit="true" validationQuery="SELECT 1" testOnBorrow="true"/>
```

Ese archivo **no** se versiona. Con NetBeans, el `server.xml` es el de la instancia de Tomcat registrada en el IDE (Servicios → Servidores → Tomcat → Catalina Base), no el de la carpeta de instalación.

### 4. Driver MySQL en Tomcat

Copiar `mysql-connector-j-8.4.0.jar` (Maven Central, `com.mysql:mysql-connector-j`) a `$CATALINA_HOME/lib` (o `$CATALINA_BASE/lib`). No va en el WAR: el `<Resource>` es global y lo carga Tomcat.

### 5. Zona horaria

Servidor y MySQL en `America/Bogota`. Las columnas de fecha son `DATETIME` (sin zona); una instancia EC2 arranca en UTC y fecharía mal las facturas.

### 6. Compilar y desplegar

```bash
./mvnw clean package          # genera target/cafesigev.war
```

Desplegar el WAR en Tomcat 10.1 (o ejecutar desde NetBeans). Abrir `http://localhost:8080/cafesigev/`.

Si falta el DataSource, el log de arranque dice: *"No se encontró el DataSource jdbc/cafesigev. Revisa el `<Resource>` en conf/server.xml…"*.

## Estructura

```
src/main/java/com/cafesigev/
├── util/        ConexionBD, Autorizacion, PasswordUtil, ArranqueListener
├── filter/      AutenticacionFilter, ReglasAcceso (zonas de acceso)
├── controller/  Login, Registro, Inicio, Usuario, RolPermiso, Facturacion
├── dao/         UsuarioDAO, RolDAO, PermisoDAO, ResolucionDAO
├── model/       Usuario, Rol, Permiso, Resolucion
└── (util)       UsuarioValidador, ResolucionValidador
src/main/webapp/WEB-INF/views/   layout/, login.jsp, registro.jsp, inicio.jsp, usuarios/, facturacion/, error/
```

## Reglas que no se negocian

Ver `CLAUDE.md`. En corto: `javax` para JDBC/JNDI y `jakarta` para servlets; autorización por permiso y nunca por rol; `PreparedStatement` siempre; `autoCommit(true)` antes de cerrar una conexión transaccional; sin credenciales en el repositorio.

## Pruebas

```bash
./mvnw test    # reglas de acceso por zona (ReglasAccesoTest)
```
