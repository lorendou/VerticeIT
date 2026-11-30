<?php
// =====================================================================
//  admin/exportar.php — Exporta las consultas a un archivo para Excel
//
//  Genera un archivo .csv ("valores separados por comas") que Excel abre
//  directamente como planilla. No muestra ninguna página: el navegador
//  lo descarga.
//
//  Detalles para que Excel lo abra bien en español:
//   - Separador ";" (punto y coma): el Excel configurado en español usa la
//     coma para los decimales, así que espera ";" entre columnas.
//   - BOM al principio del archivo: 3 bytes especiales que le avisan a Excel
//     que el texto está en UTF-8, así las tildes y la ñ se ven bien.
//
//  Respeta el filtro del panel: exportar.php?estado=pendientes (o atendidas, o todas).
// =====================================================================

session_start();

// PROTECCIÓN: solo el administrador puede descargar las consultas
// (tienen datos personales: nombres y emails).
if (!isset($_SESSION["admin_id"])) {
    header("Location: login.html");
    exit;
}

require "../conexion.php";

// Mismo filtro que el panel (solo se aceptan estos tres valores).
$condiciones = [
    "todas"      => "",
    "pendientes" => "WHERE atendida = 0",
    "atendidas"  => "WHERE atendida = 1",
];
$estado = $_GET["estado"] ?? "todas";
if (!array_key_exists($estado, $condiciones)) {
    $estado = "todas";
}

$consultas = mysqli_query($conexion,
    "SELECT fecha, nombre, email, servicio, mensaje, atendida
     FROM consultas {$condiciones[$estado]}
     ORDER BY fecha DESC");

// Protección contra "inyección de fórmulas": si un texto empieza con
// = + - @ Excel lo interpreta como una fórmula y podría ejecutar algo
// peligroso al abrir el archivo. Le agregamos un apóstrofo adelante para
// que Excel lo trate como texto común.
function celdaSegura($texto) {
    $texto = (string) $texto;
    if ($texto !== "" && in_array($texto[0], ["=", "+", "-", "@"], true)) {
        $texto = "'" . $texto;
    }
    return $texto;
}

// ---------- Encabezados HTTP: le dicen al navegador que es una descarga ----------
// Nombre del archivo con la fecha de hoy, ej.: consultas-vertice-2026-11-30.csv
$nombreArchivo = "consultas-vertice-" . ($estado !== "todas" ? $estado . "-" : "") . date("Y-m-d") . ".csv";
header("Content-Type: text/csv; charset=UTF-8");
header("Content-Disposition: attachment; filename=\"$nombreArchivo\"");   // "attachment" = descargar

// "php://output" es la salida hacia el navegador; fopen() la abre como si fuera un archivo.
$salida = fopen("php://output", "w");

fwrite($salida, "\xEF\xBB\xBF");   // BOM UTF-8 (para que Excel muestre bien las tildes)

// Primera fila: los títulos de las columnas.
// fputcsv() escribe una fila separando con ";" y poniendo comillas donde haga falta
// (por ejemplo, si un mensaje tiene ";" o saltos de línea).
fputcsv($salida, ["Fecha", "Nombre", "Email", "Servicio", "Mensaje", "Atendida"], ";");

// Una fila por consulta.
while ($c = mysqli_fetch_assoc($consultas)) {
    fputcsv($salida, [
        date("d/m/Y H:i", strtotime($c["fecha"])),
        celdaSegura($c["nombre"]),
        celdaSegura($c["email"]),
        celdaSegura($c["servicio"]),
        celdaSegura($c["mensaje"]),
        $c["atendida"] ? "Sí" : "No",
    ], ";");
}

fclose($salida);   // cerramos la salida: el archivo terminó
exit;
