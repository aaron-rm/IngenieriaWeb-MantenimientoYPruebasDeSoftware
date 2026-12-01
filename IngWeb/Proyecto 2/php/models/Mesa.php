<?php
/**
 * Mesa.php — Modelo (capa de datos, PDO). Tabla mesas: listado y cambio de estado.
 * Funciones planas; cargado por includes/datos.php.
 */

/**
 * Lista todas las mesas del salon ordenadas por numero.
 *
 * @return array<int, array<string, mixed>> Arreglo de mesas.
 * @throws PDOException Si falla la consulta en MySQL.
 */
function listarMesas(): array
{
    return db()->query(
        'SELECT id_mesa, numero, capacidad, estado
           FROM mesas
          ORDER BY numero ASC'
    )->fetchAll();
}

/**
 * Actualiza el estado de una mesa ('libre' u 'ocupada'); ignora otros valores.
 *
 * @param int $idMesa ID de la mesa.
 * @param string $estado Nuevo estado ('libre' o 'ocupada').
 * @return void
 * @throws PDOException Si falla la actualizacion en MySQL.
 */
function cambiarEstadoMesa(int $idMesa, string $estado): void
{
    if (!in_array($estado, ['libre', 'ocupada'], true)) {
        return;
    }
    $stmt = db()->prepare('UPDATE mesas SET estado = ? WHERE id_mesa = ?');
    $stmt->execute([$estado, $idMesa]);
}
