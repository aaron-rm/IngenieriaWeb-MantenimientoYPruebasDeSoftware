<?php
/**
 * 419.php — Página de error HTTP 419 (Sesión expirada o token CSRF inválido).
 * Roles: pública. Acciones: ninguna.
 */
$codigoError  = 419;
$tituloError  = '419 Sesion expirada';
$mensajeError = $message ?? 'La sesion expiro. Recarga la pagina e intenta de nuevo.';
require __DIR__ . '/plantilla.php';
