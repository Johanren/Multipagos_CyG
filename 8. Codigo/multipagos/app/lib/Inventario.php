<?php
/**
 * Error de negocio del inventario: se muestra al usuario junto al campo indicado.
 */
class InventarioError extends RuntimeException
{
    public $campo;

    public function __construct($campo, $mensaje)
    {
        parent::__construct($mensaje);
        $this->campo = $campo;
    }
}

/**
 * Movimientos de inventario y venta de artículos (6.1, 6.4–6.6).
 *
 * Toda operación que cambia existencias pasa por aquí, dentro de una
 * transacción de base de datos y con la fila del producto bloqueada
 * (SELECT … FOR UPDATE). Así, dos cajas que venden el último artículo al
 * mismo tiempo nunca dejan el stock en negativo: la segunda espera a la
 * primera y luego ve el stock ya descontado (RN-INV-01, RN-INV-02).
 */
class Inventario
{
    /** Cantidad máxima por operación (evita errores de digitación como 50000 en vez de 5). */
    const MAX_CANTIDAD = 9999;

    /**
     * tipo => [etiqueta, sentido, grupo, observación obligatoria]
     * grupo: entrada (RF-INV-ENT-02), salida (RF-INV-SAL-02) o venta (solo desde Venta de artículos, RN-INV-09)
     */
    public static function tipos()
    {
        return [
            'compra'          => ['Compra', 1, 'entrada', false],
            'recepcion'       => ['Recepción', 1, 'entrada', false],
            'entrada'         => ['Otra entrada', 1, 'entrada', true],
            'venta'           => ['Venta', -1, 'venta', false],
            'perdida'         => ['Pérdida / daño', -1, 'salida', true],
            'ajuste_negativo' => ['Ajuste negativo', -1, 'salida', true],
            'devolucion'      => ['Devolución', 1, 'salida', true],
            'ajuste_positivo' => ['Ajuste positivo', 1, 'salida', true],
        ];
    }

    /** Tipos disponibles en un formulario: ['compra' => 'Compra', …] */
    public static function tiposDe($grupo)
    {
        $r = [];
        foreach (self::tipos() as $k => $t) {
            if ($t[2] === $grupo) {
                $r[$k] = $t[0];
            }
        }
        return $r;
    }

    public static function etiqueta($tipo)
    {
        $t = self::tipos();
        return isset($t[$tipo]) ? $t[$tipo][0] : $tipo;
    }

    public static function sentido($tipo)
    {
        $t = self::tipos();
        return isset($t[$tipo]) ? $t[$tipo][1] : 0;
    }

    /**
     * Registra un movimiento y actualiza el stock (debe ir dentro de Db::tx).
     *
     * @param array $d tipo, producto_id, cantidad, usuario_id, [costo_unitario], [observacion], [venta_id]
     * @return array movimiento registrado (con stock_anterior y stock_nuevo)
     * @throws InventarioError si una regla de negocio lo impide
     */
    public static function mover(array $d)
    {
        if (!Db::pdo()->inTransaction()) {
            throw new LogicException('Inventario::mover() requiere una transacción activa.');
        }
        $tipos = self::tipos();
        if (!isset($tipos[$d['tipo']])) {
            throw new InventarioError('tipo', 'Seleccione un tipo de movimiento válido.');
        }
        list($etiqueta, $sentido, $grupo, $exigeObs) = $tipos[$d['tipo']];
        $cantidad = $d['cantidad'];
        if (!is_int($cantidad) || $cantidad <= 0) {
            throw new InventarioError('cantidad', 'La cantidad debe ser un número entero mayor que cero (RN-INV-03).');
        }
        if ($cantidad > self::MAX_CANTIDAD) {
            throw new InventarioError('cantidad', 'La cantidad máxima por operación es ' . numero(self::MAX_CANTIDAD) . '.');
        }
        $obs = isset($d['observacion']) ? (string) $d['observacion'] : '';
        if ($exigeObs && trim($obs) === '') {
            throw new InventarioError('observacion', 'Escriba el motivo: es obligatorio para ' . mb_strtolower($etiqueta) . '.');
        }

        $p = Db::one('SELECT id, sku, nombre, estado, stock_actual, costo, precio FROM productos WHERE id = ? FOR UPDATE',
            [(int) $d['producto_id']]);
        if (!$p) {
            throw new InventarioError('producto_id', 'Seleccione un producto válido.');
        }
        if ((int) $p['estado'] !== 1 && ($grupo === 'entrada' || $grupo === 'venta')) {
            throw new InventarioError('producto_id', 'El producto «' . $p['nombre'] . '» está inactivo: no admite ventas ni entradas (RN-INV-10).');
        }
        $anterior = (int) $p['stock_actual'];
        $nuevo = $anterior + $sentido * $cantidad;
        if ($nuevo < 0) {
            throw new InventarioError('cantidad', $grupo === 'venta'
                ? 'Cantidad superior al stock. No se permite confirmar. Existencias disponibles: ' . numero($anterior) . '.'
                : 'La salida supera las existencias. Stock actual: ' . numero($anterior) . '.');
        }

        $costo = isset($d['costo_unitario']) ? (int) $d['costo_unitario'] : (int) $p['costo'];
        $precio = $grupo === 'venta' ? (int) $p['precio'] : 0;
        $total = $cantidad * ($grupo === 'venta' ? $precio : $costo);

        // Doble defensa: el UPDATE solo aplica si el stock sigue siendo el leído.
        $n = Db::exec('UPDATE productos SET stock_actual = ?, stock_bloqueado = 1 WHERE id = ? AND stock_actual = ?',
            [$nuevo, (int) $p['id'], $anterior]);
        if ($n !== 1) {
            throw new RuntimeException('El stock cambió durante la operación; no se registró nada.');
        }
        $ahora = ahora();
        $id = Db::insert('INSERT INTO movimientos (fecha, creado_en, producto_id, tipo, sentido, cantidad, stock_anterior, stock_nuevo,
                costo_unitario, precio_unitario, total, observacion, venta_id, usuario_id)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [substr($ahora, 0, 10), $ahora, (int) $p['id'], $d['tipo'], $sentido, $cantidad, $anterior, $nuevo,
                $costo, $precio, $total, $obs, isset($d['venta_id']) ? (int) $d['venta_id'] : null, (int) $d['usuario_id']]);

        return ['id' => $id, 'tipo' => $d['tipo'], 'etiqueta' => $etiqueta, 'sentido' => $sentido, 'cantidad' => $cantidad,
            'stock_anterior' => $anterior, 'stock_nuevo' => $nuevo, 'costo_unitario' => $costo, 'precio_unitario' => $precio,
            'total' => $total, 'producto' => $p, 'creado_en' => $ahora];
    }

    /**
     * Venta de un artículo (RF-PRO-VTA): registra la venta y su salida de
     * inventario en una sola transacción (RN-INV-09). El precio y el costo
     * son los vigentes del producto, nunca los que envía el navegador.
     *
     * @return array ['venta_id', 'movimiento' => …]
     */
    public static function vender($productoId, $cantidad, $usuarioId)
    {
        return Db::tx(function () use ($productoId, $cantidad, $usuarioId) {
            $p = Db::one('SELECT id, estado, stock_actual, costo, precio FROM productos WHERE id = ? FOR UPDATE', [(int) $productoId]);
            if (!$p) {
                throw new InventarioError('producto_id', 'Seleccione un artículo válido.');
            }
            if (!is_int($cantidad) || $cantidad <= 0) {
                throw new InventarioError('cantidad', 'La cantidad debe ser mayor que cero para confirmar la venta (RF-PRO-VTA-03).');
            }
            if ($cantidad > self::MAX_CANTIDAD) {
                throw new InventarioError('cantidad', 'La cantidad máxima por operación es ' . numero(self::MAX_CANTIDAD) . '.');
            }
            if ((int) $p['estado'] !== 1) {
                throw new InventarioError('producto_id', 'El artículo está inactivo y no se puede vender (RN-INV-10).');
            }
            if ((int) $p['stock_actual'] < $cantidad) {
                throw new InventarioError('cantidad', 'Cantidad superior al stock. No se permite confirmar. Existencias disponibles: '
                    . numero($p['stock_actual']) . '.');
            }
            $ahora = ahora();
            $ventaId = Db::insert('INSERT INTO ventas (fecha, creado_en, producto_id, cantidad, valor_unitario, costo_unitario, valor_total, usuario_id)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)',
                [substr($ahora, 0, 10), $ahora, (int) $p['id'], $cantidad, (int) $p['precio'], (int) $p['costo'],
                    $cantidad * (int) $p['precio'], (int) $usuarioId]);
            $mov = self::mover(['tipo' => 'venta', 'producto_id' => (int) $p['id'], 'cantidad' => $cantidad,
                'usuario_id' => $usuarioId, 'venta_id' => $ventaId, 'costo_unitario' => (int) $p['costo'],
                'observacion' => 'Venta N.º ' . $ventaId]);
            return ['venta_id' => $ventaId, 'movimiento' => $mov];
        });
    }
}
