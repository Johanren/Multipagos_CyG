<?php
/**
 * Reportes RF-REP-01 a RF-REP-10 (sección 7, Documento Funcional v1.2).
 *
 * Cada reporte devuelve una estructura común que se muestra en pantalla y se
 * exporta a Excel (PD-11) sin duplicar lógica:
 *   ['codigo', 'titulo', 'descripcion', 'resumen' => [[etiqueta, valor, tipo]],
 *    'secciones' => [['titulo', 'columnas' => [etq => tipo], 'filas', 'total', 'nota']],
 *    'detalle' => [['nombre', 'columnas', 'filas' => generador]]]   // solo para Excel
 * Tipos de columna: texto | entero | dinero | porcentaje.
 * Los totales salen de los resúmenes diarios (script 08, mantenidos por triggers); el detalle
 * registro por registro solo se lee al exportar a Excel.
 */
class Reportes
{
    const MAX_PANTALLA = 500;

    /** id => [código RF, título, grupo (submenú), filtros, descripción] */
    public static function catalogo()
    {
        return [
            'servicios'      => ['RF-REP-01', 'Ventas de servicios', 'ventas', ['rango', 'tipo', 'plataforma', 'servicio'],
                                 'Detalle y total de transacciones financieras y otros servicios del período.'],
            'articulos'      => ['RF-REP-02', 'Ventas de artículos', 'ventas', ['rango', 'q', 'categoria'],
                                 'Cantidades, valores unitarios y totales vendidos por artículo.'],
            'utilidad_neta'  => ['RF-REP-03', 'Utilidad neta del mes', 'utilidad', ['anio'],
                                 'Total de ventas del mes menos el total de gastos del mes (PD-08).'],
            'utilidad_bruta' => ['RF-REP-10', 'Utilidad bruta por producto', 'utilidad', ['rango', 'q', 'categoria'],
                                 '(Precio de venta − costo de adquisición) × unidades vendidas.'],
            'top_servicios'  => ['RF-REP-04', 'Servicios más vendidos', 'rotacion', ['rango', 'metrica'],
                                 'Ranking de servicios financieros y otros servicios por cantidad o por valor.'],
            'top_productos'  => ['RF-REP-08', 'Productos más vendidos', 'rotacion', ['rango', 'metrica', 'categoria'],
                                 'Ranking de artículos por unidades o por valor vendido.'],
            'inventario'     => ['RF-REP-05', 'Inventario actual', 'inventario', ['q', 'categoria'],
                                 'Producto y cantidad disponible.'],
            'valorizado'     => ['RF-REP-06', 'Inventario valorizado', 'inventario', ['corte', 'categoria'],
                                 'Existencias a la fecha de corte × costo de adquisición (RN-INV-08).'],
            'reponer'        => ['RF-REP-09', 'Productos por reponer', 'inventario', ['categoria'],
                                 'Productos activos con stock actual igual o inferior al mínimo.'],
            'movimientos'    => ['RF-REP-07', 'Movimientos por período', 'movimientos', ['rango', 'tipo_mov', 'agrupar'],
                                 'Entradas y salidas agrupadas por día, semana o mes.'],
        ];
    }

    /** Submenús de Reportes (sección 3 del documento). */
    public static function grupos()
    {
        return ['ventas' => 'Ventas', 'utilidad' => 'Utilidad', 'rotacion' => 'Rotación', 'inventario' => 'Inventario', 'movimientos' => 'Movimientos'];
    }

    /** Lee y valida los filtros de la petición para un reporte. Devuelve [filtros, errores]. */
    public static function filtros($id, array $g)
    {
        $c = self::catalogo()[$id];
        $f = [];
        $e = [];
        $int = function ($k) use ($g) { return isset($g[$k]) && is_string($g[$k]) && ctype_digit($g[$k]) && strlen($g[$k]) <= 9 ? (int) $g[$k] : ''; };
        $txt = function ($k) use ($g) { return isset($g[$k]) && is_string($g[$k]) ? $g[$k] : ''; };
        foreach ($c[3] as $campo) {
            switch ($campo) {
                case 'rango':
                    list($f['desde'], $f['hasta'], $err) = Operacion::rangoFechas($txt('desde'), $txt('hasta'));
                    $e += $err;
                    break;
                case 'tipo': case 'plataforma': case 'servicio': case 'categoria':
                    $f[$campo] = $int($campo);
                    break;
                case 'q':
                    $f['q'] = mb_substr(limpiar_texto($txt('q')), 0, 100);
                    break;
                case 'anio':
                    $a = $int('anio');
                    $f['anio'] = $a && $a >= 2020 && $a <= (int) date('Y') + 1 ? $a : (int) date('Y');
                    break;
                case 'metrica':
                    $f['metrica'] = $txt('metrica') === 'valor' ? 'valor' : 'cantidad';
                    break;
                case 'corte':
                    $d = DateTime::createFromFormat('!Y-m-d', $txt('corte'));
                    $f['corte'] = $d && $d->format('Y-m-d') === $txt('corte') && $txt('corte') <= date('Y-m-d') ? $txt('corte') : date('Y-m-d');
                    if ($txt('corte') !== '' && $f['corte'] !== $txt('corte')) {
                        $e['corte'] = 'Fecha de corte inválida o futura; se usa hoy.';
                    }
                    break;
                case 'tipo_mov':
                    $t = $txt('tipo_mov');
                    $f['tipo_mov'] = in_array($t, ['entradas', 'salidas'], true) || array_key_exists($t, Inventario::tipos()) ? $t : '';
                    break;
                case 'agrupar':
                    $f['agrupar'] = in_array($txt('agrupar'), ['dia', 'semana', 'mes'], true) ? $txt('agrupar') : 'dia';
                    break;
            }
        }
        return [$f, $e];
    }

    /** Texto legible de los filtros aplicados (encabezado de pantalla y de Excel). */
    public static function describirFiltros(array $f)
    {
        $p = [];
        if (isset($f['desde'])) { $p[] = 'Del ' . date('d/m/Y', strtotime($f['desde'])) . ' al ' . date('d/m/Y', strtotime($f['hasta'])); }
        if (isset($f['corte'])) { $p[] = 'Corte al ' . date('d/m/Y', strtotime($f['corte'])); }
        if (isset($f['anio'])) { $p[] = 'Año ' . $f['anio']; }
        if (!empty($f['tipo'])) { $p[] = 'Tipo: ' . Db::val('SELECT nombre FROM tipos_transaccion WHERE id = ?', [$f['tipo']]); }
        if (!empty($f['plataforma'])) { $p[] = 'Plataforma: ' . Db::val('SELECT nombre FROM plataformas WHERE id = ?', [$f['plataforma']]); }
        if (!empty($f['servicio'])) { $p[] = 'Servicio: ' . Db::val('SELECT nombre FROM servicios WHERE id = ?', [$f['servicio']]); }
        if (!empty($f['categoria'])) { $p[] = 'Categoría: ' . Db::val('SELECT nombre FROM categorias WHERE id = ?', [$f['categoria']]); }
        if (!empty($f['q'])) { $p[] = 'Artículo: «' . $f['q'] . '»'; }
        if (isset($f['metrica'])) { $p[] = 'Ordenado por ' . ($f['metrica'] === 'valor' ? 'valor' : 'cantidad'); }
        if (!empty($f['tipo_mov'])) { $p[] = 'Movimiento: ' . ($f['tipo_mov'] === 'entradas' ? 'entradas' : ($f['tipo_mov'] === 'salidas' ? 'salidas' : Inventario::etiqueta($f['tipo_mov']))); }
        if (isset($f['agrupar'])) { $p[] = 'Agrupado por ' . ['dia' => 'día', 'semana' => 'semana', 'mes' => 'mes'][$f['agrupar']]; }
        return $p ? implode(' · ', array_filter($p)) : 'Sin filtros';
    }

    public static function generar($id, array $f)
    {
        $c = self::catalogo()[$id];
        $r = call_user_func([__CLASS__, 'r_' . $id], $f);
        return $r + ['id' => $id, 'codigo' => $c[0], 'titulo' => $c[1], 'descripcion' => $c[4], 'resumen' => [], 'detalle' => []];
    }

    // ------------------------------------------------------------------ utilidades internas
    private static function enLista($campo, $sqlIds, array &$params, $valor)
    {
        $params[] = $valor;
        return $campo . ' IN (' . $sqlIds . ')';
    }

    /** Filtro de artículos por texto y categoría como subconsulta sobre productos (sin unir sobre el rango). */
    private static function filtroArticulo(array $f, array &$where, array &$params, $col = 'producto_id')
    {
        if (!empty($f['categoria'])) {
            $where[] = $col . ' IN (SELECT id FROM productos WHERE categoria_id = ?)';
            $params[] = (int) $f['categoria'];
        }
        if (!empty($f['q'])) {
            $where[] = $col . ' IN (SELECT id FROM productos WHERE nombre LIKE ? OR sku LIKE ?)';
            array_push($params, Db::like($f['q']), Db::like($f['q']));
        }
    }

    private static function catalogoProductos(array $ids)
    {
        return Operacion::mapa('productos', $ids, 'id, sku, nombre, categoria_id');
    }

    private static function nombresCategorias()
    {
        return array_column(Db::all('SELECT id, nombre FROM categorias'), 'nombre', 'id');
    }

    private static function nombresUsuarios()
    {
        return array_column(Db::all('SELECT id, nombre FROM usuarios'), 'nombre', 'id');
    }

    /** Recorre una consulta grande fila por fila (exportación a Excel). */
    private static function cursor($sql, array $params, callable $fila)
    {
        $st = Db::query($sql, $params);
        while ($r = $st->fetch()) {
            yield $fila($r);
        }
    }

    // ------------------------------------------------------------------ RF-REP-01
    private static function r_servicios(array $f)
    {
        $tipos = array_column(Db::all('SELECT id, nombre FROM tipos_transaccion'), 'nombre', 'id');
        $plats = array_column(Db::all('SELECT id, nombre FROM plataformas'), 'nombre', 'id');
        $servs = array_column(Db::all('SELECT id, nombre FROM servicios'), 'nombre', 'id');

        $wT = ['fecha BETWEEN ? AND ?'];
        $pT = [$f['desde'], $f['hasta']];
        if ($f['tipo'] !== '') { $wT[] = 'tipo_id = ?'; $pT[] = $f['tipo']; }
        if ($f['plataforma'] !== '') { $wT[] = 'plataforma_id = ?'; $pT[] = $f['plataforma']; }
        $wO = ['fecha BETWEEN ? AND ?'];
        $pO = [$f['desde'], $f['hasta']];
        if ($f['servicio'] !== '') { $wO[] = 'servicio_id = ?'; $pO[] = $f['servicio']; }
        // Con filtro de transacción, la sección de otros servicios no aplica (y viceversa)
        $verT = $f['servicio'] === '';
        $verO = $f['tipo'] === '' && $f['plataforma'] === '';

        $filasT = [];
        $tot = [0, 0, 0];
        if ($verT) {
            foreach (Db::all('SELECT tipo_id, plataforma_id, SUM(n) n, SUM(valor_transaccion) vt, SUM(valor_servicio) vs FROM resumen_transacciones
                WHERE ' . implode(' AND ', $wT) . ' GROUP BY tipo_id, plataforma_id HAVING n > 0 ORDER BY vs DESC, n DESC', $pT) as $x) {
                $filasT[] = [$tipos[$x['tipo_id']], $plats[$x['plataforma_id']], (int) $x['n'], (int) $x['vt'], (int) $x['vs']];
                $tot[0] += $x['n']; $tot[1] += $x['vt']; $tot[2] += $x['vs'];
            }
        }
        $filasO = [];
        $totO = [0, 0, 0];
        if ($verO) {
            foreach (Db::all('SELECT servicio_id, SUM(n) n, SUM(cantidad) c, SUM(total) v FROM resumen_otros
                WHERE ' . implode(' AND ', $wO) . ' GROUP BY servicio_id HAVING n > 0 ORDER BY v DESC', $pO) as $x) {
                $filasO[] = [$servs[$x['servicio_id']], (int) $x['n'], (int) $x['c'], (int) $x['v']];
                $totO[0] += $x['n']; $totO[1] += $x['c']; $totO[2] += $x['v'];
            }
        }
        // Por día
        $dias = [];
        if ($verT) {
            foreach (Db::all('SELECT fecha, SUM(valor_servicio) v FROM resumen_transacciones WHERE ' . implode(' AND ', $wT) . ' GROUP BY fecha HAVING SUM(n) > 0', $pT) as $x) {
                $dias[$x['fecha']][0] = (int) $x['v'];
            }
        }
        if ($verO) {
            foreach (Db::all('SELECT fecha, SUM(total) v FROM resumen_otros WHERE ' . implode(' AND ', $wO) . ' GROUP BY fecha HAVING SUM(n) > 0', $pO) as $x) {
                $dias[$x['fecha']][1] = (int) $x['v'];
            }
        }
        krsort($dias);
        $filasD = [];
        foreach ($dias as $d => $v) {
            $a = isset($v[0]) ? $v[0] : 0;
            $b = isset($v[1]) ? $v[1] : 0;
            $filasD[] = [date('d/m/Y', strtotime($d)), $a, $b, $a + $b];
        }
        $usuarios = self::nombresUsuarios();
        $secciones = [];
        if ($verT) {
            $secciones[] = ['titulo' => 'Transacciones financieras por tipo y plataforma', 'filas' => $filasT,
                'columnas' => ['Tipo de transacción' => 'texto', 'Plataforma' => 'texto', 'Transacciones' => 'entero', 'Valor transado' => 'dinero', 'Valor del servicio' => 'dinero'],
                'total' => ['Total', '', $tot[0], $tot[1], $tot[2]]];
        }
        if ($verO) {
            $secciones[] = ['titulo' => 'Otros servicios', 'filas' => $filasO,
                'columnas' => ['Servicio' => 'texto', 'Registros' => 'entero', 'Unidades' => 'entero', 'Total vendido' => 'dinero'],
                'total' => ['Total', $totO[0], $totO[1], $totO[2]]];
        }
        $secciones[] = ['titulo' => 'Ventas de servicios por día', 'filas' => $filasD,
            'columnas' => ['Día' => 'texto', 'Servicios financieros' => 'dinero', 'Otros servicios' => 'dinero', 'Total' => 'dinero'],
            'total' => ['Total', $tot[2], $totO[2], $tot[2] + $totO[2]]];
        $detalle = [];
        if ($verT) {
            $detalle[] = ['nombre' => 'Detalle transacciones', 'columnas' => ['N.º' => 'entero', 'Fecha y hora' => 'texto', 'Tipo' => 'texto',
                'Plataforma' => 'texto', 'Valor transado' => 'dinero', 'Valor del servicio' => 'dinero', 'Registró' => 'texto'],
                'filas' => self::cursor('SELECT id, creado_en, tipo_id, plataforma_id, valor_transaccion, valor_servicio, usuario_id FROM transacciones WHERE estado = 1 AND '
                    . implode(' AND ', $wT) . ' ORDER BY fecha, id', $pT, function ($x) use ($tipos, $plats, $usuarios) {
                        return [(int) $x['id'], date('d/m/Y H:i:s', strtotime($x['creado_en'])), $tipos[$x['tipo_id']], $plats[$x['plataforma_id']],
                            (int) $x['valor_transaccion'], (int) $x['valor_servicio'], $usuarios[$x['usuario_id']]];
                    })];
        }
        if ($verO) {
            $detalle[] = ['nombre' => 'Detalle otros servicios', 'columnas' => ['N.º' => 'entero', 'Fecha y hora' => 'texto', 'Servicio' => 'texto',
                'Cantidad' => 'entero', 'Unitario' => 'dinero', 'Total' => 'dinero', 'Registró' => 'texto'],
                'filas' => self::cursor('SELECT id, creado_en, servicio_id, cantidad, valor_unitario, valor_total, usuario_id FROM ventas_servicios WHERE estado = 1 AND '
                    . implode(' AND ', $wO) . ' ORDER BY fecha, id', $pO, function ($x) use ($servs, $usuarios) {
                        return [(int) $x['id'], date('d/m/Y H:i:s', strtotime($x['creado_en'])), $servs[$x['servicio_id']], (int) $x['cantidad'],
                            (int) $x['valor_unitario'], (int) $x['valor_total'], $usuarios[$x['usuario_id']]];
                    })];
        }
        return ['resumen' => [
                ['Transacciones', $tot[0], 'entero'], ['Valor transado', $tot[1], 'dinero'], ['Servicios financieros', $tot[2], 'dinero'],
                ['Otros servicios', $totO[2], 'dinero'], ['Total ventas de servicios', $tot[2] + $totO[2], 'dinero', true]],
            'secciones' => $secciones, 'detalle' => $detalle];
    }

    // ------------------------------------------------------------------ RF-REP-02
    private static function r_articulos(array $f)
    {
        $w = ['fecha BETWEEN ? AND ?'];
        $p = [$f['desde'], $f['hasta']];
        self::filtroArticulo($f, $w, $p);
        $g = Db::all('SELECT producto_id, valor_unitario, SUM(cantidad) u, SUM(total) v, SUM(n) n FROM resumen_ventas WHERE ' . implode(' AND ', $w)
            . ' GROUP BY producto_id, valor_unitario HAVING n > 0 ORDER BY v DESC', $p);
        $prods = self::catalogoProductos(array_column($g, 'producto_id'));
        $cats = self::nombresCategorias();
        $filas = [];
        $t = [0, 0, 0];
        foreach ($g as $x) {
            $pr = $prods[(int) $x['producto_id']];
            $filas[] = [$pr['sku'], $pr['nombre'], $cats[$pr['categoria_id']], (int) $x['n'], (int) $x['u'], (int) $x['valor_unitario'], (int) $x['v']];
            $t[0] += $x['n']; $t[1] += $x['u']; $t[2] += $x['v'];
        }
        $usuarios = self::nombresUsuarios();
        $todos = Operacion::mapa('productos', array_column(Db::all('SELECT DISTINCT producto_id FROM resumen_ventas WHERE ' . implode(' AND ', $w), $p), 'producto_id'), 'id, sku, nombre');
        return ['resumen' => [['Ventas', $t[0], 'entero'], ['Unidades', $t[1], 'entero'], ['Total vendido', $t[2], 'dinero', true]],
            'secciones' => [['titulo' => 'Ventas por artículo', 'filas' => $filas,
                'columnas' => ['Código' => 'texto', 'Artículo' => 'texto', 'Categoría' => 'texto', 'Ventas' => 'entero', 'Unidades' => 'entero',
                    'Valor unitario' => 'dinero', 'Total' => 'dinero'],
                'total' => ['Total', '', '', $t[0], $t[1], '', $t[2]],
                'nota' => 'Si el precio cambió en el período, el artículo aparece una vez por cada valor unitario.']],
            'detalle' => [['nombre' => 'Detalle ventas', 'columnas' => ['N.º' => 'entero', 'Fecha y hora' => 'texto', 'Código' => 'texto', 'Artículo' => 'texto',
                'Cantidad' => 'entero', 'Unitario' => 'dinero', 'Total' => 'dinero', 'Registró' => 'texto'],
                'filas' => self::cursor('SELECT id, creado_en, producto_id, cantidad, valor_unitario, valor_total, usuario_id FROM ventas WHERE estado = 1 AND '
                    . implode(' AND ', $w) . ' ORDER BY fecha, id', $p, function ($x) use ($todos, $usuarios) {
                        $pr = $todos[(int) $x['producto_id']];
                        return [(int) $x['id'], date('d/m/Y H:i:s', strtotime($x['creado_en'])), $pr['sku'], $pr['nombre'], (int) $x['cantidad'],
                            (int) $x['valor_unitario'], (int) $x['valor_total'], $usuarios[$x['usuario_id']]];
                    })]]];
    }

    // ------------------------------------------------------------------ RF-REP-03
    private static function r_utilidad_neta(array $f)
    {
        $anio = $f['anio'];
        $hasta = $anio < (int) date('Y') ? 12 : ($anio > (int) date('Y') ? 0 : (int) date('n'));
        $ventas = [];
        foreach ([['resumen_transacciones', 'valor_servicio', 0], ['resumen_otros', 'total', 1], ['resumen_ventas', 'total', 2]] as $x) {
            foreach (Db::all("SELECT MONTH(fecha) m, SUM({$x[1]}) v FROM {$x[0]} WHERE fecha BETWEEN ? AND ? GROUP BY MONTH(fecha)",
                [$anio . '-01-01', $anio . '-12-31']) as $r) {
                $ventas[(int) $r['m']][$x[2]] = (int) $r['v'];
            }
        }
        $gastos = array_column(Db::all('SELECT mes, SUM(valor) v FROM gastos WHERE anio = ? AND estado = 1 GROUP BY mes', [$anio]), 'v', 'mes');
        $filas = [];
        $t = [0, 0, 0, 0, 0, 0];
        for ($m = 1; $m <= $hasta; $m++) {
            $v = isset($ventas[$m]) ? $ventas[$m] + [0, 0, 0] : [0, 0, 0];
            $tv = $v[0] + $v[1] + $v[2];
            $g = isset($gastos[$m]) ? (int) $gastos[$m] : 0;
            $filas[] = [ucfirst(Consolidado::nombreMes($m)) . ' ' . $anio, $v[0], $v[1], $v[2], $tv, $g, $tv - $g];
            foreach ([$v[0], $v[1], $v[2], $tv, $g, $tv - $g] as $i => $n) {
                $t[$i] += $n;
            }
        }
        $actual = $filas ? end($filas) : null;
        return ['resumen' => [
                ['Ventas del año', $t[3], 'dinero'], ['Gastos del año', $t[4], 'dinero'], ['Utilidad neta del año', $t[5], 'dinero', true, $t[5] < 0 ? 'rojo' : 'verde'],
                ['Utilidad del último mes', $actual ? $actual[6] : 0, 'dinero', false, $actual && $actual[6] < 0 ? 'rojo' : 'verde']],
            'secciones' => [['titulo' => 'Utilidad neta por mes', 'filas' => $filas,
                'columnas' => ['Mes' => 'texto', 'Servicios financieros' => 'dinero', 'Otros servicios' => 'dinero', 'Artículos' => 'dinero',
                    'Total ventas' => 'dinero', 'Total gastos' => 'dinero', 'Utilidad neta' => 'dinero'],
                'total' => array_merge(['Total del año'], $t), 'semaforo' => 6,
                'nota' => 'Utilidad neta = total de ventas del mes − total de gastos del mes (PD-08). Los gastos se registran en PYG › Registro de gastos.']]];
    }

    // ------------------------------------------------------------------ RF-REP-10
    private static function r_utilidad_bruta(array $f)
    {
        $w = ['fecha BETWEEN ? AND ?'];
        $p = [$f['desde'], $f['hasta']];
        self::filtroArticulo($f, $w, $p);
        $g = Db::all('SELECT producto_id, SUM(cantidad) u, SUM(total) v, SUM(costo) c FROM resumen_ventas WHERE ' . implode(' AND ', $w)
            . ' GROUP BY producto_id HAVING SUM(n) > 0 ORDER BY (SUM(total) - SUM(costo)) DESC', $p);
        $prods = self::catalogoProductos(array_column($g, 'producto_id'));
        $cats = self::nombresCategorias();
        $filas = [];
        $t = [0, 0, 0, 0];
        foreach ($g as $x) {
            $pr = $prods[(int) $x['producto_id']];
            $ub = (int) $x['v'] - (int) $x['c'];
            $filas[] = [$pr['sku'], $pr['nombre'], $cats[$pr['categoria_id']], (int) $x['u'], (int) $x['v'], (int) $x['c'], $ub,
                (int) $x['v'] > 0 ? round($ub * 100 / (int) $x['v'], 1) : 0];
            $t[0] += $x['u']; $t[1] += $x['v']; $t[2] += $x['c']; $t[3] += $ub;
        }
        $margen = $t[1] > 0 ? round($t[3] * 100 / $t[1], 1) : 0;
        return ['resumen' => [['Unidades vendidas', $t[0], 'entero'], ['Ventas', $t[1], 'dinero'], ['Costo de lo vendido', $t[2], 'dinero'],
                ['Utilidad bruta', $t[3], 'dinero', true, $t[3] < 0 ? 'rojo' : 'verde'], ['Margen bruto', $margen, 'porcentaje']],
            'secciones' => [['titulo' => 'Utilidad bruta por producto', 'filas' => $filas,
                'columnas' => ['Código' => 'texto', 'Producto' => 'texto', 'Categoría' => 'texto', 'Unidades' => 'entero', 'Ventas' => 'dinero',
                    'Costo de adquisición' => 'dinero', 'Utilidad bruta' => 'dinero', 'Margen' => 'porcentaje'],
                'total' => ['Total', '', '', $t[0], $t[1], $t[2], $t[3], $margen], 'semaforo' => 6,
                'nota' => 'Se usan el precio y el costo vigentes al momento de cada venta (quedan guardados en la venta).']]];
    }

    // ------------------------------------------------------------------ RF-REP-04
    private static function r_top_servicios(array $f)
    {
        $tipos = array_column(Db::all('SELECT id, nombre FROM tipos_transaccion'), 'nombre', 'id');
        $servs = array_column(Db::all('SELECT id, nombre FROM servicios'), 'nombre', 'id');
        $filas = [];
        foreach (Db::all('SELECT tipo_id, SUM(n) n, SUM(valor_servicio) v FROM resumen_transacciones WHERE fecha BETWEEN ? AND ? GROUP BY tipo_id HAVING n > 0',
            [$f['desde'], $f['hasta']]) as $x) {
            $filas[] = [$tipos[$x['tipo_id']], 'Servicio financiero', (int) $x['n'], (int) $x['v']];
        }
        foreach (Db::all('SELECT servicio_id, SUM(cantidad) n, SUM(total) v FROM resumen_otros WHERE fecha BETWEEN ? AND ? GROUP BY servicio_id HAVING SUM(n) > 0',
            [$f['desde'], $f['hasta']]) as $x) {
            $filas[] = [$servs[$x['servicio_id']], 'Otro servicio', (int) $x['n'], (int) $x['v']];
        }
        $k = $f['metrica'] === 'valor' ? 3 : 2;
        usort($filas, function ($a, $b) use ($k) { return $b[$k] <=> $a[$k] ?: strcmp($a[0], $b[0]); });
        $total = [array_sum(array_column($filas, 2)), array_sum(array_column($filas, 3))];
        foreach ($filas as $i => &$r) {
            array_unshift($r, $i + 1);
            $r[] = $total[$k - 2] > 0 ? round($r[$k + 1] * 100 / $total[$k - 2], 1) : 0;
        }
        unset($r);
        return ['resumen' => [['Servicios con ventas', count($filas), 'entero'], ['Cantidad total', $total[0], 'entero'], ['Valor total', $total[1], 'dinero', true]],
            'secciones' => [['titulo' => 'Ranking por ' . ($k === 3 ? 'valor' : 'cantidad'), 'filas' => $filas,
                'columnas' => ['#' => 'entero', 'Servicio' => 'texto', 'Clase' => 'texto', 'Cantidad' => 'entero', 'Valor' => 'dinero', 'Participación' => 'porcentaje'],
                'total' => ['', 'Total', '', $total[0], $total[1], 100],
                'nota' => 'Cantidad: número de transacciones (servicios financieros) o unidades vendidas (otros servicios). Valor: valor del servicio o total vendido.']]];
    }

    // ------------------------------------------------------------------ RF-REP-08
    private static function r_top_productos(array $f)
    {
        $w = ['fecha BETWEEN ? AND ?'];
        $p = [$f['desde'], $f['hasta']];
        self::filtroArticulo($f, $w, $p);
        $orden = $f['metrica'] === 'valor' ? 'v DESC, u DESC' : 'u DESC, v DESC';
        $g = Db::all('SELECT producto_id, SUM(cantidad) u, SUM(total) v FROM resumen_ventas WHERE ' . implode(' AND ', $w) . ' GROUP BY producto_id HAVING SUM(n) > 0 ORDER BY ' . $orden, $p);
        $prods = self::catalogoProductos(array_column($g, 'producto_id'));
        $cats = self::nombresCategorias();
        $tu = array_sum(array_column($g, 'u'));
        $tv = array_sum(array_column($g, 'v'));
        $filas = [];
        foreach ($g as $i => $x) {
            $pr = $prods[(int) $x['producto_id']];
            $base = $f['metrica'] === 'valor' ? [$x['v'], $tv] : [$x['u'], $tu];
            $filas[] = [$i + 1, $pr['sku'], $pr['nombre'], $cats[$pr['categoria_id']], (int) $x['u'], (int) $x['v'], $base[1] > 0 ? round($base[0] * 100 / $base[1], 1) : 0];
        }
        return ['resumen' => [['Artículos vendidos', count($filas), 'entero'], ['Unidades', $tu, 'entero'], ['Valor vendido', $tv, 'dinero', true]],
            'secciones' => [['titulo' => 'Ranking por ' . ($f['metrica'] === 'valor' ? 'valor vendido' : 'unidades'), 'filas' => $filas,
                'columnas' => ['#' => 'entero', 'Código' => 'texto', 'Artículo' => 'texto', 'Categoría' => 'texto', 'Unidades' => 'entero', 'Valor vendido' => 'dinero', 'Participación' => 'porcentaje'],
                'total' => ['', 'Total', '', '', (int) $tu, (int) $tv, 100]]]];
    }

    // ------------------------------------------------------------------ RF-REP-05
    private static function r_inventario(array $f)
    {
        $w = ['p.estado = 1'];
        $p = [];
        if ($f['categoria'] !== '') { $w[] = 'p.categoria_id = ?'; $p[] = $f['categoria']; }
        if ($f['q'] !== '') { $w[] = '(p.nombre LIKE ? OR p.sku LIKE ?)'; array_push($p, Db::like($f['q']), Db::like($f['q'])); }
        $filas = [];
        $t = 0;
        foreach (Db::all('SELECT p.sku, p.nombre, c.nombre categoria, p.stock_actual, p.stock_minimo FROM productos p JOIN categorias c ON c.id = p.categoria_id
            WHERE ' . implode(' AND ', $w) . ' ORDER BY c.nombre, p.nombre', $p) as $x) {
            list(, $txt) = estado_stock($x['stock_actual'], $x['stock_minimo']);
            $filas[] = [$x['sku'], $x['nombre'], $x['categoria'], (int) $x['stock_actual'], (int) $x['stock_minimo'], $txt];
            $t += (int) $x['stock_actual'];
        }
        $porCat = [];
        foreach ($filas as $x) {
            $porCat[$x[2]] = (isset($porCat[$x[2]]) ? $porCat[$x[2]] : [0, 0]);
            $porCat[$x[2]][0]++;
            $porCat[$x[2]][1] += $x[3];
        }
        $filasCat = [];
        foreach ($porCat as $c => $v) {
            $filasCat[] = [$c, $v[0], $v[1]];
        }
        return ['resumen' => [['Productos activos', count($filas), 'entero'], ['Unidades disponibles', $t, 'entero', true]],
            'secciones' => [
                ['titulo' => 'Existencias por categoría', 'filas' => $filasCat, 'columnas' => ['Categoría' => 'texto', 'Productos' => 'entero', 'Unidades' => 'entero'],
                 'total' => ['Total', count($filas), $t]],
                ['titulo' => 'Existencias por producto', 'filas' => $filas,
                 'columnas' => ['Código' => 'texto', 'Producto' => 'texto', 'Categoría' => 'texto', 'Cantidad disponible' => 'entero', 'Mínimo' => 'entero', 'Estado' => 'texto'],
                 'total' => ['Total', '', '', $t, '', '']]]];
    }

    // ------------------------------------------------------------------ RF-REP-06
    private static function r_valorizado(array $f)
    {
        $w = ['p.estado = 1', 'p.creado_en < ?'];
        $p = [date('Y-m-d', strtotime($f['corte'] . ' +1 day')) . ' 00:00:00'];
        if ($f['categoria'] !== '') { $w[] = 'p.categoria_id = ?'; $p[] = $f['categoria']; }
        $hoy = $f['corte'] >= date('Y-m-d');
        // Stock al corte = stock actual − movimientos posteriores a la fecha de corte
        $posteriores = $hoy ? [] : array_column(Db::all('SELECT producto_id, SUM(sentido * cantidad) n FROM movimientos WHERE fecha > ? AND estado = 1 GROUP BY producto_id', [$f['corte']]), 'n', 'producto_id');
        $filas = [];
        $porCat = [];
        $t = [0, 0];
        foreach (Db::all('SELECT p.id, p.sku, p.nombre, c.nombre categoria, p.stock_actual, p.costo FROM productos p JOIN categorias c ON c.id = p.categoria_id
            WHERE ' . implode(' AND ', $w) . ' ORDER BY c.nombre, p.nombre', $p) as $x) {
            $st = (int) $x['stock_actual'] - (isset($posteriores[$x['id']]) ? (int) $posteriores[$x['id']] : 0);
            $valor = $st * (int) $x['costo'];
            $filas[] = [$x['sku'], $x['nombre'], $x['categoria'], $st, (int) $x['costo'], $valor];
            $porCat[$x['categoria']] = isset($porCat[$x['categoria']]) ? $porCat[$x['categoria']] : [0, 0];
            $porCat[$x['categoria']][0] += $st;
            $porCat[$x['categoria']][1] += $valor;
            $t[0] += $st;
            $t[1] += $valor;
        }
        $filasCat = [];
        foreach ($porCat as $c => $v) {
            $filasCat[] = [$c, $v[0], $v[1], $t[1] > 0 ? round($v[1] * 100 / $t[1], 1) : 0];
        }
        return ['resumen' => [['Unidades al corte', $t[0], 'entero'], ['Valor del inventario', $t[1], 'dinero', true]],
            'secciones' => [
                ['titulo' => 'Valor por categoría', 'filas' => $filasCat, 'columnas' => ['Categoría' => 'texto', 'Unidades' => 'entero', 'Valor a costo' => 'dinero', 'Participación' => 'porcentaje'],
                 'total' => ['Total', $t[0], $t[1], 100]],
                ['titulo' => 'Valor por producto', 'filas' => $filas,
                 'columnas' => ['Código' => 'texto', 'Producto' => 'texto', 'Categoría' => 'texto', 'Existencias' => 'entero', 'Costo de adquisición' => 'dinero', 'Valor' => 'dinero'],
                 'total' => ['Total', '', '', $t[0], '', $t[1]],
                 'nota' => 'Existencias a la fecha de corte (stock actual menos los movimientos posteriores) × costo de adquisición vigente (RN-INV-08).']]];
    }

    // ------------------------------------------------------------------ RF-REP-09
    private static function r_reponer(array $f)
    {
        $w = ['p.estado = 1', 'p.stock_actual <= p.stock_minimo'];
        $p = [];
        if ($f['categoria'] !== '') { $w[] = 'p.categoria_id = ?'; $p[] = $f['categoria']; }
        $filas = [];
        $t = [0, 0];
        foreach (Db::all('SELECT p.sku, p.nombre, c.nombre categoria, p.stock_actual, p.stock_minimo, p.costo FROM productos p JOIN categorias c ON c.id = p.categoria_id
            WHERE ' . implode(' AND ', $w) . ' ORDER BY (CAST(p.stock_actual AS SIGNED) - CAST(p.stock_minimo AS SIGNED)), p.nombre', $p) as $x) {
            list(, $txt) = estado_stock($x['stock_actual'], $x['stock_minimo']);
            $falta = max(0, (int) $x['stock_minimo'] - (int) $x['stock_actual']);
            $filas[] = [$x['sku'], $x['nombre'], $x['categoria'], (int) $x['stock_actual'], (int) $x['stock_minimo'], $falta, $falta * (int) $x['costo'], $txt];
            $t[0] += $falta;
            $t[1] += $falta * (int) $x['costo'];
        }
        return ['resumen' => [['Productos por reponer', count($filas), 'entero', true], ['Unidades para llegar al mínimo', $t[0], 'entero'], ['Costo estimado', $t[1], 'dinero']],
            'secciones' => [['titulo' => 'Productos con stock en o bajo el mínimo', 'filas' => $filas,
                'columnas' => ['Código' => 'texto', 'Producto' => 'texto', 'Categoría' => 'texto', 'Stock actual' => 'entero', 'Stock mínimo' => 'entero',
                    'Faltante' => 'entero', 'Costo estimado' => 'dinero', 'Situación' => 'texto'],
                'total' => ['Total', '', '', '', '', $t[0], $t[1], '']]]];
    }

    // ------------------------------------------------------------------ RF-REP-07
    private static function r_movimientos(array $f)
    {
        $w = ['fecha BETWEEN ? AND ?'];
        $p = [$f['desde'], $f['hasta']];
        if ($f['tipo_mov'] === 'entradas') { $w[] = 'sentido > 0'; }
        elseif ($f['tipo_mov'] === 'salidas') { $w[] = 'sentido < 0'; }
        elseif ($f['tipo_mov'] !== '') { $w[] = 'tipo = ?'; $p[] = $f['tipo_mov']; }
        $grupo = ['dia' => 'fecha', 'semana' => "DATE_SUB(fecha, INTERVAL WEEKDAY(fecha) DAY)", 'mes' => "DATE_FORMAT(fecha, '%Y-%m-01')"][$f['agrupar']];
        $filas = [];
        $t = [0, 0, 0, 0, 0];
        foreach (Db::all("SELECT $grupo per, SUM(CASE WHEN sentido > 0 THEN cantidad ELSE 0 END) eu, SUM(CASE WHEN sentido > 0 THEN valor_costo ELSE 0 END) ev,
                SUM(CASE WHEN sentido < 0 THEN cantidad ELSE 0 END) su, SUM(CASE WHEN sentido < 0 THEN valor_costo ELSE 0 END) sv, SUM(n) n
            FROM resumen_movimientos WHERE " . implode(' AND ', $w) . ' GROUP BY per HAVING n > 0 ORDER BY per DESC', $p) as $x) {
            $etq = $f['agrupar'] === 'dia' ? date('d/m/Y', strtotime($x['per']))
                : ($f['agrupar'] === 'semana' ? 'Semana del ' . date('d/m/Y', strtotime($x['per'])) : ucfirst(Consolidado::nombreMes(date('n', strtotime($x['per'])))) . ' ' . date('Y', strtotime($x['per'])));
            $filas[] = [$etq, (int) $x['n'], (int) $x['eu'], (int) $x['ev'], (int) $x['su'], (int) $x['sv'], (int) $x['eu'] - (int) $x['su']];
            $t[0] += $x['n']; $t[1] += $x['eu']; $t[2] += $x['ev']; $t[3] += $x['su']; $t[4] += $x['sv'];
        }
        $porTipo = [];
        foreach (Db::all('SELECT tipo, SUM(n) n, SUM(cantidad) u, SUM(valor_costo) v FROM resumen_movimientos WHERE ' . implode(' AND ', $w) . ' GROUP BY tipo HAVING n > 0 ORDER BY u DESC', $p) as $x) {
            $porTipo[] = [Inventario::etiqueta($x['tipo']), Inventario::sentido($x['tipo']) > 0 ? 'Entrada (+)' : 'Salida (−)', (int) $x['n'], (int) $x['u'], (int) $x['v']];
        }
        return ['resumen' => [['Movimientos', $t[0], 'entero'], ['Unidades que entraron', $t[1], 'entero'], ['Unidades que salieron', $t[3], 'entero'],
                ['Neto', $t[1] - $t[3], 'entero', true]],
            'secciones' => [
                ['titulo' => 'Entradas y salidas por ' . ['dia' => 'día', 'semana' => 'semana', 'mes' => 'mes'][$f['agrupar']], 'filas' => $filas,
                 'columnas' => ['Período' => 'texto', 'Movimientos' => 'entero', 'Unidades que entran' => 'entero', 'Valor entradas (costo)' => 'dinero',
                     'Unidades que salen' => 'entero', 'Valor salidas (costo)' => 'dinero', 'Neto (unidades)' => 'entero'],
                 'total' => ['Total', $t[0], $t[1], $t[2], $t[3], $t[4], $t[1] - $t[3]]],
                ['titulo' => 'Por tipo de movimiento', 'filas' => $porTipo,
                 'columnas' => ['Tipo' => 'texto', 'Sentido' => 'texto', 'Movimientos' => 'entero', 'Unidades' => 'entero', 'Valor a costo' => 'dinero'],
                 'total' => null, 'nota' => 'Los valores se expresan a costo de adquisición para que entradas y salidas sean comparables.']]];
    }
}
