<?php
// =====================================================================
//  login.php — Verifica el inicio de sesión de Capa3D
//
//  Recibe el formulario de login.html, busca el email en la tabla
//  "usuarios" y compara la contraseña con el hash guardado.
//   - Datos incorrectos → vuelve a login.html con el aviso de error.
//   - Cliente           → vuelve a la tienda con un aviso de bienvenida.
//   - Administrador     → entra al panel (admin.php).
//  Sigue el mismo camino que el diagrama de flujo de inicio de sesión.
// =====================================================================

// session_start() activa las sesiones: así el servidor "recuerda" quién
// inició sesión mientras la persona pasa de una página a otra.
session_start();

require "conexion.php";   // trae $conexion, la conexión abierta a capa3d_db

// 1) Leer lo que escribió la persona en el formulario.
$email    = trim($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";

// 2) Buscar al usuario por su email.
//    Consulta preparada: el "?" se completa con el email de forma segura,
//    así nadie puede meter código SQL en el formulario (inyección SQL).
$consulta = mysqli_prepare($conexion,
    "SELECT id_usuario, nombre, password_hash, rol FROM usuarios WHERE email = ?");
mysqli_stmt_bind_param($consulta, "s", $email);   // "s" = el dato es texto (string)
mysqli_stmt_execute($consulta);
$resultado = mysqli_stmt_get_result($consulta);
$fila = mysqli_fetch_assoc($resultado);   // la fila del usuario, o null si no existe

// 3) ¿Existe el usuario y la contraseña es correcta?
//    password_verify() cifra la contraseña escrita y la compara con el
//    hash guardado en la base. La contraseña real nunca se guarda ni se
//    "descifra". Si el email no existe o la contraseña no coincide, se
//    muestra el mismo aviso, para no revelar qué emails están registrados.
if (!$fila || !password_verify($password, $fila["password_hash"])) {
    header("Location: login.html#error");
    exit;
}

// 4) Datos correctos: crear la sesión.
//    session_regenerate_id() le da un identificador nuevo a la sesión
//    para que nadie pueda reutilizar uno anterior (robo de sesión).
session_regenerate_id(true);
$_SESSION["id_usuario"] = $fila["id_usuario"];
$_SESSION["nombre"]     = $fila["nombre"];
$_SESSION["rol"]        = $fila["rol"];

// 5) Redirigir según el rol del usuario.
if ($fila["rol"] === "admin") {
    header("Location: admin.php");               // el administrador va al panel
} else {
    header("Location: index.html#bienvenido");   // el cliente vuelve a la tienda con aviso de bienvenida
}
exit;
