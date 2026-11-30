<?php
// =====================================================================
//  admin/login.php — Verifica el usuario y la contraseña del panel
//
//  Recibe el formulario de admin/login.html, busca el email en la tabla
//  "usuarios" de vertice_db y compara la contraseña con el hash guardado.
//   - Si está bien: crea la sesión y entra a panel.php.
//   - Si está mal:  vuelve a login.html con el aviso de error.
// =====================================================================

// session_start() activa las "sesiones": una forma de que el servidor
// recuerde quién es el usuario mientras navega de una página a otra.
session_start();

// "../" = subir una carpeta. conexion.php está en la raíz, no en admin/.
require "../conexion.php";

// 1) Leer lo que escribió la persona.
$email    = trim($_POST["email"] ?? "");
$password = $_POST["password"] ?? "";   // la contraseña no se recorta: un espacio también cuenta

// 2) Buscar al usuario por su email, con consulta preparada
//    (el "?" evita la inyección SQL, como en contacto.php).
$consulta = mysqli_prepare($conexion,
    "SELECT id_usuario, nombre, password_hash FROM usuarios WHERE email = ?");
mysqli_stmt_bind_param($consulta, "s", $email);   // "s" = el dato es un string
mysqli_stmt_execute($consulta);
$resultado = mysqli_stmt_get_result($consulta);
$fila = mysqli_fetch_assoc($resultado);   // la fila encontrada, o null si no existe ese email

// 3) Verificar la contraseña.
//    password_verify() toma la contraseña escrita, le aplica el mismo
//    cifrado y la compara con el hash guardado. Devuelve true o false.
//    Nunca se "descifra" el hash: el hash no se puede volver atrás.
//    Si el email no existe ($fila vacío) o la contraseña no coincide,
//    damos el MISMO aviso, para no revelar qué emails están registrados.
if (!$fila || !password_verify($password, $fila["password_hash"])) {
    header("Location: login.html#error");
    exit;
}

// 4) Datos correctos: crear la sesión.
//    session_regenerate_id() cambia el identificador de la sesión al
//    iniciar sesión, para que nadie pueda reutilizar uno viejo
//    (protección contra el "robo de sesión").
session_regenerate_id(true);
$_SESSION["admin_id"]     = $fila["id_usuario"];
$_SESSION["admin_nombre"] = $fila["nombre"];

// 5) Entrar al panel.
header("Location: panel.php");
exit;
