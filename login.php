<?php
// Recibe el formulario de login.html y lo verifica contra la tabla "usuarios".
session_start();
require "conexion.php";

$email    = $_POST["email"] ?? "";
$password = $_POST["password"] ?? "";

// 1) Buscar el usuario por email (consulta preparada: evita inyección SQL)
$consulta = mysqli_prepare($conexion, "SELECT id_usuario, nombre, password_hash, rol FROM usuarios WHERE email = ?");
mysqli_stmt_bind_param($consulta, "s", $email);
mysqli_stmt_execute($consulta);
$resultado = mysqli_stmt_get_result($consulta);
$fila = mysqli_fetch_assoc($resultado);

// 2) ¿Existe y la contraseña es correcta?
if (!$fila || !password_verify($password, $fila["password_hash"])) {
    header("Location: login.html#error");
    exit;
}

// 3) Crear la sesión y redirigir según el rol
$_SESSION["id_usuario"] = $fila["id_usuario"];
$_SESSION["nombre"]     = $fila["nombre"];
$_SESSION["rol"]        = $fila["rol"];

if ($fila["rol"] === "admin") {
    header("Location: admin.php");
} else {
    header("Location: index.html");
}
exit;
