<?php
declare(strict_types=1);

namespace MiPedido\Controllers;

use MiPedido\Core\Auth;
use MiPedido\Core\View;
use MiPedido\Models\Seccion;
use PDOException;
use RuntimeException;

final class SeccionController
{
    public static function index(): void
    {
        Auth::requireRole('gerente', 'supervisor');

        if (is_post()) {
            verify_csrf();

            try {
                self::procesarAccion();
            } catch (PDOException $e) {
                error_log('[MiPedido] Error de base de datos en secciones: ' . $e->getMessage());
                flash('error', 'No se pudo completar la operación. Revisa si la categoría tiene productos asociados.');
            } catch (RuntimeException $e) {
                flash('error', $e->getMessage());
            }
        }

        $secciones = Seccion::todas();
        $categorias = [];
        $usuarios = [];

        foreach ($secciones as $seccion) {
            $idSeccion = (int) $seccion['id_seccion'];
            $categorias[$idSeccion] = Seccion::categorias($idSeccion);
            $usuarios[$idSeccion] = Seccion::usuariosDeSeccion($idSeccion);
        }

        View::render('secciones', [
            'title' => 'Secciones',
            'styles' => ['secciones.css'],
            'active' => 'secciones',
            'secciones' => $secciones,
            'categorias' => $categorias,
            'usuarios' => $usuarios,
            'cashiersLibres' => Seccion::cashiersSinSeccion(),
        ]);
    }

    private static function procesarAccion(): void
    {
        $accion = (string) input('accion');

        if ($accion === 'crear_seccion') {
            $nombre = trim((string) input('nombre'));

            if ($nombre === '') {
                throw new RuntimeException('El nombre de la sección es obligatorio.');
            }

            Seccion::crear($nombre);
            flash('success', 'Sección creada.');
            redirect_to('secciones.php');
        }

        if ($accion === 'crear_categoria') {
            $nombre = trim((string) input('nombre'));

            if ($nombre === '') {
                throw new RuntimeException('El nombre de la categoría es obligatorio.');
            }

            Seccion::crearCategoria((int) input('id_seccion'), $nombre);
            flash('success', 'Categoría creada.');
            redirect_to('secciones.php');
        }

        if ($accion === 'eliminar_categoria') {
            Seccion::eliminarCategoria((int) input('id_categoria'));
            flash('success', 'Categoría eliminada.');
            redirect_to('secciones.php');
        }

        if ($accion === 'asignar_usuario') {
            Seccion::asignarUsuario((int) input('id_usuario'), (int) input('id_seccion'));
            flash('success', 'Usuario asignado a la sección.');
            redirect_to('secciones.php');
        }

        if ($accion === 'quitar_usuario') {
            Seccion::asignarUsuario((int) input('id_usuario'), null);
            flash('success', 'Usuario removido de la sección.');
            redirect_to('secciones.php');
        }

        throw new RuntimeException('Acción no válida.');
    }
}
