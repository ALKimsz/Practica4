-- Práctica programada 4 - SC-502
-- Script de instalación: base de datos y tablas categorias y productos
-- Uso: mysql -u root -p < sql/instalacion.sql

CREATE DATABASE IF NOT EXISTS productos_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE productos_db;

CREATE TABLE IF NOT EXISTS categorias (
  id     INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB;

-- Cada producto pertenece a una categoría (1 categoría : N productos).
-- ON DELETE RESTRICT impide borrar una categoría que tenga productos.
CREATE TABLE IF NOT EXISTS productos (
  id           INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  nombre       VARCHAR(100)  NOT NULL,
  precio       DECIMAL(12,2) NOT NULL,
  existencias  INT           NOT NULL,
  categoria_id INT           NOT NULL,
  CONSTRAINT fk_productos_categoria FOREIGN KEY (categoria_id)
    REFERENCES categorias (id) ON DELETE RESTRICT,
  CONSTRAINT chk_precio CHECK (precio >= 0),
  CONSTRAINT chk_existencias CHECK (existencias >= 0)
) ENGINE=InnoDB;

-- Datos de prueba
INSERT IGNORE INTO categorias (id, nombre) VALUES
  (1, 'Bebidas'),
  (2, 'Uso diario'),
  (3, 'Limpieza');

INSERT IGNORE INTO productos (id, nombre, precio, existencias, categoria_id) VALUES
  (1, 'Café molido 500 g', 3500.00, 40, 2),
  (2, 'Jugo de naranja 1 L', 1850.50, 25, 1);
