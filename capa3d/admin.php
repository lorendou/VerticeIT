<?php
// =====================================================================
//  admin.php — Panel de administración de Capa3D
//
//  Lista los productos guardados en la base de datos.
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
      <a href="index.html" class="marca"><img src="img/logo.svg" alt="Logo de Capa3D"><b>Capa<span>3D</span></b></a>
      <!-- htmlspecialchars() muestra el texto de forma segura: si tuviera código
           HTML o JavaScript, se ve como texto y no se ejecuta (protección XSS). -->
      <?php /* La etiqueta corta "<?=" es lo mismo que "echo": imprime el valor en la página. */ ?>
      <span>Hola, <?= htmlspecialchars($_SESSION["nombre"]) ?> · <a href="index.html">Ver tienda</a> · <a href="logout.php">Cerrar sesión</a></span>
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
    </div>
  </main>
</body>
</html>
