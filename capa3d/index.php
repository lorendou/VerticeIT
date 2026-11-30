<?php
// =====================================================================
//  index.php — Página principal de la tienda Capa3D
//  (proyecto desarrollado por Vértice IT S.A.S. para su cliente Capa3D)
//
//  Antes era index.html (fijo). Ahora es PHP para poder:
//   - Saber si el usuario inició sesión y mostrar "Hola, Juan · Salir"
//     en lugar de "Iniciar sesión".
//   - Mostrar cuántos productos tiene en el carrito.
//   - Armar el catálogo con los productos de la base de datos
//     (así la tienda y el panel del administrador siempre coinciden).
//
//  Partes de la página: anuncio, encabezado, banner con animación,
//  beneficios, catálogo, guía de materiales y pie.
// =====================================================================

session_start();          // recupera la sesión (si inició sesión en login.php)
require "conexion.php";   // conexión a capa3d_db

// ---------- ¿Quién está viendo la página? ----------
// isset() = ¿existe ese dato? Si existe "id_usuario" en la sesión, inició sesión.
$logueado = isset($_SESSION["id_usuario"]);
$nombre   = $_SESSION["nombre"] ?? "";
$esAdmin  = ($_SESSION["rol"] ?? "") === "admin";

// Cantidad de productos en el carrito. El carrito se guarda en la sesión
// como [id_producto => cantidad]; array_sum() suma todas las cantidades.
$enCarrito = array_sum($_SESSION["carrito"] ?? []);

// Aviso de un solo uso (por ejemplo "Agregaste ... al carrito"), que deja
// carrito.php en la sesión. Lo leemos y lo borramos para que no se repita.
$aviso = $_SESSION["aviso"] ?? "";
unset($_SESSION["aviso"]);

// ---------- Traer las categorías y los productos ----------
$categorias = mysqli_query($conexion, "SELECT id_categoria, nombre FROM categorias ORDER BY id_categoria");
$productos  = mysqli_query($conexion,
    "SELECT id_producto, id_categoria, nombre, descripcion, precio, stock, imagen, etiqueta
     FROM productos WHERE activo = 1 ORDER BY id_categoria, id_producto");

// Agrupamos los productos por categoría en un arreglo:
// $porCategoria[1] = [producto, producto...], $porCategoria[2] = [...]
$porCategoria = [];
while ($p = mysqli_fetch_assoc($productos)) {
    $porCategoria[$p["id_categoria"]][] = $p;   // [] = agregar al final de la lista
}

// Emoji de cada categoría para los botones de filtro (por id_categoria).
$iconos = [1 => "🧵", 2 => "🧪", 3 => "🔩", 4 => "🧰", 5 => "⚙️"];

// Función de ayuda: formatea un precio al estilo argentino (18500 → "$ 18.500").
function precio($valor) {
    return "$ " . number_format($valor, 0, ",", ".");
}

// Función de ayuda: escapa texto antes de mostrarlo (evita XSS).
function e($texto) {
    return htmlspecialchars($texto ?? "", ENT_QUOTES, "UTF-8");
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <!-- ===== Datos de la página (no se ven, los usa el navegador) ===== -->
  <meta charset="UTF-8">                                                    <!-- permite tildes y ñ -->
  <meta name="viewport" content="width=device-width, initial-scale=1.0">   <!-- se adapta al celular -->
  <title>Capa3D | Insumos para tu impresora 3D</title>                     <!-- texto de la pestaña -->
  <meta name="description" content="Filamentos, resinas, repuestos y upgrades para makers con impresora 3D en casa."> <!-- resumen para Google -->
  <link rel="icon" href="img/logo.svg" type="image/svg+xml">               <!-- ícono de la pestaña -->
  <!-- "?v=" + fecha de modificación del archivo (filemtime): cuando el CSS o el JS cambian,
       la dirección cambia y el navegador baja la versión nueva en vez de usar la guardada en caché. -->
  <link rel="stylesheet" href="css/estilos.css?v=<?= filemtime(__DIR__ . "/css/estilos.css") ?>">                           <!-- hoja de estilos -->
  <script src="js/capa3d.js?v=<?= filemtime(__DIR__ . "/js/capa3d.js") ?>" defer></script>  <!-- interacciones con JavaScript -->
</head>
<body>

  <!-- ===== Aviso de bienvenida =====
       Oculto por defecto. Aparece cuando login.php manda al cliente a
       "index.php#bienvenido" (selector :target de CSS, sin JavaScript). -->
  <div class="bienvenida" id="bienvenido">
    <div class="contenedor">
      ✅ Iniciaste sesión correctamente. ¡Ya podés agregar productos al carrito!
    </div>
  </div>

  <?php if ($aviso !== ""): ?>
    <!-- Aviso flotante ("Agregaste ... al carrito"). Desaparece solo con una
         animación de CSS (ver .toast en estilos.css). -->
    <div class="toast"><?= e($aviso) ?></div>
  <?php endif; ?>

  <!-- ===== 1. Barra de anuncio ===== -->
  <div class="anuncio">
    <div class="contenedor">
      🚚 <b>Envío gratis</b> en compras desde $ 50.000 · 💳 <b>3 cuotas sin interés</b> con Mercado Pago
    </div>
  </div>

  <!-- ===== 2. Encabezado =====
       La parte de la derecha cambia según si el usuario inició sesión. -->
  <header class="header">
    <div class="contenedor">
      <a href="index.php" class="marca">
        <img src="img/logo.svg" alt="Logo de Capa3D">
        <b>Capa<span>3D</span></b>
      </a>

      <!-- Botón ☰ del menú en el celular (lo hace funcionar js/capa3d.js, parte 2) -->
      <button class="boton-menu" aria-label="Abrir menú" aria-expanded="false">☰</button>

      <nav class="nav">
        <a href="#inicio">Inicio</a>
        <a href="#catalogo">Catálogo</a>
        <a href="#guia">Guía de materiales</a>
        <a href="#contacto">Contacto</a>
      </nav>

      <div class="acciones">
        <!-- Carrito: si inició sesión va a carrito.php; si no, al login.
             El numerito (.contador-carrito) muestra cuántos productos tiene. -->
        <a href="<?= $logueado ? "carrito.php" : "login.html" ?>" class="carrito-btn" title="Ver carrito" aria-label="Ver carrito">
          <svg viewBox="0 0 24 24"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.7 13.4a2 2 0 0 0 2 1.6h9.7a2 2 0 0 0 2-1.6L23 6H6"/></svg>
          <?php if ($enCarrito > 0): ?>
            <span class="contador-carrito"><?= $enCarrito ?></span>
          <?php endif; ?>
        </a>

        <?php if ($logueado): ?>
          <!-- Inició sesión: saludo con su nombre (viene de la base) y botón para salir. -->
          <span class="usuario">Hola, <b><?= e($nombre) ?></b></span>
          <?php if ($esAdmin): ?>
            <a href="admin.php" class="btn btn-borde-oscuro">Panel</a>
          <?php endif; ?>
          <a href="logout.php" class="btn btn-borde-oscuro">Salir</a>
        <?php else: ?>
          <!-- No inició sesión: botón para iniciarla. -->
          <a href="login.html" class="btn btn-primario">Iniciar sesión</a>
        <?php endif; ?>
      </div>
    </div>
  </header>

  <!-- ===== 3. Banner principal (hero) =====
       Fondo oscuro con una grilla, como la cama de una impresora 3D.
       A la derecha, una animación hecha solo con CSS: el cabezal va y viene
       y la pieza se "imprime" capa por capa. Cada <span> de .pieza es una
       capa; "--i" es su número de orden, que el CSS usa para calcular su
       ancho y su demora. -->
  <section class="hero" id="inicio">
    <div class="contenedor">
      <div class="hero-texto">
        <span class="hero-etiqueta">● Nuevos ingresos de filamento todas las semanas</span>
        <h1>Todo para tu impresora 3D, <span>capa por capa.</span></h1>
        <p>Filamentos, resinas, repuestos y upgrades seleccionados para makers que imprimen en casa. Con ficha técnica de cada producto y envíos a todo el país.</p>
        <div class="botones">
          <a href="#catalogo" class="btn btn-naranja btn-grande">Ver catálogo</a>
          <?php if (!$logueado): ?>
            <a href="registro.html" class="btn btn-borde btn-grande">Crear cuenta</a>
          <?php endif; ?>
        </div>
        <!-- Datos destacados debajo de los botones -->
        <ul class="hero-datos">
          <li><b>+120</b> productos</li>
          <li><b>24–72 h</b> de entrega</li>
          <li><b>5</b> categorías</li>
        </ul>
      </div>

      <!-- Animación de la impresora (decorativa: aria-hidden la oculta a lectores de pantalla). -->
      <div class="hero-visual" aria-hidden="true">
        <div class="impresora">
          <div class="eje"></div>       <!-- barra por donde se mueve el cabezal -->
          <div class="cabezal"></div>   <!-- el cabezal con la boquilla -->
          <div class="pieza">           <!-- la pieza que se imprime: 6 capas -->
            <span style="--i:0"></span>
            <span style="--i:1"></span>
            <span style="--i:2"></span>
            <span style="--i:3"></span>
            <span style="--i:4"></span>
            <span style="--i:5"></span>
          </div>
          <div class="cama"></div>      <!-- la cama de impresión -->
        </div>
        <div class="flotante f1">🧵 PLA · PETG · TPU</div>
        <div class="flotante f2">🌡️ Ficha técnica en cada producto</div>
      </div>
    </div>
  </section>

  <!-- ===== 4. Franja de beneficios (íconos SVG de línea) ===== -->
  <section class="beneficios" id="beneficios">
    <div class="contenedor">
      <div class="beneficio">
        <span class="icono"><svg viewBox="0 0 24 24"><path d="M1 3h15v13H1zM16 8h4l3 3v5h-7z"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg></span>
        <div><h3>Envíos a todo el país</h3><p>Seguimiento online de tu pedido.</p></div>
      </div>
      <div class="beneficio">
        <span class="icono"><svg viewBox="0 0 24 24"><path d="M9 2h6v4H9z"/><path d="M16 4h2a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h2"/><path d="M8 12h8M8 16h5"/></svg></span>
        <div><h3>Ficha técnica</h3><p>Temperatura, diámetro y compatibilidad.</p></div>
      </div>
      <div class="beneficio">
        <span class="icono"><svg viewBox="0 0 24 24"><rect x="1" y="4" width="22" height="16" rx="2"/><path d="M1 10h22"/></svg></span>
        <div><h3>Pago seguro</h3><p>Mercado Pago, hasta 3 cuotas sin interés.</p></div>
      </div>
      <div class="beneficio">
        <span class="icono"><svg viewBox="0 0 24 24"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg></span>
        <div><h3>Asesoramiento</h3><p>Te ayudamos a elegir el repuesto correcto.</p></div>
      </div>
    </div>
  </section>

  <!-- ===== 5. Catálogo (se arma con los productos de la base de datos) ===== -->
  <section class="seccion" id="catalogo">
    <div class="contenedor">
      <div class="seccion-titulo">
        <span class="sobretitulo">Tienda</span>
        <h2>Catálogo</h2>
        <p class="sub">Buscá un producto o filtrá por categoría.</p>
      </div>

      <!-- Barra del catálogo: buscador + filtros, fija arriba al bajar (sticky). -->
      <div class="barra-catalogo">
        <label class="buscador-caja">
          <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3"/></svg>
          <input type="search" id="buscador" class="buscador" placeholder="Buscar producto, material o impresora (ej.: PETG, Ender 3)" aria-label="Buscar productos">
        </label>

        <!-- Botones de categoría, uno por cada fila de la tabla "categorias".
             Sin JavaScript saltan a la sección; con JavaScript filtran (data-categoria). -->
        <nav class="filtros">
          <a class="filtro activo" href="#catalogo" data-categoria="todos">Todos</a>
          <?php
          // Guardamos las categorías en un arreglo para usarlas dos veces (filtros y secciones).
          $listaCategorias = mysqli_fetch_all($categorias, MYSQLI_ASSOC);
          foreach ($listaCategorias as $c):
              $slug = mb_strtolower($c["nombre"]);   // "Filamentos" → "filamentos" (para el id y el filtro)
          ?>
            <a class="filtro" href="#<?= e($slug) ?>" data-categoria="<?= e($slug) ?>"><?= $iconos[$c["id_categoria"]] ?? "" ?> <?= e($c["nombre"]) ?></a>
          <?php endforeach; ?>
        </nav>
      </div>

      <!-- Mensaje para cuando la búsqueda no encuentra nada (lo muestra el JS). -->
      <p class="sin-resultados" id="sin-resultados" hidden>😕 No encontramos productos con esa búsqueda. Probá con otra palabra.</p>

      <?php
      // ---------- Una sección por categoría ----------
      // foreach recorre cada categoría; si no tiene productos, la salteamos (continue).
      foreach ($listaCategorias as $c):
          $lista = $porCategoria[$c["id_categoria"]] ?? [];
          if (count($lista) === 0) continue;
          $slug = mb_strtolower($c["nombre"]);
      ?>
        <h3 class="titulo-categoria" id="<?= e($slug) ?>"><?= e($c["nombre"]) ?> <small><?= count($lista) ?> productos</small></h3>
        <div class="grilla">
          <?php
          // ---------- Una tarjeta por producto ----------
          foreach ($lista as $p):
              $stock    = (int) $p["stock"];
              $sinStock = $stock === 0;
              // explode() corta el texto en partes usando " · " como separador:
              // "1,75 mm · 190–220 °C" → ["1,75 mm", "190–220 °C"]. Cada parte es un chip.
              $specs = explode(" · ", $p["descripcion"] ?? "");

              // Sello de la foto: "Sin stock" manda; si no, la etiqueta de la base;
              // si no tiene etiqueta y quedan menos de 10, "Últimas unidades".
              $sello = $p["etiqueta"];
              if ($sinStock) $sello = "Sin stock";
              elseif (!$sello && $stock < 10) $sello = "Últimas unidades";
              // Clase CSS del sello según su texto (cada una tiene su color).
              $clasesSello = ["Más vendido" => "sello-top", "Nuevo" => "sello-nuevo", "Últimas unidades" => "sello-poco", "Sin stock" => "sello-agotado"];

              // Texto y color del stock: verde (15 o más), ámbar (menos de 15) o gris (0).
              if ($sinStock)      { $claseStock = "stock-no";   $textoStock = "Sin stock"; }
              elseif ($stock < 15) { $claseStock = "stock-poco"; $textoStock = "Pocas unidades · $stock u."; }
              else                 { $claseStock = "stock-ok";   $textoStock = "En stock · $stock u."; }
          ?>
            <!-- id="producto-N": carrito.php vuelve a esta tarjeta después de agregar. -->
            <article class="producto<?= $sinStock ? " agotado" : "" ?>" id="producto-<?= $p["id_producto"] ?>">
              <!-- La foto es un enlace a la página de detalle del producto (ver.php). -->
              <a href="ver.php?id=<?= $p["id_producto"] ?>" class="foto foto-<?= e($slug) ?>" aria-label="Ver detalle de <?= e($p["nombre"]) ?>">
                <?php
                // La columna "imagen" puede tener una RUTA a una foto (img/productos/...)
                // o un emoji provisorio. preg_match() revisa si termina en .jpg, .png, etc.
                if (preg_match('/\.(jpe?g|png|webp|svg)$/i', $p["imagen"] ?? "")):
                ?>
                  <!-- Foto real del producto: ocupa todo el recuadro (ver .foto-img en el CSS).
                       Va antes del sello para que el sello quede dibujado encima. -->
                  <img class="foto-img" src="<?= e($p["imagen"]) ?>" alt="<?= e($p["nombre"]) ?>" loading="lazy">
                <?php else: ?>
                  <span class="emoji"><?= e($p["imagen"]) ?></span>
                <?php endif; ?>
                <?php if ($sello): ?>
                  <span class="sello <?= $clasesSello[$sello] ?? "sello-top" ?>"><?= e($sello) ?></span>
                <?php endif; ?>
              </a>
              <div class="info">
                <span class="categoria"><?= e($c["nombre"]) ?></span>
                <!-- El nombre también lleva al detalle, donde se pueden hacer preguntas. -->
                <h4><a href="ver.php?id=<?= $p["id_producto"] ?>" class="link-producto"><?= e($p["nombre"]) ?></a></h4>
                <ul class="specs">
                  <?php foreach ($specs as $s): ?><li><?= e($s) ?></li><?php endforeach; ?>
                </ul>
                <p class="stock <?= $claseStock ?>"><?= e($textoStock) ?></p>
                <div class="pie">
                  <div>
                    <span class="precio"><?= precio($p["precio"]) ?></span>
                    <!-- round() redondea: el precio dividido 3 da el valor de cada cuota. -->
                    <span class="cuotas"><?= $sinStock ? "Avisame cuando ingrese" : "3 cuotas de " . precio(round($p["precio"] / 3)) ?></span>
                  </div>

                  <?php if ($sinStock): ?>
                    <span class="btn btn-deshabilitado btn-chico">Sin stock</span>
                  <?php elseif ($logueado): ?>
                    <!-- Inició sesión: un formulario chiquito manda el id del producto a
                         carrito.php, que lo suma al carrito guardado en la sesión. -->
                    <form action="carrito.php" method="post">
                      <input type="hidden" name="accion" value="agregar">          <!-- qué hacer -->
                      <input type="hidden" name="id" value="<?= $p["id_producto"] ?>"> <!-- qué producto -->
                      <button type="submit" class="btn btn-naranja btn-chico">Agregar</button>
                    </form>
                  <?php else: ?>
                    <!-- No inició sesión: para comprar hay que iniciarla primero. -->
                    <a href="login.html" class="btn btn-naranja btn-chico">Agregar</a>
                  <?php endif; ?>
                </div>
              </div>
            </article>
          <?php endforeach; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </section>

  <!-- ===== 6. Guía rápida de materiales =====
       <dl> = lista de definiciones: <dt> es el dato y <dd> su valor.
       La barrita .nivel muestra la dificultad; su ancho lo da "--nivel" (1 a 3). -->
  <section class="seccion guia" id="guia">
    <div class="contenedor">
      <div class="seccion-titulo">
        <span class="sobretitulo">Guía rápida</span>
        <h2>¿Qué material elijo?</h2>
        <p class="sub">Una comparación simple para acertar en tu próxima impresión.</p>
      </div>
      <div class="guia-grilla">
        <article class="material">
          <h3>PLA</h3>
          <p>El más fácil de imprimir. Ideal para figuras, prototipos y para empezar.</p>
          <dl>
            <dt>Temperatura</dt><dd>190–220 °C</dd>
            <dt>Cama caliente</dt><dd>Opcional</dd>
            <dt>Dificultad</dt><dd><span class="nivel" style="--nivel:1"></span></dd>
          </dl>
        </article>
        <article class="material">
          <h3>PETG</h3>
          <p>Más resistente y flexible que el PLA. Para piezas que se usan de verdad.</p>
          <dl>
            <dt>Temperatura</dt><dd>230–250 °C</dd>
            <dt>Cama caliente</dt><dd>70–80 °C</dd>
            <dt>Dificultad</dt><dd><span class="nivel" style="--nivel:2"></span></dd>
          </dl>
        </article>
        <article class="material">
          <h3>TPU</h3>
          <p>Flexible como goma. Fundas de celular, juntas y ruedas.</p>
          <dl>
            <dt>Temperatura</dt><dd>210–230 °C</dd>
            <dt>Velocidad</dt><dd>Baja</dd>
            <dt>Dificultad</dt><dd><span class="nivel" style="--nivel:3"></span></dd>
          </dl>
        </article>
        <article class="material">
          <h3>Resina</h3>
          <p>Detalle altísimo para miniaturas y joyería. Requiere impresora SLA/MSLA.</p>
          <dl>
            <dt>Luz</dt><dd>405 nm</dd>
            <dt>Post-proceso</dt><dd>Lavado + curado</dd>
            <dt>Dificultad</dt><dd><span class="nivel" style="--nivel:2"></span></dd>
          </dl>
        </article>
      </div>
    </div>
  </section>

  <!-- ===== 7. Pie de página ===== -->
  <footer class="footer" id="contacto">
    <div class="contenedor">
      <div class="footer-columnas">
        <div>
          <a href="index.php" class="marca marca-clara"><img src="img/logo.svg" alt=""><b>Capa<span>3D</span></b></a>
          <p>Insumos para impresión 3D hogareña. Elegidos por makers, para makers.</p>
        </div>
        <div>
          <h4>Tienda</h4>
          <ul>
            <li><a href="#filamentos">Filamentos</a></li>
            <li><a href="#resinas">Resinas</a></li>
            <li><a href="#repuestos">Repuestos</a></li>
            <li><a href="#upgrades">Upgrades</a></li>
          </ul>
        </div>
        <div>
          <h4>Mi cuenta</h4>
          <ul>
            <?php if ($logueado): ?>
              <li><a href="carrito.php">Mi carrito y pedidos</a></li>
              <li><a href="logout.php">Cerrar sesión</a></li>
            <?php else: ?>
              <li><a href="login.html">Iniciar sesión</a></li>
              <li><a href="registro.html">Crear cuenta</a></li>
            <?php endif; ?>
            <li><a href="#guia">Guía de materiales</a></li>
          </ul>
        </div>
        <div>
          <h4>Contacto</h4>
          <ul>
            <li>contacto@capa3d.com.ar</li>
            <li>(011) 4000-3030</li>
            <li>Lunes a viernes de 9 a 18 h</li>
          </ul>
        </div>
      </div>
      <div class="footer-base">
        <div class="pagos">
          <span>Mercado Pago</span><span>Visa</span><span>Mastercard</span><span>Transferencia</span>
        </div>
        <p>© 2026 Capa3D · Sitio desarrollado por <a href="../index.html"><strong>Vértice IT S.A.S.</strong></a></p>
      </div>
      <!-- Créditos de las fotos: las licencias Creative Commons piden nombrar al autor y la licencia. -->
      <p class="creditos">Fotos de filamentos: Creative Tools (CC BY 2.0), Suit (CC BY-SA 4.0) y Tatár Lehel (CC BY-SA 3.0), vía <a href="https://commons.wikimedia.org" rel="noopener">Wikimedia Commons</a>.</p>
    </div>
  </footer>

</body>
</html>
