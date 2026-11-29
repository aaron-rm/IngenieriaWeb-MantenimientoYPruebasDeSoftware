<?php
declare(strict_types=1);

namespace MiPedido\Controllers;

use MiPedido\Core\View;
use MiPedido\Models\Equipo;

final class HomeController
{
    public static function index(): void
    {
        View::render('home', [
            'title' => 'Inicio',
            'styles' => ['home.css'],
            'active' => 'home',
            'publicPage' => true,
        ]);
    }

    public static function about(): void
    {
        try {
            $equipo = Equipo::todos();
            $errorEquipo = null;
        } catch (\Throwable $e) {
            error_log('[MiPedido] No se pudo cargar el equipo: ' . $e->getMessage());
            $equipo = [];
            $errorEquipo = 'No se pudo cargar la información del equipo en este momento.';
        }

        View::render('sobre-nosotros', [
            'title' => 'Sobre nosotros',
            'styles' => ['sobre-nosotros.css'],
            'active' => 'about',
            'publicPage' => true,
            'equipo' => $equipo,
            'errorEquipo' => $errorEquipo,
        ]);
    }
}
