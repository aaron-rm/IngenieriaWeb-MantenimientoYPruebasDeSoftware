# MiPedido · Restaurante MaLu

Aplicación web universitaria de Ingeniería Web desarrollada en PHP y MySQL (PDO) para la gestión de pedidos de restaurante: toma de órdenes en mostrador y mesas por comensal, pantalla de cocina (comandas), administración de secciones/categorías/cajeros y diario de ventas del turno.

## Estructura de carpetas

```text
Proyecto 2/
├── config/
│   └── database.local.example.php   # Plantilla de credenciales MySQL
├── css/
│   ├── main.css                     # Estilos base y componentes comunes
│   ├── layout.css                   # Banner, navegación y pie de página
│   ├── home.css                     # Estilos de la página de inicio
│   ├── login.css                    # Estilos del formulario de login
│   ├── sobre-nosotros.css           # Estilos de tarjetas del equipo
│   ├── orders.css                   # Estilos de pedido rápido y mesas
│   ├── comandas.css                 # Estilos de pantalla de cocina
│   ├── secciones.css                # Estilos de administración de secciones
│   └── ventas.css                   # Estilos del diario de ventas y modal
├── img/
│   ├── logo-malu.png                # Logo del restaurante
│   └── aaron.png, jaziel.jpeg, kaki.png, rogel.jpeg, ruth.jpeg
├── js/app.js                        # data-auto-submit y data-confirm (CSP sin JS en línea)
├── php/
│   ├── home.php, sobre-nosotros.php, login.php, estado.php   # Controladores públicos
│   ├── logout.php, api.php          # Controladores sin vista (redirección / JSON)
│   ├── models/                      # MODELO: funciones por tabla (Pedido, Producto, Factura, Reporte...)
│   ├── views/                       # VISTA: solo HTML de cada página (views/pages/ para las internas)
│   ├── pages/                       # CONTROLADORES internos: orders, comandas, ventas, inventario, secciones, reportes
│   ├── errores/                     # Páginas 404, 419 y 500
│   └── includes/
│       ├── config.php               # Sesión, cabeceras de seguridad y rutas BASE_URL/APP_URL
│       ├── db.php                   # Conexión singleton PDO a MySQL
│       ├── datos.php                # Carga todos los modelos de php/models/
│       ├── auth-check.php           # Control de sesión y roles permitidos
│       ├── csrf.php, recordar.php   # Token CSRF y cookie "Recordarme"
│       └── header.php, footer.php   # Banner, menú por rol y pie
└── sql/
    ├── crear-base-local.sql         # Crea la BD local mipedido_db
    ├── schema.sql                   # Tablas e inserts iniciales
    └── procedimientos.sql           # sp_reporte_ventas (solo en local)
```

## Arquitectura MVC

Cada petición entra por un **controlador** (`php/*.php` o `php/pages/*.php`): comprueba sesión y rol, valida el POST (CSRF), llama al **modelo** (`php/models/*.php`, consultas PDO preparadas) y al final hace `require` de su **vista** (`php/views/...`), que solo pinta las variables ya preparadas con `htmlspecialchars`. Las URLs no cambian.

## Cumplimiento del enunciado (Proyecto 2)

| Requisito | Dónde |
| --- | --- |
| HTML5 y CSS | `php/views/`, `css/` |
| MVC | `php/models/`, `php/views/`, controladores en `php/` y `php/pages/` |
| BD MySQL con varias tablas | `sql/schema.sql` (11 tablas) |
| Procedimiento almacenado | `sql/procedimientos.sql` → `sp_reporte_ventas`, llamado en `models/Reporte.php` (con respaldo SQL porque InfinityFree prohíbe procedimientos, #1370) |
| Web service | `php/api.php` (JSON: productos, comandas, reporte) |
| Cookies y sesiones | Sesión con roles y expiración 2 h; cookie "Recordarme" 30 días (`includes/recordar.php`) |
| Seguridad de formularios | CSRF, PDO preparado, `htmlspecialchars`, `password_verify`, CSP y cabeceras |

## Requisitos

- PHP 8+ con extensión `pdo_mysql` habilitada.
- MySQL o MariaDB (tablas `InnoDB`, codificación `utf8mb4`).
- XAMPP (o servidor local equivalente) para la base de datos en entorno de desarrollo.

## Ejecución en local

1. En **XAMPP / phpMyAdmin** (o cliente MySQL), importa primero `sql/crear-base-local.sql` para crear `mipedido_db`, después `sql/schema.sql` para crear las tablas y cargar los datos iniciales, y por último `sql/procedimientos.sql`.
2. Credenciales: `php/includes/db.php` busca en orden `config/database.local.php`, variables de entorno `DB_*` y, si estás en `localhost` o CLI, usa por defecto `127.0.0.1:3306`, base `mipedido_db` y usuario `root` sin contraseña. Si tu MySQL local usa otra configuración, copia `config/database.local.example.php` como `config/database.local.php` y complétalo.
3. Arranca el servidor integrado de PHP desde la carpeta `IngWeb/`:

   ```bash
   php -S 127.0.0.1:8099
   ```

4. Abre en el navegador:

   ```text
   http://127.0.0.1:8099/Proyecto%202/php/login.php
   ```

## Producción y despliegue

- **URL de producción:** <https://ingweb.infinityfreeapp.com/IngWeb/Proyecto%202/php/login.php>
- **Despliegue:** GitHub Actions (`.github/workflows/deploy.yml`) valida la sintaxis PHP (`php -l`), genera `config/database.local.php` desde los secretos de GitHub (`DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASS`) y sube los archivos vía FTP (`FTP_SERVER`, `FTP_USERNAME`, `FTP_PASSWORD`) a `/htdocs/`.
- En InfinityFree no se ejecuta `sql/crear-base-local.sql` (la base se crea desde el panel del hosting); solo se importa `sql/schema.sql`. No se emplean procedimientos almacenados porque el hosting los prohíbe (error `#1370`).

## Roles y permisos

| Rol | Redirección al entrar | Páginas accesibles | Qué ve en la navegación (`header.php`) |
| --- | --- | --- | --- |
| **Público** (sin sesión) | — | `home.php`, `sobre-nosotros.php`, `login.php`, `logout.php` | Home, Sobre Nosotros, Iniciar sesión |
| **`comandas`** | `pages/comandas.php` | `pages/comandas.php` y páginas públicas | Home, Sobre Nosotros, Ordenes *(enlace visible, acceso bloqueado por `auth-check.php`)*, Comandas |
| **`cashier`** | `pages/orders.php` | `pages/orders.php`, `pages/comandas.php`, `pages/ventas.php` y públicas | Home, Sobre Nosotros, Ordenes, Comandas, Diario de Ventas |
| **`supervisor`** | `pages/orders.php` | Todas las de `cashier` + `pages/secciones.php` | Home, Sobre Nosotros, Ordenes, Comandas, Diario de Ventas, Secciones |
| **`gerente`** | `pages/orders.php` | Todas las de `supervisor` | Todo lo de `supervisor` + etiqueta `Reportes β` *(placeholder no enlazado)* |

> Nota: `supervisor` y `gerente` no tienen sección fija (`id_seccion = NULL`), por lo que `orders.php` usa la sección `1` (Restaurante) por defecto.

## Usuarios de prueba

Contraseña para todos los usuarios definidos en `sql/schema.sql`: **`Malu2026*`**

| Correo | Nombre | Rol | Sección |
| --- | --- | --- | --- |
| `gerente@malu.com` | Carlos Mendoza | `gerente` | — |
| `supervisor@malu.com` | Laura Castillo | `supervisor` | — |
| `ana@malu.com` | Ana Martínez | `cashier` | Restaurante |
| `jose@malu.com` | José Rodríguez | `cashier` | Restaurante |
| `luis@malu.com` | Luis Fernández | `cashier` | Bar |
| `cocina@malu.com` | Marta González | `comandas` | — |

## Funciones traídas de MantSoftware

- **Inventario** (`pages/inventario.php`, gerente/supervisor): crear, editar y activar/desactivar platos. Cada pedido descuenta stock en la misma transacción; sin stock suficiente el pedido no se guarda.
- **Reportes** (`pages/reportes.php`, gerente/supervisor): ventas por sección entre dos fechas.
- **API JSON** (`api.php?accion=productos|comandas|reporte&desde=AAAA-MM-DD&hasta=AAAA-MM-DD`): requiere sesión (401 sin ella, 403 si el rol no puede).
- **Estado** (`estado.php`): público muestra solo OK/fallo de la base; el gerente ve además host, base y tablas.
- **Sesión:** "Recordarme" 30 días (`includes/recordar.php`, tabla `recordar_sesiones`), expiración a las 2 h, token CSRF en todos los formularios POST (`includes/csrf.php`, error 419), cabeceras de seguridad con CSP y páginas `errores/404|419|500.php`.
- **JS** (`js/app.js`): `data-auto-submit` en selects y `data-confirm` en formularios (la CSP no permite JS en línea).

## Medidas de seguridad

- **PDO con sentencias preparadas nativas:** `PDO::ATTR_EMULATE_PREPARES => false` en `php/includes/db.php`, consultas parametrizadas en `php/includes/datos.php`, lista blanca de columnas en `actualizarPedido()` y escape de comodines `LIKE` (`ESCAPE '!'`) en `buscarProductos()`.
- **`password_verify`:** verificación segura contra hashes bcrypt en `autenticarUsuario()`, descartando `password_hash` antes de devolver el registro.
- **Cookie de sesión endurecida:** `httponly => true`, `samesite => 'Lax'` y `secure` activo cuando hay HTTPS en `php/includes/config.php`.
- **Regeneración de ID de sesión:** `session_regenerate_id(true)` en `php/login.php` y `php/logout.php`.
- **Escape de salida HTML:** uso de `htmlspecialchars()` en las vistas al mostrar datos de sesión, BD y parámetros GET.
- **Validación con filtros y listas blancas:** `filter_var(..., FILTER_VALIDATE_INT)` y listas blancas en `php/pages/ventas.php`, validación de métodos de pago/estados/orígenes en `datos.php` y `comandas.php`, y cálculo de totales desde precios en BD (`calcularTotal()` y `crearPedido()`).
- **Cobro atómico:** `crearFactura()` ejecuta una transacción PDO (`beginTransaction` / `commit` / `rollBack`) con bloqueo `SELECT ... FOR UPDATE` sobre el pedido para evitar cobros duplicados o sobre pedidos cancelados/no listos.
