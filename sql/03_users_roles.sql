-- PROYECTO FINAL UNIDAD 5
-- 3. users_roles.sql

USE cine_db;

-- 1. Crear roles
CREATE ROLE IF NOT EXISTS 'rol_admin_cine';
CREATE ROLE IF NOT EXISTS 'rol_operador_cine';
CREATE ROLE IF NOT EXISTS 'rol_auditor_cine';

-- 2. Asignar privilegios a los roles
GRANT ALL PRIVILEGES ON cine_db.* TO 'rol_admin_cine';

GRANT SELECT, INSERT, UPDATE ON cine_db.peliculas TO 'rol_operador_cine';
GRANT SELECT, INSERT, UPDATE ON cine_db.funciones TO 'rol_operador_cine';
GRANT SELECT, INSERT, UPDATE ON cine_db.clientes TO 'rol_operador_cine';
GRANT SELECT, INSERT, UPDATE ON cine_db.productos TO 'rol_operador_cine';
GRANT SELECT, INSERT, UPDATE ON cine_db.ventas TO 'rol_operador_cine';
GRANT SELECT, INSERT, UPDATE ON cine_db.boletos TO 'rol_operador_cine';
GRANT SELECT, INSERT, UPDATE ON cine_db.detalle_venta_producto TO 'rol_operador_cine';
GRANT SELECT ON cine_db.salas TO 'rol_operador_cine';
GRANT SELECT ON cine_db.asientos TO 'rol_operador_cine';
GRANT SELECT ON cine_db.empleados TO 'rol_operador_cine';

GRANT SELECT ON cine_db.* TO 'rol_auditor_cine';

-- 3. Crear usuarios de conexión
CREATE USER IF NOT EXISTS 'cine_admin'@'localhost' IDENTIFIED BY 'AdminCine#2026';
CREATE USER IF NOT EXISTS 'cine_operador'@'localhost' IDENTIFIED BY 'OperadorCine#2026';
CREATE USER IF NOT EXISTS 'cine_auditor'@'localhost' IDENTIFIED BY 'AuditorCine#2026';
CREATE USER IF NOT EXISTS 'app_login'@'localhost' IDENTIFIED BY 'AppLogin#2026';
CREATE USER IF NOT EXISTS 'trigger_runner'@'localhost' IDENTIFIED BY 'TriggerRunner#2026';

-- 4. Asignar roles a usuarios
GRANT 'rol_admin_cine' TO 'cine_admin'@'localhost';
GRANT 'rol_operador_cine' TO 'cine_operador'@'localhost';
GRANT 'rol_auditor_cine' TO 'cine_auditor'@'localhost';

-- Permisos mínimos para app_login
GRANT SELECT ON cine_db.empleados TO 'app_login'@'localhost';

-- Los permisos EXECUTE de operador y auditor se otorgan por procedimiento
-- al final de 05_procedures.sql (los procedimientos aun no existen aqui).

-- Permisos para trigger_runner (usuario DEFINER de los triggers)
GRANT SELECT, INSERT, UPDATE, TRIGGER ON cine_db.* TO 'trigger_runner'@'localhost';

-- Activar roles por defecto al iniciar sesión
SET DEFAULT ROLE ALL TO
    'cine_admin'@'localhost',
    'cine_operador'@'localhost',
    'cine_auditor'@'localhost';

FLUSH PRIVILEGES;