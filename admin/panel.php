<?php
// =====================================================================
//  admin/panel.php — Panel de administración de la consultora
//
//  Muestra las consultas que la gente dejó en el formulario de contacto.
//  Está protegido: solo se puede ver si se inició sesión en login.php.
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

// Traer todas las consultas, de la más nueva a la más vieja (DESC).
// Esta consulta no usa datos que escriba el usuario, por eso no hace
// falta prepararla con "?".
$consultas = mysqli_query($conexion,
    "SELECT nombre, email, servicio, mensaje, fecha FROM consultas ORDER BY fecha DESC");

// Cuántas consultas hay en total (para mostrar el número arriba de la tabla).
$total = mysqli_num_rows($consultas);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Panel | Vértice IT S.A.S.</title>
  <link rel="icon" href="../img/logo-vertice.svg" type="image/svg+xml">
  <link rel="stylesheet" href="../css/vertice.css">
  <script src="../js/vertice.js" defer></script> <!-- interacciones (ojito de la contraseña, sombra del encabezado) -->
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
        <!-- htmlspecialchars() convierte caracteres especiales (< > " &) en texto
             inofensivo antes de mostrarlos. Así, si alguien guardó código HTML o
             JavaScript en la base, se ve como texto y no se ejecuta (protección XSS). -->
        <span class="saludo">Hola, <?= htmlspecialchars($_SESSION["admin_nombre"]) ?></span>
        <a href="../index.html">Ver sitio</a>
        <a href="logout.php">Cerrar sesión</a>
      </nav>
    </div>
  </header>

  <main class="seccion">
    <div class="contenedor">
      <h1 style="margin-bottom:4px;">Consultas recibidas</h1>
      <?php /* La etiqueta corta "<?=" es lo mismo que "echo": imprime el valor en la página. */ ?>
      <p class="acceso-sub">Total: <?= $total ?> consulta(s) guardadas en la base de datos.</p>

      <!-- Tabla con las consultas. El div permite deslizarla de costado en el celular. -->
      <div class="tabla-scroll">
        <table class="tabla">
          <tr><th>Fecha</th><th>Nombre</th><th>Email</th><th>Servicio</th><th>Mensaje</th></tr>

          <?php
          // Recorremos las filas una por una. mysqli_fetch_assoc() devuelve la
          // siguiente fila como un arreglo (["nombre" => ..., "email" => ...]);
          // cuando no quedan más, devuelve null y el while termina.
          while ($c = mysqli_fetch_assoc($consultas)):
          ?>
            <tr>
              <!-- date() da formato a la fecha: día/mes/año hora:minutos -->
              <td><?= date("d/m/Y H:i", strtotime($c["fecha"])) ?></td>
              <td><?= htmlspecialchars($c["nombre"]) ?></td>
              <td><?= htmlspecialchars($c["email"]) ?></td>
              <td><?= htmlspecialchars($c["servicio"]) ?></td>
              <!-- nl2br() respeta los saltos de línea que escribió la persona -->
              <td><?= nl2br(htmlspecialchars($c["mensaje"])) ?></td>
            </tr>
          <?php endwhile; ?>

          <?php if ($total === 0): ?>
            <!-- Si no hay ninguna consulta, mostramos un aviso en vez de la tabla vacía -->
            <tr><td colspan="5">Todavía no llegó ninguna consulta.</td></tr>
          <?php endif; ?>
        </table>
      </div>
    </div>
  </main>

</body>
</html>
