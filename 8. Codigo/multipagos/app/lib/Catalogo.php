<?php
/**
 * Reglas del catálogo de productos.
 */
class Catalogo
{
    /**
     * Siguiente SKU de la categoría (LLA-001, LLA-002…).
     * Bloquea la fila de la categoría (SELECT … FOR UPDATE) para que dos
     * registros simultáneos nunca obtengan el mismo código.
     * Debe llamarse dentro de una transacción (Db::tx).
     */
    public static function siguienteSku($categoriaId)
    {
        if (!Db::pdo()->inTransaction()) {
            throw new LogicException('siguienteSku() requiere una transacción activa.');
        }
        $prefijo = Db::val('SELECT codigo FROM categorias WHERE id = ? FOR UPDATE', [(int) $categoriaId]);
        if ($prefijo === null) {
            throw new InvalidArgumentException('Categoría inexistente.');
        }
        $max = (int) Db::val('SELECT COALESCE(MAX(CAST(SUBSTRING(sku, ?) AS UNSIGNED)), 0) FROM productos WHERE sku LIKE ?',
            [strlen($prefijo) + 2, $prefijo . '-%']);
        return sprintf('%s-%03d', $prefijo, $max + 1);
    }

    /** Estado del stock frente al mínimo (RN-INV-04). */
    public static function requiereReposicion($actual, $minimo)
    {
        return (int) $actual <= (int) $minimo;
    }
}
