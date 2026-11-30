<?php
// =====================================================================
//  carrito.php — Carrito de compras y confirmación del pedido
//
//  El carrito se guarda en la SESIÓN del usuario, como un arreglo:
//      $_SESSION["carrito"] = [ id_producto => cantidad, ... ]
//      Ejemplo: [1 => 2, 6 => 1]  →  2 filamentos PLA y 1 kit de boquillas.
//
//  Este archivo hace dos cosas:
//   A) Si llega un formulario (POST), ejecuta una acción:
//        agregar · sumar · restar · quitar · vaciar · confirmar
//      y después redirige (para que al recargar no se repita la acción).
//   B) Si no, muestra el carrito, el total y los pedidos anteriores.
//
//  Al CONFIRMAR, el pedido se guarda en las tablas "pedidos" y
//  "detalle_pedido" con estado "pendiente" y se pasa a pagar.php.
//  Según el diagrama de flujo de compra, el stock se descuenta recién
//  cuando se aprueba el pago (eso lo hace pagar.php), por eso acá
//  todavía no se toca el stock.
// =====================================================================

session_start();
require "conexion.php";

// PROTECCIÓN: para usar el carrito hay que haber iniciado sesión.
if (!isset($_SESSION["id_usuario"])) {
    header("Location: login.html");
    exit;
}

// Si el carrito todavía no existe, lo creamos vacío.
if (!isset($_SESSION["carrito"])) {
    $_SESSION["carrito"] = [];
}

// Función de ayuda: busca un producto activo por su id (consulta preparada).
// Devuelve la fila como arreglo, o null si no existe.
function buscarProducto($conexion, $id) {
    $consulta = mysqli_prepare($conexion,
        "SELECT id_producto, nombre, precio, stock FROM productos WHERE id_producto = ? AND activo = 1");
    mysqli_stmt_bind_param($consulta, "i", $id);   // "i" = el dato es un número entero
    mysqli_stmt_execute($consulta);
    return mysqli_fetch_assoc(mysqli_stmt_get_result($consulta));
}


// =====================================================================
//  A) ACCIONES (cuando llega un formulario con method="post")
// =====================================================================
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $accion = $_POST["accion"] ?? "";
    $id     = (int) ($_POST["id"] ?? 0);   // (int) convierte a número: si mandan texto raro, queda 0

    // ---------- Agregar un producto (desde la tienda) ----------
    if ($accion === "agregar") {
        $producto = buscarProducto($conexion, $id);
        $actual   = $_SESSION["carrito"][$id] ?? 0;   // cuántos tenía ya en el carrito

        if ($producto && $actual < $producto["stock"]) {
            $_SESSION["carrito"][$id] = $actual + 1;
            // Aviso de un solo uso que muestra index.php.
            $_SESSION["aviso"] = "✅ Agregaste " . $producto["nombre"] . " al carrito";
        } else {
            $_SESSION["aviso"] = "⚠️ No hay más stock de ese producto";
        }
        // Si se agregó desde la página de detalle (ver.php), volvemos ahí;
        // si no, a la tienda, a la tarjeta del producto (#producto-N).
        if (($_POST["volver"] ?? "") === "detalle") {
            header("Location: ver.php?id=" . $id);
        } else {
            header("Location: index.php#producto-" . $id);
        }
        exit;
    }

    // ---------- Sumar uno (+) ----------
    if ($accion === "sumar" && isset($_SESSION["carrito"][$id])) {
        $producto = buscarProducto($conexion, $id);
        if ($producto && $_SESSION["carrito"][$id] < $producto["stock"]) {   // no pasarse del stock
            $_SESSION["carrito"][$id]++;
        }
    }

    // ---------- Restar uno (−); si llega a 0, se quita ----------
    if ($accion === "restar" && isset($_SESSION["carrito"][$id])) {
        $_SESSION["carrito"][$id]--;
        if ($_SESSION["carrito"][$id] <= 0) {
            unset($_SESSION["carrito"][$id]);   // unset() borra ese elemento del arreglo
        }
    }

    // ---------- Quitar el producto del carrito ----------
    if ($accion === "quitar") {
        unset($_SESSION["carrito"][$id]);
    }

    // ---------- Vaciar todo el carrito ----------
    if ($accion === "vaciar") {
        $_SESSION["carrito"] = [];
    }

    // ---------- Confirmar la compra: guardar el pedido ----------
    if ($accion === "confirmar" && count($_SESSION["carrito"]) > 0) {
        $direccion = trim($_POST["direccion"] ?? "");

        if (mb_strlen($direccion) < 5) {
            $_SESSION["aviso"] = "⚠️ Escribí una dirección de envío válida";
            header("Location: carrito.php");
            exit;
        }

        // 1) Recalcular todo con los precios de la BASE (nunca confiar en
        //    precios que vengan del navegador) y armar las líneas del pedido.
        $lineas = [];
        $total  = 0;
        foreach ($_SESSION["carrito"] as $idProd => $cantidad) {
            $producto = buscarProducto($conexion, $idProd);
            if (!$producto) continue;                                 // si ya no existe, lo salteamos
            $cantidad = min($cantidad, (int) $producto["stock"]);     // no más que el stock
            if ($cantidad <= 0) continue;
            $subtotal = $producto["precio"] * $cantidad;
            $total   += $subtotal;
            $lineas[] = [$idProd, $cantidad, $producto["precio"], $subtotal];
        }

        if (count($lineas) > 0) {
            // 2) TRANSACCIÓN: el pedido y su detalle se guardan "todo o nada".
            //    Si algo falla en el medio, rollback() deshace lo que se hizo
            //    y no queda un pedido a medias en la base.
            mysqli_begin_transaction($conexion);
            try {
                // 2a) Guardar el pedido (estado "pendiente" hasta que se pague).
                $pedido = mysqli_prepare($conexion,
                    "INSERT INTO pedidos (id_usuario, estado, direccion_envio, total) VALUES (?, 'pendiente', ?, ?)");
                mysqli_stmt_bind_param($pedido, "isd", $_SESSION["id_usuario"], $direccion, $total);   // i = entero, s = texto, d = decimal
                mysqli_stmt_execute($pedido);
                $idPedido = mysqli_insert_id($conexion);   // número del pedido que MySQL acaba de crear

                // 2b) Guardar cada producto del pedido en detalle_pedido.
                $detalle = mysqli_prepare($conexion,
                    "INSERT INTO detalle_pedido (id_pedido, id_producto, cantidad, precio_unitario, subtotal) VALUES (?, ?, ?, ?, ?)");
                foreach ($lineas as [$idProd, $cantidad, $precioUnit, $subtotal]) {
                    mysqli_stmt_bind_param($detalle, "iiidd", $idPedido, $idProd, $cantidad, $precioUnit, $subtotal);
                    mysqli_stmt_execute($detalle);
                }

                mysqli_commit($conexion);   // todo salió bien: se confirma en la base
                $_SESSION["carrito"] = [];  // vaciamos el carrito
                $_SESSION["aviso"] = "🎉 Pedido #$idPedido registrado. Ahora pagalo con QR.";
                // Vamos directo a la pantalla de pago de ese pedido.
                header("Location: pagar.php?pedido=" . $idPedido);
                exit;
            } catch (Exception $error) {
                mysqli_rollback($conexion); // algo falló: se deshace todo
                $_SESSION["aviso"] = "⚠️ No se pudo registrar el pedido. Probá de nuevo.";
            }
        }
    }

    // Después de cualquier acción, volvemos a mostrar el carrito.
    // (Patrón "POST → redirigir → GET": así, si se recarga la página, no se repite la acción.)
    header("Location: carrito.php");
    exit;
}


// =====================================================================
//  B) MOSTRAR EL CARRITO
// =====================================================================

// Armar la lista de productos del carrito con sus datos de la base.
$items = [];
$total = 0;
foreach ($_SESSION["carrito"] as $idProd => $cantidad) {
    $producto = buscarProducto($conexion, $idProd);
    if (!$producto) continue;
    $producto["cantidad"] = $cantidad;
    $producto["subtotal"] = $producto["precio"] * $cantidad;
    $total += $producto["subtotal"];
    $items[] = $producto;
}

// Pedidos anteriores del usuario (los más nuevos primero).
$consulta = mysqli_prepare($conexion,
    "SELECT id_pedido, fecha, estado, total FROM pedidos WHERE id_usuario = ? ORDER BY fecha DESC, id_pedido DESC");
mysqli_stmt_bind_param($consulta, "i", $_SESSION["id_usuario"]);
mysqli_stmt_execute($consulta);
$pedidos = mysqli_fetch_all(mysqli_stmt_get_result($consulta), MYSQLI_ASSOC);

// Aviso de un solo uso (lo leemos y lo borramos).
$aviso = $_SESSION["aviso"] ?? "";
unset($_SESSION["aviso"]);

// Envío gratis desde $ 50.000 (como dice la barra de anuncio de la tienda).
$envioGratis = $total >= 50000;
$faltaParaEnvio = 50000 - $total;

function precio($valor) { return "$ " . number_format($valor, 0, ",", "."); }
function e($texto) { return htmlspecialchars($texto ?? "", ENT_QUOTES, "UTF-8"); }
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Mi carrito | Capa3D</title>
  <link rel="icon" href="img/logo.svg" type="image/svg+xml">
  <link rel="stylesheet" href="css/estilos.css?v=<?= filemtime(__DIR__ . "/css/estilos.css") ?>">
  <script src="js/capa3d.js?v=<?= filemtime(__DIR__ . "/js/capa3d.js") ?>" defer></script>
</head>
<body>

  <?php if ($aviso !== ""): ?>
    <div class="toast"><?= e($aviso) ?></div>   <!-- aviso flotante que desaparece solo -->
  <?php endif; ?>

  <!-- ===== Encabezado simple ===== -->
  <header class="header">
    <div class="contenedor">
      <a href="index.php" class="marca"><img src="img/logo.svg" alt="Logo de Capa3D"><b>Capa<span>3D</span></b></a>
      <div class="acciones">
        <span class="usuario">Hola, <b><?= e($_SESSION["nombre"]) ?></b></span>
        <a href="index.php#catalogo" class="btn btn-borde-oscuro">Seguir comprando</a>
        <a href="logout.php" class="btn btn-borde-oscuro">Salir</a>
      </div>
    </div>
  </header>

  <main class="seccion">
    <div class="contenedor">
      <div class="seccion-titulo">
        <span class="sobretitulo">Tu compra</span>
        <h2>Mi carrito</h2>
      </div>

      <?php if (count($items) === 0): ?>
        <!-- Carrito vacío -->
        <div class="carrito-vacio">
          <span>🛒</span>
          <p>Tu carrito está vacío.</p>
          <a href="index.php#catalogo" class="btn btn-naranja">Ver catálogo</a>
        </div>
      <?php else: ?>
        <!-- Carrito con productos: lista a la izquierda, resumen a la derecha -->
        <div class="carrito">
          <div class="carrito-lista">
            <?php foreach ($items as $item): ?>
              <div class="carrito-item">
                <div>
                  <h4><?= e($item["nombre"]) ?></h4>
                  <small><?= precio($item["precio"]) ?> c/u</small>
                </div>

                <!-- Botones − y +: cada uno es un mini formulario que manda la acción y el id. -->
                <div class="cantidad">
                  <form method="post"><input type="hidden" name="accion" value="restar"><input type="hidden" name="id" value="<?= $item["id_producto"] ?>"><button aria-label="Restar uno">−</button></form>
                  <span><?= $item["cantidad"] ?></span>
                  <form method="post"><input type="hidden" name="accion" value="sumar"><input type="hidden" name="id" value="<?= $item["id_producto"] ?>"><button aria-label="Sumar uno" <?= $item["cantidad"] >= $item["stock"] ? "disabled" : "" ?>>+</button></form>
                </div>

                <strong><?= precio($item["subtotal"]) ?></strong>

                <form method="post"><input type="hidden" name="accion" value="quitar"><input type="hidden" name="id" value="<?= $item["id_producto"] ?>"><button class="quitar" aria-label="Quitar producto">✕</button></form>
              </div>
            <?php endforeach; ?>

            <form method="post" class="vaciar"><input type="hidden" name="accion" value="vaciar"><button>Vaciar carrito</button></form>
          </div>

          <!-- Resumen y confirmación -->
          <aside class="carrito-resumen">
            <h3>Resumen</h3>
            <p><span>Subtotal</span><span><?= precio($total) ?></span></p>
            <p><span>Envío</span><span><?= $envioGratis ? "Gratis" : "A calcular" ?></span></p>
            <?php if (!$envioGratis): ?>
              <small class="falta-envio">Te faltan <?= precio($faltaParaEnvio) ?> para el envío gratis</small>
            <?php endif; ?>
            <p class="total"><span>Total</span><span><?= precio($total) ?></span></p>
            <small class="cuotas">o 3 cuotas sin interés de <?= precio(round($total / 3)) ?></small>

            <!-- Confirmar: pide la dirección de envío y guarda el pedido en la base. -->
            <form method="post" class="confirmar">
              <input type="hidden" name="accion" value="confirmar">
              <div class="campo">
                <label for="direccion">Dirección de envío</label>
                <input type="text" id="direccion" name="direccion" placeholder="Calle, número, ciudad" minlength="5" maxlength="150" required>
              </div>
              <button type="submit" class="btn btn-naranja btn-grande" style="width:100%;">Confirmar y pagar con QR</button>
              <small>En el paso siguiente pagás con Mercado Pago escaneando un QR (simulación).</small>
            </form>
          </aside>
        </div>
      <?php endif; ?>

      <!-- ===== Mis pedidos ===== -->
      <?php if (count($pedidos) > 0): ?>
        <h3 class="titulo-categoria">Mis pedidos <small><?= count($pedidos) ?></small></h3>
        <table class="tabla">
          <tr><th>Pedido</th><th>Fecha</th><th>Estado</th><th>Total</th><th></th></tr>
          <?php foreach ($pedidos as $ped): ?>
            <tr>
              <td>#<?= $ped["id_pedido"] ?></td>
              <td><?= date("d/m/Y H:i", strtotime($ped["fecha"])) ?></td>
              <td><span class="estado estado-<?= e($ped["estado"]) ?>"><?= e(ucfirst($ped["estado"])) ?></span></td>
              <td><?= precio($ped["total"]) ?></td>
              <!-- Si está pendiente, botón para pagarlo; si no, link para ver el comprobante. -->
              <td>
                <?php if ($ped["estado"] === "pendiente"): ?>
                  <a href="pagar.php?pedido=<?= $ped["id_pedido"] ?>" class="btn btn-naranja btn-chico">Pagar</a>
                <?php else: ?>
                  <a href="pagar.php?pedido=<?= $ped["id_pedido"] ?>" class="link-detalle">Ver detalle</a>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </table>
      <?php endif; ?>
    </div>
  </main>
</body>
</html>
