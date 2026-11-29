<?php
declare(strict_types=1);

namespace MiPedido\Controllers;

use MiPedido\Core\Auth;
use MiPedido\Core\View;
use MiPedido\Models\Mesa;
use MiPedido\Models\Pedido;
use MiPedido\Models\Producto;
use MiPedido\Models\Seccion;
use PDOException;
use RuntimeException;

final class PedidoController
{
    public static function index(): void
    {
        Auth::requireRole('gerente', 'supervisor', 'cashier');

        $usuario = Auth::user();
        $secciones = Seccion::todas();
        $idSeccion = self::seccionActual($usuario, $secciones);

        if (is_post()) {
            verify_csrf();

            try {
                self::procesarAccion($idSeccion, $usuario);
            } catch (PDOException $e) {
                error_log('[MiPedido] Error de base de datos en pedidos: ' . $e->getMessage());
                flash('error', APP_DEBUG ? $e->getMessage() : 'No se pudo completar la operación en la base de datos.');
            } catch (RuntimeException $e) {
                flash('error', $e->getMessage());
            }
        }

        $carrito = self::carrito();
        $lineas = [];
        $total = 0.0;

        foreach ($carrito['items'] as $idProducto => $cantidad) {
            $producto = Producto::porId((int) $idProducto);

            if ($producto === null) {
                continue;
            }

            $subtotal = (float) $producto['precio'] * (int) $cantidad;
            $total += $subtotal;
            $lineas[] = [
                'id_producto' => (int) $producto['id_producto'],
                'nombre' => $producto['nombre'],
                'precio' => (float) $producto['precio'],
                'cantidad' => (int) $cantidad,
                'subtotal' => $subtotal,
            ];
        }

        $seccion = Seccion::porId($idSeccion);

        View::render('pedidos', [
            'title' => 'Pedidos',
            'styles' => ['orders.css'],
            'active' => 'pedidos',
            'secciones' => $secciones,
            'seccionId' => $idSeccion,
            'seccionNombre' => $seccion['nombre'] ?? '',
            'categorias' => Seccion::categorias($idSeccion),
            'categoriaId' => self::categoriaActual(),
            'texto' => trim((string) query('texto', '')),
            'productos' => Producto::buscar($idSeccion, self::categoriaActual(), trim((string) query('texto', ''))),
            'masVendidos' => Producto::masVendidos($idSeccion),
            'mesas' => Mesa::todas(),
            'carrito' => $lineas,
            'total' => $total,
            'mesaActual' => $carrito['mesa'],
            'comensal' => $carrito['comensal'],
            'porCobrar' => Pedido::porCobrar($idSeccion),
        ]);
    }

    private static function procesarAccion(int $idSeccion, array $usuario): void
    {
        $accion = (string) input('accion');
        $carrito = self::carrito();

        if ($accion === 'agregar') {
            $idProducto = (int) input('id_producto');
            $producto = Producto::porId($idProducto);

            if ($producto === null || !$producto['activo']) {
                throw new RuntimeException('Producto no disponible.');
            }

            $cantidad = (int) ($carrito['items'][$idProducto] ?? 0) + 1;

            if ($cantidad > (int) $producto['stock']) {
                throw new RuntimeException('No hay más existencias de ' . $producto['nombre'] . '.');
            }

            $carrito['items'][$idProducto] = $cantidad;
            self::guardarCarrito($carrito);
            redirect_to('pedidos.php?' . http_build_query(self::contexto()));
        }

        if ($accion === 'quitar') {
            $idProducto = (int) input('id_producto');

            if (isset($carrito['items'][$idProducto])) {
                $carrito['items'][$idProducto]--;

                if ($carrito['items'][$idProducto] <= 0) {
                    unset($carrito['items'][$idProducto]);
                }

                self::guardarCarrito($carrito);
            }

            redirect_to('pedidos.php?' . http_build_query(self::contexto()));
        }

        if ($accion === 'eliminar') {
            unset($carrito['items'][(int) input('id_producto')]);
            self::guardarCarrito($carrito);
            redirect_to('pedidos.php?' . http_build_query(self::contexto()));
        }

        if ($accion === 'vaciar') {
            $carrito['items'] = [];
            self::guardarCarrito($carrito);
            redirect_to('pedidos.php?' . http_build_query(self::contexto()));
        }

        if ($accion === 'punto') {
            $carrito['mesa'] = (int) input('mesa');
            $comensal = trim((string) input('comensal'));
            $carrito['comensal'] = $comensal !== '' ? $comensal : 'C1';
            self::guardarCarrito($carrito);
            redirect_to('pedidos.php');
        }

        if ($accion === 'enviar' || $accion === 'cobrar') {
            if (!Auth::can(['gerente', 'supervisor', 'cashier'])) {
                throw new RuntimeException('No tienes permisos para enviar o cobrar pedidos.');
            }

            if (!$carrito['items']) {
                throw new RuntimeException('El carrito está vacío.');
            }

            $idMesa = $carrito['mesa'] > 0 ? $carrito['mesa'] : null;
            $nota = trim((string) input('nota'));
            $metodo = (string) input('metodo_pago', 'efectivo');

            if ($accion === 'cobrar') {
                self::validarMetodo($metodo);
            }

            $idPedido = Pedido::crear(
                (int) $usuario['id_usuario'],
                $idSeccion,
                $idMesa !== null ? 'mesa' : 'mostrador',
                $idMesa,
                $idMesa !== null ? $carrito['comensal'] : null,
                $nota,
                $carrito['items']
            );

            $carrito['items'] = [];
            $carrito['nota'] = '';
            self::guardarCarrito($carrito);

            if ($accion === 'cobrar') {
                $idFactura = Pedido::cobrar($idPedido, $metodo);

                if ($idMesa !== null) {
                    Mesa::liberarSiVacia($idMesa);
                }

                flash('success', 'Pedido #' . $idPedido . ' cobrado. Factura #' . $idFactura . '.');
                redirect_to('ventas.php');
            }

            flash('success', 'Pedido #' . $idPedido . ' enviado a cocina.');
            redirect_to('pedidos.php');
        }

        if ($accion === 'cobrar_pedido') {
            $metodo = (string) input('metodo_pago', 'efectivo');
            self::validarMetodo($metodo);

            $idPedido = (int) input('id_pedido');
            $pedido = Pedido::porId($idPedido);

            if ($pedido === null) {
                throw new RuntimeException('Pedido no encontrado.');
            }

            $idFactura = Pedido::cobrar($idPedido, $metodo);

            if ($pedido['id_mesa'] !== null) {
                Mesa::liberarSiVacia((int) $pedido['id_mesa']);
            }

            flash('success', 'Pedido #' . $idPedido . ' cobrado. Factura #' . $idFactura . '.');
            redirect_to('pedidos.php');
        }

        throw new RuntimeException('Acción no válida.');
    }

    private static function carrito(): array
    {
        $carrito = $_SESSION['carrito'] ?? [];

        return [
            'items' => is_array($carrito['items'] ?? null) ? $carrito['items'] : (is_array($carrito) ? $carrito : []),
            'mesa' => (int) ($carrito['mesa'] ?? 0),
            'comensal' => (string) ($carrito['comensal'] ?? 'C1'),
            'nota' => (string) ($carrito['nota'] ?? ''),
        ];
    }

    private static function guardarCarrito(array $carrito): void
    {
        $_SESSION['carrito'] = $carrito;
    }

    private static function seccionActual(array $usuario, array $secciones): int
    {
        if ($usuario['id_seccion'] !== null) {
            return (int) $usuario['id_seccion'];
        }

        $idSeccion = (int) query('seccion', 0);

        if ($idSeccion > 0) {
            return $idSeccion;
        }

        return (int) ($secciones[0]['id_seccion'] ?? 1);
    }

    private static function categoriaActual(): ?int
    {
        $idCategoria = (int) query('categoria', 0);

        return $idCategoria > 0 ? $idCategoria : null;
    }

    private static function contexto(): array
    {
        $contexto = [];

        foreach (['seccion', 'categoria', 'texto'] as $clave) {
            $valor = input($clave);

            if ($valor !== '') {
                $contexto[$clave] = $valor;
            }
        }

        return $contexto;
    }

    private static function validarMetodo(string $metodo): void
    {
        if (!array_key_exists($metodo, RESTAURANT['payment_methods'])) {
            throw new RuntimeException('Método de pago no válido.');
        }
    }
}
