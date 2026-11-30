<?php
// =====================================================================
//  admin/logout.php — Cierra la sesión del panel
//
//  Borra los datos de la sesión y vuelve al login.
// =====================================================================

session_start();      // hay que "abrir" la sesión para poder borrarla
$_SESSION = [];       // vacía todos los datos guardados (admin_id, admin_nombre)
session_destroy();    // elimina la sesión del servidor

header("Location: login.html");   // vuelve a la pantalla de inicio de sesión
exit;
