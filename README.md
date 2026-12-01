# Ingeniería Web · Mantenimiento y Pruebas de Software

Repositorio académico que reúne laboratorios, actividades y proyectos de las asignaturas **Ingeniería Web** y **Mantenimiento y Pruebas de Software**. Su propósito es organizar los trabajos realizados y ofrecer un punto de entrada común para consultarlos desde el navegador.

El contenido principal incluye un sitio de noticias, ejercicios con formularios HTML y procesamiento en PHP, y versiones del proyecto **MiPedido**, un sistema de gestión de pedidos para el Restaurante MaLu.

## Navegación

El [índice principal](index.html) permite elegir una asignatura. Cada asignatura tiene su propio índice con enlaces a sus actividades y proyectos:

- [Ingeniería Web](IngWeb/index.html): laboratorio 3, las ocho actividades del laboratorio 4 y Proyecto 1.
- [Mantenimiento y Pruebas de Software](MantSoftware/index.html): proyecto MiPedido y hoja de grupos y temas del proyecto final.

Los índices de ambas asignaturas incluyen enlaces para volver al inicio. Comparten la hoja de estilos `indices.css` y utilizan rutas relativas.

## Estructura del repositorio

```text
IngenieriaWeb-MantenimientoYPruebasDeSoftware/
├── index.html                      # Entrada principal del portafolio
├── indices.css                     # Estilos de los tres índices
├── IngWeb/                         # Trabajos de Ingeniería Web
│   ├── index.html                   # Índice de la asignatura
│   ├── lab3/                       # Sitio de noticias y análisis de sitios web
│   ├── lab4/                       # Ocho actividades con HTML y PHP
│   └── Proyecto 1/                 # Proyecto MiPedido de Ingeniería Web
│       ├── html/                   # Página de entrada al proyecto
│       ├── php/                    # Páginas y lógica del sistema
│       ├── css/                    # Hojas de estilo del proyecto
│       └── img/                    # Imágenes y recursos gráficos
├── MantSoftware/                   # Trabajos de Mantenimiento de Software
│   ├── index.html                   # Índice de la asignatura
│   ├── Proyecto/                   # Proyecto MiPedido (MVC, MySQL, sesiones)
│   │   ├── app/                    # Core, Models, Controllers y Views
│   │   ├── php/                    # Páginas públicas y web service
│   │   ├── config/                 # Configuración y credenciales
│   │   ├── sql/                    # Esquema, datos y procedimientos
│   │   └── css/, js/, img/         # Recursos públicos
│   └── Grupos y Temas - Proyecto Final 1SF134.xlsx
├── MiPedido-MaLu___DocBase/          # Documentación y base del proyecto en JSP
├── MiPedidoPHP/                     # Versión PHP de referencia del proyecto
└── .github/                        # Configuración de flujos de trabajo
```

## Ingeniería Web

### Laboratorio 3

La carpeta `IngWeb/lab3/` contiene **Noticias SA Nacional**, un sitio con páginas de noticias nacionales, deportivas e internacionales, contacto y suscripción. Incluye sus estilos, imágenes y un documento PDF de análisis de cinco sitios web.

Su archivo `index.html` redirige a `Home.html`, la página de inicio del sitio.

### Laboratorio 4

La carpeta `IngWeb/lab4/` contiene ocho ejercicios. Cada actividad tiene un formulario `ActN.html` y un archivo `ActN.php` que procesa los datos enviados; todas comparten `style.css`.

| Actividad | Contenido |
| --- | --- |
| 1 | Registro de calificaciones y cálculo del promedio |
| 2 | Cálculo del área y perímetro de un rectángulo |
| 3 | Operaciones con dos números |
| 4 | Cálculo del vuelto de una compra |
| 5 | Comparación de dos números |
| 6 | Identificación de un número como positivo, negativo o cero |
| 7 | Generación de potencias con valores elegidos o aleatorios |
| 8 | Generación de una tabla de multiplicar |

### Proyecto 1

La carpeta `IngWeb/Proyecto 1/` contiene el proyecto **MiPedido · Restaurante MaLu**. El acceso se realiza mediante `html/index.html`, que redirige a `php/home.php`.

## Mantenimiento y Pruebas de Software

La carpeta `MantSoftware/Proyecto/` contiene el proyecto **MiPedido · Restaurante MaLu** correspondiente a esta asignatura. Su página de entrada es `html/index.html`, que redirige a `php/home.php`.

El índice de la asignatura ofrece además la descarga de `Grupos y Temas - Proyecto Final 1SF134.xlsx`, como material de referencia del proyecto final.

## MiPedido · Proyecto 2

El proyecto cumple las indicaciones del Proyecto 2 de Ingeniería Web: HTML5 y CSS, PHP con MySQL (varias tablas), procedimiento almacenado, web service, sesiones con cookies y protección de formularios, todo organizado en MVC.

### Estructura

```text
MantSoftware/Proyecto/
├── index.php                # Redirige a php/home.php
├── html/index.html          # Puerta de entrada estática
├── php/                     # Una página por módulo
│   ├── _bootstrap.php       # Arranque común (interno, no accesible)
│   ├── home.php, login.php, logout.php, sobre-nosotros.php
│   ├── pedidos.php, comandas.php, ventas.php, secciones.php, inventario.php
│   ├── api.php              # Web service JSON
│   └── estado.php           # Diagnóstico de configuración y base de datos
├── app/
│   ├── Core/                # Database, Model, View, Auth, Csrf, Response
│   ├── Models/              # Consultas a la base de datos
│   ├── Controllers/         # Lógica de cada módulo
│   └── Views/               # Plantillas y layout compartido
├── config/                  # Configuración y credenciales
├── sql/                     # Esquema y procedimientos almacenados
├── css/, js/, img/          # Recursos públicos
└── router.php               # Router para `php -S`
```

### Base de datos

Se necesita MySQL 5.7 o superior. Desde `MantSoftware/Proyecto/`, importar en este orden:

```bash
mysql -u root -p < sql/crear-base-local.sql
mysql -u root -p mipedido_db < sql/schema.sql
mysql -u root -p mipedido_db < sql/procedimientos.sql
```

En phpMyAdmin basta con seleccionar la base y ejecutar `schema.sql` y luego `procedimientos.sql`. El esquema crea 11 tablas (`secciones`, `usuarios`, `equipo`, `categorias`, `subcategorias`, `productos`, `mesas`, `pedidos`, `pedido_detalle`, `facturas`, `recordar_sesiones`) y carga los datos de ejemplo. La guía detallada está en [`sql/README.md`](MantSoftware/Proyecto/sql/README.md).

Si la base ya estaba importada antes de la corrección de los datos del equipo, ejecutar también `sql/actualizar-equipo.sql`. Este script actualiza los nombres (formato `Apellido, Nombre`) y las cédulas de la tabla `equipo` sin volver a crear las tablas:

```bash
mysql -u root -p mipedido_db < sql/actualizar-equipo.sql
```

### Configuración

Copiar `.env.example` a `.env` y ajustar los valores. En local, `.env` debe incluir `APP_ENV=local` para mostrar los errores de PHP; en el servidor no se sube y la aplicación usa `production`.

Las credenciales de MySQL también se pueden guardar en `config/database.local.php`, que no se sube al repositorio:

```php
<?php
return [
    'host' => 'sqlXXX.infinityfree.com',
    'port' => '3306',
    'name' => 'ifXXXXXXX_mipedido_db',
    'user' => 'ifXXXXXXX_mipedido',
    'pass' => 'contraseña',
];
```

### Ejecución local

Desde `MantSoftware/Proyecto/`:

```bash
php -S 127.0.0.1:8000 router.php
```

Abrir `http://127.0.0.1:8000/` o `http://127.0.0.1:8000/php/home.php`. También se puede servir la carpeta con Apache/XAMPP; las páginas son archivos reales y no dependen de reglas de reescritura. En XAMPP, la carpeta `MantSoftware` debe estar dentro de `htdocs` (o enlazada desde allí) para que `http://localhost/MantSoftware/Proyecto/php/home.php` funcione.

Para comprobar la configuración de MySQL y las tablas, abrir `php/estado.php`. Esta página muestra el host, la base y el usuario (nunca la contraseña) y el error de conexión si existe.

### Usuarios de prueba

Todos usan la contraseña `Malu2026*`.

| Correo | Rol | Sección |
| --- | --- | --- |
| `gerente@malu.com` | Gerente | — |
| `supervisor@malu.com` | Supervisor | — |
| `ana@malu.com` | Cashier | Bar |
| `jose@malu.com` | Cashier | Bar |
| `luis@malu.com` | Cashier | Cocina |
| `cocina@malu.com` | Comandas | — |

### Procedimiento almacenado

`sp_cobrar_pedido(id_pedido, metodo_pago)` cobra un pedido de forma atómica: verifica que no esté cobrado, guarda el total, cambia el estado a `entregado` y libera la mesa. `sp_reporte_ventas(desde, hasta)` devuelve las ventas agrupadas por sección y lo consume el web service.

### Web service

`php/api.php` responde JSON y requiere sesión iniciada:

| Acción | Parámetros | Respuesta |
| --- | --- | --- |
| `productos` | `seccion`, `categoria`, `texto` | Productos disponibles |
| `comandas` | — | Pedidos pendientes de cocina |
| `reporte` | `desde`, `hasta` | Ventas por sección (solo gerente y supervisor) |

Ejemplo: `php/api.php?accion=productos&seccion=1`.

### Sesiones y cookies

- La sesión usa el nombre `MIPEDIDO_SESION`, dura 2 horas y guarda solo los datos mínimos del usuario.
- La cookie `mipedido_recordar` guarda un token `selector:validador`; el hash del validador vive en `recordar_sesiones` y se renueva en cada inicio automático.
- El cierre de sesión elimina la sesión y el token de la base de datos.

### Seguridad

- Consultas con PDO y parámetros enlazados.
- Token CSRF en todos los formularios (`_token`), verificado en cada `POST`.
- Contraseñas con `password_hash` y `password_verify`.
- Escapado de salida con `e()` y cabeceras de seguridad (`CSP`, `X-Frame-Options`, `nosniff`).
- Acceso por roles: gerente, supervisor, cashier y comandas.

### Despliegue

El flujo `.github/workflows/deploy.yml` se ejecuta al hacer push a `main` o manualmente desde **Actions → Deploy to InfinityFree via FTP → Run workflow**. Sus pasos son:

1. Comprueba los secretos `FTP_SERVER`, `FTP_USERNAME` y `FTP_PASSWORD`; si falta alguno, el flujo se detiene con error.
2. Valida la sintaxis de los archivos PHP de `MantSoftware/Proyecto/` y de `IngWeb/Proyecto 2/`.
3. Escribe `config/database.local.php` con los secretos `DB_HOST`, `DB_PORT` (por defecto `3306`), `DB_NAME`, `DB_USER` y `DB_PASS`, y copia el mismo archivo a `IngWeb/Proyecto 2/config/`, ya que ambos proyectos usan la misma base.
4. Sincroniza el repositorio por FTP en `/htdocs/`, sin subir `.git`, `.github`, `node_modules` ni `.env`.

Si faltan `DB_HOST`, `DB_NAME` o `DB_USER`, el flujo publica el código con una advertencia y la aplicación queda sin conexión a MySQL; `php/estado.php` muestra exactamente qué falta. Para habilitar el sistema, agrega los cinco secretos en **Settings → Secrets and variables → Actions** y vuelve a ejecutar el workflow. La base de datos se importa una sola vez desde phpMyAdmin.

## Organización de los proyectos MiPedido

El proyecto activo de esta asignatura es `MantSoftware/Proyecto/`. Las demás carpetas se conservan como entregas y material de referencia, pero no forman parte del sistema que se mantiene aquí.

El proyecto de `IngWeb/Proyecto 1/` conserva la organización original de la entrega anterior:

- `html/`: página de entrada al sistema.
- `php/`: inicio, inicio y cierre de sesión, página sobre el equipo y lógica de la aplicación.
- `php/pages/`: módulos de pedidos, comandas, secciones y ventas.
- `php/includes/`: configuración, datos de ejemplo, comprobación de sesión y elementos compartidos como encabezado y pie de página.
- `css/`: estilos generales y de los distintos módulos.
- `img/`: logotipo e imágenes del equipo.

## Material de referencia fuera del portafolio

Las siguientes carpetas se conservan en el repositorio, pero **no están enlazadas desde los índices del portafolio**:

- `MiPedido-MaLu___DocBase/`: contiene la base del proyecto en `BASE-JSP_MiPedidoJSP/`, documentación, modelado de base de datos, wireframes y una referencia a los requisitos.
- `MiPedidoPHP/`: contiene una versión PHP de referencia, con sus recursos, scripts SQL y un `README.txt` propio.

## Tecnologías y archivos

Las actividades y los proyectos de las asignaturas utilizan **HTML, CSS y PHP**. El material de referencia también incluye **JSP y SQL**, junto con documentos **PDF** y una hoja de cálculo **XLSX**.
