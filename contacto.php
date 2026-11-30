<?php
// =====================================================================
//  contacto.php — Guarda en MySQL el formulario de contacto.html
//
//  Recorrido:
//   1. La persona completa el formulario en contacto.html y aprieta Enviar.
//   2. El navegador manda los datos acá con el método POST.
//   3. Este archivo los revisa, los guarda en la tabla "consultas"
//      y vuelve a contacto.html con un aviso de "enviado" o de "error".
//  No muestra ninguna página propia: solo procesa y redirige.
// =====================================================================

require "conexion.php";   // trae $conexion, la conexión abierta a vertice_db

// 1) Leer lo que llegó del formulario.
//    $_POST["campo"] tiene lo que escribió la persona en ese campo.
//    "?? ''" significa: si el campo no vino, usar texto vacío (evita errores).
//    trim() saca los espacios de más al principio y al final.
$nombre   = trim($_POST["nombre"]   ?? "");
$email    = trim($_POST["email"]    ?? "");
$servicio = trim($_POST["servicio"] ?? "");
$mensaje  = trim($_POST["mensaje"]  ?? "");

// Servicios válidos: los mismos que aparecen en la lista del formulario.
$servicios_validos = ["Consultoría IT", "Desarrollo web", "E-commerce", "Diseño UX/UI", "Infraestructura", "Soporte y mantenimiento"];

// 2) Validar del lado del servidor.
//    El HTML ya valida (required, type="email"), pero eso se puede saltear
//    desde el navegador. Por eso se vuelve a revisar acá: nunca hay que
//    confiar solo en la validación del navegador.
if ($nombre === ""
    || !filter_var($email, FILTER_VALIDATE_EMAIL)        // ¿tiene formato de email?
    || !in_array($servicio, $servicios_validos, true)    // ¿es un servicio de la lista?
    || mb_strlen($mensaje) < 10) {                        // ¿el mensaje tiene al menos 10 letras?
    header("Location: contacto.html#error");   // vuelve al formulario mostrando el aviso de error
    exit;                                      // corta acá: no sigue al INSERT
}

// 3) Guardar en la base con una CONSULTA PREPARADA.
//    Los "?" son lugares vacíos que después se llenan con los datos.
//    Así MySQL trata lo que escribió la persona solo como texto, nunca
//    como parte de la orden SQL: esto evita la "inyección SQL" (que
//    alguien escriba código SQL en el formulario para romper o robar la base).
$consulta = mysqli_prepare($conexion,
    "INSERT INTO consultas (nombre, email, servicio, mensaje) VALUES (?, ?, ?, ?)");

// "ssss" = los 4 datos son strings (texto), en el mismo orden que los "?".
mysqli_stmt_bind_param($consulta, "ssss", $nombre, $email, $servicio, $mensaje);
mysqli_stmt_execute($consulta);   // ejecuta el INSERT: la consulta queda guardada

// 4) Volver al formulario mostrando el aviso de "¡Consulta enviada!".
//    El "#enviado" hace que el CSS (:target) muestre ese mensaje, sin JavaScript.
header("Location: contacto.html#enviado");
exit;
