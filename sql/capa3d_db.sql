-- =====================================================
--  Base de datos Capa3D  ·  Vértice IT S.A.S.
--  Motor: MySQL 8 · Codificación: utf8mb4
-- =====================================================

CREATE DATABASE IF NOT EXISTS capa3d_db CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci;
USE capa3d_db;

-- ---------- usuarios ----------
CREATE TABLE usuarios (
  id_usuario     INT AUTO_INCREMENT PRIMARY KEY,
  nombre         VARCHAR(50)  NOT NULL,
  apellido       VARCHAR(50)  NOT NULL,
  email          VARCHAR(100) NOT NULL UNIQUE,
  password_hash  VARCHAR(255) NOT NULL,
  telefono       VARCHAR(20),
  direccion      VARCHAR(150),
  rol            ENUM('cliente','admin') NOT NULL DEFAULT 'cliente',
  fecha_alta     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
);

-- ---------- categorias ----------
CREATE TABLE categorias (
  id_categoria   INT AUTO_INCREMENT PRIMARY KEY,
  nombre         VARCHAR(50) NOT NULL UNIQUE,
  descripcion    VARCHAR(200)
);

-- ---------- productos ----------
CREATE TABLE productos (
  id_producto    INT AUTO_INCREMENT PRIMARY KEY,
  id_categoria   INT NOT NULL,
  nombre         VARCHAR(100) NOT NULL,
  descripcion    TEXT,
  material       VARCHAR(30),
  precio         DECIMAL(10,2) NOT NULL CHECK (precio > 0),
  stock          INT NOT NULL DEFAULT 0 CHECK (stock >= 0),
  imagen         VARCHAR(255),
  activo         BOOLEAN NOT NULL DEFAULT 1,
  CONSTRAINT fk_productos_categorias FOREIGN KEY (id_categoria) REFERENCES categorias(id_categoria)
);

-- ---------- pedidos ----------
CREATE TABLE pedidos (
  id_pedido       INT AUTO_INCREMENT PRIMARY KEY,
  id_usuario      INT NOT NULL,
  fecha           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  estado          ENUM('pendiente','pagado','enviado','entregado','cancelado') NOT NULL DEFAULT 'pendiente',
  direccion_envio VARCHAR(150) NOT NULL,
  total           DECIMAL(10,2) NOT NULL,
  CONSTRAINT fk_pedidos_usuarios FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)
);

-- ---------- detalle_pedido ----------
CREATE TABLE detalle_pedido (
  id_detalle      INT AUTO_INCREMENT PRIMARY KEY,
  id_pedido       INT NOT NULL,
  id_producto     INT NOT NULL,
  cantidad        INT NOT NULL CHECK (cantidad > 0),
  precio_unitario DECIMAL(10,2) NOT NULL,
  subtotal        DECIMAL(10,2) NOT NULL,
  CONSTRAINT fk_detalle_pedidos   FOREIGN KEY (id_pedido)   REFERENCES pedidos(id_pedido),
  CONSTRAINT fk_detalle_productos FOREIGN KEY (id_producto) REFERENCES productos(id_producto)
);

-- ---------- pagos ----------
CREATE TABLE pagos (
  id_pago            INT AUTO_INCREMENT PRIMARY KEY,
  id_pedido          INT NOT NULL UNIQUE,
  metodo             VARCHAR(30) NOT NULL,
  monto              DECIMAL(10,2) NOT NULL,
  estado             ENUM('aprobado','rechazado','pendiente') NOT NULL DEFAULT 'pendiente',
  codigo_transaccion VARCHAR(100) UNIQUE,
  fecha_pago         DATETIME,
  CONSTRAINT fk_pagos_pedidos FOREIGN KEY (id_pedido) REFERENCES pedidos(id_pedido)
);

-- ---------- Datos de ejemplo ----------
INSERT INTO categorias (nombre, descripcion) VALUES
 ('Filamentos','PLA, PETG, ABS, TPU'),
 ('Resinas','Resinas para impresoras SLA/MSLA'),
 ('Repuestos','Boquillas, camas, correas'),
 ('Herramientas','Espátulas, kits de limpieza, secadores'),
 ('Upgrades','Mejoras para la impresora');

INSERT INTO productos (id_categoria, nombre, descripcion, material, precio, stock) VALUES
 (1,'Filamento PLA 1 kg','1,75 mm, 190-220 °C','PLA',18500,40),
 (1,'Filamento PETG 1 kg','1,75 mm, piezas funcionales','PETG',21900,25),
 (2,'Resina estándar gris 1 L','405 nm','Resina',32000,15),
 (3,'Kit 10 boquillas 0,4 mm','Compatibles MK8','Latón',7900,60),
 (5,'Extrusor directo de aluminio','Ender 3 / CR-10','Aluminio',38900,9);

-- Contraseñas cifradas con password_hash() de PHP. Cliente: 123456 · Admin: admin123
INSERT INTO usuarios (nombre, apellido, email, password_hash, rol) VALUES
 ('Juan','Pérez','cliente@capa3d.com','$2y$10$BcZ08RgjCbn5xsjMxG0c/OUtVlSfDRYxaYiSObC8dTVX/0/W3Ed3O','cliente'),
 ('Ana','Gómez','admin@capa3d.com','$2y$10$md0EGWjW7Bt4pHH6.DKr2O8r/YlXGFfXnh3yPTFbElvdAVRbAQmom','admin');
