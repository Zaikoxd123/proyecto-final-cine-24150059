# Sistema Web del Cine (cine_web)

Sistema de gestión para un cine: películas, funciones, salas, asientos, clientes, empleados, dulcería, ventas y boletos.
Stack: PHP puro + PDO, MySQL 8 y Tailwind CSS.

## Cómo levantarlo

### Laragon (recomendado)

1. Copia esta carpeta a `C:\laragon\www\` y asegúrate de que se llame **`cine_web`** (las rutas del código usan `/cine_web/...`).
2. Inicia Apache y MySQL en Laragon (se requiere **MySQL 8.0.16 o superior**).
3. Ejecuta los scripts de `sql/` **en este orden**, como usuario `root`:
   `01_schema.sql` → `02_seed.sql` → `03_users_roles.sql` → `04_triggers.sql` → `05_procedures.sql`
   ```
   mysql -u root -p < sql/01_schema.sql
   ```
   (repite con cada archivo, o impórtalos desde HeidiSQL).
   El `01_schema.sql` borra y recrea la base `cine_db`.
4. Abre `http://localhost/cine_web/`.

### XAMPP

Copia la carpeta a `C:\xampp\htdocs\cine_web` y sigue los mismos pasos 2 a 4. Las versiones de XAMPP con MariaDB no soportan la instrucción `SET DEFAULT ROLE ALL TO` de `03_users_roles.sql`; para ese caso usa una versión de XAMPP con MySQL 8 o ejecuta el proyecto en Laragon.

## Usuarios de prueba (login de la aplicación)

| Usuario  | Contraseña    | Puesto     | Rol MySQL | Permisos en la app                  |
|----------|---------------|------------|-----------|-------------------------------------|
| mcastro  | Gerente#2026  | Gerente    | admin     | Todo                                |
| operador | Operador#2026 | Operador   | operador  | Ver películas, taquilla (comprar boletos), dulcería (comprar) y reportes |
| evargas  | Auditor#2026  | Auditor    | auditor   | Ver películas (solo lectura) y reportes |

Para generar el hash de una nueva contraseña: `php utilities/01_generate_password.php "MiContraseña"`.

## Respaldos

El script `sql/06_backup.sh` genera un respaldo completo de `cine_db` (tablas, datos, triggers, procedimientos) con `mysqldump`
en `backups/cine_db_AAAAMMDD_HHMMSS.sql`, y borra los respaldos de más de 7 días.

1. Revisa `config/mysql-backup.cnf` (usuario `root` sin contraseña por defecto en Laragon). Si tu MySQL tiene contraseña, escríbela ahí.
2. Abre la **Terminal de Laragon** (o Git Bash) en la carpeta del proyecto y ejecuta:
   ```
   bash sql/06_backup.sh
   ```
   Si `mysqldump` no está en el PATH, indica su ruta (en Laragon: `C:\laragon\bin\mysql\mysql-8.x\bin\mysqldump.exe`, en XAMPP: `C:\xampp\mysql\bin\mysqldump.exe`):
   ```
   MYSQLDUMP="/c/laragon/bin/mysql/mysql-8.x/bin/mysqldump.exe" bash sql/06_backup.sh
   ```

La carpeta `backups/` tiene un `.htaccess` que impide descargar los respaldos desde el navegador.

### Respaldo automático

- **Windows:** Programador de tareas → nueva tarea diaria → acción: programa `bash.exe` (de Git o Laragon), argumentos
  `sql/06_backup.sh`, iniciar en la carpeta del proyecto.
- **Linux:** con `crontab -e`, por ejemplo todos los días a las 2:00 am:
  `0 2 * * * bash /ruta/a/cine_web/sql/06_backup.sh`

## Recuperación ante desastres

Casos: base borrada o dañada, datos eliminados por error, o servidor nuevo.

1. Asegúrate de que MySQL 8 esté encendido y de tener un respaldo en `backups/` (o cópialo ahí).
2. Revisa que `config/mysql-backup.cnf` tenga el usuario y la contraseña de `root` de ese servidor.
3. Ejecuta, desde la carpeta del proyecto:
   ```
   bash sql/07_restore.sh                       # usa el respaldo más reciente
   bash sql/07_restore.sh backups/ARCHIVO.sql   # o un respaldo específico
   ```
   El script pide confirmación (`s`) porque reemplaza la base `cine_db` actual. Después recrea los usuarios, roles y
   permisos (`03_users_roles.sql`) y los procedimientos (`05_procedures.sql`), porque los permisos no viajan dentro del respaldo de la base.
   Si `mysql` no está en el PATH, usa `MYSQL="/ruta/a/mysql.exe" bash sql/07_restore.sh`.
4. Verifica la recuperación:
   ```sql
   USE cine_db;
   SELECT COUNT(*) FROM empleados;
   SELECT COUNT(*) FROM ventas;
   SHOW TRIGGERS;
   SHOW PROCEDURE STATUS WHERE Db = 'cine_db';
   ```
5. Entra a `http://localhost/cine_web/` con un usuario de prueba y confirma que el login, el catálogo y los reportes funcionan.

Si no existe ningún respaldo, la base se reconstruye desde cero ejecutando `01_schema.sql` a `05_procedures.sql` (se pierden los datos agregados después del `02_seed.sql`).

## Tailwind CSS

Las vistas usan clases de Tailwind CSS. El archivo `assets/css/styles.css` ya viene generado con Tailwind v4 a partir de las clases
usadas en los archivos `.php` y es el único estilo que carga `includes/header.php` (no necesita internet).

Si agregas clases nuevas a las vistas, regéneralo con Node instalado: crea un archivo temporal `input.css` en la raíz con
`@import "tailwindcss";` y ejecuta

```
npx @tailwindcss/cli -i input.css -o assets/css/styles.css --minify
```

## Estructura

- `config/` conexión PDO por rol (`conectarSegunRol()`) y credenciales del respaldo (`mysql-backup.cnf`).
- `includes/` autenticación, helpers, header/footer y `forms/` (formularios reutilizables).
- `modules/` auth, peliculas, ventas y `reportes.php`.
- `sql/` esquema, datos, usuarios/roles, triggers, procedimientos y scripts de respaldo/restauración.
- `backups/` respaldos generados (protegida con `.htaccess`; los `.sql` no se suben a Git).
- `utilities/` generador de hashes de contraseña.
