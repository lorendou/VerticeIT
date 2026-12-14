# Vértice IT S.A.S. — Consultora de tecnología

Proyecto escolar. **Vértice IT S.A.S.** es una consultora IT unipersonal (único socio: Lorenzo Mondo).
Su cliente (imaginario) es **Capa3D**, una tienda online de insumos para impresión 3D que le encargó su sitio.

Tecnologías: **HTML5, CSS3, JavaScript, PHP y MySQL**. Todo el código está comentado en castellano.

## Interacciones con JavaScript

El sitio funciona completo sin JavaScript; el JS solo agrega interacciones encima.

| Archivo | Qué agrega |
| --- | --- |
| `js/vertice.js` | Menú ☰ en el celular, sombra del encabezado al bajar, animación de las secciones al aparecer, cifras con contador animado, botón "volver arriba", contador de caracteres en el formulario de contacto, botón para ver la contraseña y guardado del checkbox "Atendida" sin recargar |
| `capa3d/js/capa3d.js` | Menú ☰ en el celular, buscador en vivo del catálogo, filtros por categoría sin recargar, botón para ver la contraseña, medidor de seguridad de la contraseña, aviso si las contraseñas del registro no coinciden y vista previa en vivo del producto en el panel del admin |

## Estructura

```
/                → sitio de la consultora Vértice IT
├── admin/       → login y panel de administración de la consultora
├── sql/         → base de datos vertice_db
└── capa3d/      → proyecto del cliente: tienda Capa3D (con su propia base capa3d_db)
```

### Sitio de la consultora (raíz)

| Archivo | Qué hace |
| --- | --- |
| `index.html` | Inicio: banner, servicios destacados, cifras y proyecto destacado |
| `nosotros.html` | Quiénes somos, misión, visión, objetivos, valores, equipo y por qué somos una S.A.S. |
| `servicios.html` | Servicios que ofrecemos y metodología de trabajo (Scrum) |
| `proyectos.html` | Caso del cliente Capa3D, con links a la tienda funcionando |
| `contacto.html` | Datos de contacto y formulario (validación HTML5) |
| `contacto.php` | Valida el formulario y lo guarda en la tabla `consultas` |
| `conexion.php` | Conexión a la base `vertice_db` |
| `admin/login.html` + `admin/login.php` | Inicio de sesión del administrador (contraseña con hash) |
| `admin/panel.php` | Lista las consultas recibidas (protegido por sesión), con filtros Todas / Pendientes / Atendidas y un checkbox "Atendida" que se guarda solo (con token CSRF) |
| `admin/exportar.php` | Descarga las consultas en un `.csv` para Excel (separador `;`, tildes bien, protegido contra fórmulas) |
| `admin/logout.php` | Cierra la sesión |
| `sql/vertice_db.sql` | Crea la base `vertice_db`: tablas `usuarios` y `consultas` (con la columna `atendida`) |
| `css/vertice.css` | Estilos del sitio, adaptable a celular |
| `img/logo-vertice.svg` | Logo de Vértice IT |

### Proyecto Capa3D (`capa3d/`)

| Archivo | Qué hace |
| --- | --- |
| `index.php` | Tienda: arma el catálogo con los productos de la base y muestra "Hola, nombre" y el contador del carrito si se inició sesión |
| `ver.php` | Página de detalle de cada producto, con las preguntas al vendedor: cualquiera las lee y los clientes con sesión iniciada pueden preguntar |
| `carrito.php` | Carrito guardado en la sesión (agregar, sumar, restar, quitar, vaciar) y confirmación del pedido en las tablas `pedidos` y `detalle_pedido` |
| `pagar.php` | Pago con QR **simulado** (no cobra de verdad): aprobado → descuenta stock, guarda en `pagos` y el pedido pasa a "pagado"; rechazado → se puede reintentar |
| `login.html` + `login.php` | Inicio de sesión; redirige según el rol (cliente o admin) |
| `registro.html` + `registro.php` | Registro de clientes; guarda la contraseña con `password_hash()` |
| `admin.php` | Panel del administrador: productos (nuevo, editar, ocultar/mostrar), pedidos con su pago y preguntas de los clientes para responder |
| `producto.php` | Formulario para cargar o editar un producto, con validación y vista previa en vivo de la tarjeta (JavaScript) |
| `logout.php` | Cierra la sesión |
| `conexion.php` | Conexión a la base `capa3d_db` |
| `sql/capa3d_db.sql` | Crea la base `capa3d_db` con sus 7 tablas, PK, FK y datos de ejemplo (12 productos, 2 usuarios, 2 preguntas) |
| `sql/agregar_preguntas.sql` | Agrega la tabla `preguntas` a una base importada antes de que existiera esa función. En una instalación nueva **no hace falta** |
| `css/estilos.css` | Estilos de la tienda |
| `img/logo.svg` | Logo de Capa3D |

## Seguridad aplicada

- **Contraseñas con hash:** se guardan con `password_hash()` (bcrypt) y se comprueban con `password_verify()`. Nunca se guarda la contraseña real.
- **Consultas preparadas** (`mysqli_prepare` con `?`): evitan la inyección SQL.
- **`htmlspecialchars()`** al mostrar datos: evita que se ejecute código guardado en la base (XSS).
- **Validación doble:** en el navegador (HTML5) y en el servidor (PHP).
- **Páginas protegidas por sesión:** los paneles redirigen al login si no se inició sesión. `session_regenerate_id()` al iniciar sesión.

## Cómo probarlo (XAMPP)

1. Copiar la carpeta del proyecto dentro de `C:\xampp\htdocs\VerticeIT`.
2. Iniciar **Apache** y **MySQL** desde el panel de XAMPP.
3. En `http://localhost/phpmyadmin` → **Importar**, importar los dos archivos:
   - `sql/vertice_db.sql` (consultora)
   - `capa3d/sql/capa3d_db.sql` (tienda)
4. Abrir `http://localhost/VerticeIT/` (consultora) o `http://localhost/VerticeIT/capa3d/` (tienda).

### Usuarios de prueba

| Sitio | Email | Contraseña | Entra a |
| --- | --- | --- | --- |
| Consultora (admin) | `lorendou08@gmail.com` | `vertice123` | `admin/panel.php` |
| Capa3D (cliente) | `cliente@capa3d.com` | `123456` | la tienda, con aviso de bienvenida |
| Capa3D (admin) | `admin@capa3d.com` | `admin123` | `capa3d/admin.php` |

Los avisos (error, enviado, cuenta creada, bienvenida) se muestran sin JavaScript: el PHP redirige a una dirección que termina en `#aviso` y el CSS lo muestra con el selector `:target`.
