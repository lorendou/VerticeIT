<?php
// =====================================================================
//  conexion.php — Conexión a la base de datos de Capa3D
//
//  Lo incluyen (require) login.php, registro.php y admin.php.
//  Así los datos de conexión están escritos en un solo lugar.
// =====================================================================

// Valores que trae XAMPP por defecto: MySQL en la misma PC (localhost),
// usuario "root" y sin contraseña.
$servidor = "localhost";
$usuario  = "root";
$clave    = "";
$base     = "capa3d_db";   // la base que crea sql/capa3d_db.sql

// Abre la conexión. Si sale bien, $conexion la guarda; si falla, queda en false.
$conexion = mysqli_connect($servidor, $usuario, $clave, $base);

// Si no se pudo conectar (MySQL apagado, base no importada...), se corta
// todo y se muestra el motivo.
if (!$conexion) {
    die("Error al conectar con la base de datos: " . mysqli_connect_error());
}

// Texto en utf8mb4 para que las tildes y la ñ se guarden y se vean bien.
mysqli_set_charset($conexion, "utf8mb4");
