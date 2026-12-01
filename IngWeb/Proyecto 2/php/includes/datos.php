<?php
/**
 * datos.php — Capa Modelo (MVC): acceso a datos con MySQL (PDO).
 *
 * Solo carga los modelos de php/models/ (una funcion plana por operacion), asi ningun llamador cambia.
 * El reporte de ventas llama al procedimiento sp_reporte_ventas (sql/procedimientos.sql) con respaldo SQL
 * porque InfinityFree prohibe procedimientos (#1370); el resto usa transacciones PDO y SELECT ... FOR UPDATE.
 */

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/db.php';

foreach (['_comun', 'Equipo', 'Usuario', 'Seccion', 'Producto', 'Mesa', 'Pedido', 'Factura', 'Reporte'] as $modelo) {
    require_once __DIR__ . '/../models/' . $modelo . '.php';
}
