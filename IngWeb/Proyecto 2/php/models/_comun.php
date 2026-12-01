<?php
/**
 * _comun.php — Modelo (capa de datos, PDO). Helpers compartidos por los modelos: existencia de registros, metodo de pago y origen del pedido.
 * Funciones planas; cargado por includes/datos.php.
 */

/**
 * Verifica si existe al menos una fila con el ID indicado en una tabla.
 *
 * @param string $tabla Nombre de tabla interno (solo literales confiables).
 * @param string $columna Columna ID a comparar.
 * @param int $id Valor entero del identificador.
 * @return bool True si existe al menos un registro coincidente.
 */
function _existeRegistro(string $tabla, string $columna, int $id): bool
{
    $stmt = db()->prepare("SELECT 1 FROM $tabla WHERE $columna = ? LIMIT 1");
    $stmt->execute([$id]);
    return (bool) $stmt->fetchColumn();
}

/**
 * Valida que el metodo de pago pertenezca a los valores aceptados.
 *
 * @param mixed $metodo Metodo de pago ('efectivo', 'yappy' o 'tarjeta').
 * @return void
 * @throws Exception Si el metodo de pago no es valido.
 */
function validarMetodoPago($metodo): void
{
    if (!in_array($metodo, ['efectivo', 'yappy', 'tarjeta'], true)) {
        throw new Exception('Metodo de pago invalido.');
    }
}

/**
 * Convierte el origen de la app ('rapido') al ENUM de la BD ('mostrador').
 *
 * @param string $origen Origen del pedido ('rapido', 'mostrador' o 'mesa').
 * @return string Valor para la columna pedidos.origen ('mostrador' o 'mesa').
 * @throws Exception Si el origen no es reconocido.
 */
function origenParaDb(string $origen): string
{
    if ($origen === 'rapido' || $origen === 'mostrador') {
        return 'mostrador';
    }
    if ($origen === 'mesa') {
        return 'mesa';
    }
    throw new Exception('Origen de pedido invalido.');
}
