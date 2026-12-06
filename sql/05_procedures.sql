-- PROYECTO FINAL UNIDAD 5
-- 5. procedures.sql

USE cine_db;

DROP PROCEDURE IF EXISTS sp_registrar_venta_dulceria;

DELIMITER //

CREATE PROCEDURE sp_registrar_venta_dulceria(
    IN p_id_cliente INT,
    IN p_id_empleado INT,
    IN p_metodo_pago VARCHAR(30),
    IN p_tarjeta_titular VARCHAR(100),
    IN p_tarjeta_ultimos4 CHAR(4),
    IN p_id_producto INT,
    IN p_cantidad INT,
    OUT p_id_venta INT,
    OUT p_total_venta DECIMAL(10,2)
)
BEGIN
    DECLARE v_precio DECIMAL(8,2);

    DECLARE EXIT HANDLER FOR SQLEXCEPTION
    BEGIN
        ROLLBACK;
        RESIGNAL;
    END;

    IF p_cantidad <= 0 THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'La cantidad debe ser mayor a cero.';
    END IF;

    SELECT precio INTO v_precio
    FROM productos
    WHERE id_producto = p_id_producto AND activo = TRUE;

    IF v_precio IS NULL THEN
        SIGNAL SQLSTATE '45000'
            SET MESSAGE_TEXT = 'Producto no encontrado o inactivo.';
    END IF;

    SET p_total_venta = v_precio * p_cantidad;

    START TRANSACTION;

    INSERT INTO ventas (
        id_cliente,
        id_empleado,
        metodo_pago,
        canal,
        tarjeta_titular,
        tarjeta_ultimos4,
        fecha_hora,
        total
    )
    VALUES (
        p_id_cliente,
        p_id_empleado,
        p_metodo_pago,
        'Dulceria',
        p_tarjeta_titular,
        p_tarjeta_ultimos4,
        NOW(),
        p_total_venta
    );

    SET p_id_venta = LAST_INSERT_ID();

    INSERT INTO detalle_venta_producto (id_venta, id_producto, cantidad, precio_unitario)
    VALUES (p_id_venta, p_id_producto, p_cantidad, v_precio);

    COMMIT;
END//

DELIMITER ;