<?php
/**
 * Equipo.php — Modelo (capa de datos, PDO). Tabla equipo: miembros del equipo mostrados en la pagina publica.
 * Funciones planas; cargado por includes/datos.php.
 */

/**
 * Lista los integrantes del equipo mostrados en "Sobre Nosotros".
 *
 * @return array<int, array<string, mixed>> Filas de equipo ordenadas por ID.
 * @throws PDOException Si falla la consulta en MySQL.
 */
function listarEquipo(): array
{
    return db()->query(
        'SELECT id_integrante, nombre, cedula, carrera, rol, resumen, foto
           FROM equipo
          ORDER BY id_integrante ASC'
    )->fetchAll();
}
