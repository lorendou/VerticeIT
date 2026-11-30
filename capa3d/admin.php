<?php
// =====================================================================
//  admin.php — Panel de administración de Capa3D
//
//  Lista los productos guardados en la base de datos (con su stock
//  actualizado) y los pedidos de los clientes con el estado del pago.
//  Solo puede entrar un usuario con rol "admin".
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

// Traer los productos junto con el nombre de su categoría.
// JOIN une las tablas productos y categorias usando la clave foránea
// (productos.id_categoria = categorias.id_categoria).
// ORDER BY ordena primero por categoría y después por nombre.
$productos = mysqli_query($conexion,
    "SELECT p.nombre, c.nombre AS categoria, p.precio, p.stock
     FROM productos p JOIN categorias c ON p.id_categoria = c.id_categoria
     ORDER BY c.nombre, p.nombre");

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
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Panel de administración | Capa3D</title>
  <link rel="icon" href="img/logo.svg" type="image/svg+xml">
  <link rel="stylesheet" href="css/estilos.css">
  <script src="js/capa3d.js" defer></script>  <!-- interacciones con JavaScript -->
</head>
<body>

  <!-- ===== Encabezado del panel ===== -->
  <header class="header">
    <div class="contenedor">
      <a href="index.php" class="marca"><img src="img/logo.svg" alt="Logo de Capa3D"><b>Capa<span>3D</span></b></a>
      <!-- htmlspecialchars() muestra el texto de forma segura: si tuviera código
           HTML o JavaScript, se ve como texto y no se ejecuta (protección XSS). -->
      <?php /* La etiqueta corta "<?=" es lo mismo que "echo": imprime el valor en la página. */ ?>
      <span>Hola, <?= htmlspecialchars($_SESSION["nombre"]) ?> · <a href="index.php">Ver tienda</a> · <a href="logout.php">Cerrar sesión</a></span>
    </div>
  </header>

  <main class="seccion">
    <div class="contenedor">
      <h2>Panel de administración</h2>
      <p class="sub">Productos cargados en la base de datos.</p>

      <!-- Tabla de productos -->
      <table class="tabla">
        <tr><th>Producto</th><th>Categoría</th><th>Precio</th><th>Stock</th></tr>
        <?php
        // Recorre los productos uno por uno. mysqli_fetch_assoc() devuelve la
        // siguiente fila; cuando no hay más devuelve null y el while termina.
        while ($p = mysqli_fetch_assoc($productos)):
        ?>
          <tr>
            <td><?= htmlspecialchars($p["nombre"]) ?></td>
            <td><?= htmlspecialchars($p["categoria"]) ?></td>
            <!-- number_format() muestra el precio con punto de miles: 18500 → 18.500 -->
            <td>$ <?= number_format($p["precio"], 0, ",", ".") ?></td>
            <td><?= $p["stock"] ?></td>
          </tr>
        <?php endwhile; ?>
      </table>

      <!-- ===== Pedidos recibidos ===== -->
      <h2 style="margin-top:48px;">Pedidos</h2>
      <p class="sub">Pedidos de los clientes y el resultado de su pago (simulado con QR).</p>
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
            <td><?= htmlspecialchars($pe["nombre"] . " " . $pe["apellido"]) ?></td>
            <td><?= date("d/m/Y H:i", strtotime($pe["fecha"])) ?></td>
            <td>$ <?= number_format($pe["total"], 0, ",", ".") ?></td>
            <td><span class="estado estado-<?= htmlspecialchars($pe["estado"]) ?>"><?= htmlspecialchars(ucfirst($pe["estado"])) ?></span></td>
            <!-- Si hubo un intento de pago, mostramos su estado y el código; si no, una raya. -->
            <td><?= $pe["estado_pago"] ? htmlspecialchars(ucfirst($pe["estado_pago"]) . " · " . $pe["codigo_transaccion"]) : "—" ?></td>
          </tr>
        <?php endwhile; ?>
      </table>
    </div>
  </main>
</body>
</html>
