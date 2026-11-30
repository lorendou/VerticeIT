// =====================================================================
//  vertice.js — Interacciones del sitio de Vértice IT S.A.S.
//
//  El sitio funciona igual sin este archivo: el JavaScript solo agrega
//  detalles para que la navegación sea más dinámica.
//
//  Se carga con <script src="js/vertice.js" defer>. "defer" hace que se
//  ejecute recién cuando el HTML terminó de cargarse, así los elementos
//  que buscamos con document.querySelector() ya existen.
//
//  Qué hace (cada parte está separada y explicada más abajo):
//    1. Marca la página con la clase "js" (para el CSS).
//    2. Menú desplegable en el celular (botón ☰).
//    3. Sombra en el encabezado al bajar.
//    4. Animación de aparición de las secciones al hacer scroll.
//    5. Contador animado en las cifras (0 → 7, 0 → 100%...).
//    6. Botón "volver arriba".
//    7. Contador de caracteres en el mensaje de contacto.
//    8. Botón para mostrar u ocultar la contraseña.
//    9. Panel: guardar el checkbox "Atendida" sin recargar la página.
// =====================================================================


// ---------- 1. Marcar que JavaScript está activo ----------
// Le agrega la clase "js" a la etiqueta <html>. El CSS usa ".js ..." para
// aplicar estilos que solo tienen sentido con JavaScript (por ejemplo,
// esconder el menú detrás del botón ☰). Si no hay JS, todo queda visible.
document.documentElement.classList.add("js");


// ---------- 2. Menú desplegable en el celular ----------
// querySelector() busca el PRIMER elemento que coincide con el selector CSS.
const botonMenu = document.querySelector(".boton-menu");
const menu = document.querySelector(".nav");

// Solo si la página tiene botón y menú (el login, por ejemplo, no los tiene).
if (botonMenu && menu) {
  // addEventListener("click", ...) = "cuando hagan clic, ejecutá esta función".
  botonMenu.addEventListener("click", function () {
    // toggle() agrega la clase si no está, y la saca si está: abre / cierra.
    menu.classList.toggle("abierto");

    // Avisamos a los lectores de pantalla si el menú está abierto (accesibilidad)
    // y cambiamos el ícono: ☰ para abrir, ✕ para cerrar.
    const abierto = menu.classList.contains("abierto");
    botonMenu.setAttribute("aria-expanded", abierto);
    botonMenu.textContent = abierto ? "✕" : "☰";   // condición ? si_es_verdad : si_es_falso
  });
}


// ---------- 3. Sombra en el encabezado al bajar ----------
const encabezado = document.querySelector(".header");

if (encabezado) {
  // El evento "scroll" se dispara cada vez que la persona baja o sube la página.
  window.addEventListener("scroll", function () {
    // window.scrollY = cuántos píxeles se bajó. Si bajó más de 10, ponemos la sombra.
    // toggle(clase, condición) agrega la clase si la condición es verdadera y la saca si es falsa.
    encabezado.classList.toggle("con-sombra", window.scrollY > 10);
  });
}


// ---------- 4. Aparición de las secciones al hacer scroll ----------
// IntersectionObserver "observa" elementos y avisa cuando entran en la
// pantalla. Ahí les agregamos la clase "visible" y el CSS hace la animación
// (pasan de transparentes y un poco más abajo a su lugar normal).
const elementosAnimados = document.querySelectorAll(".tarjeta:not(.acceso-caja), .titulo, .cifra, .bloque, .caso, .paso");
// (":not(.acceso-caja)" = todas las tarjetas MENOS la del login, que se muestra de una)

const observador = new IntersectionObserver(function (entradas) {
  // "entradas" es la lista de elementos que cambiaron (entraron o salieron).
  entradas.forEach(function (entrada) {
    if (entrada.isIntersecting) {                     // ¿entró en la pantalla?
      entrada.target.classList.add("visible");        // mostrarlo con animación
      observador.unobserve(entrada.target);           // dejar de observarlo: se anima una sola vez
    }
  });
}, { threshold: 0.15 });   // se activa cuando se ve al menos el 15% del elemento

// forEach recorre la lista: a cada elemento le ponemos la clase inicial y lo observamos.
elementosAnimados.forEach(function (elemento) {
  elemento.classList.add("revelar");   // estado inicial: invisible (ver CSS)
  observador.observe(elemento);
});


// ---------- 5. Contador animado en las cifras ----------
// En el HTML cada número tiene data-hasta="7" (el valor final) y, si hace
// falta, data-sufijo="%". Cuando la cifra aparece en pantalla, el número
// sube desde 0 hasta ese valor en poco más de un segundo.
function animarNumero(elemento) {
  const final = Number(elemento.dataset.hasta);     // dataset.hasta lee el atributo data-hasta
  const sufijo = elemento.dataset.sufijo || "";     // "||" = si no tiene sufijo, usar texto vacío
  const duracion = 1200;                             // milisegundos que dura la animación
  const inicio = performance.now();                  // momento en que empieza

  // requestAnimationFrame() ejecuta la función en el próximo "cuadro" de la
  // pantalla (unas 60 veces por segundo), así la animación se ve fluida.
  function paso(ahora) {
    const progreso = Math.min((ahora - inicio) / duracion, 1);   // de 0 a 1 (1 = terminó)
    elemento.textContent = Math.round(final * progreso) + sufijo;
    if (progreso < 1) {
      requestAnimationFrame(paso);    // si no terminó, seguir en el próximo cuadro
    }
  }
  requestAnimationFrame(paso);
}

const numeros = document.querySelectorAll("[data-hasta]");   // todos los elementos con data-hasta

const observadorNumeros = new IntersectionObserver(function (entradas) {
  entradas.forEach(function (entrada) {
    if (entrada.isIntersecting) {
      animarNumero(entrada.target);
      observadorNumeros.unobserve(entrada.target);   // cuenta una sola vez
    }
  });
}, { threshold: 0.5 });

numeros.forEach(function (numero) {
  observadorNumeros.observe(numero);
});


// ---------- 6. Botón "volver arriba" ----------
// Lo creamos desde JavaScript, así no hay que agregarlo a mano en cada página.
const botonArriba = document.createElement("button");   // crea un <button> nuevo
botonArriba.className = "boton-arriba";
botonArriba.textContent = "↑";
botonArriba.setAttribute("aria-label", "Volver arriba");
document.body.appendChild(botonArriba);                  // lo agrega al final de la página

// Aparece recién cuando se bajó bastante (más de 500 píxeles).
window.addEventListener("scroll", function () {
  botonArriba.classList.toggle("mostrar", window.scrollY > 500);
});

// Al hacer clic, sube hasta arriba de todo con un desplazamiento suave.
botonArriba.addEventListener("click", function () {
  window.scrollTo({ top: 0, behavior: "smooth" });
});


// ---------- 7. Contador de caracteres del mensaje (contacto.html) ----------
const mensaje = document.querySelector("#mensaje");   // "#" busca por id

if (mensaje) {
  // Creamos un texto chiquito debajo del cuadro de mensaje.
  const contador = document.createElement("small");
  contador.className = "contador";
  mensaje.after(contador);   // after() lo pone justo después del <textarea>

  // Actualiza el texto del contador según lo que haya escrito.
  function actualizarContador() {
    const largo = mensaje.value.trim().length;   // cantidad de caracteres (sin espacios de los bordes)
    if (largo < 10) {
      contador.textContent = largo + " caracteres · faltan " + (10 - largo) + " para el mínimo";
      contador.classList.remove("ok");
    } else {
      contador.textContent = largo + " caracteres ✓";
      contador.classList.add("ok");             // en verde cuando ya alcanza
    }
  }

  // El evento "input" se dispara con cada letra que se escribe o se borra.
  mensaje.addEventListener("input", actualizarContador);
  actualizarContador();   // lo llamamos una vez al cargar para que muestre el estado inicial
}


// ---------- 8. Mostrar / ocultar contraseña (admin/login.html) ----------
// A cada campo de contraseña le agregamos un botón con un ojito.
// Al hacer clic, el campo cambia de type="password" (puntitos) a
// type="text" (se ve lo escrito), y viceversa.
document.querySelectorAll('input[type="password"]').forEach(function (campo) {
  const boton = document.createElement("button");
  boton.type = "button";              // "button" para que NO envíe el formulario al hacer clic
  boton.className = "ver-clave";
  boton.textContent = "👁";
  boton.setAttribute("aria-label", "Mostrar contraseña");

  // Envolvemos el campo en un <span> para poder ubicar el botón encima, a la derecha.
  const envoltorio = document.createElement("span");
  envoltorio.className = "con-ojo";
  campo.before(envoltorio);           // ponemos el envoltorio donde estaba el campo...
  envoltorio.append(campo, boton);    // ...y metemos adentro el campo y el botón

  boton.addEventListener("click", function () {
    const oculta = campo.type === "password";       // ¿ahora se ven puntitos?
    campo.type = oculta ? "text" : "password";       // cambiar al otro modo
    boton.textContent = oculta ? "🙈" : "👁";
    boton.setAttribute("aria-label", oculta ? "Ocultar contraseña" : "Mostrar contraseña");
  });
});


// ---------- 9. Checkbox "Atendida" del panel (admin/panel.php) ----------
// Sin JavaScript, el admin tilda el checkbox y aprieta "Guardar".
// Con JavaScript, al tildarlo se guarda solo: mandamos el formulario por
// detrás con fetch() (sin recargar la página) y actualizamos la fila.
document.querySelectorAll(".form-atendida").forEach(function (formulario) {
  const casilla = formulario.querySelector('input[type="checkbox"]');
  const fila = formulario.closest("tr");   // closest() busca el <tr> que contiene al formulario

  // El evento "change" se dispara cuando se tilda o destilda.
  casilla.addEventListener("change", function () {
    // FormData junta todos los campos del formulario (token, id, atendida...).
    const datos = new FormData(formulario);
    datos.append("ajax", "1");   // le avisa a panel.php que responda corto (JSON), sin recargar

    // fetch() manda el pedido al servidor "por detrás".
    fetch(formulario.action, { method: "POST", body: datos })
      .then(function (respuesta) {
        if (!respuesta.ok) throw new Error("Error " + respuesta.status);   // ok = respuesta 200
        return respuesta.json();                                           // lee el JSON {ok, atendida}
      })
      .then(function () {
        // Se guardó: atenuamos (o no) la fila y actualizamos el contador de pendientes.
        fila.classList.toggle("atendida", casilla.checked);
        const contador = document.querySelector("#contador-pendientes");
        if (contador) {
          // parseInt() lee el número del principio del texto ("3 pendiente(s)" → 3).
          let pendientes = parseInt(contador.textContent, 10);
          pendientes += casilla.checked ? -1 : 1;
          contador.textContent = pendientes + " pendiente(s)";
          contador.className = pendientes > 0 ? "texto-pendiente" : "texto-ok";
        }
      })
      .catch(function () {
        // Si falló (por ejemplo, se cortó la conexión), volvemos el checkbox
        // a como estaba y avisamos.
        casilla.checked = !casilla.checked;
        alert("No se pudo guardar el cambio. Probá de nuevo.");
      });
  });
});
