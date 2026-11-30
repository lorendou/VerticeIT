<?php
// =====================================================================
//  registro.php — Guarda un cliente nuevo en la base de datos
//
//  Recibe el formulario de registro.html y:
//   1. Revisa que los datos estén bien.
//   2. Se fija que el email no esté usado por otra cuenta.
//   3. CIFRA la contraseña con password_hash() y guarda al cliente.
//   4. Lo manda al login con el aviso "¡Cuenta creada!".
// =====================================================================

require "conexion.php";   // trae $conexion, la conexión abierta a capa3d_db

// 1) Leer los datos del formulario. trim() quita espacios sobrantes.
$nombre    = trim($_POST["nombre"]   ?? "");
$apellido  = trim($_POST["apellido"] ?? "");
$email     = trim($_POST["email"]    ?? "");
$password  = $_POST["password"]  ?? "";
$confirmar = $_POST["confirmar"] ?? "";

// 2) Validar del lado del servidor (el HTML también valida, pero eso se
//    puede saltear desde el navegador, así que se vuelve a revisar acá).
if ($nombre === "" || $apellido === ""
    || !filter_var($email, FILTER_VALIDATE_EMAIL)   // ¿formato de email válido?
    || strlen($password) < 6                         // ¿al menos 6 caracteres?
    || $password !== $confirmar) {                   // ¿las dos contraseñas son iguales?
    header("Location: registro.html#error");
    exit;
}

// 3) ¿Ya existe una cuenta con ese email?
//    Consulta preparada: el "?" se reemplaza por el email de forma segura
//    (evita la inyección SQL).
$consulta = mysqli_prepare($conexion, "SELECT id_usuario FROM usuarios WHERE email = ?");
mysqli_stmt_bind_param($consulta, "s", $email);
mysqli_stmt_execute($consulta);
mysqli_stmt_store_result($consulta);           // guarda el resultado para poder contar filas

if (mysqli_stmt_num_rows($consulta) > 0) {     // si encontró alguna fila, el email ya está usado
    header("Location: registro.html#existe");
    exit;
}

// 4) CIFRAR LA CONTRASEÑA (hash).
//    password_hash() convierte "123456" en algo como "$2y$10$Bc...3O".
//    - Es de un solo sentido: a partir del hash NO se puede saber la contraseña.
//    - Le agrega un valor al azar ("sal"), así dos personas con la misma
//      contraseña tienen hashes distintos.
//    - PASSWORD_DEFAULT usa el algoritmo bcrypt, el recomendado por PHP.
//    En la base se guarda SOLO el hash, nunca la contraseña real.
$hash = password_hash($password, PASSWORD_DEFAULT);

// 5) Guardar al cliente. El rol queda como "cliente" (valor por defecto de la tabla).
$insertar = mysqli_prepare($conexion,
    "INSERT INTO usuarios (nombre, apellido, email, password_hash) VALUES (?, ?, ?, ?)");
mysqli_stmt_bind_param($insertar, "ssss", $nombre, $apellido, $email, $hash);   // 4 strings
mysqli_stmt_execute($insertar);

// 6) Listo: al login, con el aviso de cuenta creada (#registrado).
header("Location: login.html#registrado");
exit;
