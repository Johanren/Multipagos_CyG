<?php
/**
 * Anular (inhabilitar) y volver a habilitar operaciones registradas por error (ciclo de pruebas 2 del
 * Sprint 2, 17/12/2026). Solo el rol Administrador. El registro nunca se elimina: queda con estado 0,
 * deja de sumar en totales, reportes, arqueo y PYG (los resúmenes los ajustan los triggers) y la
 * acción queda en la bitácora con su motivo.
 */
class Anulacion
{
    /** Motivo obligatorio (5 a 300 caracteres) o mensaje de error. */
    public static function validarMotivo($motivo)
    {
        $m = trim((string) $motivo);
        return mb_strlen($m) < 5 ? 'Escriba el motivo (mínimo 5 caracteres): queda en la bitácora.' : null;
    }

    /**
     * Cambia el estado de un registro sin efecto en inventario (transacciones, otros servicios).
     * @return int nuevo estado (1 vigente, 0 anulado)
     */
    public static function alternar($tabla, $entidad, $modulo, $id, $motivo, $descripcion)
    {
        $actual = Db::one('SELECT id, estado FROM ' . $tabla . ' WHERE id = ?', [(int) $id]);
        if (!$actual) {
            throw new RuntimeException('El registro no existe.');
        }
        $nuevo = (int) $actual['estado'] === 1 ? 0 : 1;
        Db::tx(function () use ($tabla, $id, $nuevo) {
            Db::conEdicion(function () use ($tabla, $id, $nuevo) {
                Db::exec('UPDATE ' . $tabla . ' SET estado = ? WHERE id = ?', [$nuevo, (int) $id]);
            });
        });
        self::registrar($entidad, $modulo, $id, $nuevo, $motivo, $descripcion);
        return $nuevo;
    }

    public static function registrar($entidad, $modulo, $id, $nuevo, $motivo, $descripcion, array $extra = [])
    {
        Audit::log($nuevo ? 'habilitar' : 'anular', $modulo, $entidad, $id,
            ($nuevo ? 'Habilitó ' : 'Anuló ') . $descripcion . ': ' . trim($motivo),
            ['estado' => ['antes' => $nuevo ? 'Anulado' : 'Vigente', 'despues' => $nuevo ? 'Vigente' : 'Anulado'], 'motivo' => trim($motivo)] + $extra);
    }

    /** Acción para la columna Acciones de un historial (abre la ventana del motivo). */
    public static function accion($ruta, $id, $estado, $nombre)
    {
        return ['u' => url($ruta, ['a' => 'estado', 'id' => $id]), 'i' => (int) $estado === 1 ? 'ban' : 'refresh',
            'l' => (int) $estado === 1 ? 'Anular' : 'Habilitar', 'm' => ((int) $estado === 1 ? 'Anular ' : 'Habilitar ') . $nombre];
    }
}
