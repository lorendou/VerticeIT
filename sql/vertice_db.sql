-- =====================================================================
--  Base de datos del sitio de la consultora  ·  Vértice IT S.A.S.
--  Motor: MySQL / MariaDB (el que trae XAMPP) · Codificación: utf8mb4
--
--  Para qué sirve:
--    - "usuarios": guarda a quien puede entrar al panel de administración.
--      La contraseña NUNCA se guarda tal cual: se guarda su "hash".
--    - "consultas": guarda los mensajes que deja la gente en el
--      formulario de contacto (contacto.html → contacto.php).
--
--  Cómo se importa: phpMyAdmin → Importar → elegir este archivo.
-- =====================================================================

-- Crea la base solo si todavía no existe.
-- utf8mb4 permite guardar tildes, ñ y emojis sin que se rompan.
CREATE DATABASE IF NOT EXISTS vertice_db CHARACTER SET utf8mb4 COLLATE utf8mb4_spanish_ci;

-- A partir de acá, todo lo que sigue se hace dentro de vertice_db.
USE vertice_db;

-- ---------------------------------------------------------------------
-- Tabla usuarios: quién puede iniciar sesión en el panel (admin/)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS usuarios (
  id_usuario     INT AUTO_INCREMENT PRIMARY KEY,  -- PK: número único que MySQL asigna solo (1, 2, 3...)
  nombre         VARCHAR(80)  NOT NULL,           -- nombre para mostrar en el panel ("Hola, Lorenzo")
  email          VARCHAR(100) NOT NULL UNIQUE,    -- con esto se inicia sesión; UNIQUE = no puede repetirse
  password_hash  VARCHAR(255) NOT NULL,           -- la contraseña cifrada con password_hash() de PHP
  fecha_alta     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP  -- fecha de creación, se completa sola
);

-- ---------------------------------------------------------------------
-- Tabla consultas: mensajes que llegan desde el formulario de contacto
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS consultas (
  id_consulta    INT AUTO_INCREMENT PRIMARY KEY,  -- PK de la consulta
  nombre         VARCHAR(100) NOT NULL,           -- nombre y apellido de quien escribe
  email          VARCHAR(100) NOT NULL,           -- su email, para poder responderle
  servicio       VARCHAR(50)  NOT NULL,           -- el servicio que eligió en la lista
  mensaje        TEXT         NOT NULL,           -- lo que nos cuenta de su proyecto
  fecha          DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, -- cuándo llegó
  atendida       TINYINT(1)   NOT NULL DEFAULT 0  -- 0 = pendiente, 1 = ya se respondió (checkbox del panel)
);

-- ---------------------------------------------------------------------
-- Datos de ejemplo
-- ---------------------------------------------------------------------

-- Usuario administrador de prueba.
--   Email:      lorendou08@gmail.com
--   Contraseña: vertice123
-- Lo que se guarda NO es "vertice123", es su hash (generado con
-- password_hash("vertice123", PASSWORD_DEFAULT) en PHP). Aunque alguien
-- vea esta tabla, no puede saber cuál es la contraseña original.
INSERT INTO usuarios (nombre, email, password_hash) VALUES
 ('Lorenzo Mondo', 'lorendou08@gmail.com', '$2y$10$s/wlKgu/oPox2EBSo7mq3.bTCK7XDDneef3pOQeiGaalUy.lMky6m');

-- Una consulta de ejemplo, para que el panel no aparezca vacío.
INSERT INTO consultas (nombre, email, servicio, mensaje) VALUES
 ('Capa3D', 'contacto@capa3d.com.ar', 'E-commerce', 'Queremos una tienda online para vender insumos de impresión 3D, con catálogo por categorías y panel de administración.');
