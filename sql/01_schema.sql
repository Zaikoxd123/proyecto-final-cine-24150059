-- 1. schema.sql

DROP DATABASE IF EXISTS cine_db;

CREATE DATABASE IF NOT EXISTS cine_db
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE cine_db;

-- 1. Películas
CREATE TABLE peliculas (
    id_pelicula INT AUTO_INCREMENT PRIMARY KEY,
    titulo VARCHAR(150) NOT NULL,
    sinopsis TEXT NULL,
    genero VARCHAR(50) NOT NULL,
    clasificacion VARCHAR(5) NOT NULL,
    director VARCHAR(100) NULL,
    duracion_min INT NOT NULL,
    fecha_estreno DATE NULL,
    idioma_original VARCHAR(50) NULL,
    activa BOOLEAN NOT NULL DEFAULT TRUE,
    CONSTRAINT chk_peliculas_duracion CHECK (duracion_min > 0),
    INDEX idx_peliculas_titulo (titulo)
);

-- 2. Salas
CREATE TABLE salas (
    id_sala INT AUTO_INCREMENT PRIMARY KEY,
    numero INT NOT NULL,
    tipo VARCHAR(30) NOT NULL,
    capacidad INT NOT NULL,
    CONSTRAINT uq_salas_numero UNIQUE (numero),
    CONSTRAINT chk_salas_capacidad CHECK (capacidad > 0)
);

-- 3. Clientes
CREATE TABLE clientes (
    id_cliente INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    apellidos VARCHAR(100) NOT NULL,
    email VARCHAR(120) NULL,
    telefono VARCHAR(20) NULL,
    fecha_nacimiento DATE NULL,
    puntos INT NOT NULL DEFAULT 0,
    fecha_registro DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT uq_clientes_email UNIQUE (email),
    CONSTRAINT chk_clientes_puntos CHECK (puntos >= 0)
);

-- 4. Empleados
CREATE TABLE empleados (
    id_empleado INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    apellidos VARCHAR(100) NOT NULL,
    puesto VARCHAR(50) NULL,
    fecha_contratacion DATE NULL,
    activo BOOLEAN NOT NULL DEFAULT TRUE,
    usuario VARCHAR(30) NOT NULL,
    contrasena VARCHAR(255) NOT NULL,
    CONSTRAINT uq_empleados_usuario UNIQUE (usuario)
);

-- 5. Productos (dulcería)
CREATE TABLE productos (
    id_producto INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    categoria VARCHAR(50) NOT NULL,
    precio DECIMAL(8,2) NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    activo BOOLEAN NOT NULL DEFAULT TRUE,
    CONSTRAINT chk_productos_precio CHECK (precio >= 0),
    CONSTRAINT chk_productos_stock CHECK (stock >= 0),
    INDEX idx_productos_categoria (categoria)
);

-- 6. Funciones
CREATE TABLE funciones (
    id_funcion INT AUTO_INCREMENT PRIMARY KEY,
    id_pelicula INT NOT NULL,
    id_sala INT NOT NULL,
    fecha_hora_inicio DATETIME NOT NULL,
    fecha_hora_fin DATETIME NOT NULL,
    precio_base DECIMAL(8,2) NOT NULL,
    idioma VARCHAR(30) NULL,
    formato VARCHAR(10) NULL,
    CONSTRAINT chk_funciones_horario CHECK (fecha_hora_fin > fecha_hora_inicio),
    CONSTRAINT chk_funciones_precio CHECK (precio_base >= 0),
    CONSTRAINT fk_funciones_pelicula
        FOREIGN KEY (id_pelicula) REFERENCES peliculas(id_pelicula)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_funciones_sala
        FOREIGN KEY (id_sala) REFERENCES salas(id_sala)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_funciones_inicio (fecha_hora_inicio)
);

-- 7. Asientos
CREATE TABLE asientos (
    id_asiento INT AUTO_INCREMENT PRIMARY KEY,
    id_sala INT NOT NULL,
    fila CHAR(2) NOT NULL,
    numero INT NOT NULL,
    tipo VARCHAR(20) NULL,
    CONSTRAINT uq_asientos_sala_fila_num UNIQUE (id_sala, fila, numero),
    CONSTRAINT chk_asientos_numero CHECK (numero > 0),
    CONSTRAINT fk_asientos_sala
        FOREIGN KEY (id_sala) REFERENCES salas(id_sala)
        ON DELETE CASCADE ON UPDATE CASCADE
);

-- 8. Ventas
CREATE TABLE ventas (
    id_venta INT AUTO_INCREMENT PRIMARY KEY,
    id_cliente INT NULL,
    id_empleado INT NOT NULL,
    metodo_pago VARCHAR(30) NOT NULL,
    canal VARCHAR(20) NULL,
    tarjeta_titular VARCHAR(100) NULL,
    tarjeta_ultimos4 CHAR(4) NULL,
    fecha_hora DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    total DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    CONSTRAINT chk_ventas_total CHECK (total >= 0),
    CONSTRAINT fk_ventas_cliente
        FOREIGN KEY (id_cliente) REFERENCES clientes(id_cliente)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_ventas_empleado
        FOREIGN KEY (id_empleado) REFERENCES empleados(id_empleado)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    INDEX idx_ventas_fecha (fecha_hora)
);

-- 9. Boletos
CREATE TABLE boletos (
    id_boleto INT AUTO_INCREMENT PRIMARY KEY,
    id_venta INT NOT NULL,
    id_funcion INT NOT NULL,
    id_asiento INT NOT NULL,
    tipo_boleto VARCHAR(20) NULL,
    precio DECIMAL(8,2) NOT NULL,
    CONSTRAINT uq_boletos_funcion_asiento UNIQUE (id_funcion, id_asiento),
    CONSTRAINT chk_boletos_precio CHECK (precio >= 0),
    CONSTRAINT fk_boletos_venta
        FOREIGN KEY (id_venta) REFERENCES ventas(id_venta)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_boletos_funcion
        FOREIGN KEY (id_funcion) REFERENCES funciones(id_funcion)
        ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT fk_boletos_asiento
        FOREIGN KEY (id_asiento) REFERENCES asientos(id_asiento)
        ON DELETE RESTRICT ON UPDATE CASCADE
);

-- 10. Detalle venta producto
CREATE TABLE detalle_venta_producto (
    id_detalle INT AUTO_INCREMENT PRIMARY KEY,
    id_venta INT NOT NULL,
    id_producto INT NOT NULL,
    cantidad INT NOT NULL,
    precio_unitario DECIMAL(8,2) NOT NULL,
    CONSTRAINT chk_detalle_cantidad CHECK (cantidad > 0),
    CONSTRAINT chk_detalle_precio CHECK (precio_unitario >= 0),
    CONSTRAINT fk_detalle_venta
        FOREIGN KEY (id_venta) REFERENCES ventas(id_venta)
        ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_detalle_producto
        FOREIGN KEY (id_producto) REFERENCES productos(id_producto)
        ON DELETE RESTRICT ON UPDATE CASCADE
);

-- 11. Auditoria
CREATE TABLE auditoria_sistema (
    id_auditoria INT AUTO_INCREMENT PRIMARY KEY,
    tabla_afectada VARCHAR(50) NOT NULL,
    accion VARCHAR(20) NOT NULL,
    id_registro INT NOT NULL,
    detalle VARCHAR(255) NOT NULL,
    fecha_evento DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);
