USE cine_db;

-- Películas
INSERT INTO peliculas (titulo, sinopsis, genero, clasificacion, director, duracion_min, fecha_estreno, idioma_original, activa) VALUES
('Interestelar', 'Un grupo de exploradores viaja a través de un agujero de gusano en el espacio.', 'Ciencia Ficcion', 'B', 'Christopher Nolan', 169, '2014-11-07', 'Ingles', TRUE),
('El Viaje de Chihiro', 'Una niña queda atrapada en un mundo mágico de espíritus y criaturas.', 'Animacion', 'A', 'Hayao Miyazaki', 125, '2001-07-20', 'Japones', TRUE),
('Duna: Parte Dos', 'Paul Atreides se une a los Fremen para buscar venganza en Arrakis.', 'Aventura', 'B15', 'Denis Villeneuve', 166, '2024-03-01', 'Ingles', TRUE);

-- Salas
INSERT INTO salas (numero, tipo, capacidad) VALUES
(1, 'Tradicional', 6),
(2, 'VIP', 4),
(3, 'IMAX', 4);

-- Clientes
INSERT INTO clientes (nombre, apellidos, email, telefono, fecha_nacimiento, puntos) VALUES
('Ana', 'Lopez', 'ana.lopez@correo.com', '4491112233', '1999-05-14', 120),
('Carlos', 'Mendez', 'carlos.mendez@correo.com', '4492223344', '2001-09-22', 50),
('Valeria', 'Torres', 'valeria.torres@correo.com', '4493334455', '1997-01-10', 200);

-- Empleados
INSERT INTO empleados (nombre, apellidos, puesto, fecha_contratacion, activo, usuario, contrasena) VALUES
('Luis', 'Ramirez', 'Operador', '2025-02-01', TRUE, 'operador', '$2y$10$A2nDL8aT1mUITH.JIv34eOA0ya6eJLxBMh54mugIE6mxUa9o0XTdi'),
('Miguel', 'Castro', 'Gerente', '2024-08-10', TRUE, 'mcastro', '$2y$10$7tsHQJ1saGSz54vaCKW0Au9Q2g4ZbremPZ6g1gvfJpC.X3PwOtCsa'),
('Elena', 'Vargas', 'Auditor', '2025-06-01', TRUE, 'evargas', '$2y$10$hUfNfRnniPTjByI1fAo6wuh5qzGRdX3kwlrtN4M4gYBsH7xnfjAFW');

-- Productos
INSERT INTO productos (nombre, categoria, precio, stock, activo) VALUES
('Palomitas Grandes Mantequilla', 'Palomitas', 95.00, 79, TRUE),
('Refresco Grande Cola', 'Bebidas', 55.00, 99, TRUE),
('Nachos con Queso', 'Snacks', 85.00, 60, TRUE);

-- Funciones
INSERT INTO funciones (id_pelicula, id_sala, fecha_hora_inicio, fecha_hora_fin, precio_base, idioma, formato) VALUES
(1, 1, '2026-12-05 16:00:00', '2026-12-05 18:50:00', 80.00, 'Espanol', '2D'),
(2, 2, '2026-12-05 18:00:00', '2026-12-05 20:05:00', 140.00, 'Japones Sub', '2D'),
(3, 3, '2026-12-05 20:00:00', '2026-12-05 22:50:00', 165.00, 'Espanol', 'IMAX');

-- Asientos
INSERT INTO asientos (id_sala, fila, numero, tipo) VALUES
(1, 'A', 1, 'Estandar'),
(1, 'A', 2, 'Estandar'),
(1, 'A', 3, 'Estandar'),
(1, 'B', 1, 'Estandar'),
(1, 'B', 2, 'Estandar'),
(1, 'B', 3, 'Estandar'),
(2, 'A', 1, 'Reclinable'),
(2, 'A', 2, 'Reclinable'),
(2, 'B', 1, 'Reclinable'),
(2, 'B', 2, 'Reclinable'),
(3, 'A', 1, 'Estandar'),
(3, 'A', 2, 'Estandar'),
(3, 'B', 1, 'Estandar'),
(3, 'B', 2, 'Estandar');

-- Ventas
INSERT INTO ventas (id_cliente, id_empleado, metodo_pago, canal, fecha_hora, total) VALUES
(1, 1, 'Tarjeta', 'Taquilla', '2026-12-05 15:10:00', 160.00),
(2, 1, 'Efectivo', 'Dulceria', '2026-12-05 15:25:00', 150.00),
(NULL, 1, 'Efectivo', 'Taquilla', '2026-12-05 15:40:00', 330.00);

-- Boletos
INSERT INTO boletos (id_venta, id_funcion, id_asiento, tipo_boleto, precio) VALUES
(1, 1, 1, 'Adulto', 80.00),
(1, 1, 2, 'Adulto', 80.00),
(3, 3, 11, 'Adulto', 165.00),
(3, 3, 12, 'Adulto', 165.00);

-- Detalle venta producto
INSERT INTO detalle_venta_producto (id_venta, id_producto, cantidad, precio_unitario) VALUES
(2, 1, 1, 95.00),
(2, 2, 1, 55.00);
