<?php
/**
 * 404.php — Página de error HTTP 404 (No encontrado).
 * Roles: pública. Acciones: ninguna.
 */
$codigoError  = 404;
$tituloError  = '404 No encontrado';
$mensajeError = $message ?? 'La pagina solicitada no existe.';
require __DIR__ . '/plantilla.php';
