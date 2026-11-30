# Capa3D — Vértice IT S.A.S.

Tienda online de insumos para personas con una impresora 3D en su casa.
Proyecto desarrollado por la consultora **Vértice IT S.A.S.**

Tecnologías: **HTML5, CSS3, MySQL** y PHP (solo para conectar el login con la base de datos). No usa JavaScript.

## Archivos

| Archivo | Qué hace |
| --- | --- |
| `index.html` | Página principal: banner, beneficios y catálogo por categorías |
| `login.html` | Formulario de inicio de sesión (validación con HTML5) |
| `login.php` | Verifica email y contraseña contra la tabla `usuarios` y crea la sesión |
| `admin.php` | Panel del administrador: lista los productos de la base de datos |
| `conexion.php` | Datos de conexión a MySQL |
| `css/estilos.css` | Estilos y diseño adaptable a celular |
| `img/logo.svg` | Logo de Capa3D |
| `sql/capa3d_db.sql` | Crea la base `capa3d_db` con sus 6 tablas, PK, FK y datos de ejemplo |

## Cómo probarlo (XAMPP)

1. Copiar la carpeta del proyecto dentro de `C:\xampp\htdocs\capa3d`.
2. Iniciar **Apache** y **MySQL** desde el panel de XAMPP.
3. Entrar a `http://localhost/phpmyadmin` → pestaña **Importar** → elegir `sql/capa3d_db.sql`.
4. Abrir `http://localhost/capa3d/index.html`.

Usuarios de prueba:

- Cliente: `cliente@capa3d.com` / `123456` → vuelve a la tienda.
- Administrador: `admin@capa3d.com` / `admin123` → entra a `admin.php`.

Si el email o la contraseña son incorrectos, `login.php` redirige a `login.html#error` y el CSS (`:target`) muestra el mensaje de error.
