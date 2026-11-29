<?php
declare(strict_types=1);

namespace MiPedido\Controllers;

use MiPedido\Core\Auth;
use MiPedido\Core\View;
use MiPedido\Models\Producto;
use PDOException;
use RuntimeException;

final class InventarioController
{
    public static function index(): void
    {
        Auth::requireRole('gerente', 'supervisor');

        if (is_post()) {
            verify_csrf();

            try {
                self::procesarAccion();
            } catch (PDOException $e) {
                error_log('[MiPedido] Error de base de datos en inventario: ' . $e->getMessage());
                flash('error', APP_DEBUG ? $e->getMessage() : 'No se pudo completar la operación en la base de datos.');
            } catch (RuntimeException $e) {
                flash('error', $e->getMessage());
            }
        }

        $productos = Producto::todosConCategoria();
        $stockTotal = array_reduce($productos, fn (int $total, array $producto): int => $total + (int) $producto['stock'], 0);
        $agotados = count(array_filter($productos, fn (array $producto): bool => (int) $producto['stock'] <= 0));
        $bajos = count(array_filter($productos, fn (array $producto): bool => (int) $producto['stock'] > 0 && (int) $producto['stock'] <= 5));

        View::render('inventario', [
            'title' => 'Inventario',
            'styles' => ['inventario.css'],
            'active' => 'inventario',
            'productos' => $productos,
            'subcategorias' => Producto::subcategorias(),
            'stockTotal' => $stockTotal,
            'agotados' => $agotados,
            'bajos' => $bajos,
        ]);
    }

    private static function procesarAccion(): void
    {
        $accion = (string) input('accion');

        if ($accion === 'crear') {
            Producto::crear(self::datosFormulario());
            flash('success', 'Plato agregado al inventario.');
            redirect_to('inventario.php');
        }

        if ($accion === 'actualizar') {
            Producto::actualizar((int) input('id_producto'), self::datosFormulario());
            flash('success', 'Plato actualizado.');
            redirect_to('inventario.php');
        }

        if ($accion === 'eliminar') {
            Producto::desactivar((int) input('id_producto'));
            flash('success', 'Plato desactivado: ya no aparece en Pedidos.');
            redirect_to('inventario.php');
        }

        throw new RuntimeException('Acción no válida.');
    }

    private static function datosFormulario(): array
    {
        $nombre = trim((string) input('nombre'));
        $precio = (float) input('precio', -1);
        $stock = (int) input('stock', -1);
        $idSubcategoria = (int) input('id_subcategoria');
        $emoji = trim((string) input('emoji'));

        if ($nombre === '') {
            throw new RuntimeException('El nombre del plato es obligatorio.');
        }

        if ($precio < 0) {
            throw new RuntimeException('El precio no puede ser negativo.');
        }

        if ($stock < 0) {
            throw new RuntimeException('El stock no puede ser negativo.');
        }

        if ($idSubcategoria <= 0) {
            throw new RuntimeException('Selecciona una subcategoría.');
        }

        return [
            'id_subcategoria' => $idSubcategoria,
            'nombre' => $nombre,
            'precio' => $precio,
            'stock' => $stock,
            'emoji' => $emoji !== '' ? $emoji : '🍽️',
            'mas_vendido' => input('mas_vendido') !== null ? 1 : 0,
        ];
    }
}
