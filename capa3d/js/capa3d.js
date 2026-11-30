// =====================================================================
//  capa3d.js — Interacciones de la tienda Capa3D
//  (desarrollado por Vértice IT S.A.S. para su cliente Capa3D)
//
//  La tienda funciona igual sin este archivo; el JavaScript agrega:
//    1. Clase "js" en <html> (para el CSS).
//    2. Menú desplegable en el celular (botón ☰).
//    3. Catálogo: filtrar por categoría sin recargar la página.
//    4. Catálogo: buscador en vivo por nombre o detalle.
//    5. Login y registro: botón para mostrar u ocultar la contraseña.
//    6. Registro: medidor de seguridad de la contraseña.
//    7. Registro: aviso en vivo si las dos contraseñas no coinciden.
//    8. Panel del admin: vista previa en vivo del producto (producto.php).
//
//  Se carga con "defer": se ejecuta cuando el HTML ya terminó de cargar.
//  Cada parte primero se fija si los elementos existen en la página
//  (if (...)), porque el mismo archivo lo usan index, login y registro.
// =====================================================================


// ---------- 1. Marcar que JavaScript está activo ----------
document.documentElement.classList.add("js");


// ---------- 2. Menú desplegable en el celular ----------
const botonMenu = document.querySelector(".boton-menu");
const menu = document.querySelector(".nav");

if (botonMenu && menu) {
  botonMenu.addEventListener("click", function () {
    menu.classList.toggle("abierto");                 // abre o cierra el menú
    const abierto = menu.classList.contains("abierto");
    botonMenu.setAttribute("aria-expanded", abierto); // para lectores de pantalla
    botonMenu.textContent = abierto ? "✕" : "☰";
  });

  // Al tocar una opción del menú, se cierra solo.
  menu.querySelectorAll("a").forEach(function (enlace) {
    enlace.addEventListener("click", function () {
      menu.classList.remove("abierto");
      botonMenu.textContent = "☰";
    });
  });
}


// ---------- 3 y 4. Catálogo: filtros por categoría y buscador ----------
// Guardamos dos cosas: qué categoría está elegida y qué texto se buscó.
// Cada vez que cambia alguna, la función aplicarFiltros() decide qué
// productos se muestran y cuáles se esconden.
const buscador = document.querySelector("#buscador");
const botonesFiltro = document.querySelectorAll(".filtro");
const productos = document.querySelectorAll(".producto");
const sinResultados = document.querySelector("#sin-resultados");

let categoriaElegida = "todos";   // "let" porque el valor va a cambiar
let textoBuscado = "";

// Quita tildes y pasa a minúsculas, para que buscar "petg" encuentre "PETG"
// y "resina estandar" encuentre "Resina estándar".
function normalizar(texto) {
  return texto.toLowerCase().normalize("NFD").replace(/[̀-ͯ]/g, "");
}

function aplicarFiltros() {
  let visibles = 0;   // contamos cuántos productos quedan a la vista

  productos.forEach(function (producto) {
    // La categoría de cada producto está escrita en su etiqueta naranja (<span class="categoria">).
    const categoria = normalizar(producto.querySelector(".categoria").textContent);
    const texto = normalizar(producto.textContent);   // todo el texto de la tarjeta

    // Se muestra si cumple las DOS condiciones (&& = "y"):
    const cumpleCategoria = categoriaElegida === "todos" || categoria === categoriaElegida;
    const cumpleBusqueda = texto.includes(textoBuscado);   // includes() = ¿contiene ese texto?
    const mostrar = cumpleCategoria && cumpleBusqueda;

    producto.hidden = !mostrar;   // hidden = true lo esconde; "!" invierte el valor
    if (mostrar) visibles++;      // ++ suma 1
  });

  // Escondemos el título de una categoría si no le quedó ningún producto visible.
  document.querySelectorAll(".titulo-categoria").forEach(function (titulo) {
    const grilla = titulo.nextElementSibling;   // la grilla que está justo después del título
    const algunoVisible = grilla.querySelector(".producto:not([hidden])") !== null;
    titulo.hidden = !algunoVisible;
    grilla.hidden = !algunoVisible;
  });

  // Si no quedó ningún producto, mostramos el mensaje "no encontramos...".
  if (sinResultados) sinResultados.hidden = visibles > 0;
}

// Botones de categoría: en vez de saltar a la sección (como hacen sin JS),
// filtran el catálogo y marcan el botón elegido.
botonesFiltro.forEach(function (boton) {
  boton.addEventListener("click", function (evento) {
    evento.preventDefault();   // cancela el salto del enlace (#filamentos)

    // dataset.categoria lee el atributo data-categoria del botón.
    categoriaElegida = boton.dataset.categoria;

    // Sacamos la marca "activo" de todos y se la ponemos solo al elegido.
    botonesFiltro.forEach(function (b) { b.classList.remove("activo"); });
    boton.classList.add("activo");

    aplicarFiltros();
  });
});

// Buscador: filtra con cada letra que se escribe (evento "input").
if (buscador) {
  buscador.addEventListener("input", function () {
    textoBuscado = normalizar(buscador.value.trim());
    aplicarFiltros();
  });
}


// ---------- 5. Mostrar / ocultar contraseña ----------
// A cada campo de contraseña le agregamos un botón con un ojito que
// cambia el campo entre type="password" (puntitos) y type="text" (visible).
document.querySelectorAll('input[type="password"]').forEach(function (campo) {
  const boton = document.createElement("button");
  boton.type = "button";   // para que no envíe el formulario
  boton.className = "ver-clave";
  boton.textContent = "👁";
  boton.setAttribute("aria-label", "Mostrar contraseña");

  // Envolvemos el campo para poder ubicar el ojito encima, a la derecha.
  const envoltorio = document.createElement("span");
  envoltorio.className = "con-ojo";
  campo.before(envoltorio);
  envoltorio.append(campo, boton);

  boton.addEventListener("click", function () {
    const oculta = campo.type === "password";
    campo.type = oculta ? "text" : "password";
    boton.textContent = oculta ? "🙈" : "👁";
    boton.setAttribute("aria-label", oculta ? "Ocultar contraseña" : "Mostrar contraseña");
  });
});


// ---------- 6. Medidor de seguridad de la contraseña (registro.html) ----------
const clave = document.querySelector("#password");
const medidor = document.querySelector("#medidor");   // solo existe en registro.html

if (clave && medidor) {
  clave.addEventListener("input", function () {
    const valor = clave.value;
    let puntos = 0;

    // Sumamos un punto por cada regla que cumple.
    // Las expresiones /[A-Z]/ etc. son "expresiones regulares": patrones de texto.
    // test() devuelve true si el texto tiene algo que coincide con el patrón.
    if (valor.length >= 6) puntos++;            // al menos 6 caracteres
    if (valor.length >= 10) puntos++;           // 10 o más caracteres
    if (/[A-Z]/.test(valor)) puntos++;          // tiene alguna mayúscula
    if (/[0-9]/.test(valor)) puntos++;          // tiene algún número
    if (/[^A-Za-z0-9]/.test(valor)) puntos++;   // tiene algún símbolo (!, @, #...)

    // Según los puntos, elegimos el texto y el nivel (el color lo pone el CSS).
    let nivel = "debil";
    let texto = "Débil";
    if (puntos >= 4) { nivel = "fuerte"; texto = "Fuerte"; }
    else if (puntos >= 2) { nivel = "media"; texto = "Media"; }

    medidor.className = "medidor " + nivel;                 // cambia el color de la barra
    medidor.querySelector("span").style.width = (puntos / 5 * 100) + "%";   // largo de la barra
    medidor.querySelector("small").textContent = valor ? "Seguridad: " + texto : "";
  });
}


// ---------- 7. Aviso si las contraseñas no coinciden (registro.html) ----------
const confirmar = document.querySelector("#confirmar");

if (clave && confirmar) {
  function revisarCoincidencia() {
    // setCustomValidity() marca el campo como inválido con nuestro mensaje:
    // el navegador NO deja enviar el formulario y muestra ese texto.
    // Con "" (texto vacío) el campo vuelve a ser válido.
    if (confirmar.value && confirmar.value !== clave.value) {
      confirmar.setCustomValidity("Las contraseñas no coinciden");
    } else {
      confirmar.setCustomValidity("");
    }
  }
  // Revisamos cuando cambia cualquiera de los dos campos.
  clave.addEventListener("input", revisarCoincidencia);
  confirmar.addEventListener("input", revisarCoincidencia);
}


// ---------- 8. Vista previa en vivo del producto (producto.php, admin) ----------
// Mientras el administrador completa el formulario, la tarjeta de la
// derecha se actualiza al instante y muestra cómo va a quedar en la tienda.
// Usa las mismas reglas que index.php (sellos, colores del stock, cuotas).
const formProducto = document.querySelector("#form-producto");

if (formProducto) {
  // Atajo: $("vp-nombre") busca el elemento con ese id.
  function $(id) { return document.getElementById(id); }

  // Formatea un número como precio argentino: 18500 → "$ 18.500".
  // toLocaleString("es-AR") pone el punto de los miles al estilo argentino.
  function formatoPrecio(numero) {
    return "$ " + Math.round(numero).toLocaleString("es-AR");
  }

  function actualizarVistaPrevia() {
    // --- Leer los valores del formulario ---
    const nombre = $("nombre").value.trim();
    const selectCat = $("id_categoria");
    const categoria = selectCat.options[selectCat.selectedIndex].text;   // texto de la opción elegida
    const precio = Number($("precio").value) || 0;    // "|| 0": si está vacío, usar 0
    const textoStock = $("stock").value;
    const stock = Number(textoStock);
    const etiqueta = $("etiqueta").value;
    const activo = $("activo").checked;
    // El emoji elegido es el botón de radio que está marcado (:checked).
    const emojiElegido = formProducto.querySelector('input[name="imagen"]:checked');

    // --- Nombre, categoría y emoji ---
    $("vp-nombre").textContent = nombre || "Nombre del producto";
    $("vp-categoria").textContent = categoria;
    // La imagen elegida puede ser una foto (ruta que termina en .jpg, .png...) o un emoji.
    const valorImagen = emojiElegido ? emojiElegido.value : "📦";
    const esFoto = /\.(jpe?g|png|webp|svg)$/i.test(valorImagen);   // test(): ¿coincide con el patrón?
    $("vp-foto-img").hidden = !esFoto;                // muestra la foto...
    $("vp-emoji").hidden = esFoto;                    // ...o el emoji, nunca los dos
    if (esFoto) $("vp-foto-img").src = valorImagen;
    else $("vp-emoji").textContent = valorImagen;
    // El fondo de la foto cambia según la categoría (foto-filamentos, foto-resinas...).
    $("vp-foto").className = "foto foto-" + categoria.toLowerCase();

    // --- Características: un chip por renglón ---
    const lista = $("vp-specs");
    lista.innerHTML = "";   // vaciamos la lista para volver a armarla
    $("descripcion").value.split("\n").forEach(function (renglon) {
      if (renglon.trim() === "") return;          // salteamos renglones vacíos
      const chip = document.createElement("li");
      chip.textContent = renglon.trim();          // textContent: se muestra como texto (seguro)
      lista.appendChild(chip);
    });

    // --- Precio y cuotas ---
    $("vp-precio").textContent = formatoPrecio(precio);
    $("vp-cuotas").textContent = stock === 0 && textoStock !== ""
      ? "Avisame cuando ingrese"
      : "3 cuotas de " + formatoPrecio(precio / 3);

    // --- Stock con color (mismas reglas que la tienda) ---
    const stockVp = $("vp-stock");
    if (textoStock === "")  { stockVp.className = "stock stock-no";   stockVp.textContent = "Stock sin cargar"; }
    else if (stock === 0)   { stockVp.className = "stock stock-no";   stockVp.textContent = "Sin stock"; }
    else if (stock < 15)    { stockVp.className = "stock stock-poco"; stockVp.textContent = "Pocas unidades · " + stock + " u."; }
    else                    { stockVp.className = "stock stock-ok";   stockVp.textContent = "En stock · " + stock + " u."; }

    // --- Sello de la foto ---
    let sello = etiqueta;
    if (textoStock !== "" && stock === 0) sello = "Sin stock";
    else if (!sello && textoStock !== "" && stock < 10) sello = "Últimas unidades";
    const clases = { "Más vendido": "sello-top", "Nuevo": "sello-nuevo", "Últimas unidades": "sello-poco", "Sin stock": "sello-agotado" };
    const selloVp = $("vp-sello");
    selloVp.hidden = !sello;                      // sin sello → se esconde
    selloVp.textContent = sello;
    selloVp.className = "sello " + (clases[sello] || "");

    // --- Aviso si el producto va a quedar oculto ---
    $("vp-oculto").hidden = activo;
  }

  // "input" se dispara al escribir; "change" al elegir en un menú, radio o checkbox.
  formProducto.addEventListener("input", actualizarVistaPrevia);
  formProducto.addEventListener("change", actualizarVistaPrevia);
  actualizarVistaPrevia();   // una vez al abrir la página, con los datos iniciales
}
