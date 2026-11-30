<?php
// =====================================================================
//  admin.php — Panel de administración de Capa3D
//
//  Solo puede entrar un usuario con rol "admin". Tiene tres partes:
//   1. Productos: lista todos (visibles y ocultos), con botones para
//      cargar uno nuevo, editarlo (producto.php) y ocultarlo/mostrarlo.
//   2. Pedidos: los pedidos de los clientes con el estado del pago.
//   3. Preguntas: las consultas que los clientes dejan en la página de
//      cada producto (ver.php); el dueño las responde desde acá.
//
//  ¿Por qué "ocultar" y no "borrar"? Un producto que ya está en algún
//  pedido no se puede borrar: la tabla detalle_pedido lo referencia con
//  una clave foránea, y borrarlo dejaría pedidos "huérfanos". Por eso se
//  usa la columna "activo": 0 = no se muestra en la tienda, pero sigue
//  en la base y los pedidos viejos quedan intactos.
// =====================================================================

session_start();   // recupera la sesión creada en login.php

// PROTECCIÓN: si no hay sesión o el rol no es "admin", se lo manda al
// login y se corta acá. Así nadie entra escribiendo la dirección a mano.
// (?? "" = si no existe el dato, usar texto vacío)
if (($_SESSION["rol"] ?? "") !== "admin") {
    header("Location: login.html");
    exit;
}

require "conexion.php";   // conexión a capa3d_db

// ---------- Acción: ocultar / mostrar un producto (llega por POST) ----------
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["accion"] ?? "") === "visibilidad") {
    $id = (int) ($_POST["id"] ?? 0);
    // "activo = 1 - activo" invierte el valor: si era 1 pasa a 0, y si era 0 pasa a 1.
    $sql = mysqli_prepare($conexion, "UPDATE productos SET activo = 1 - activo WHERE id_producto = ?");
    mysqli_stmt_bind_param($sql, "i", $id);
    mysqli_stmt_execute($sql);
    $_SESSION["aviso"] = "👁️ Se cambió la visibilidad del producto en la tienda";
    header("Location: admin.php");   // POST → redirigir → GET
    exit;
}

// ---------- Acción: responder una pregunta de un cliente (llega por POST) ----------
if ($_SERVER["REQUEST_METHOD"] === "POST" && ($_POST["accion"] ?? "") === "responder") {
    $idPregunta = (int) ($_POST["id"] ?? 0);
    $respuesta  = trim($_POST["respuesta"] ?? "");   // trim() saca los espacios de los bordes

    // Validación: la respuesta no puede estar vacía ni pasar de 1000 letras.
    if ($respuesta === "" || mb_strlen($respuesta) > 1000) {
        $_SESSION["aviso"] = "⚠️ La respuesta tiene que tener entre 1 y 1000 caracteres";
    } else {
        // Guardamos la respuesta y la fecha. NOW() = la fecha y hora actual.
        $sql = mysqli_prepare($conexion, "UPDATE preguntas SET respuesta = ?, fecha_respuesta = NOW() WHERE id_pregunta = ?");
        mysqli_stmt_bind_param($sql, "si", $respuesta, $idPregunta);   // s = texto, i = número
        mysqli_stmt_execute($sql);
        $_SESSION["aviso"] = "✅ Respuesta publicada en la página del producto";
    }
    header("Location: admin.php#preguntas");   // POST → redirigir → GET
    exit;
}

// Aviso de un solo uso (por ejemplo, "Se cargó el producto ...").
$aviso = $_SESSION["aviso"] ?? "";
unset($_SESSION["aviso"]);

// Traer TODOS los productos (también los ocultos) con el nombre de su categoría.
// JOIN une las tablas productos y categorias usando la clave foránea
// (productos.id_categoria = categorias.id_categoria).
$productos = mysqli_query($conexion,
    "SELECT p.id_producto, p.nombre, p.imagen, p.precio, p.stock, p.activo, c.nombre AS categoria
     FROM productos p JOIN categorias c ON p.id_categoria = c.id_categoria
     ORDER BY c.id_categoria, p.nombre");

// Traer los pedidos con el nombre del cliente y el resultado del pago.
// - JOIN usuarios: para mostrar quién compró (pedidos.id_usuario → usuarios).
// - LEFT JOIN pagos: trae el pago si existe; si el pedido todavía no tiene
//   ningún intento de pago, igual aparece (con los datos del pago vacíos).
$pedidos = mysqli_query($conexion,
    "SELECT pe.id_pedido, pe.fecha, pe.estado, pe.total, u.nombre, u.apellido,
            pa.estado AS estado_pago, pa.codigo_transaccion
     FROM pedidos pe
     JOIN usuarios u ON pe.id_usuario = u.id_usuario
     LEFT JOIN pagos pa ON pa.id_pedido = pe.id_pedido
     ORDER BY pe.id_pedido DESC");

// Traer las preguntas con el producto y el cliente.
// "respuesta IS NULL" vale 1 si no está respondida: ordenando por eso de
// mayor a menor, las que faltan responder quedan arriba de todo.
$preguntas = mysqli_query($conexion,
    "SELECT pr.id_pregunta, pr.id_producto, pr.pregunta, pr.fecha, pr.respuesta,
            p.nombre AS producto, u.nombre, u.apellido
     FROM preguntas pr
     JOIN productos p ON pr.id_producto = p.id_producto
     JOIN usuarios u  ON pr.id_usuario  = u.id_usuario
     ORDER BY pr.respuesta IS NULL DESC, pr.fecha DESC");

// Cuántas preguntas faltan responder (para mostrarlo en el título).
$sinResponder = mysqli_fetch_row(mysqli_query($conexion, "SELECT COUNT(*) FROM preguntas WHERE respuesta IS NULL"))[0];

// Funciones de ayuda.
function e($texto) { return htmlspecialchars($texto ?? "", ENT_QUOTES, "UTF-8"); }   // evita XSS
function precio($valor) { return "$ " . number_format($valor, 0, ",", "."); }        // 18500 → $ 18.500
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Panel de administración | Capa3D</title>
  <link rel="icon" href="img/logo.svg" type="image/svg+xml">
  <link rel="stylesheet" href="css/estilos.css?v=<?= filemtime(__DIR__ . "/css/estilos.css") ?>">
  <script src="js/capa3d.js?v=<?= filemtime(__DIR__ . "/js/capa3d.js") ?>" defer></script>  <!-- interacciones con JavaScript -->
</head>
<body>

  <?php if ($aviso !== ""): ?>
    <div class="toast"><?= e($aviso) ?></div>   <!-- aviso flotante que desaparece solo -->
  <?php endif; ?>

  <!-- ===== Encabezado del panel =====
       e() usa htmlspecialchars(): si el texto tuviera código HTML o JavaScript,
       se ve como texto y no se ejecuta (protección XSS). -->
  <header class="header">
    <div class="contenedor">
      <a href="index.php" class="marca"><img src="img/logo.svg" alt="Logo de Capa3D"><b>Capa<span>3D</span></b></a>
      <div class="acciones">
        <span class="usuario">Hola, <b><?= e($_SESSION["nombre"]) ?></b></span>
        <a href="index.php" class="btn btn-borde-oscuro">Ver tienda</a>
        <a href="logout.php" class="btn btn-borde-oscuro">Cerrar sesión</a>
      </div>
    </div>
  </header>

  <main class="seccion">
    <div class="contenedor">

      <!-- ===== 1. Productos ===== -->
      <div class="panel-titulo">
        <div>
          <span class="sobretitulo">Panel de administración</span>
          <h2>Productos</h2>
          <p class="sub">Todos los productos de la base de datos. Los ocultos no se ven en la tienda.</p>
        </div>
        <a href="producto.php" class="btn btn-naranja">+ Nuevo producto</a>
      </div>

      <div class="tabla-scroll">
        <table class="tabla">
          <tr><th></th><th>Producto</th><th>Categoría</th><th>Precio</th><th>Stock</th><th>Estado</th><th>Acciones</th></tr>
          <?php
          // Recorre los productos uno por uno. mysqli_fetch_assoc() devuelve la
          // siguiente fila; cuando no hay más devuelve null y el while termina.
          while ($p = mysqli_fetch_assoc($productos)):
              // Color del stock: rojo si no hay, ámbar si quedan menos de 10.
              $claseStock = $p["stock"] == 0 ? "stock-no" : ($p["stock"] < 10 ? "stock-poco" : "stock-ok");
          ?>
            <!-- La clase "fila-oculta" atenúa la fila de los productos ocultos. -->
            <tr class="<?= $p["activo"] ? "" : "fila-oculta" ?>">
              <!-- Miniatura: la foto si "imagen" es una ruta, o el emoji si no. -->
              <td class="celda-emoji">
                <?php if (preg_match('/\.(jpe?g|png|webp|svg)$/i', $p["imagen"] ?? "")): ?>
                  <img src="<?= e($p["imagen"]) ?>" alt="">
                <?php else: ?>
                  <?= e($p["imagen"]) ?>
                <?php endif; ?>
              </td>
              <td><?= e($p["nombre"]) ?></td>
              <td><?= e($p["categoria"]) ?></td>
              <td><?= precio($p["precio"]) ?></td>
              <td><span class="stock <?= $claseStock ?>"><?= $p["stock"] ?></span></td>
              <td><span class="estado <?= $p["activo"] ? "estado-pagado" : "" ?>"><?= $p["activo"] ? "Visible" : "Oculto" ?></span></td>
              <td class="celda-acciones">
                <!-- Editar: abre el formulario con los datos de este producto. -->
                <a href="producto.php?id=<?= $p["id_producto"] ?>" class="btn btn-borde-oscuro btn-chico">Editar</a>
                <!-- Ocultar / Mostrar: un mini formulario que manda la acción por POST. -->
                <form method="post">
                  <input type="hidden" name="accion" value="visibilidad">
                  <input type="hidden" name="id" value="<?= $p["id_producto"] ?>">
                  <button type="submit" class="btn btn-borde-oscuro btn-chico"><?= $p["activo"] ? "Ocultar" : "Mostrar" ?></button>
                </form>
              </td>
            </tr>
          <?php endwhile; ?>
        </table>
      </div>

      <!-- ===== 2. Pedidos recibidos ===== -->
      <h2 style="margin-top:48px;">Pedidos</h2>
      <p class="sub" style="margin-bottom:16px;">Pedidos de los clientes y el resultado de su pago (simulado con QR).</p>
      <div class="tabla-scroll">
        <table class="tabla">
          <tr><th>Pedido</th><th>Cliente</th><th>Fecha</th><th>Total</th><th>Estado</th><th>Pago</th></tr>
          <?php
          // mysqli_num_rows() = cuántas filas devolvió la consulta.
          if (mysqli_num_rows($pedidos) === 0):
          ?>
            <tr><td colspan="6">Todavía no hay pedidos.</td></tr>
          <?php endif; ?>
          <?php while ($pe = mysqli_fetch_assoc($pedidos)): ?>
            <tr>
              <td>#<?= $pe["id_pedido"] ?></td>
              <td><?= e($pe["nombre"] . " " . $pe["apellido"]) ?></td>
              <td><?= date("d/m/Y H:i", strtotime($pe["fecha"])) ?></td>
              <td><?= precio($pe["total"]) ?></td>
              <td><span class="estado estado-<?= e($pe["estado"]) ?>"><?= e(ucfirst($pe["estado"])) ?></span></td>
              <!-- Si hubo un intento de pago, mostramos su estado y el código; si no, una raya. -->
              <td><?= $pe["estado_pago"] ? e(ucfirst($pe["estado_pago"]) . " · " . $pe["codigo_transaccion"]) : "—" ?></td>
            </tr>
          <?php endwhile; ?>
        </table>
      </div>

      <!-- ===== 3. Preguntas de los clientes ===== -->
      <h2 style="margin-top:48px;" id="preguntas">Preguntas <span class="estado <?= $sinResponder > 0 ? "estado-pendiente" : "estado-pagado" ?>"><?= $sinResponder ?> sin responder</span></h2>
      <p class="sub" style="margin-bottom:16px;">Consultas que dejan los clientes en la página de cada producto. La respuesta se publica ahí mismo.</p>
      <div class="tabla-scroll">
        <table class="tabla">
          <tr><th>Producto</th><th>Cliente</th><th>Fecha</th><th>Pregunta</th><th>Respuesta</th></tr>
          <?php if (mysqli_num_rows($preguntas) === 0): ?>
            <tr><td colspan="5">Todavía no hay preguntas.</td></tr>
          <?php endif; ?>
          <?php while ($pr = mysqli_fetch_assoc($preguntas)): ?>
            <tr>
              <td><a href="ver.php?id=<?= $pr["id_producto"] ?>#preguntas" class="link-producto"><?= e($pr["producto"]) ?></a></td>
              <td><?= e($pr["nombre"] . " " . $pr["apellido"]) ?></td>
              <td><?= date("d/m/Y", strtotime($pr["fecha"])) ?></td>
              <td><?= e($pr["pregunta"]) ?></td>
              <td>
                <?php if ($pr["respuesta"]): ?>
                  <!-- Ya respondida: mostramos el texto. -->
                  <?= e($pr["respuesta"]) ?>
                <?php else: ?>
                  <!-- Sin responder: un mini formulario para contestar. -->
                  <form method="post" class="form-responder">
                    <input type="hidden" name="accion" value="responder">
                    <input type="hidden" name="id" value="<?= $pr["id_pregunta"] ?>">
                    <textarea name="respuesta" rows="2" maxlength="1000" required placeholder="Escribí tu respuesta…"></textarea>
                    <button type="submit" class="btn btn-naranja btn-chico">Responder</button>
                  </form>
                <?php endif; ?>
              </td>
            </tr>
          <?php endwhile; ?>
        </table>
      </div>
    </div>
  </main>
</body>
</html>
