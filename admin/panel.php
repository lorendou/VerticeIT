<?php
// =====================================================================
//  admin/panel.php — Panel de administración de la consultora
//
//  Muestra las consultas que la gente dejó en el formulario de contacto.
//  Está protegido: solo se puede ver si se inició sesión en login.php.
//
//  Funciones:
//   - Filtrar: Todas / Pendientes / Atendidas  (panel.php?estado=pendientes)
//   - Checkbox "Atendida" en cada consulta: marca si ya se respondió.
//     Con JavaScript se guarda sola al tildarla (js/vertice.js, parte 9);
//     sin JavaScript hay un botón "Guardar" al lado.
//   - Exportar a Excel: exportar.php descarga las consultas del filtro elegido.
// =====================================================================

session_start();   // recupera la sesión (si la hay)

// PROTECCIÓN: si en la sesión no está "admin_id", es porque nadie
// inició sesión. Lo mandamos al login y cortamos acá, así nadie puede
// ver el panel escribiendo la dirección a mano.
if (!isset($_SESSION["admin_id"])) {
    header("Location: login.html");
    exit;
}

require "../conexion.php";   // conexión a vertice_db

// ---------- Token CSRF ----------
// Un "token" es un código al azar que se guarda en la sesión y viaja escondido
// en cada formulario del panel. Al recibir un POST comparamos los dos: si no
// coinciden, el pedido no salió de nuestro panel (por ejemplo, una página
// trampa que intenta marcar consultas usando la sesión abierta del admin).
// Esto protege contra el ataque llamado CSRF.
if (empty($_SESSION["token"])) {
    $_SESSION["token"] = bin2hex(random_bytes(16));   // 32 caracteres al azar
}

// ---------- Filtro elegido ----------
// Solo aceptamos estos tres valores; cualquier otro se toma como "todas".
$filtros = ["todas" => "Todas", "pendientes" => "Pendientes", "atendidas" => "Atendidas"];
$estado  = $_GET["estado"] ?? "todas";
if (!array_key_exists($estado, $filtros)) {
    $estado = "todas";
}

// ---------- Acción: marcar una consulta como atendida o pendiente ----------
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // hash_equals() compara los dos tokens de forma segura.
    if (!hash_equals($_SESSION["token"], $_POST["token"] ?? "")) {
        http_response_code(403);   // 403 = "prohibido"
        exit("Pedido no válido.");
    }

    $id = (int) ($_POST["id"] ?? 0);
    // El formulario manda un campo oculto "atendida" = 0 y, si el checkbox está
    // tildado, otro "atendida" = 1 que lo pisa. Así siempre llega 0 o 1.
    $atendida = ($_POST["atendida"] ?? "0") === "1" ? 1 : 0;

    $sql = mysqli_prepare($conexion, "UPDATE consultas SET atendida = ? WHERE id_consulta = ?");
    mysqli_stmt_bind_param($sql, "ii", $atendida, $id);
    mysqli_stmt_execute($sql);

    // Si el pedido vino del JavaScript (fetch), respondemos un dato corto
    // en formato JSON y no recargamos la página.
    if (($_POST["ajax"] ?? "") === "1") {
        header("Content-Type: application/json");
        echo json_encode(["ok" => true, "atendida" => $atendida]);
        exit;
    }

    // Sin JavaScript: volvemos al panel con el mismo filtro (POST → redirigir → GET).
    header("Location: panel.php?estado=" . $estado);
    exit;
}

// ---------- Traer las consultas ----------
// Según el filtro agregamos una condición WHERE. El texto de la condición
// lo elegimos nosotros (no viene del usuario), así que no hay riesgo de inyección.
$condiciones = [
    "todas"      => "",
    "pendientes" => "WHERE atendida = 0",
    "atendidas"  => "WHERE atendida = 1",
];
// Pendientes primero; dentro de cada grupo, de la más nueva a la más vieja.
$consultas = mysqli_query($conexion,
    "SELECT id_consulta, nombre, email, servicio, mensaje, fecha, atendida
     FROM consultas {$condiciones[$estado]}
     ORDER BY atendida ASC, fecha DESC");

$total = mysqli_num_rows($consultas);

// Cuántas pendientes hay en total (para el contador de arriba).
// SUM(atendida = 0) suma 1 por cada fila donde la condición es verdadera.
$resumen = mysqli_fetch_assoc(mysqli_query($conexion,
    "SELECT COUNT(*) AS total, SUM(atendida = 0) AS pendientes FROM consultas"));
$pendientes = (int) $resumen["pendientes"];

// Función de ayuda: escapa texto antes de mostrarlo (evita XSS).
function e($texto) { return htmlspecialchars($texto ?? "", ENT_QUOTES, "UTF-8"); }
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Panel | Vértice IT S.A.S.</title>
  <link rel="icon" href="../img/logo-vertice.svg" type="image/svg+xml">
  <link rel="stylesheet" href="../css/vertice.css">
  <script src="../js/vertice.js" defer></script> <!-- interacciones (guardar el checkbox sin recargar, sombra del encabezado) -->
</head>
<body>

  <!-- ===== Encabezado del panel ===== -->
  <header class="header">
    <div class="contenedor">
      <a href="../index.html" class="marca">
        <img src="../img/logo-vertice.svg" alt="Logo de Vértice IT">
        <b>Vértice <span>IT</span><small>Panel</small></b>
      </a>
      <nav class="nav">
        <!-- e() usa htmlspecialchars(): convierte < > " & en texto inofensivo, así
             si alguien guardó código en la base se ve como texto y no se ejecuta (XSS). -->
        <span class="saludo">Hola, <?= e($_SESSION["admin_nombre"]) ?></span>
        <a href="../index.html">Ver sitio</a>
        <a href="logout.php">Cerrar sesión</a>
      </nav>
    </div>
  </header>

  <main class="seccion">
    <div class="contenedor">

      <!-- Título, resumen y botón de exportar -->
      <div class="panel-titulo">
        <div>
          <h1>Consultas recibidas</h1>
          <p class="acceso-sub">
            <?= (int) $resumen["total"] ?> en total ·
            <b class="<?= $pendientes > 0 ? "texto-pendiente" : "texto-ok" ?>" id="contador-pendientes"><?= $pendientes ?> pendiente(s)</b>
          </p>
        </div>
        <!-- Descarga un archivo para Excel con las consultas del filtro elegido. -->
        <a href="exportar.php?estado=<?= $estado ?>" class="btn btn-azul">⬇ Exportar a Excel</a>
      </div>

      <!-- Filtros: enlaces que recargan el panel con ?estado=... -->
      <nav class="filtros-panel">
        <?php foreach ($filtros as $clave => $texto): ?>
          <a href="panel.php?estado=<?= $clave ?>" class="<?= $clave === $estado ? "activo" : "" ?>"><?= $texto ?></a>
        <?php endforeach; ?>
      </nav>

      <!-- Tabla con las consultas. El div permite deslizarla de costado en el celular. -->
      <div class="tabla-scroll">
        <table class="tabla tabla-consultas">
          <tr><th>Atendida</th><th>Fecha</th><th>Nombre</th><th>Email</th><th>Servicio</th><th>Mensaje</th></tr>

          <?php
          // Recorremos las filas una por una. mysqli_fetch_assoc() devuelve la
          // siguiente fila como un arreglo; cuando no quedan más, devuelve null.
          while ($c = mysqli_fetch_assoc($consultas)):
          ?>
            <!-- La clase "atendida" atenúa la fila (ver vertice.css). -->
            <tr class="<?= $c["atendida"] ? "atendida" : "" ?>">
              <td>
                <!-- Formulario del checkbox. class="form-atendida" lo usa el JavaScript
                     para guardarlo solo al tildar, sin recargar la página. -->
                <form method="post" action="panel.php?estado=<?= $estado ?>" class="form-atendida">
                  <input type="hidden" name="token" value="<?= $_SESSION["token"] ?>">  <!-- token CSRF -->
                  <input type="hidden" name="id" value="<?= $c["id_consulta"] ?>">
                  <input type="hidden" name="atendida" value="0">                       <!-- valor si NO está tildado -->
                  <label class="check-atendida">
                    <input type="checkbox" name="atendida" value="1" <?= $c["atendida"] ? "checked" : "" ?> aria-label="Marcar como atendida">
                  </label>
                  <!-- Sin JavaScript se usa este botón; con JavaScript se oculta. -->
                  <button type="submit" class="btn-guardar">Guardar</button>
                </form>
              </td>
              <!-- date() da formato a la fecha: día/mes/año hora:minutos -->
              <td><?= date("d/m/Y H:i", strtotime($c["fecha"])) ?></td>
              <td><?= e($c["nombre"]) ?></td>
              <!-- mailto: abre el programa de correo para responder -->
              <td><a href="mailto:<?= e($c["email"]) ?>" class="link-mail"><?= e($c["email"]) ?></a></td>
              <td><?= e($c["servicio"]) ?></td>
              <!-- nl2br() respeta los saltos de línea que escribió la persona -->
              <td><?= nl2br(e($c["mensaje"])) ?></td>
            </tr>
          <?php endwhile; ?>

          <?php if ($total === 0): ?>
            <tr><td colspan="6">No hay consultas <?= $estado === "todas" ? "todavía" : strtolower($filtros[$estado]) ?>.</td></tr>
          <?php endif; ?>
        </table>
      </div>
    </div>
  </main>

</body>
</html>
