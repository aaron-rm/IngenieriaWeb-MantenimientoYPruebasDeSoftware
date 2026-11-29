<?php
declare(strict_types=1);

namespace MiPedido\Controllers;

use MiPedido\Core\Database;
use MiPedido\Core\View;
use Throwable;

/*
 * Comprueba el estado del despliegue sin mostrar contraseñas ni trazas.
 * Se abre en php/estado.php.
 */
final class EstadoController
{
    public static function index(): void
    {
        $config = require BASE_PATH . '/config/database.php';
        $tablas = ['secciones', 'usuarios', 'productos', 'pedidos', 'facturas'];
        $conectada = false;
        $tablasEncontradas = [];
        $error = null;

        try {
            $pdo = Database::connection();
            $conectada = true;

            $stmt = $pdo->query('SHOW TABLES');
            $existentes = $stmt->fetchAll(\PDO::FETCH_COLUMN);
            $tablasEncontradas = array_values(array_intersect($tablas, $existentes));
        } catch (Throwable $e) {
            $error = $e->getMessage();
        }

        View::render('estado', [
            'title' => 'Estado del sistema',
            'styles' => ['login.css'],
            'publicPage' => true,
            'config' => $config,
            'conectada' => $conectada,
            'tablas' => $tablas,
            'tablasEncontradas' => $tablasEncontradas,
            'error' => $error,
        ]);
    }
}
