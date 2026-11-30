<?php
// =====================================================================
//  pagar.php — Pago del pedido con QR (SIMULACIÓN de Mercado Pago)
//
//  Importante: esto NO cobra de verdad. Es una simulación para mostrar
//  el circuito completo del pago sin necesitar una cuenta de Mercado
//  Pago ni internet. El QR es de ejemplo (decorativo).
//
//  Recorrido (igual al diagrama de flujo del proceso de compra):
//   1. carrito.php confirma el pedido (estado "pendiente") y manda acá.
//   2. Se muestra el QR y el total del pedido.
//   3. "Simular pago aprobado":
//        - se descuenta el stock de cada producto,
//        - se guarda el pago en la tabla "pagos" (estado "aprobado"),
//        - el pedido pasa a "pagado".
//      Todo dentro de una TRANSACCIÓN: o se hace todo, o nada.
//   4. "Simular pago rechazado":
//        - se guarda el pago como "rechazado",
//        - el pedido sigue "pendiente" y se puede volver a intentar.
// =====================================================================

session_start();
require "conexion.php";

// PROTECCIÓN: hay que haber iniciado sesión.
if (!isset($_SESSION["id_usuario"])) {
    header("Location: login.html");
    exit;
}

// Número de pedido que llega en la dirección: pagar.php?pedido=5
// (int) lo convierte a número entero (si mandan algo raro, queda 0).
$idPedido = (int) ($_GET["pedido"] ?? 0);

// Buscar el pedido, pero SOLO si es del usuario que inició sesión
// (así nadie puede pagar o ver pedidos de otra persona cambiando el número).
$consulta = mysqli_prepare($conexion,
    "SELECT id_pedido, fecha, estado, direccion_envio, total FROM pedidos WHERE id_pedido = ? AND id_usuario = ?");
mysqli_stmt_bind_param($consulta, "ii", $idPedido, $_SESSION["id_usuario"]);
mysqli_stmt_execute($consulta);
$pedido = mysqli_fetch_assoc(mysqli_stmt_get_result($consulta));

// Si no existe (o no es suyo), volvemos al carrito.
if (!$pedido) {
    header("Location: carrito.php");
    exit;
}


// =====================================================================
//  ACCIONES: simular el resultado del pago (llegan por POST)
// =====================================================================
if ($_SERVER["REQUEST_METHOD"] === "POST" && $pedido["estado"] === "pendiente") {
    $accion = $_POST["accion"] ?? "";

    // Código de transacción inventado, como el que devolvería Mercado Pago.
    // random_bytes(6) genera 6 bytes al azar; bin2hex() los pasa a texto (12 letras/números).
    $codigo = "SIM-" . strtoupper(bin2hex(random_bytes(6)));

    // ---------- Pago APROBADO ----------
    if ($accion === "aprobar") {
        mysqli_begin_transaction($conexion);   // empieza la transacción
        try {
            // 1) Traer los productos del pedido.
            $detalle = mysqli_prepare($conexion, "SELECT id_producto, cantidad FROM detalle_pedido WHERE id_pedido = ?");
            mysqli_stmt_bind_param($detalle, "i", $idPedido);
            mysqli_stmt_execute($detalle);
            $lineas = mysqli_fetch_all(mysqli_stmt_get_result($detalle), MYSQLI_ASSOC);

            // 2) Descontar el stock de cada uno.
            //    "AND stock >= ?" asegura que nunca quede negativo: si no alcanza,
            //    MySQL no modifica la fila y mysqli_stmt_affected_rows() da 0.
            $restar = mysqli_prepare($conexion,
                "UPDATE productos SET stock = stock - ? WHERE id_producto = ? AND stock >= ?");
            foreach ($lineas as $l) {
                mysqli_stmt_bind_param($restar, "iii", $l["cantidad"], $l["id_producto"], $l["cantidad"]);
                mysqli_stmt_execute($restar);
                if (mysqli_stmt_affected_rows($restar) === 0) {
                    // throw "lanza" un error: salta directo al catch de abajo.
                    throw new Exception("Sin stock suficiente");
                }
            }

            // 3) Guardar el pago. La tabla "pagos" permite UN pago por pedido
            //    (id_pedido es UNIQUE). Si antes hubo un intento rechazado, con
            //    "ON DUPLICATE KEY UPDATE" se actualiza esa fila en vez de dar error.
            $pago = mysqli_prepare($conexion,
                "INSERT INTO pagos (id_pedido, metodo, monto, estado, codigo_transaccion, fecha_pago)
                 VALUES (?, 'Mercado Pago QR (simulado)', ?, 'aprobado', ?, NOW())
                 ON DUPLICATE KEY UPDATE estado = 'aprobado', codigo_transaccion = VALUES(codigo_transaccion), fecha_pago = NOW()");
            mysqli_stmt_bind_param($pago, "ids", $idPedido, $pedido["total"], $codigo);
            mysqli_stmt_execute($pago);

            // 4) El pedido pasa a "pagado".
            $actualizar = mysqli_prepare($conexion, "UPDATE pedidos SET estado = 'pagado' WHERE id_pedido = ?");
            mysqli_stmt_bind_param($actualizar, "i", $idPedido);
            mysqli_stmt_execute($actualizar);

            mysqli_commit($conexion);   // todo bien: se guardan los cambios
            $_SESSION["aviso"] = "✅ Pago aprobado. ¡Gracias por tu compra! Pedido #$idPedido pagado.";
        } catch (Exception $error) {
            mysqli_rollback($conexion); // algo falló: se deshace TODO (el stock vuelve a como estaba)
            $_SESSION["aviso"] = "⚠️ No se pudo aprobar: algún producto ya no tiene stock suficiente.";
        }
    }

    // ---------- Pago RECHAZADO ----------
    if ($accion === "rechazar") {
        // Se registra el intento fallido; el pedido sigue "pendiente" y el stock no se toca.
        $pago = mysqli_prepare($conexion,
            "INSERT INTO pagos (id_pedido, metodo, monto, estado, codigo_transaccion, fecha_pago)
             VALUES (?, 'Mercado Pago QR (simulado)', ?, 'rechazado', ?, NULL)
             ON DUPLICATE KEY UPDATE estado = 'rechazado', codigo_transaccion = VALUES(codigo_transaccion), fecha_pago = NULL");
        mysqli_stmt_bind_param($pago, "ids", $idPedido, $pedido["total"], $codigo);
        mysqli_stmt_execute($pago);
        $_SESSION["aviso"] = "❌ El pago fue rechazado. Podés intentar de nuevo.";
    }

    // Volvemos a esta misma página (POST → redirigir → GET).
    header("Location: pagar.php?pedido=" . $idPedido);
    exit;
}


// =====================================================================
//  MOSTRAR LA PANTALLA DE PAGO
// =====================================================================

// Productos del pedido (para el resumen), con su nombre.
$consulta = mysqli_prepare($conexion,
    "SELECT p.nombre, d.cantidad, d.subtotal
     FROM detalle_pedido d JOIN productos p ON d.id_producto = p.id_producto
     WHERE d.id_pedido = ?");
mysqli_stmt_bind_param($consulta, "i", $idPedido);
mysqli_stmt_execute($consulta);
$lineas = mysqli_fetch_all(mysqli_stmt_get_result($consulta), MYSQLI_ASSOC);

// Último intento de pago (si hubo).
$consulta = mysqli_prepare($conexion, "SELECT estado, codigo_transaccion, fecha_pago FROM pagos WHERE id_pedido = ?");
mysqli_stmt_bind_param($consulta, "i", $idPedido);
mysqli_stmt_execute($consulta);
$pago = mysqli_fetch_assoc(mysqli_stmt_get_result($consulta));

$aviso = $_SESSION["aviso"] ?? "";
unset($_SESSION["aviso"]);

// ---------- Dibujar el QR de ejemplo ----------
// Un QR real se genera con una librería. Como esto es una simulación,
// armamos una grilla de 21×21 cuadraditos que "parece" un QR:
//  - Los 3 cuadrados grandes de las esquinas (los "ojos") se dibujan fijos.
//  - El resto se pinta negro o blanco según md5() del número de pedido,
//    así cada pedido tiene su propio dibujo (siempre el mismo para ese pedido).
$tam = 21;
// md5() devuelve 32 caracteres hexadecimales. Como hay 21×21 = 441 celdas,
// juntamos 14 md5 distintos (14 × 32 = 448 caracteres): uno por celda.
$huella = "";
for ($k = 0; $k < 14; $k++) {
    $huella .= md5("capa3d-pedido-" . $idPedido . "-" . $k);   // .= agrega texto al final
}

// ¿La celda (fila, col) es parte de un "ojo"? Devuelve true si es negra, false si es blanca, null si no es ojo.
function celdaOjo($f, $c, $tam) {
    // Esquinas de los 3 ojos: arriba-izquierda, arriba-derecha, abajo-izquierda.
    foreach ([[0, 0], [0, $tam - 7], [$tam - 7, 0]] as [$of, $oc]) {
        $df = $f - $of;
        $dc = $c - $oc;
        if ($df >= 0 && $df < 7 && $dc >= 0 && $dc < 7) {
            // Borde exterior negro, anillo blanco, centro de 3×3 negro.
            $borde  = $df === 0 || $df === 6 || $dc === 0 || $dc === 6;
            $centro = $df >= 2 && $df <= 4 && $dc >= 2 && $dc <= 4;
            return $borde || $centro;
        }
    }
    return null;
}

function precio($valor) { return "$ " . number_format($valor, 0, ",", "."); }
function e($texto) { return htmlspecialchars($texto ?? "", ENT_QUOTES, "UTF-8"); }
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Pagar pedido #<?= $idPedido ?> | Capa3D</title>
  <link rel="icon" href="img/logo.svg" type="image/svg+xml">
  <link rel="stylesheet" href="css/estilos.css?v=<?= filemtime(__DIR__ . "/css/estilos.css") ?>">
  <script src="js/capa3d.js?v=<?= filemtime(__DIR__ . "/js/capa3d.js") ?>" defer></script>
</head>
<body>

  <?php if ($aviso !== ""): ?>
    <div class="toast"><?= e($aviso) ?></div>
  <?php endif; ?>

  <!-- ===== Encabezado simple ===== -->
  <header class="header">
    <div class="contenedor">
      <a href="index.php" class="marca"><img src="img/logo.svg" alt="Logo de Capa3D"><b>Capa<span>3D</span></b></a>
      <div class="acciones">
        <span class="usuario">Hola, <b><?= e($_SESSION["nombre"]) ?></b></span>
        <a href="carrito.php" class="btn btn-borde-oscuro">Mis pedidos</a>
        <a href="index.php" class="btn btn-borde-oscuro">Volver a la tienda</a>
      </div>
    </div>
  </header>

  <main class="seccion">
    <div class="contenedor pago">

      <!-- ===== Columna izquierda: el QR y los botones de simulación ===== -->
      <section class="pago-qr">
        <span class="simulacion">Modo simulación · no se realiza ningún cobro</span>

        <?php if ($pedido["estado"] === "pagado"): ?>
          <!-- Pedido ya pagado: comprobante -->
          <div class="pago-ok">
            <span>✅</span>
            <h2>¡Pago aprobado!</h2>
            <p>Tu pedido #<?= $idPedido ?> está pagado. Te avisamos por email cuando salga el envío.</p>
            <p class="codigo">Código de transacción: <b><?= e($pago["codigo_transaccion"] ?? "") ?></b></p>
            <a href="index.php" class="btn btn-naranja">Seguir comprando</a>
          </div>

        <?php else: ?>
          <h2>Escaneá el QR para pagar</h2>
          <p class="sub">Abrí la app de Mercado Pago en tu celular y escaneá el código.</p>

          <!-- QR de ejemplo: una grilla de 21×21 <i>; la clase "n" pinta la celda de negro.
               Las dos vueltas de for recorren filas (f) y columnas (c). -->
          <div class="qr" style="--tam: <?= $tam ?>" aria-label="Código QR de ejemplo" role="img">
            <?php
            for ($f = 0; $f < $tam; $f++) {
                for ($c = 0; $c < $tam; $c++) {
                    $ojo = celdaOjo($f, $c, $tam);
                    if ($ojo !== null) {
                        $negra = $ojo;
                    } else {
                        // Tomamos el carácter de la huella que le toca a esta celda y vemos si es "par":
                        // hexdec() pasa ese carácter hexadecimal (0–f) a número (0–15).
                        $negra = hexdec($huella[$f * $tam + $c]) % 2 === 0;
                    }
                    echo $negra ? '<i class="n"></i>' : '<i></i>';
                }
            }
            ?>
          </div>

          <p class="monto"><?= precio($pedido["total"]) ?></p>

          <?php if (($pago["estado"] ?? "") === "rechazado"): ?>
            <p class="intento-rechazado">El último intento de pago fue rechazado. Probá de nuevo.</p>
          <?php endif; ?>

          <!-- Botones de la simulación: cada uno manda la acción por POST. -->
          <div class="botones-simulacion">
            <form method="post">
              <input type="hidden" name="accion" value="aprobar">
              <button type="submit" class="btn btn-naranja btn-grande">Simular pago aprobado</button>
            </form>
            <form method="post">
              <input type="hidden" name="accion" value="rechazar">
              <button type="submit" class="btn btn-borde-oscuro btn-grande">Simular pago rechazado</button>
            </form>
          </div>
        <?php endif; ?>
      </section>

      <!-- ===== Columna derecha: resumen del pedido ===== -->
      <aside class="carrito-resumen">
        <h3>Pedido #<?= $idPedido ?></h3>
        <p><span>Estado</span><span class="estado estado-<?= e($pedido["estado"]) ?>"><?= e(ucfirst($pedido["estado"])) ?></span></p>
        <?php foreach ($lineas as $l): ?>
          <p><span><?= $l["cantidad"] ?> × <?= e($l["nombre"]) ?></span><span><?= precio($l["subtotal"]) ?></span></p>
        <?php endforeach; ?>
        <p class="total"><span>Total</span><span><?= precio($pedido["total"]) ?></span></p>
        <small class="envio-a">Envío a: <?= e($pedido["direccion_envio"]) ?></small>
      </aside>
    </div>
  </main>
</body>
</html>
