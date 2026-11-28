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
        View::render('sobre-nosotros', [
            'title' => 'Sobre nosotros',
            'styles' => ['sobre-nosotros.css'],
            'active' => 'about',
            'publicPage' => true,
            'equipo' => Equipo::todos(),
        ]);
    }
}
