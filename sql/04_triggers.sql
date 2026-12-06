-- PROYECTO FINAL UNIDAD 5
-- 4. triggers.sql

USE cine_db;

-- La tabla auditoria_sistema se crea en 01_schema.sql

DROP TRIGGER IF EXISTS trg_descontar_stock_producto;
DROP TRIGGER IF EXISTS trg_devolver_stock_detalle;
DROP TRIGGER IF EXISTS trg_auditar_cambio_producto;

DELIMITER //

-- 1. Descuenta stock al insertar un producto vendido y valida disponibilidad
CREATE DEFINER = 'trigger_runner'@'localhost' TRIGGER trg_descontar_stock_producto
BEFORE INSERT ON detalle_venta_producto
FOR EACH ROW
BEGIN
    DECLARE v_stock_actual INT;

    SELECT stock INTO v_stock_actual
    FROM productos
    WHERE id_producto = NEW.id_producto;

    IF v_stock_actual IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'El producto no existe en el catalogo.';
    END IF;

    IF v_stock_actual < NEW.cantidad THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Stock insuficiente para completar la venta.';
    END IF;

    UPDATE productos
    SET stock = stock - NEW.cantidad
    WHERE id_producto = NEW.id_producto;
END//

-- 2. Devuelve stock al eliminar/cancelar una linea de detalle_venta_producto
CREATE DEFINER = 'trigger_runner'@'localhost' TRIGGER trg_devolver_stock_detalle
AFTER DELETE ON detalle_venta_producto
FOR EACH ROW
BEGIN
    UPDATE productos
    SET stock = stock + OLD.cantidad
    WHERE id_producto = OLD.id_producto;

    INSERT INTO auditoria_sistema (tabla_afectada, accion, id_registro, detalle)
    VALUES (
        'detalle_venta_producto',
        'DELETE',
        OLD.id_detalle,
        CONCAT('Devolucion de ', OLD.cantidad, ' unidades del producto ID ', OLD.id_producto, ' en venta ID ', OLD.id_venta)
    );
END//

-- 3. Audita cambios de precio o stock en productos
CREATE DEFINER = 'trigger_runner'@'localhost' TRIGGER trg_auditar_cambio_producto
AFTER UPDATE ON productos
FOR EACH ROW
BEGIN
    IF OLD.precio <> NEW.precio OR OLD.stock <> NEW.stock THEN
        INSERT INTO auditoria_sistema (tabla_afectada, accion, id_registro, detalle)
        VALUES (
            'productos',
            'UPDATE',
            NEW.id_producto,
            CONCAT(
                'Producto ', NEW.nombre,
                ' | Precio: ', OLD.precio, ' -> ', NEW.precio,
                ' | Stock: ', OLD.stock, ' -> ', NEW.stock
            )
        );
    END IF;
END//

DELIMITER ;