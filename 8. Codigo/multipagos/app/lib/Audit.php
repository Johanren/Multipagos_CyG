<?php
/**
 * Bitácora de auditoría (RN-GEN-07). Registra fecha/hora, usuario, IP,
 * operación y los valores antes/después de cada cambio.
 * La tabla es inmutable (triggers en base de datos).
 */
class Audit
{
    public static function log($accion, $modulo = '', $entidad = '', $entidadId = null, $descripcion = '',
                               array $detalle = [], $ambito = null, $usuario = null)
    {
        $ambito = $ambito ?: Session::ambito();
        if ($usuario === null && session_status() === PHP_SESSION_ACTIVE && !empty($_SESSION['uid'])) {
            $usuario = Auth::user($ambito);
        }
        try {
            Db::exec(
                'INSERT INTO bitacora (ambito, usuario_id, usuario_nombre, accion, modulo, entidad, entidad_id, descripcion, detalle, ip, user_agent)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $ambito,
                    $usuario ? (int) $usuario['id'] : null,
                    $usuario ? mb_substr($usuario['nombre'] . ' (' . $usuario['usuario'] . ')', 0, 100) : '',
                    mb_substr($accion, 0, 40),
                    mb_substr($modulo, 0, 30),
                    mb_substr($entidad, 0, 40),
                    $entidadId === null ? null : (string) $entidadId,
                    mb_substr($descripcion, 0, 255),
                    $detalle ? json_encode($detalle, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
                    client_ip(),
                    user_agent(),
                ]
            );
        } catch (Exception $ex) {
            // La auditoría nunca debe tumbar la operación, pero sí quedar en el log.
            app_log('error', 'No se pudo registrar en bitácora: ' . $ex->getMessage(), ['accion' => $accion]);
        }
    }

    /** Diferencias entre dos registros: ['campo' => ['antes' => x, 'despues' => y]] */
    public static function diff(array $antes, array $despues, array $campos)
    {
        $d = [];
        foreach ($campos as $c) {
            $a = isset($antes[$c]) ? $antes[$c] : null;
            $b = isset($despues[$c]) ? $despues[$c] : null;
            if ((string) $a !== (string) $b) {
                $d[$c] = ['antes' => $a, 'despues' => $b];
            }
        }
        return $d;
    }
}
