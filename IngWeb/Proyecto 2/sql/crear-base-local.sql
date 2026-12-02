-- ============================================================
-- Crear la base de datos en un MySQL local (XAMPP/WAMP/MariaDB).
-- En InfinityFree NO se ejecuta: la base ya viene creada desde el panel.
-- ============================================================

CREATE DATABASE IF NOT EXISTS mipedido_db
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE mipedido_db;

-- ============================================================
-- MiPedido · Restaurante MaLu
-- Esquema de la base de datos (MySQL / MariaDB)
--
-- Importar en phpMyAdmin DESPUÉS de seleccionar la base de datos.
-- En InfinityFree la base ya existe (if0_..._mipedido), por eso este
-- archivo no ejecuta CREATE DATABASE ni USE.
-- ============================================================

SET NAMES utf8mb4;

DROP TABLE IF EXISTS recordar_sesiones;
DROP TABLE IF EXISTS facturas;
DROP TABLE IF EXISTS pedido_detalle;
DROP TABLE IF EXISTS pedidos;
DROP TABLE IF EXISTS productos;
DROP TABLE IF EXISTS subcategorias;
DROP TABLE IF EXISTS categorias;
DROP TABLE IF EXISTS mesas;
DROP TABLE IF EXISTS equipo;
DROP TABLE IF EXISTS usuarios;
DROP TABLE IF EXISTS secciones;

-- ------------------------------------------------------------
-- Secciones del restaurante (Restaurante, Bar, ...)
-- ------------------------------------------------------------
CREATE TABLE secciones (
  id_seccion INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(80) NOT NULL UNIQUE,
  estado ENUM('activa', 'inactiva') NOT NULL DEFAULT 'activa'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Usuarios del sistema (login y roles)
-- ------------------------------------------------------------
CREATE TABLE usuarios (
  id_usuario INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(120) NOT NULL,
  cedula VARCHAR(20) NOT NULL UNIQUE,
  carrera VARCHAR(120) NOT NULL,
  email VARCHAR(120) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  rol ENUM('gerente', 'supervisor', 'cashier', 'comandas') NOT NULL,
  id_seccion INT UNSIGNED NULL,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  CONSTRAINT fk_usuario_seccion FOREIGN KEY (id_seccion)
    REFERENCES secciones(id_seccion)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Integrantes del equipo de desarrollo (página Sobre nosotros)
-- ------------------------------------------------------------
CREATE TABLE equipo (
  id_integrante INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  nombre VARCHAR(120) NOT NULL,
  cedula VARCHAR(20) NOT NULL UNIQUE,
  carrera VARCHAR(120) NOT NULL,
  rol VARCHAR(80) NOT NULL,
  resumen VARCHAR(500) NOT NULL,
  foto VARCHAR(120) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Categorías y subcategorías del menú
-- ------------------------------------------------------------
CREATE TABLE categorias (
  id_categoria INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_seccion INT UNSIGNED NOT NULL,
  nombre VARCHAR(80) NOT NULL,
  UNIQUE KEY uq_categoria (id_seccion, nombre),
  CONSTRAINT fk_categoria_seccion FOREIGN KEY (id_seccion)
    REFERENCES secciones(id_seccion)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE subcategorias (
  id_subcategoria INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_categoria INT UNSIGNED NOT NULL,
  nombre VARCHAR(80) NOT NULL,
  UNIQUE KEY uq_subcategoria (id_categoria, nombre),
  CONSTRAINT fk_subcategoria_categoria FOREIGN KEY (id_categoria)
    REFERENCES categorias(id_categoria)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Productos (platos y bebidas)
-- ------------------------------------------------------------
CREATE TABLE productos (
  id_producto INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_subcategoria INT UNSIGNED NOT NULL,
  nombre VARCHAR(120) NOT NULL,
  precio DECIMAL(10, 2) NOT NULL,
  stock INT NOT NULL DEFAULT 0,
  emoji VARCHAR(16) NOT NULL DEFAULT '',
  mas_vendido TINYINT(1) NOT NULL DEFAULT 0,
  activo TINYINT(1) NOT NULL DEFAULT 1,
  CONSTRAINT fk_producto_subcategoria FOREIGN KEY (id_subcategoria)
    REFERENCES subcategorias(id_subcategoria),
  CONSTRAINT chk_producto_precio CHECK (precio >= 0),
  CONSTRAINT chk_producto_stock CHECK (stock >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Mesas del salón
-- ------------------------------------------------------------
CREATE TABLE mesas (
  id_mesa INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  numero INT NOT NULL UNIQUE,
  capacidad INT NOT NULL,
  estado ENUM('libre', 'ocupada') NOT NULL DEFAULT 'libre'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Pedidos (cabecera)
-- ------------------------------------------------------------
CREATE TABLE pedidos (
  id_pedido INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  origen ENUM('mostrador', 'mesa') NOT NULL,
  id_mesa INT UNSIGNED NULL,
  comensal VARCHAR(20) NULL,
  id_usuario INT UNSIGNED NOT NULL,
  id_seccion INT UNSIGNED NOT NULL,
  estado ENUM('pendiente', 'en_preparacion', 'listo', 'entregado', 'cancelado')
    NOT NULL DEFAULT 'pendiente',
  nota VARCHAR(255) NULL,
  metodo_pago ENUM('efectivo', 'yappy', 'tarjeta') NULL,
  total DECIMAL(10, 2) NOT NULL DEFAULT 0,
  cobrado TINYINT(1) NOT NULL DEFAULT 0,
  fecha_hora DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_pedido_mesa FOREIGN KEY (id_mesa) REFERENCES mesas(id_mesa),
  CONSTRAINT fk_pedido_usuario FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario),
  CONSTRAINT fk_pedido_seccion FOREIGN KEY (id_seccion) REFERENCES secciones(id_seccion),
  INDEX idx_pedido_cobro (id_seccion, cobrado, fecha_hora),
  INDEX idx_pedido_estado (estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Detalle del pedido (una fila por producto)
-- ------------------------------------------------------------
CREATE TABLE pedido_detalle (
  id_detalle INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_pedido INT UNSIGNED NOT NULL,
  id_producto INT UNSIGNED NOT NULL,
  cantidad INT NOT NULL,
  precio DECIMAL(10, 2) NOT NULL,
  preparado TINYINT(1) NOT NULL DEFAULT 0,
  CONSTRAINT fk_detalle_pedido FOREIGN KEY (id_pedido)
    REFERENCES pedidos(id_pedido) ON DELETE CASCADE,
  CONSTRAINT fk_detalle_producto FOREIGN KEY (id_producto)
    REFERENCES productos(id_producto),
  CONSTRAINT chk_detalle_cantidad CHECK (cantidad > 0),
  INDEX idx_detalle_pedido (id_pedido)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Facturas emitidas
-- ------------------------------------------------------------
CREATE TABLE facturas (
  id_factura INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_pedido INT UNSIGNED NOT NULL UNIQUE,
  total DECIMAL(10, 2) NOT NULL,
  metodo_pago ENUM('efectivo', 'yappy', 'tarjeta') NOT NULL,
  fecha_hora DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_factura_pedido FOREIGN KEY (id_pedido)
    REFERENCES pedidos(id_pedido),
  INDEX idx_factura_fecha (fecha_hora)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------
-- Tokens de la cookie "recordarme"
-- ------------------------------------------------------------
CREATE TABLE recordar_sesiones (
  id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  id_usuario INT UNSIGNED NOT NULL,
  selector CHAR(24) NOT NULL UNIQUE,
  validador_hash CHAR(64) NOT NULL,
  expira DATETIME NOT NULL,
  creado DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_recuerdo_usuario FOREIGN KEY (id_usuario)
    REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
  INDEX idx_recuerdo_expira (expira)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Datos iniciales
-- ============================================================

INSERT INTO secciones (nombre) VALUES ('Restaurante'), ('Bar');

-- Contraseña de todos los usuarios de prueba: Malu2026*
INSERT INTO usuarios (nombre, cedula, carrera, email, password_hash, rol, id_seccion) VALUES
  ('Carlos Mendoza', '8-101-0001', 'Lic. en Administración', 'gerente@malu.com',
   '$2y$10$OEUC4v2aVW3iHCs5HP147OcnYSUNhB8Zwk/U2a96lAM2zcOeTOhLq', 'gerente', NULL),
  ('Laura Castillo', '8-101-0002', 'Lic. en Administración', 'supervisor@malu.com',
   '$2y$10$j9Jhd..Yl5RQLjptcuimUeg5CbeJMzmfv6QqnqNGZ1pLm5/FuJWle', 'supervisor', NULL),
  ('Ana Martínez', '8-101-0003', 'Técnico en Turismo', 'ana@malu.com',
   '$2y$10$NemsZP7UoRL1Qw8j6WwQne5cSKIdwSagAjE0.P3ishRHiMhQUqQtO', 'cashier', 1),
  ('José Rodríguez', '8-101-0004', 'Técnico en Turismo', 'jose@malu.com',
   '$2y$10$.iXcBAC44BIhrVhIxjE3q.jKdiBuiU.bOe4o/jDUEIPRJKODP19Qa', 'cashier', 1),
  ('Luis Fernández', '8-101-0005', 'Técnico en Turismo', 'luis@malu.com',
   '$2y$10$KWWpvOu87fO9pb0grD6ag.VeQqu7Q85oNYOZMCLrmR5mw3ActdLQq', 'cashier', 2),
  ('Marta González', '8-101-0006', 'Técnico en Gastronomía', 'cocina@malu.com',
   '$2y$10$SnIiATYhFzLxKvwf2tZbz.Xk5d9DWeqp9Ub9gS5evxh7oh285mRHO', 'comandas', NULL);

INSERT INTO equipo (nombre, cedula, carrera, rol, resumen, foto) VALUES
  ('Remarchuk, Aaron', '8-1042-134', 'Lic. en Ingeniería de Sistemas', 'Desarrollador',
   'Responsable del modelado de la base de datos y de la lógica de pedidos.', 'aaron.png'),
  ('Gonzalez, Jaziel', '8-1035-1694', 'Lic. en Ingeniería de Sistemas', 'Desarrollador',
   'Encargado de la autenticación, las sesiones y las cookies del sistema.', 'jaziel.jpeg'),
  ('Kakiyama, Kevin', '8-1025-1743', 'Lic. en Ingeniería de Sistemas', 'Desarrolladora',
   'Diseñó la interfaz de los módulos de pedidos y comandas.', 'kaki.png'),
  ('Cortez, Rogelin', '9-766-2330', 'Lic. en Ingeniería de Sistemas', 'Desarrollador',
   'Implementó el módulo de inventario y el servicio web de productos.', 'rogel.jpeg'),
  ('Betancourt, Rudymar', '20-70-8383', 'Lic. en Ingeniería de Sistemas', 'Desarrolladora',
   'Documentó el sistema y coordinó las pruebas de los módulos.', 'ruth.jpeg');

INSERT INTO categorias (id_seccion, nombre) VALUES
  (1, 'Entradas'),
  (1, 'Platos fuertes'),
  (1, 'Postres'),
  (1, 'Bebidas sin alcohol'),
  (2, 'Cócteles'),
  (2, 'Cervezas'),
  (2, 'Vinos');

INSERT INTO subcategorias (id_categoria, nombre) VALUES
  (1, 'Bocadillos'),
  (1, 'Ensaladas'),
  (2, 'Carnes'),
  (2, 'Mariscos'),
  (3, 'Dulces'),
  (4, 'Gaseosas'),
  (4, 'Aguas'),
  (4, 'Cafés'),
  (5, 'Clásicos'),
  (5, 'Especiales'),
  (6, 'Nacionales'),
  (6, 'Importadas'),
  (7, 'Tintos'),
  (7, 'Blancos');

INSERT INTO productos (id_subcategoria, nombre, precio, stock, emoji, mas_vendido) VALUES
  (1, 'Patacones', 5.00, 30, '🫓', 1),
  (1, 'Empanadas de carne', 4.50, 25, '🥟', 0),
  (2, 'Ensalada César', 7.00, 15, '🥗', 0),
  (3, 'Churrasco', 18.00, 15, '🥩', 1),
  (3, 'Hamburguesa MaLu', 9.00, 25, '🍔', 1),
  (4, 'Ceviche', 12.00, 20, '🐟', 1),
  (4, 'Corvina frita', 15.00, 12, '🐠', 0),
  (4, 'Arroz con mariscos', 16.00, 10, '🍚', 0),
  (5, 'Flan de coco', 4.50, 20, '🍮', 0),
  (5, 'Torta de chocolate', 5.50, 12, '🍰', 0),
  (6, 'Coca-Cola', 2.00, 50, '🥤', 0),
  (7, 'Agua mineral', 1.50, 50, '💧', 0),
  (8, 'Café americano', 2.00, 40, '☕', 0),
  (9, 'Mojito', 8.00, 20, '🍹', 1),
  (9, 'Piña colada', 8.50, 20, '🥥', 0),
  (10, 'Coctel de la casa', 9.00, 15, '🍸', 0),
  (11, 'Cerveza nacional', 3.00, 40, '🍺', 0),
  (12, 'Cerveza importada', 5.00, 20, '🍻', 0),
  (13, 'Vino tinto', 7.00, 15, '🍷', 0),
  (14, 'Vino blanco', 7.00, 15, '🥂', 0);

INSERT INTO mesas (numero, capacidad) VALUES
  (1, 2), (2, 2), (3, 4), (4, 4), (5, 6), (6, 6), (7, 8), (8, 4);

-- ============================================================
-- MiPedido · Procedimientos almacenados (solo local)
-- Importar después de schema.sql, con la base de datos seleccionada.
-- InfinityFree los prohíbe (#1370): ahí no se importa y la app usa SQL directo.
-- ============================================================

DROP PROCEDURE IF EXISTS sp_reporte_ventas;

DELIMITER //

-- Reporte de ventas por sección en un rango de fechas (excluye pedidos cancelados).
CREATE PROCEDURE sp_reporte_ventas(
  IN p_desde DATE,
  IN p_hasta DATE
)
BEGIN
  SELECT s.nombre AS seccion,
         COUNT(f.id_factura) AS facturas,
         COALESCE(SUM(f.total), 0) AS total
    FROM facturas f
    INNER JOIN pedidos p ON p.id_pedido = f.id_pedido
    INNER JOIN secciones s ON s.id_seccion = p.id_seccion
   WHERE p.estado <> 'cancelado'
     AND DATE(f.fecha_hora) BETWEEN p_desde AND p_hasta
   GROUP BY s.id_seccion, s.nombre
   ORDER BY total DESC;
END//

DELIMITER ;
