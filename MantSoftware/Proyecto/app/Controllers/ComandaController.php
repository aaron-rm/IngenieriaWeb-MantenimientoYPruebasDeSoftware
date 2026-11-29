<?php
declare(strict_types=1);

namespace MiPedido\Controllers;

use MiPedido\Core\Auth;
use MiPedido\Core\View;
use MiPedido\Models\Pedido;
use PDOException;
use RuntimeException;

final class ComandaController
{
    public static function index(): void
    {
        Auth::requireRole('gerente', 'supervisor', 'cashier', 'comandas');

        if (is_post()) {
            verify_csrf();

            try {
                self::procesarAccion();
            } catch (PDOException $e) {
                error_log('[MiPedido] Error de base de datos en comandas: ' . $e->getMessage());
                flash('error', APP_DEBUG ? $e->getMessage() : 'No se pudo completar la operación en la base de datos.');
            } catch (RuntimeException $e) {
                flash('error', $e->getMessage());
            }
        }

        $pedidos = Pedido::pendientes();
        $detalles = [];

        foreach ($pedidos as $pedido) {
            $idPedido = (int) $pedido['id_pedido'];
            $detalles[$idPedido] = Pedido::detalle($idPedido);
        }

        View::render('comandas', [
            'title' => 'Comandas',
            'styles' => ['comandas.css'],
            'active' => 'comandas',
            'bodyClass' => 'comandas-body',
            'refresh' => 6,
            'pedidos' => $pedidos,
            'detalles' => $detalles,
        ]);
    }

    private static function procesarAccion(): void
    {
        $accion = (string) input('accion');

        if ($accion === 'preparado') {
            Pedido::marcarPreparado((int) input('id_detalle'), input('preparado') === '1');
            redirect_to('comandas.php');
        }

        if ($accion === 'estado') {
            $estado = (string) input('estado');

            if (!in_array($estado, ['pendiente', 'en_preparacion', 'listo', 'entregado', 'cancelado'], true)) {
                throw new RuntimeException('Estado no válido.');
            }

            Pedido::cambiarEstado((int) input('id_pedido'), $estado);
            redirect_to('comandas.php');
        }

        throw new RuntimeException('Acción no válida.');
    }
}
