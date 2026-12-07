-- Base de datos para el Sistema POS Básico
-- Motor: MySQL / MariaDB (compatible con XAMPP / Laragon)

SET NAMES utf8mb4;

CREATE DATABASE IF NOT EXISTS sistema_pos_basico
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE sistema_pos_basico;

-- Tabla de inventario de productos
CREATE TABLE IF NOT EXISTS productos (
    id INT AUTO_INCREMENT PRIMARY KEY,
    codigo VARCHAR(20) NOT NULL UNIQUE,
    nombre VARCHAR(120) NOT NULL,
    precio DECIMAL(10, 2) NOT NULL,
    stock INT NOT NULL DEFAULT 0,
    creado_en TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Tabla de encabezado de facturas / ventas
CREATE TABLE IF NOT EXISTS ventas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    factura VARCHAR(20) NOT NULL UNIQUE,
    fecha DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    subtotal DECIMAL(10, 2) NOT NULL,
    iva DECIMAL(10, 2) NOT NULL,
    total DECIMAL(10, 2) NOT NULL,
    efectivo DECIMAL(10, 2) NOT NULL,
    cambio DECIMAL(10, 2) NOT NULL
) ENGINE=InnoDB;

-- Tabla de detalle de cada venta
CREATE TABLE IF NOT EXISTS detalle_ventas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    venta_id INT NOT NULL,
    producto_id INT NULL,
    nombre_producto VARCHAR(120) NOT NULL,
    precio_unitario DECIMAL(10, 2) NOT NULL,
    cantidad INT NOT NULL,
    subtotal DECIMAL(10, 2) NOT NULL,
    CONSTRAINT fk_detalle_venta
        FOREIGN KEY (venta_id) REFERENCES ventas(id)
        ON DELETE CASCADE,
    CONSTRAINT fk_detalle_producto
        FOREIGN KEY (producto_id) REFERENCES productos(id)
        ON DELETE SET NULL
) ENGINE=InnoDB;

-- Datos iniciales de ejemplo (solo se insertan si no existen)
INSERT IGNORE INTO productos (codigo, nombre, precio, stock) VALUES
('P001', 'Café Americano 8oz', 3500.00, 25),
('P002', 'Croissant de Mantequilla', 4200.00, 15),
('P003', 'Jugo Natural Naranja', 5000.00, 18),
('P004', 'Sándwich Jamón y Queso', 8500.00, 10),
('P005', 'Botella de Agua 600ml', 2500.00, 40),
('P006', 'Torta de Chocolate', 6500.00, 8);
