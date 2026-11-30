<?php
// =====================================================================
//  conexion.php — Conexión a la base de datos de la consultora
//
//  Este archivo lo "incluyen" (require) los otros PHP que necesitan
//  hablar con MySQL: contacto.php, admin/login.php y admin/panel.php.
//  Así los datos de conexión están en un solo lugar: si cambian,
//  se cambian acá y listo.
// =====================================================================

// Datos de conexión. Son los valores que trae XAMPP por defecto:
// el servidor es la misma PC (localhost), usuario "root" sin contraseña.
$servidor = "localhost";
$usuario  = "root";
$clave    = "";
$base     = "vertice_db";   // la base que crea sql/vertice_db.sql

// mysqli_connect() abre la conexión. Si sale bien, $conexion queda
// con la conexión abierta; si falla, queda en false.
$conexion = mysqli_connect($servidor, $usuario, $clave, $base);

// Si no se pudo conectar (por ejemplo, MySQL está apagado o no se
// importó la base), cortamos todo y mostramos el motivo.
if (!$conexion) {
    die("Error al conectar con la base de datos: " . mysqli_connect_error());
}

// Le decimos a MySQL que vamos a mandar y recibir texto en utf8mb4,
// así las tildes y la ñ se guardan y se muestran bien.
mysqli_set_charset($conexion, "utf8mb4");
