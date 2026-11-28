<?php
declare(strict_types=1);

namespace MiPedido\Controllers;

use MiPedido\Core\Auth;
use MiPedido\Models\Factura;
use MiPedido\Models\Pedido;
use MiPedido\Models\Producto;

final class ApiController
{
    public static function dispatch(): void
    {
        if (!Auth::check()) {
            json_response(['error' => 'No autenticado.'], 401);
        }

        $accion = (string) query('accion', 'productos');

        if ($accion === 'productos') {
            $idSeccion = Auth::sectionId() ?? (int) query('seccion', 1);
            $idCategoria = (int) query('categoria', 0);

            json_response([
                'ok' => true,
                'data' => Producto::buscar($idSeccion, $idCategoria > 0 ? $idCategoria : null, (string) query('texto', '')),
            ]);
        }

        if ($accion === 'comandas') {
            json_response(['ok' => true, 'data' => Pedido::pendientes()]);
        }

        if ($accion === 'reporte') {
            if (!Auth::can(['gerente', 'supervisor'])) {
                json_response(['error' => 'No autorizado.'], 403);
            }

            $desde = (string) query('desde', date('Y-m-01'));
            $hasta = (string) query('hasta', date('Y-m-d'));

            json_response(['ok' => true, 'data' => Factura::reportePorSeccion($desde, $hasta)]);
        }

        json_response(['error' => 'Acción no encontrada.'], 404);
    }
}
