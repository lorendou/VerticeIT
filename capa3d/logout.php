<?php
// =====================================================================
//  logout.php — Cierra la sesión (sirve para clientes y administrador)
// =====================================================================

session_start();      // abre la sesión actual para poder borrarla
$_SESSION = [];       // borra los datos guardados (id, nombre, rol)
session_destroy();    // elimina la sesión del servidor

header("Location: index.php");   // vuelve a la tienda
exit;
