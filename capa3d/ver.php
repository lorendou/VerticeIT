<?php
// =====================================================================
//  ver.php — Página de detalle de un producto (ver.php?id=N)
//
//  Muestra la foto grande, la ficha técnica, el precio y el botón para
//  agregar al carrito. Debajo está la sección "Preguntas al vendedor":
//   - Cualquiera puede leer las preguntas y las respuestas del dueño.
//   - Para preguntar hay que iniciar sesión (así sabemos quién pregunta).
//   - El dueño (admin) responde desde el panel (admin.php).
// =====================================================================

session_start();          // recupera la sesión (si inició sesión en login.php)
require "conexion.php";   // conexión a capa3d_db

$logueado = isset($_SESSION["id_usuario"]);
$esAdmin  = ($_SESSION["rol"] ?? "") === "admin";
$enCarrito = array_sum($_SESSION["carrito"] ?? []);   // cantidad de productos en el carrito

// El id del producto llega en la dirección: ver.php?id=3.
// (int) lo convierte a número: si alguien escribe texto raro, queda 0.
$id = (int) ($_GET["id"] ?? 0);

// =====================================================================
//  A) ACCIÓN: guardar una pregunta nueva (llega por POST)
// =====================================================================
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Solo pueden preguntar los usuarios que iniciaron sesión.
    if (!$logueado) {
        header("Location: login.html");
        exit;
    }

    // trim() saca los espacios del principio y del final.
    $pregunta = trim($_POST["pregunta"] ?? "");

    // Validación: ni vacía ni demasiado larga. mb_strlen() cuenta letras
    // (con tildes incluidas) y no bytes.
    if (mb_strlen($pregunta) < 5 || mb_strlen($pregunta) > 500) {
        $_SESSION["aviso"] = "⚠️ La pregunta tiene que tener entre 5 y 500 caracteres";
    } else {
        // Consulta preparada: los "?" se reemplazan por los datos de forma
        // segura, así nadie puede meter código SQL en la pregunta (inyección SQL).
        $sql = mysqli_prepare($conexion, "INSERT INTO preguntas (id_producto, id_usuario, pregunta) VALUES (?, ?, ?)");
        mysqli_stmt_bind_param($sql, "iis", $id, $_SESSION["id_usuario"], $pregunta);   // i = número, s = texto
        mysqli_stmt_execute($sql);
        $_SESSION["aviso"] = "✅ Enviaste tu pregunta. El vendedor te va a responder acá mismo.";
    }

    // POST → redirigir → GET: si se recarga la página, la pregunta no se manda dos veces.
    header("Location: ver.php?id=" . $id . "#preguntas");
    exit;
}

// =====================================================================
//  B) DATOS PARA MOSTRAR LA PÁGINA
// =====================================================================

// Traer el producto (solo si está visible en la tienda) con el nombre de su categoría.
$consulta = mysqli_prepare($conexion,
    "SELECT p.*, c.nombre AS categoria
     FROM productos p JOIN categorias c ON p.id_categoria = c.id_categoria
     WHERE p.id_producto = ? AND p.activo = 1");
mysqli_stmt_bind_param($consulta, "i", $id);
mysqli_stmt_execute($consulta);
$producto = mysqli_fetch_assoc(mysqli_stmt_get_result($consulta));

// Si el producto no existe o está oculto, volvemos al catálogo.
if (!$producto) {
    header("Location: index.php#catalogo");
    exit;
}

// Traer las preguntas de este producto con el nombre de quien preguntó.
// Las más nuevas primero (ORDER BY fecha DESC).
$consulta = mysqli_prepare($conexion,
    "SELECT pr.pregunta, pr.fecha, pr.respuesta, pr.fecha_respuesta, u.nombre
     FROM preguntas pr JOIN usuarios u ON pr.id_usuario = u.id_usuario
     WHERE pr.id_producto = ?
     ORDER BY pr.fecha DESC");
mysqli_stmt_bind_param($consulta, "i", $id);
mysqli_stmt_execute($consulta);
$preguntas = mysqli_fetch_all(mysqli_stmt_get_result($consulta), MYSQLI_ASSOC);

// Aviso de un solo uso ("Enviaste tu pregunta", "Agregaste ... al carrito").
$aviso = $_SESSION["aviso"] ?? "";
unset($_SESSION["aviso"]);

// Datos para mostrar (igual que en las tarjetas de index.php).
$stock    = (int) $producto["stock"];
$sinStock = $stock === 0;
$specs    = explode(" · ", $producto["descripcion"] ?? "");   // "1,75 mm · 190 °C" → chips
$slug     = mb_strtolower($producto["categoria"]);            // para el color de fondo de la foto
$esFoto   = preg_match('/\.(jpe?g|png|webp|svg)$/i', $producto["imagen"] ?? "");

if ($sinStock)       { $claseStock = "stock-no";   $textoStock = "Sin stock"; }
elseif ($stock < 15) { $claseStock = "stock-poco"; $textoStock = "Pocas unidades · $stock u."; }
else                 { $claseStock = "stock-ok";   $textoStock = "En stock · $stock u."; }

// Funciones de ayuda.
function e($texto) { return htmlspecialchars($texto ?? "", ENT_QUOTES, "UTF-8"); }   // evita XSS
function precio($valor) { return "$ " . number_format($valor, 0, ",", "."); }        // 18500 → $ 18.500
function fecha($valor) { return date("d/m/Y", strtotime($valor)); }                   // 2026-11-30 → 30/11/2026
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= e($producto["nombre"]) ?> | Capa3D</title>
  <link rel="icon" href="img/logo.svg" type="image/svg+xml">
  <link rel="stylesheet" href="css/estilos.css?v=<?= filemtime(__DIR__ . "/css/estilos.css") ?>">
  <script src="js/capa3d.js?v=<?= filemtime(__DIR__ . "/js/capa3d.js") ?>" defer></script>
</head>
<body>

  <?php if ($aviso !== ""): ?>
    <div class="toast"><?= e($aviso) ?></div>   <!-- aviso flotante que desaparece solo -->
  <?php endif; ?>

  <!-- ===== Encabezado (igual al de la tienda, más simple) ===== -->
  <header class="header">
    <div class="contenedor">
      <a href="index.php" class="marca"><img src="img/logo.svg" alt="Logo de Capa3D"><b>Capa<span>3D</span></b></a>
      <div class="acciones">
        <a href="<?= $logueado ? "carrito.php" : "login.html" ?>" class="carrito-btn" title="Ver carrito" aria-label="Ver carrito">
          <svg viewBox="0 0 24 24"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/></svg>
          <?php if ($enCarrito > 0): ?><span class="contador-carrito"><?= $enCarrito ?></span><?php endif; ?>
        </a>
        <?php if ($logueado): ?>
          <span class="usuario">Hola, <b><?= e($_SESSION["nombre"]) ?></b></span>
          <?php if ($esAdmin): ?><a href="admin.php" class="btn btn-borde-oscuro">Panel</a><?php endif; ?>
          <a href="logout.php" class="btn btn-borde-oscuro">Salir</a>
        <?php else: ?>
          <a href="login.html" class="btn btn-primario">Iniciar sesión</a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <main class="seccion">
    <div class="contenedor">
      <!-- Migas de pan: muestran dónde está el usuario y permiten volver. -->
      <p class="migas"><a href="index.php">Inicio</a> › <a href="index.php#<?= e($slug) ?>"><?= e($producto["categoria"]) ?></a> › <?= e($producto["nombre"]) ?></p>

      <!-- ===== 1. Detalle del producto: foto a la izquierda, datos a la derecha ===== -->
      <article class="detalle<?= $sinStock ? " agotado" : "" ?>">
        <div class="foto detalle-foto foto-<?= e($slug) ?>">
          <?php if ($esFoto): ?>
            <img class="foto-img" src="<?= e($producto["imagen"]) ?>" alt="<?= e($producto["nombre"]) ?>">
          <?php else: ?>
            <span class="emoji"><?= e($producto["imagen"]) ?></span>
          <?php endif; ?>
        </div>

        <div class="detalle-info">
          <span class="categoria"><?= e($producto["categoria"]) ?></span>
          <h1><?= e($producto["nombre"]) ?></h1>
          <ul class="specs">
            <?php foreach ($specs as $s): ?><li><?= e($s) ?></li><?php endforeach; ?>
          </ul>
          <?php if ($producto["material"]): ?>
            <p class="detalle-dato">Material: <b><?= e($producto["material"]) ?></b></p>
          <?php endif; ?>
          <p class="stock <?= $claseStock ?>"><?= e($textoStock) ?></p>

          <p class="detalle-precio"><?= precio($producto["precio"]) ?></p>
          <p class="cuotas"><?= $sinStock ? "Avisame cuando ingrese" : "3 cuotas sin interés de " . precio(round($producto["precio"] / 3)) ?></p>

          <div class="detalle-botones">
            <?php if ($sinStock): ?>
              <span class="btn btn-deshabilitado">Sin stock</span>
            <?php elseif ($logueado): ?>
              <!-- Mismo formulario que en el catálogo; "volver" le dice a carrito.php
                   que regrese a esta página en vez de al catálogo. -->
              <form action="carrito.php" method="post">
                <input type="hidden" name="accion" value="agregar">
                <input type="hidden" name="id" value="<?= $producto["id_producto"] ?>">
                <input type="hidden" name="volver" value="detalle">
                <button type="submit" class="btn btn-naranja btn-grande">Agregar al carrito</button>
              </form>
            <?php else: ?>
              <a href="login.html" class="btn btn-naranja btn-grande">Agregar al carrito</a>
            <?php endif; ?>
            <a href="#preguntas" class="btn btn-borde-oscuro btn-grande">Preguntar al vendedor</a>
          </div>
        </div>
      </article>

      <!-- ===== 2. Preguntas al vendedor ===== -->
      <section class="preguntas" id="preguntas">
        <h2>Preguntas al vendedor</h2>

        <?php if ($logueado && !$esAdmin): ?>
          <!-- Formulario para preguntar. "required" y "maxlength" los controla el
               navegador; igual se vuelven a revisar en PHP (arriba, parte A). -->
          <form method="post" class="form-pregunta">
            <label for="pregunta" class="etiqueta-campo">¿Tenés alguna duda sobre este producto?</label>
            <textarea id="pregunta" name="pregunta" rows="3" minlength="5" maxlength="500" required placeholder="Ej.: ¿Es compatible con mi Ender 3 V2?"></textarea>
            <button type="submit" class="btn btn-naranja">Enviar pregunta</button>
          </form>
        <?php elseif (!$logueado): ?>
          <p class="pregunta-login"><a href="login.html">Iniciá sesión</a> para hacerle una pregunta al vendedor.</p>
        <?php else: ?>
          <!-- El dueño no se pregunta a sí mismo: le indicamos dónde se responden. -->
          <p class="pregunta-login">Las preguntas se responden desde el <a href="admin.php#preguntas">panel de administración</a>.</p>
        <?php endif; ?>

        <?php if (count($preguntas) === 0): ?>
          <p class="sin-preguntas">Todavía nadie preguntó nada. ¡Hacé la primera pregunta!</p>
        <?php endif; ?>

        <!-- Lista de preguntas con su respuesta (si ya la tiene). -->
        <?php foreach ($preguntas as $pr): ?>
          <div class="pregunta">
            <p class="pregunta-texto">💬 <?= e($pr["pregunta"]) ?></p>
            <p class="pregunta-meta"><?= e($pr["nombre"]) ?> · <?= fecha($pr["fecha"]) ?></p>
            <?php if ($pr["respuesta"]): ?>
              <div class="respuesta">
                <p><?= e($pr["respuesta"]) ?></p>
                <p class="pregunta-meta">Respuesta de Capa3D · <?= fecha($pr["fecha_respuesta"]) ?></p>
              </div>
            <?php else: ?>
              <p class="respuesta-pendiente">Esperando respuesta del vendedor</p>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </section>
    </div>
  </main>
</body>
</html>
