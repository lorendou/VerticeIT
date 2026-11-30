<?php
// =====================================================================
//  producto.php — Alta y edición de productos (solo administrador)
//
//  El mismo archivo sirve para las dos cosas:
//   - producto.php          → formulario vacío para cargar un producto NUEVO.
//   - producto.php?id=5     → formulario con los datos del producto 5 para EDITARLO.
//
//  Cuando se envía el formulario (POST):
//   1. Se validan los datos del lado del servidor.
//   2. Si hay errores, se vuelve a mostrar el formulario con los errores
//      y con lo que la persona ya había escrito (para no perderlo).
//   3. Si está todo bien: INSERT (nuevo) o UPDATE (edición) con una
//      consulta preparada, y se vuelve al panel con un aviso.
//
//  Al lado del formulario hay una VISTA PREVIA de la tarjeta del producto
//  que se actualiza mientras se escribe (js/capa3d.js, parte 8).
// =====================================================================

session_start();

// PROTECCIÓN: solo el administrador puede cargar o editar productos.
if (($_SESSION["rol"] ?? "") !== "admin") {
    header("Location: login.html");
    exit;
}

require "conexion.php";

// Listas fijas para los menús desplegables (y para validar lo que llega).
// Imágenes posibles: fotos de img/productos/ (descargadas de Wikimedia Commons,
// con licencia libre) o emojis provisorios.
$emojis    = ["img/productos/filamento-pla.jpg", "img/productos/filamento-petg.jpg", "img/productos/filamento-tpu.jpg",
              "🧵", "🧪", "🔩", "🟫", "🧰", "♨️", "⚙️", "📡", "🌀", "🖨️", "🔧", "🧲", "💡", "📦"];

// ¿Es una ruta de imagen (y no un emoji)? Revisa si termina en .jpg, .png, etc.
function esFoto($valor) { return (bool) preg_match('/\.(jpe?g|png|webp|svg)$/i', $valor ?? ""); }
$etiquetas = ["" => "Sin sello", "Más vendido" => "Más vendido", "Nuevo" => "Nuevo"];

// Categorías para el menú desplegable.
$categorias = mysqli_fetch_all(
    mysqli_query($conexion, "SELECT id_categoria, nombre FROM categorias ORDER BY id_categoria"),
    MYSQLI_ASSOC
);
// array_column() arma una lista solo con los id: [1, 2, 3, 4, 5] (para validar).
$idsCategorias = array_column($categorias, "id_categoria");

// ¿Editar o nuevo? Si llega ?id=N en la dirección, es edición.
$id     = (int) ($_GET["id"] ?? 0);
$editar = $id > 0;

// Valores iniciales del formulario (vacíos para un producto nuevo).
$datos = [
    "id_categoria" => $idsCategorias[0] ?? 1,
    "nombre"       => "",
    "descripcion"  => "",
    "material"     => "",
    "precio"       => "",
    "stock"        => "",
    "imagen"       => "📦",
    "etiqueta"     => "",
    "activo"       => 1,
];

// Si es edición, traemos los datos del producto desde la base.
if ($editar) {
    $consulta = mysqli_prepare($conexion,
        "SELECT id_categoria, nombre, descripcion, material, precio, stock, imagen, etiqueta, activo
         FROM productos WHERE id_producto = ?");
    mysqli_stmt_bind_param($consulta, "i", $id);
    mysqli_stmt_execute($consulta);
    $fila = mysqli_fetch_assoc(mysqli_stmt_get_result($consulta));

    if (!$fila) {                       // si el producto no existe, volvemos al panel
        header("Location: admin.php");
        exit;
    }
    $datos = $fila;
    // En la base las características están separadas por " · ";
    // en el formulario se muestran una por renglón ("\n" = salto de línea).
    $datos["descripcion"] = str_replace(" · ", "\n", $datos["descripcion"] ?? "");
}

$errores = [];   // acá juntamos los mensajes de error de la validación


// =====================================================================
//  GUARDAR (cuando se envía el formulario)
// =====================================================================
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Leer y limpiar lo que llegó.
    $datos = [
        "id_categoria" => (int) ($_POST["id_categoria"] ?? 0),
        "nombre"       => trim($_POST["nombre"] ?? ""),
        "descripcion"  => trim($_POST["descripcion"] ?? ""),
        "material"     => trim($_POST["material"] ?? ""),
        "precio"       => trim($_POST["precio"] ?? ""),
        "stock"        => trim($_POST["stock"] ?? ""),
        "imagen"       => $_POST["imagen"] ?? "",
        "etiqueta"     => $_POST["etiqueta"] ?? "",
        // Un checkbox solo se envía si está tildado: isset() = ¿vino?
        "activo"       => isset($_POST["activo"]) ? 1 : 0,
    ];

    // ---------- Validaciones (del lado del servidor) ----------
    if (!in_array($datos["id_categoria"], $idsCategorias))  $errores[] = "Elegí una categoría válida.";
    if (mb_strlen($datos["nombre"]) < 3 || mb_strlen($datos["nombre"]) > 100) $errores[] = "El nombre debe tener entre 3 y 100 caracteres.";
    // is_numeric() = ¿es un número? El precio tiene que ser mayor a 0.
    if (!is_numeric($datos["precio"]) || $datos["precio"] <= 0) $errores[] = "El precio tiene que ser un número mayor a 0.";
    // ctype_digit() = ¿son todos dígitos? (así no acepta negativos ni decimales).
    if (!ctype_digit($datos["stock"]))                      $errores[] = "El stock tiene que ser un número entero (0 o más).";
    if (!in_array($datos["imagen"], $emojis, true))         $errores[] = "Elegí un ícono de la lista.";
    if (!array_key_exists($datos["etiqueta"], $etiquetas))  $errores[] = "Elegí un sello válido.";
    if (mb_strlen($datos["material"]) > 30)                 $errores[] = "El material puede tener hasta 30 caracteres.";

    // count($errores) === 0 → no hubo errores: guardamos.
    if (count($errores) === 0) {
        // Las características: un renglón cada una → las unimos con " · ".
        // preg_split("/\R/") corta el texto en cada salto de línea;
        // array_filter() saca los renglones vacíos; implode() las une.
        $renglones   = array_map("trim", preg_split("/\R/", $datos["descripcion"]));
        $descripcion = implode(" · ", array_filter($renglones));

        // Campos opcionales: si quedan vacíos se guardan como NULL (sin dato).
        $material = $datos["material"] !== "" ? $datos["material"] : null;
        $etiqueta = $datos["etiqueta"] !== "" ? $datos["etiqueta"] : null;
        $precio   = (float) $datos["precio"];
        $stock    = (int) $datos["stock"];

        if ($editar) {
            // UPDATE: modifica el producto existente (WHERE id_producto = ?).
            $sql = mysqli_prepare($conexion,
                "UPDATE productos SET id_categoria = ?, nombre = ?, descripcion = ?, material = ?, precio = ?,
                        stock = ?, imagen = ?, etiqueta = ?, activo = ?
                 WHERE id_producto = ?");
            // Tipos en orden: i s s s d i s s i i (entero, texto, decimal...).
            mysqli_stmt_bind_param($sql, "isssdissii",
                $datos["id_categoria"], $datos["nombre"], $descripcion, $material, $precio,
                $stock, $datos["imagen"], $etiqueta, $datos["activo"], $id);
            mysqli_stmt_execute($sql);
            $_SESSION["aviso"] = "✅ Se guardaron los cambios de " . $datos["nombre"];
        } else {
            // INSERT: crea un producto nuevo.
            $sql = mysqli_prepare($conexion,
                "INSERT INTO productos (id_categoria, nombre, descripcion, material, precio, stock, imagen, etiqueta, activo)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
            mysqli_stmt_bind_param($sql, "isssdissi",
                $datos["id_categoria"], $datos["nombre"], $descripcion, $material, $precio,
                $stock, $datos["imagen"], $etiqueta, $datos["activo"]);
            mysqli_stmt_execute($sql);
            $_SESSION["aviso"] = "✅ Se cargó el producto " . $datos["nombre"];
        }

        header("Location: admin.php");   // volvemos al panel
        exit;
    }
}

function e($texto) { return htmlspecialchars($texto ?? "", ENT_QUOTES, "UTF-8"); }
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $editar ? "Editar producto" : "Nuevo producto" ?> | Capa3D</title>
  <link rel="icon" href="img/logo.svg" type="image/svg+xml">
  <link rel="stylesheet" href="css/estilos.css?v=<?= filemtime(__DIR__ . "/css/estilos.css") ?>">
  <script src="js/capa3d.js?v=<?= filemtime(__DIR__ . "/js/capa3d.js") ?>" defer></script>  <!-- parte 8: vista previa en vivo -->
</head>
<body>

  <!-- ===== Encabezado del panel ===== -->
  <header class="header">
    <div class="contenedor">
      <a href="index.php" class="marca"><img src="img/logo.svg" alt="Logo de Capa3D"><b>Capa<span>3D</span></b></a>
      <div class="acciones">
        <span class="usuario">Hola, <b><?= e($_SESSION["nombre"]) ?></b></span>
        <a href="admin.php" class="btn btn-borde-oscuro">← Volver al panel</a>
      </div>
    </div>
  </header>

  <main class="seccion">
    <div class="contenedor">
      <div class="seccion-titulo">
        <span class="sobretitulo">Panel de administración</span>
        <h2><?= $editar ? "Editar producto" : "Nuevo producto" ?></h2>
        <p class="sub">Los cambios se ven en la tienda apenas los guardás.</p>
      </div>

      <?php if (count($errores) > 0): ?>
        <!-- Lista de errores de la validación (si los hubo). -->
        <div class="errores">
          <strong>Revisá estos datos:</strong>
          <ul><?php foreach ($errores as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
        </div>
      <?php endif; ?>

      <div class="editor">
        <!-- ===== Formulario =====
             Cada campo tiene un "name" (así llega a PHP) y un id (para la etiqueta y el JS).
             Validación HTML5 (required, min, step...) + validación en PHP arriba. -->
        <form method="post" class="editor-form" id="form-producto">

          <div class="fila-2">
            <div class="campo">
              <label for="nombre">Nombre</label>
              <input type="text" id="nombre" name="nombre" value="<?= e($datos["nombre"]) ?>" placeholder="Ej.: Filamento ABS 1 kg" minlength="3" maxlength="100" required>
            </div>
            <div class="campo">
              <label for="id_categoria">Categoría</label>
              <select id="id_categoria" name="id_categoria">
                <?php foreach ($categorias as $c): ?>
                  <!-- "selected" deja elegida la categoría actual del producto -->
                  <option value="<?= $c["id_categoria"] ?>" <?= (int) $datos["id_categoria"] === (int) $c["id_categoria"] ? "selected" : "" ?>><?= e($c["nombre"]) ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>

          <div class="campo">
            <label for="descripcion">Características <small>(una por renglón; cada una se ve como un chip)</small></label>
            <textarea id="descripcion" name="descripcion" rows="3" placeholder="1,75 mm&#10;230–250 °C&#10;Resistente al calor"><?= e($datos["descripcion"]) ?></textarea>
          </div>

          <div class="fila-3">
            <div class="campo">
              <label for="precio">Precio ($)</label>
              <!-- type="number" solo deja escribir números; min y step limitan los valores -->
              <input type="number" id="precio" name="precio" value="<?= e($datos["precio"]) ?>" min="1" step="0.01" placeholder="18500" required>
            </div>
            <div class="campo">
              <label for="stock">Stock (unidades)</label>
              <input type="number" id="stock" name="stock" value="<?= e($datos["stock"]) ?>" min="0" step="1" placeholder="20" required>
            </div>
            <div class="campo">
              <label for="material">Material <small>(opcional)</small></label>
              <input type="text" id="material" name="material" value="<?= e($datos["material"]) ?>" maxlength="30" placeholder="PLA, PETG...">
            </div>
          </div>

          <div class="fila-2">
            <div class="campo">
              <span class="etiqueta-campo">Ícono</span>
              <!-- Botones de radio: se puede elegir uno solo. El CSS los muestra como
                   cuadraditos con el emoji y marca el elegido (:checked). -->
              <div class="selector-emoji">
                <?php foreach ($emojis as $em): ?>
                  <label>
                    <input type="radio" name="imagen" value="<?= $em ?>" <?= $datos["imagen"] === $em ? "checked" : "" ?>>
                    <span><?php if (esFoto($em)): ?><img src="<?= e($em) ?>" alt="Foto"><?php else: ?><?= $em ?><?php endif; ?></span>
                  </label>
                <?php endforeach; ?>
              </div>
            </div>
            <div>
              <div class="campo">
                <label for="etiqueta">Sello en la foto</label>
                <select id="etiqueta" name="etiqueta">
                  <?php foreach ($etiquetas as $valor => $texto): ?>
                    <option value="<?= e($valor) ?>" <?= ($datos["etiqueta"] ?? "") === $valor ? "selected" : "" ?>><?= e($texto) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <label class="check">
                <input type="checkbox" id="activo" name="activo" <?= $datos["activo"] ? "checked" : "" ?>>
                Mostrar en la tienda
              </label>
            </div>
          </div>

          <div class="editor-botones">
            <button type="submit" class="btn btn-naranja btn-grande"><?= $editar ? "Guardar cambios" : "Cargar producto" ?></button>
            <a href="admin.php" class="btn btn-borde-oscuro btn-grande">Cancelar</a>
          </div>
        </form>

        <!-- ===== Vista previa =====
             Es la misma tarjeta que se ve en la tienda (mismas clases CSS).
             El JavaScript (capa3d.js, parte 8) la actualiza mientras se escribe.
             Sin JavaScript queda con los datos con los que se abrió la página. -->
        <aside class="vista-previa" id="vista-previa">
          <span class="sobretitulo">Vista previa</span>
          <article class="producto">
            <div class="foto" id="vp-foto">
              <span class="sello" id="vp-sello" hidden></span>
              <img class="foto-img" id="vp-foto-img" src="<?= esFoto($datos["imagen"]) ? e($datos["imagen"]) : "" ?>" alt="" <?= esFoto($datos["imagen"]) ? "" : "hidden" ?>>
              <span class="emoji" id="vp-emoji" <?= esFoto($datos["imagen"]) ? "hidden" : "" ?>><?= esFoto($datos["imagen"]) ? "" : e($datos["imagen"]) ?></span>
            </div>
            <div class="info">
              <span class="categoria" id="vp-categoria"></span>
              <h4 id="vp-nombre"><?= e($datos["nombre"] ?: "Nombre del producto") ?></h4>
              <ul class="specs" id="vp-specs"></ul>
              <p class="stock" id="vp-stock"></p>
              <div class="pie">
                <div>
                  <span class="precio" id="vp-precio">$ 0</span>
                  <span class="cuotas" id="vp-cuotas"></span>
                </div>
                <span class="btn btn-naranja btn-chico">Agregar</span>
              </div>
            </div>
          </article>
          <p class="vp-oculto" id="vp-oculto" hidden>👁️‍🗨️ Este producto está oculto: no se ve en la tienda.</p>
        </aside>
      </div>
    </div>
  </main>
</body>
</html>
