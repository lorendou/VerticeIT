-- =====================================================================
--  agregar_preguntas.sql — Agrega la tabla "preguntas" a una base
--  capa3d_db que ya estaba importada (sin borrar productos ni pedidos).
--
--  Si importás capa3d_db.sql desde cero NO hace falta: ya la trae.
--  Cómo se usa: phpMyAdmin → capa3d_db → Importar → este archivo.
-- =====================================================================

USE capa3d_db;

-- IF NOT EXISTS: si la tabla ya existe, no hace nada (se puede importar dos veces sin error).
CREATE TABLE IF NOT EXISTS preguntas (
  id_pregunta     INT AUTO_INCREMENT PRIMARY KEY,  -- PK
  id_producto     INT NOT NULL,                    -- FK → productos
  id_usuario      INT NOT NULL,                    -- FK → usuarios (quién pregunta)
  pregunta        VARCHAR(500) NOT NULL,
  fecha           DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  respuesta       VARCHAR(1000),                   -- NULL = sin responder
  fecha_respuesta DATETIME,
  CONSTRAINT fk_preguntas_productos FOREIGN KEY (id_producto) REFERENCES productos(id_producto),
  CONSTRAINT fk_preguntas_usuarios  FOREIGN KEY (id_usuario)  REFERENCES usuarios(id_usuario)
);
