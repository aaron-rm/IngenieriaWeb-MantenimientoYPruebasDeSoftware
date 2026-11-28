<?php
declare(strict_types=1);

namespace MiPedido\Controllers;

use MiPedido\Core\Auth;
use MiPedido\Core\View;
use MiPedido\Models\Factura;
use MiPedido\Models\Pedido;

final class VentaController
{
    public static function index(): void
    {
        Auth::requireRole('gerente', 'supervisor', 'cashier');

        $idSeccion = Auth::sectionId();
        $metodo = (string) query('metodo', '');
        $origen = (string) query('origen', '');

        $facturas = array_values(array_filter(
            Factura::delDia($idSeccion),
            function (array $factura) use ($metodo, $origen): bool {
                if ($metodo !== '' && $factura['metodo_pago'] !== $metodo) {
                    return false;
                }

                if ($origen !== '' && $factura['origen'] !== $origen) {
                    return false;
                }

                return true;
            }
        ));

        $detalle = null;
        $idFactura = (int) query('ver', 0);

        if ($idFactura > 0) {
            $detalle = Factura::porId($idFactura);

            if ($detalle !== null) {
                $detalle['items'] = Pedido::detalle((int) $detalle['id_pedido']);
            }
        }

        View::render('ventas', [
            'title' => 'Ventas',
            'styles' => ['ventas.css'],
            'active' => 'ventas',
            'facturas' => $facturas,
            'resumen' => Factura::resumenDelDia($idSeccion),
            'detalle' => $detalle,
            'metodo' => $metodo,
            'origen' => $origen,
        ]);
    }
}
