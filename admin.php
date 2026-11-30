<?php
// Panel de administración: solo entra un usuario con rol "admin".
session_start();
if (($_SESSION["rol"] ?? "") !== "admin") {
    header("Location: login.html");
    exit;
}
require "conexion.php";
$productos = mysqli_query($conexion,
    "SELECT p.nombre, c.nombre AS categoria, p.precio, p.stock
     FROM productos p JOIN categorias c ON p.id_categoria = c.id_categoria
     ORDER BY c.nombre, p.nombre");
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Panel de administración | Capa3D</title>
  <link rel="stylesheet" href="css/estilos.css">
</head>
<body>
  <header class="header">
    <div class="contenedor">
      <a href="index.html" class="marca"><img src="img/logo.svg" alt="Logo de Capa3D"><b>Capa<span>3D</span></b></a>
      <span>Hola, <?= htmlspecialchars($_SESSION["nombre"]) ?> · <a href="index.html">Ver tienda</a></span>
    </div>
  </header>

  <main class="seccion">
    <div class="contenedor">
      <h2>Panel de administración</h2>
      <p class="sub">Productos cargados en la base de datos.</p>
      <table class="tabla">
        <tr><th>Producto</th><th>Categoría</th><th>Precio</th><th>Stock</th></tr>
        <?php while ($p = mysqli_fetch_assoc($productos)): ?>
          <tr>
            <td><?= htmlspecialchars($p["nombre"]) ?></td>
            <td><?= htmlspecialchars($p["categoria"]) ?></td>
            <td>$ <?= number_format($p["precio"], 0, ",", ".") ?></td>
            <td><?= $p["stock"] ?></td>
          </tr>
        <?php endwhile; ?>
      </table>
    </div>
  </main>
</body>
</html>
