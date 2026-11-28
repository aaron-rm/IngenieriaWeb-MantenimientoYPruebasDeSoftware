<?php
declare(strict_types=1);

use MiPedido\Controllers\ApiController;
use MiPedido\Core\Response;

require dirname(__DIR__) . '/app/bootstrap.php';

Response::securityHeaders();
ApiController::dispatch();
