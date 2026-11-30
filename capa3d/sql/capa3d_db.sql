-- =====================================================================
--  Base de datos de la tienda Capa3D  ·  Desarrollado por Vértice IT S.A.S.
--  Motor: MySQL / MariaDB (el que trae XAMPP) · Codificación: utf8mb4
--
--  7 tablas:
--    usuarios        → clientes y administradores (con contraseña cifrada)
--    categorias      → grupos de productos (filamentos, resinas...)
--    productos       → el catálogo
--    pedidos         → cada compra de un cliente
--    detalle_pedido  → qué productos tiene cada pedido
--    pagos           → el cobro de cada pedido (Mercado Pago)
--    preguntas       → consultas de los clientes sobre un producto y la respuesta del dueño
--
--  Glosario:
--    PK (PRIMARY KEY) = clave primaria: identifica cada fila, no se repite.
--    FK (FOREIGN KEY) = clave foránea: apunta a la PK de otra tabla y
--                       así une las dos tablas (una "relación").
--    AUTO_INCREMENT   = MySQL pone el número solo (1, 2, 3...).
--    NOT NULL         = el dato es obligatorio.
--    UNIQUE           = no puede haber dos filas con el mismo valor.
--    CHECK            = regla que el dato tiene que cumplir (ej.: precio > 0).
--
--  Cómo se importa: phpMyAdmin → Importar → elegir este archivo.
-- =====================================================================

-- Crea la base (si no existe) y la selecciona para todo lo que sigue.
CREATE DATABASE IF NOT EXISTS capa3d_db CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci;
USE capa3d_db;

-- ---------------------------------------------------------------------
-- usuarios: clientes y administradores del sitio
-- ---------------------------------------------------------------------
CREATE TABLE usuarios (
  id_usuario     INT AUTO_INCREMENT PRIMARY KEY,   -- PK
  nombre         VARCHAR(50)  NOT NULL,
  apellido       VARCHAR(50)  NOT NULL,
  email          VARCHAR(100) NOT NULL UNIQUE,     -- se usa para iniciar sesión; no se repite
  password_hash  VARCHAR(255) NOT NULL,            -- contraseña CIFRADA con password_hash() (nunca en texto plano)
  telefono       VARCHAR(20),                      -- opcional (puede quedar vacío)
  direccion      VARCHAR(150),                     -- opcional
  rol            ENUM('cliente','admin') NOT NULL DEFAULT 'cliente',  -- ENUM = solo acepta esos valores
  fecha_alta     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP          -- se completa sola con la fecha actual
);

-- ---------------------------------------------------------------------
-- categorias: agrupa los productos
-- ---------------------------------------------------------------------
CREATE TABLE categorias (
  id_categoria   INT AUTO_INCREMENT PRIMARY KEY,   -- PK
  nombre         VARCHAR(50) NOT NULL UNIQUE,      -- no puede haber dos categorías con el mismo nombre
  descripcion    VARCHAR(200)
);

-- ---------------------------------------------------------------------
-- productos: el catálogo de la tienda
-- Relación: una categoría tiene muchos productos (1 a N).
-- ---------------------------------------------------------------------
CREATE TABLE productos (
  id_producto    INT AUTO_INCREMENT PRIMARY KEY,   -- PK
  id_categoria   INT NOT NULL,                     -- FK → categorias
  nombre         VARCHAR(100) NOT NULL,
  descripcion    TEXT,                             -- detalle técnico separado por " · " (ej.: "1,75 mm · 190–220 °C")
  material       VARCHAR(30),                      -- PLA, PETG, resina, etc.
  precio         DECIMAL(10,2) NOT NULL CHECK (precio > 0),     -- DECIMAL(10,2) = hasta 10 dígitos, 2 decimales
  stock          INT NOT NULL DEFAULT 0 CHECK (stock >= 0),     -- el stock nunca puede ser negativo
  imagen         VARCHAR(255),                     -- imagen del producto: ruta (img/productos/...) o un emoji provisorio
  etiqueta       VARCHAR(20),                      -- sello destacado opcional: "Más vendido", "Nuevo"
  activo         BOOLEAN NOT NULL DEFAULT 1,       -- 1 = se muestra en el catálogo, 0 = oculto
  CONSTRAINT fk_productos_categorias FOREIGN KEY (id_categoria) REFERENCES categorias(id_categoria)
);

-- ---------------------------------------------------------------------
-- pedidos: cada compra confirmada por un cliente
-- Relación: un usuario tiene muchos pedidos (1 a N).
-- ---------------------------------------------------------------------
CREATE TABLE pedidos (
  id_pedido       INT AUTO_INCREMENT PRIMARY KEY,  -- PK (número de pedido)
  id_usuario      INT NOT NULL,                    -- FK → usuarios (quién compró)
  fecha           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  estado          ENUM('pendiente','pagado','enviado','entregado','cancelado') NOT NULL DEFAULT 'pendiente',
  direccion_envio VARCHAR(150) NOT NULL,
  total           DECIMAL(10,2) NOT NULL,
  CONSTRAINT fk_pedidos_usuarios FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario)
);

-- ---------------------------------------------------------------------
-- detalle_pedido: los productos de cada pedido
-- Resuelve la relación MUCHOS A MUCHOS entre pedidos y productos:
-- un pedido tiene varios productos y un producto está en varios pedidos.
-- ---------------------------------------------------------------------
CREATE TABLE detalle_pedido (
  id_detalle      INT AUTO_INCREMENT PRIMARY KEY,  -- PK
  id_pedido       INT NOT NULL,                    -- FK → pedidos
  id_producto     INT NOT NULL,                    -- FK → productos
  cantidad        INT NOT NULL CHECK (cantidad > 0),
  precio_unitario DECIMAL(10,2) NOT NULL,          -- el precio al momento de comprar (puede cambiar después)
  subtotal        DECIMAL(10,2) NOT NULL,          -- cantidad × precio_unitario
  CONSTRAINT fk_detalle_pedidos   FOREIGN KEY (id_pedido)   REFERENCES pedidos(id_pedido),
  CONSTRAINT fk_detalle_productos FOREIGN KEY (id_producto) REFERENCES productos(id_producto)
);

-- ---------------------------------------------------------------------
-- pagos: resultado del cobro hecho por Mercado Pago
-- Relación: un pedido tiene un solo pago (1 a 1, por eso id_pedido es UNIQUE).
-- ---------------------------------------------------------------------
CREATE TABLE pagos (
  id_pago            INT AUTO_INCREMENT PRIMARY KEY,  -- PK
  id_pedido          INT NOT NULL UNIQUE,             -- FK → pedidos; UNIQUE asegura el 1 a 1
  metodo             VARCHAR(30) NOT NULL,            -- tarjeta, transferencia, dinero en cuenta
  monto              DECIMAL(10,2) NOT NULL,
  estado             ENUM('aprobado','rechazado','pendiente') NOT NULL DEFAULT 'pendiente',
  codigo_transaccion VARCHAR(100) UNIQUE,             -- código que devuelve Mercado Pago
  fecha_pago         DATETIME,
  CONSTRAINT fk_pagos_pedidos FOREIGN KEY (id_pedido) REFERENCES pedidos(id_pedido)
);

-- ---------------------------------------------------------------------
-- preguntas: consultas que los clientes dejan en la página de un producto
-- (ver.php) y la respuesta del dueño, que contesta desde el panel (admin.php).
-- Relaciones: un producto tiene muchas preguntas (1 a N) y
--             un usuario hace muchas preguntas (1 a N).
-- ---------------------------------------------------------------------
CREATE TABLE preguntas (
  id_pregunta     INT AUTO_INCREMENT PRIMARY KEY,  -- PK
  id_producto     INT NOT NULL,                    -- FK → productos (sobre qué producto pregunta)
  id_usuario      INT NOT NULL,                    -- FK → usuarios (quién pregunta)
  pregunta        VARCHAR(500) NOT NULL,           -- el texto de la consulta (máximo 500 letras)
  fecha           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  respuesta       VARCHAR(1000),                   -- NULL = todavía no la contestaron
  fecha_respuesta DATETIME,                        -- se completa al responder
  CONSTRAINT fk_preguntas_productos FOREIGN KEY (id_producto) REFERENCES productos(id_producto),
  CONSTRAINT fk_preguntas_usuarios  FOREIGN KEY (id_usuario)  REFERENCES usuarios(id_usuario)
);

-- =====================================================================
-- Datos de ejemplo
-- =====================================================================

-- Categorías (MySQL les asigna id 1 a 5 en este orden)
INSERT INTO categorias (nombre, descripcion) VALUES
 ('Filamentos','PLA, PETG, ABS, TPU'),
 ('Resinas','Resinas para impresoras SLA/MSLA'),
 ('Repuestos','Boquillas, camas, correas'),
 ('Herramientas','Espátulas, kits de limpieza, secadores'),
 ('Upgrades','Mejoras para la impresora');

-- Productos: el primer número es el id_categoria (FK) al que pertenecen.
-- La tienda (index.php) lee estos datos y arma las tarjetas del catálogo:
--   - descripcion: cada parte separada por " · " se muestra como un chip.
--   - imagen: ruta de una imagen (img/productos/...) o un emoji provisorio.
--   - etiqueta: sello opcional; NULL = sin sello.
--   - stock 0 = "Sin stock"; menos de 10 = sello "Últimas unidades".
INSERT INTO productos (id_categoria, nombre, descripcion, material, precio, stock, imagen, etiqueta) VALUES
 (1,'Filamento PLA 1 kg',              '1,75 mm · 190–220 °C · Ideal para empezar',      'PLA',      18500, 40, 'img/productos/filamento-pla.jpg', 'Más vendido'),
 (1,'Filamento PETG 1 kg',             '1,75 mm · 230–250 °C · Piezas funcionales',      'PETG',     21900, 25, 'img/productos/filamento-petg.jpg', NULL),
 (1,'Filamento TPU flexible 500 g',    '1,75 mm · Shore 95A · Fundas y juntas',          'TPU',      19800, 12, 'img/productos/filamento-tpu.jpg', NULL),
 (2,'Resina estándar gris 1 L',        '405 nm · SLA / MSLA · Alto detalle',             'Resina',   32000, 15, '🧪', NULL),
 (2,'Resina lavable en agua 1 L',      '405 nm · Se lava con agua',                      'Resina',   36500,  0, '🧪', NULL),
 (3,'Kit 10 boquillas 0,4 mm',         'Latón · MK8 · Ender 3 / CR-10',                  'Latón',     7900, 60, '🔩', NULL),
 (3,'Cama PEI magnética 235×235',      '235 × 235 mm · Magnética · Despegue fácil',      'PEI',      24500, 18, '🟫', NULL),
 (4,'Espátula + kit de limpieza',      'Espátula · Agujas · Pinza',                      'Acero',     9800, 35, '🧰', NULL),
 (4,'Secador de filamento',            'Hasta 70 °C · 1 bobina · Imprime mientras seca', NULL,       54900,  7, '♨️', NULL),
 (5,'Extrusor directo de aluminio',    'Aluminio · Ideal flexibles · Ender 3 / CR-10',   'Aluminio', 38900,  9, '⚙️', NULL),
 (5,'Sensor de nivelación automática', 'Tipo BLTouch · Nivelación automática',           NULL,       45500, 11, '📡', 'Nuevo'),
 (5,'Ventiladores silenciosos x2',     '24 V · 40 × 40 mm · Menos ruido',                NULL,       12300, 22, '🌀', NULL);

-- Usuarios de prueba. Las contraseñas están CIFRADAS con password_hash() de PHP:
--   Cliente:       cliente@capa3d.com / 123456
--   Administrador: admin@capa3d.com   / admin123
-- Lo que se guarda es el hash ("$2y$10$..."), no la contraseña. Los clientes
-- nuevos que se registran en registro.html se guardan de la misma forma.
INSERT INTO usuarios (nombre, apellido, email, password_hash, rol) VALUES
 ('Juan','Pérez','cliente@capa3d.com','$2y$10$BcZ08RgjCbn5xsjMxG0c/OUtVlSfDRYxaYiSObC8dTVX/0/W3Ed3O','cliente'),
 ('Mateo','Gómez','admin@capa3d.com','$2y$10$md0EGWjW7Bt4pHH6.DKr2O8r/YlXGFfXnh3yPTFbElvdAVRbAQmom','admin');

-- Preguntas de ejemplo de Juan Pérez (id_usuario 1): una ya respondida y una sin responder.
INSERT INTO preguntas (id_producto, id_usuario, pregunta, respuesta, fecha_respuesta) VALUES
 (1, 1, '¿El PLA sirve para una Ender 3 sin cama caliente?', '¡Sí! El PLA imprime bien con la cama fría. Te recomendamos limpiar la cama con alcohol antes de cada impresión.', NOW()),
 (10, 1, '¿El extrusor viene con los tornillos para instalarlo?', NULL, NULL);
