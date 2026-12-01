<?php
/**
 * 500.php — Página de error HTTP 500 (Error interno del servidor).
 * Roles: pública. Acciones: ninguna.
 */
$codigoError  = 500;
$tituloError  = '500 Error del servidor';
$mensajeError = $message ?? 'Ocurrio un error inesperado.';
require __DIR__ . '/plantilla.php';
