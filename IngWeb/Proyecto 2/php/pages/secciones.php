<?php
/**
 * Controlador de Secciones (administración de secciones, categorías y cajeros asignados).
 * Roles: supervisor, gerente. Acciones POST: nuevaSeccion, nuevaCategoria, eliminarCategoria, asignarUsuario, quitarUsuario.
 */
$rolesPermitidos = ['supervisor', 'gerente'];
require_once __DIR__ . '/../includes/auth-check.php';
require_once __DIR__ . '/../includes/datos.php';

$accion = $_POST['accion'] ?? null;

if ($accion !== null && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $toast  = null;
    $nombre = is_scalar($_POST['nombre'] ?? null) ? (string) $_POST['nombre'] : '';

    try {
        switch ($accion) {
            case 'nuevaSeccion':
                crearSeccion($nombre);
                $toast = "Seccion \"$nombre\" creada.";
                break;

            case 'nuevaCategoria':
                crearCategoria($nombre, (int) ($_POST['idSeccion'] ?? 0));
                $toast = "Categoria \"$nombre\" agregada.";
                break;

            case 'eliminarCategoria':
                eliminarCategoria((int) ($_POST['idCategoria'] ?? 0));
                $toast = 'Categoria eliminada.';
                break;

            case 'asignarUsuario':
                asignarSeccion((int) ($_POST['idUsuario'] ?? 0), (int) ($_POST['idSeccion'] ?? 0));
                $toast = 'Usuario asignado a la seccion.';
                break;

            case 'quitarUsuario':
                // Pasar null desvincula al cajero de su sección actual
                asignarSeccion((int) ($_POST['idUsuario'] ?? 0), null);
                $toast = 'Usuario removido de la seccion.';
                break;
        }
    } catch (PDOException $ex) {
        error_log($ex->getMessage());
        $toast = 'Error de base de datos. Intenta de nuevo.';
    } catch (Exception $ex) {
        $toast = 'Error: ' . $ex->getMessage();
    }

    // Patrón Post/Redirect/Get para evitar reenvíos al recargar la página
    $_SESSION['toastSecciones'] = $toast;
    header('Location: secciones.php');
    exit;
}

$toast = $_SESSION['toastSecciones'] ?? null;
unset($_SESSION['toastSecciones']);

$seccionesRaw = listarSecciones();
$secciones    = [];
foreach ($seccionesRaw as $rsec) {
    $idSeccion = (int) $rsec['id_seccion'];
    $rsec['categorias']           = categoriasDeSeccion($idSeccion);
    $rsec['usuarios']             = usuariosDeSeccion($idSeccion);
    $rsec['cashiers_disponibles'] = cashiersFueraDeSeccion($idSeccion);
    $secciones[] = $rsec;
}

require __DIR__ . '/../views/pages/secciones.php';
