<?php
/**
 * Controlador de login.php — Formulario de inicio de sesion y validacion del POST.
 * Prepara $error para la vista views/login.php.
 *
 * Roles: Publica (no requiere sesion; no define $rolesPermitidos).
 * Acciones POST/GET:
 *   - POST: recibe 'usuario' (email) y 'password', valida credenciales
 *     contra MySQL via PDO y guarda id/rol/nombre/seccion en $_SESSION.
 *   - GET: ninguna (muestra el formulario de ingreso).
 * Dependencias de datos.php: autenticarUsuario().
 *
 * Al validar, regenera el ID de sesion y redirige segun el rol:
 *    gerente / supervisor / cashier -> pages/orders.php
 *    comandas                       -> pages/comandas.php
 */
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/csrf.php';
require_once __DIR__ . '/includes/recordar.php';
require_once __DIR__ . '/includes/datos.php';

$error = null;

// Si el formulario fue enviado (POST), verificamos CSRF y procesamos el login aqui mismo
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verificar();

    $email = trim($_POST['usuario'] ?? '');
    $pass  = $_POST['password'] ?? '';

    if ($email === '' || $pass === '') {
        $error = 'Debes ingresar usuario y contrasena.';
    } else {
        // Validamos credenciales contra la tabla usuarios en MySQL via PDO
        $row = autenticarUsuario($email, $pass);

        if ($row) {
            // Credenciales correctas -> regeneramos el ID de sesion y guardamos datos
            session_regenerate_id(true);
            $_SESSION['idUsuario'] = (int) $row['id_usuario'];
            $_SESSION['nombre']    = $row['nombre'];
            $_SESSION['rol']       = $row['rol'];
            // id_seccion es null para gerente/supervisor/comandas (no tienen seccion)
            $_SESSION['idSeccion']        = $row['id_seccion'] !== null ? (int) $row['id_seccion'] : null;
            $_SESSION['seccionNombre']    = $row['seccion_nombre'] ?? '';
            $_SESSION['iniciada']         = time();
            $_SESSION['ultima_actividad'] = time();

            // Si el usuario marco "Recordarme", guardamos el token en BD y emitimos cookie de 30 dias
            if (!empty($_POST['recordarme'])) {
                crearRecuerdo((int) $row['id_usuario']);
            }

            header('Location: ' . ($row['rol'] === 'comandas' ? 'pages/comandas.php' : 'pages/orders.php'));
            exit;
        }

        $error = 'Usuario o contrasena incorrectos.';
    }
}

require __DIR__ . '/views/login.php';
