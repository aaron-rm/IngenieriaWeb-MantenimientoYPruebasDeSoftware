<?php
declare(strict_types=1);

namespace MiPedido\Core;

/*
 * Renderiza una vista dentro del layout común. Los datos se pasan como
 * variables a los archivos de app/Views.
 */
final class View
{
    public static function render(string $vista, array $datos = []): void
    {
        extract($datos, EXTR_SKIP);

        require dirname(__DIR__) . '/Views/layout/header.php';
        require dirname(__DIR__) . '/Views/' . $vista . '.php';
        require dirname(__DIR__) . '/Views/layout/footer.php';

        \take_old();
        \take_errors();
    }
}
