<?php
/**
 * Paginación por bloques para listados grandes.
 *
 * El servidor entrega como máximo TAM registros por solicitud (un "bloque").
 * El navegador muestra N registros por página (10 por defecto; cada usuario escoge y el
 * sistema recuerda la cantidad de cada módulo, ver por_pagina()): con 10, las páginas 1 a 10
 * salen del bloque 0 (registros 1–100); al pasar a la página 11 se solicita
 * el bloque 1 (registros 101–200), y así sucesivamente.
 * Nunca se consultan ni se transfieren más de TAM registros a la vez.
 */
class Bloques
{
    const TAM = 100;
    const MAX_BLOQUE = 100000;

    /** Número de bloque solicitado (validado). */
    public static function numero()
    {
        return min(self::MAX_BLOQUE, max(0, get_int('bloque', 0)));
    }

    /**
     * Ejecuta la consulta de un bloque. $base debe empezar en "FROM …".
     * Devuelve ['total' => int, 'bloque' => int, 'filas' => array].
     */
    public static function consultar($select, $base, array $params, $orden, $bloque)
    {
        $total = (int) Db::val('SELECT COUNT(*) ' . $base, $params);
        $tam = Exportar::activo() ? Exportar::MAX : self::TAM; // descarga a Excel: todos los registros
        $offset = Exportar::activo() ? 0 : (int) $bloque * self::TAM;
        $filas = $offset < $total
            ? Db::all('SELECT ' . $select . ' ' . $base . ' ORDER BY ' . $orden . ' LIMIT ' . $tam . ' OFFSET ' . $offset, $params)
            : [];
        return ['total' => $total, 'bloque' => (int) $bloque, 'filas' => $filas];
    }

    /** Responde un bloque en JSON y termina la solicitud. */
    public static function responder(array $datos)
    {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    /**
     * Marcado del listado. El primer bloque viaja incrustado como datos JSON
     * (no ejecutable, compatible con la CSP) para no hacer una solicitud extra.
     *
     * @param string $urlDatos  URL que devuelve los bloques siguientes (se le agrega &bloque=N)
     * @param array  $columnas  [['etq' => 'Código', 'clase' => 'num'], …]
     * @param array  $inicial   Resultado de consultar() con filas ya formateadas en celdas
     */
    public static function tabla($urlDatos, array $columnas, array $inicial, $vacio)
    {
        $th = '';
        foreach ($columnas as $c) {
            // 'o' => clave: columna ordenable (la clave debe estar en el mapa de Orden::sql de la pantalla)
            $th .= !empty($c['o']) ? Orden::th($c['o'], $c['etq'], isset($c['clase']) ? $c['clase'] : '')
                : '<th' . (!empty($c['clase']) ? ' class="' . e($c['clase']) . '"' : '') . '>' . e($c['etq']) . '</th>';
        }
        // Los bloques siguientes se piden con el mismo orden
        if (Orden::params()) {
            $urlDatos .= (strpos($urlDatos, '?') === false ? '?' : '&') . http_build_query(Orden::params(), '', '&', PHP_QUERY_RFC3986);
        }
        // Misma cantidad por página y mismas opciones que los demás listados; cada módulo recuerda la suya
        $por = por_pagina();
        $opciones = opciones_por_pagina((int) config('paginacion'));
        if (Exportar::activo()) { // filas en HTML para la descarga a Excel (ver Exportar::responder)
            $tb = '';
            foreach ($inicial['filas'] as $f) {
                $tb .= '<tr' . (!empty($f['c']) ? ' class="' . e($f['c']) . '"' : '') . '>';
                foreach ($f['d'] as $c) {
                    $tb .= '<td>' . (isset($c['v']) && $c['t'] !== 'acciones' ? e($c['v']) : '') . '</td>';
                }
                $tb .= '</tr>';
            }
            return '<div data-bloques><table class="tabla"><thead><tr>' . $th . '</tr></thead><tbody>' . $tb . '</tbody></table></div>';
        }
        $json = json_encode($inicial, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
        return '<div class="bloques" data-bloques data-url="' . e($urlDatos) . '" data-total="' . (int) $inicial['total']
            . '" data-tam="' . self::TAM . '" data-por="' . $por . '" data-opciones="' . implode(',', $opciones) . '" data-columnas="' . count($columnas)
            . '" data-pref="' . e(pref_pag_cookie()) . '" data-pref-ruta="' . e(get('r')) . '" data-pref-camino="' . e(pref_pag_ruta_cookie())
            . '" data-vacio="' . e($vacio) . '">'
            . '<script type="application/json" data-bloque-inicial>' . $json . '</script>'
            . '<template data-iconos><span data-i="eye">' . icon('eye') . '</span><span data-i="edit">' . icon('edit') . '</span>'
            . '<span data-i="ban">' . icon('ban') . '</span><span data-i="refresh">' . icon('refresh') . '</span></template>'
            . '<div class="tabla-scroll"><table class="tabla"><thead><tr>' . $th . '</tr></thead>'
            . '<tbody data-bloques-cuerpo><tr><td colspan="' . count($columnas) . '" class="vacio">Cargando…</td></tr></tbody></table></div>'
            . '<nav class="paginador" aria-label="Paginación"><span class="pag-izq">' . selector_por_pagina($opciones, $por, 'data-bloques-por')
            . '<span data-bloques-info aria-live="polite"></span></span><div data-bloques-nav></div></nav>'
            . '<noscript><p class="vacio">Active JavaScript para ver el listado.</p></noscript>'
            . '</div>';
    }
}
