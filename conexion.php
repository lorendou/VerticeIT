<?php
// Conexión a la base de datos MySQL (valores por defecto de XAMPP)
$servidor = "localhost";
$usuario  = "root";
$clave    = "";
$base     = "capa3d_db";

$conexion = mysqli_connect($servidor, $usuario, $clave, $base);

if (!$conexion) {
    die("Error al conectar con la base de datos: " . mysqli_connect_error());
}

mysqli_set_charset($conexion, "utf8mb4");
