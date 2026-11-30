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
