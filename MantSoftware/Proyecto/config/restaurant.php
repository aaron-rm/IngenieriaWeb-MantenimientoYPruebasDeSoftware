<?php
declare(strict_types=1);

/*
 * Datos de contenido del restaurante. Se mantienen fuera de la base de datos
 * porque son textos e imágenes fijos del negocio, no registros operativos.
 */
return [
    'name'        => 'Restaurante MaLu',
    'slogan'      => 'MiPedido',
    'phone'       => '+507 000-0000',
    'email'       => 'info@malu.com',
    'address'     => 'Ciudad de Panamá, Panamá',
    'hours'       => 'Lun - Sáb · 11:00 a 22:00',
    'instagram'   => 'https://www.instagram.com',
    'facebook'    => 'https://www.facebook.com',
    'google'      => 'https://www.google.com',
    'whatsapp'    => 'https://wa.me/507000000000',
    'map'         => 'https://maps.google.com',
    'logo'        => 'logo-malu.png',
    'favicon'     => 'favicon.ico',
    'theme_color' => '#e70c88',
    'description' => 'Sistema de pedidos, comandas y facturación del Restaurante MaLu.',
    'keywords'    => 'restaurante, pedidos, comandas, facturación, Panamá',
    'author'      => 'Equipo MiPedido',
    'version'     => '2.0.0',
    'year'        => date('Y'),
    'copyright'   => '© ' . date('Y') . ' Restaurante MaLu · MiPedido. Todos los derechos reservados.',

    'hero' => [
        'title'    => 'Bienvenido a MiPedido',
        'subtitle' => 'El sistema de pedidos del Restaurante MaLu.',
        'text'     => 'Gestiona mesas, comandas, ventas e inventario desde un solo lugar.',
    ],

    'about' => [
        'title' => 'Sobre Nosotros',
        'intro' => 'Somos el equipo detrás de MiPedido, la plataforma que ordena el día a día del Restaurante MaLu.',
        'text'  => 'Unimos cocina, salón y caja en un mismo flujo para que cada pedido llegue a tiempo y cada cuenta cuadre.',
    ],

    'schedule' => [
        'Lunes a viernes' => '11:00 - 22:00',
        'Sábado'          => '11:00 - 23:00',
        'Domingo'         => 'Cerrado',
    ],

    'social' => [
        ['label' => 'Instagram', 'url' => 'https://www.instagram.com', 'icon' => 'instagram'],
        ['label' => 'Facebook',  'url' => 'https://www.facebook.com',  'icon' => 'facebook'],
        ['label' => 'Google',    'url' => 'https://www.google.com',    'icon' => 'google'],
    ],

    'payment_methods' => [
        'efectivo'   => 'Efectivo',
        'tarjeta'    => 'Tarjeta',
        'yappy'      => 'Yappy',
    ],

    'roles' => [
        'gerente'    => 'Gerente',
        'supervisor' => 'Supervisor',
        'cashier'    => 'Cajero',
        'comandas'   => 'Comandas',
    ],

    'news' => [
        [
            'badge' => 'Nuevo',
            'title' => 'Pedidos más rápidos',
            'text'  => 'Ahora puedes enviar una comanda a cocina con un solo clic.',
            'link'  => 'pedidos.php',
        ],
        [
            'badge' => 'Video',
            'title' => 'Conoce MiPedido',
            'text'  => 'Recorre el flujo completo: mesa, comanda, cobro y factura.',
            'link'  => 'sobre-nosotros.php',
        ],
        [
            'badge' => 'Dato',
            'title' => 'Todo en un lugar',
            'text'  => 'Ventas, inventario y secciones conectados a la misma base de datos.',
            'link'  => 'sobre-nosotros.php',
        ],
    ],
];
