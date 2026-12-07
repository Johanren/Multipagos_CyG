<?php
/**
 * Descarga a Excel de cualquier listado (solicitud del 06/12/2026: todos los módulos, menos
 * Categorías, con descargable de Excel; general para los siguientes sprints).
 *
 * Cómo funciona, sin código propio en cada pantalla:
 *  1. La vista pone el botón:   <?= Exportar::boton() ?>   (normalmente junto a «Filtrar»).
 *  2. El botón abre la misma URL del listado con ?exportar=xlsx, conservando filtros, búsqueda
 *     y orden. En ese modo Bloques::consultar() y Db::paginar() traen todos los registros
 *     (hasta MAX) y Bloques::tabla() pinta las filas en HTML.
 *  3. view() entrega el contenido a Exportar::responder(): toma la tabla principal, sus
 *     encabezados (sin la columna Acciones) y la descripción de los filtros del formulario,
 *     y descarga el .xlsx. Si el contenido no trae el botón, la pantalla se muestra normal
 *     (así una URL armada a mano no exporta pantallas que no lo ofrecen, como Categorías).
 *
 * Los valores salen tal como se ven en pantalla; las cifras ($ 1.500, 1.079) se guardan como
 * números para poder sumarlas en Excel.
 */
class Exportar
{
    const MAX = 50000;

    public static function activo()
    {
        return get('exportar') === 'xlsx' && !es_modal()
            && (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] === 'GET');
    }

    /** Botón «Exportar a Excel» con los filtros y el orden actuales (el navegador agrega la búsqueda escrita). */
    public static function boton($texto = 'Excel')
    {
        $params = [];
        foreach ($_GET as $k => $v) {
            if (!in_array($k, ['r', 'p', 'bloque', 'exportar'], true) && is_string($v) && $v !== '') {
                $params[$k] = get($k);
            }
        }
        $href = url(get('r'), $params + ['exportar' => 'xlsx']);
        return '<a class="btn btn-exito-solido" href="' . e($href) . '" data-excel title="Descargar en Excel el listado con los filtros y el orden actuales">'
            . icon('copy') . e($texto) . '</a>';
    }

    /** Si se pidió la exportación y el contenido la ofrece, descarga el Excel y termina. */
    public static function responder($html, $titulo, $subtitulo = '')
    {
        if (!self::activo() || strpos($html, 'data-excel') === false) {
            return;
        }
        $doc = new DOMDocument();
        libxml_use_internal_errors(true);
        $doc->loadHTML('<?xml encoding="UTF-8"?><div>' . $html . '</div>', LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        $xp = new DOMXPath($doc);
        $tabla = self::tablaPrincipal($xp);
        if (!$tabla) {
            return;
        }

        // Encabezados (sin Acciones)
        $encabezados = [];
        $omitir = [];
        $i = 0;
        foreach ($xp->query('.//thead/tr[1]/th', $tabla) as $th) {
            if (strpos(' ' . $th->getAttribute('class') . ' ', ' acciones-col ') !== false) {
                $omitir[$i] = true;
            } else {
                $encabezados[$i] = trim(preg_replace('/[▲▼↕]/u', '', self::texto($th)));
            }
            $i++;
        }

        // Filas (sin títulos de grupo ni mensajes de tabla vacía)
        $filas = [];
        foreach ($xp->query('.//tbody/tr', $tabla) as $tr) {
            $clase = ' ' . $tr->getAttribute('class') . ' ';
            if (strpos($clase, ' fila-grupo ') !== false || strpos($clase, ' fila-calculada ') !== false) {
                continue;
            }
            $celdas = $xp->query('./td', $tr);
            if ($celdas->length === 1 && $celdas->item(0)->hasAttribute('colspan')) {
                continue;
            }
            $fila = [];
            $j = 0;
            foreach ($celdas as $td) {
                if (!isset($omitir[$j]) && isset($encabezados[$j])) {
                    $fila[$j] = str_replace('−', '-', self::texto($td)); // signo menos tipográfico → guion
                }
                $j++;
            }
            $filas[] = $fila;
        }

        // Tipo de cada columna según sus valores: dinero, entero o texto
        $columnas = [];
        $tipos = [];
        foreach ($encabezados as $j => $etq) {
            $tipo = null;
            foreach ($filas as $f) {
                $v = isset($f[$j]) ? $f[$j] : '';
                if ($v === '' || $v === '—') {
                    continue;
                }
                $t = preg_match('/^[-+]?\$\s?-?\d{1,3}(\.\d{3})*$/u', $v) ? 'dinero'
                    : (preg_match('/^[-+]?(0|[1-9]\d{0,2}(\.\d{3})*|[1-9]\d*)$/', $v) ? 'entero' : 'texto');
                $tipo = $tipo === null || $tipo === $t ? $t : 'texto';
                if ($tipo === 'texto') {
                    break;
                }
            }
            $tipos[$j] = $tipo ?: 'texto';
            $nombre = $etq !== '' ? $etq : 'Columna ' . ($j + 1);
            while (isset($columnas[$nombre])) {
                $nombre .= ' ';
            }
            $columnas[$nombre] = $tipos[$j];
        }
        $datos = [];
        foreach ($filas as $f) {
            $fila = [];
            foreach ($encabezados as $j => $etq) {
                $v = isset($f[$j]) ? $f[$j] : '';
                if ($tipos[$j] !== 'texto' && $v !== '' && $v !== '—') {
                    $v = (int) str_replace(['$', '.', ' ', '+'], '', $v);
                } elseif ($tipos[$j] !== 'texto') {
                    $v = '';
                }
                $fila[] = $v;
            }
            $datos[] = $fila;
        }

        $u = Auth::user();
        $filtros = self::filtros($xp);
        $cab = [$titulo . ' · Multipagos C&G'];
        if ($subtitulo !== '') {
            $cab[] = $subtitulo;
        }
        $cab[] = $filtros ? 'Filtros: ' . implode(' · ', $filtros) : 'Sin filtros';
        $cab[] = 'Generado el ' . date('d/m/Y H:i:s') . ($u ? ' por ' . $u['nombre'] : '') . ' · ' . numero(count($datos)) . ' registro(s)'
            . (count($datos) >= self::MAX ? ' (máximo ' . numero(self::MAX) . ')' : '');

        $ruta = get('r');
        Audit::log('exportar', explode('/', $ruta)[0], 'listado', null, 'Exportó a Excel: ' . $titulo,
            ['ruta' => $ruta, 'filtros' => $filtros, 'registros' => count($datos)]);

        $x = new Xlsx();
        $x->hoja($titulo, $columnas, $datos, $cab);
        $archivo = trim(preg_replace('/[^a-z0-9]+/', '_', strtolower(self::sinTildes($titulo))), '_');
        $x->descargar(($archivo !== '' ? $archivo : 'listado') . '_' . date('Ymd_His') . '.xlsx');
        exit;
    }

    /** La tabla del listado: la de bloques, o la marcada con data-exportar, o la que tenga más filas. */
    private static function tablaPrincipal(DOMXPath $xp)
    {
        $t = $xp->query('//*[@data-bloques]//table')->item(0) ?: $xp->query('//table[@data-exportar]')->item(0);
        if ($t) {
            return $t;
        }
        $mejor = null;
        $max = -1;
        foreach ($xp->query('//table[contains(concat(" ", normalize-space(@class), " "), " tabla ")][thead]') as $tb) {
            $n = $xp->query('.//tbody/tr', $tb)->length;
            if ($n > $max) {
                $max = $n;
                $mejor = $tb;
            }
        }
        return $mejor;
    }

    /** Descripción de los filtros aplicados, leída del formulario de filtros de la pantalla. */
    private static function filtros(DOMXPath $xp)
    {
        $res = [];
        foreach ($xp->query('//form[contains(concat(" ", normalize-space(@class), " "), " filtros ")]//label') as $l) {
            $span = $xp->query('./span', $l)->item(0);
            $etq = $span ? trim(preg_replace('/·.*$/u', '', self::texto($span))) : '';
            $valor = '';
            $campo = $xp->query('.//input[not(@type="hidden")] | .//select', $l)->item(0);
            if (!$campo) {
                continue;
            }
            if ($campo->nodeName === 'select') {
                $varios = $campo->getAttribute('data-varios');
                if ($campo->hasAttribute('data-varios')) {
                    $nombres = [];
                    foreach (array_filter(explode(',', $varios), 'strlen') as $v) {
                        $op = $xp->query('.//option[@value="' . str_replace('"', '', $v) . '"]', $campo)->item(0);
                        $nombres[] = $op ? self::texto($op) : $v;
                    }
                    $valor = implode(', ', $nombres);
                } else {
                    $op = $xp->query('.//option[@selected]', $campo)->item(0);
                    $valor = $op && $op->getAttribute('value') !== '' ? self::texto($op) : '';
                }
            } elseif ($campo->getAttribute('type') === 'checkbox') {
                $valor = $campo->hasAttribute('checked') ? 'sí' : '';
            } else {
                $valor = trim($campo->getAttribute('value'));
            }
            if ($valor !== '') {
                $res[] = ($etq !== '' ? $etq . ': ' : '') . $valor;
            }
        }
        return $res;
    }

    /** Texto visible de una celda; los elementos internos se separan con un espacio («Nombre 06/12/2026»). */
    private static function texto(DOMNode $n)
    {
        return trim(preg_replace('/\s+/u', ' ', self::juntar($n)));
    }

    private static function juntar(DOMNode $n)
    {
        if ($n->nodeType === XML_TEXT_NODE) {
            return $n->nodeValue;
        }
        $t = '';
        foreach ($n->childNodes as $h) {
            $t .= $h->nodeType === XML_ELEMENT_NODE && !in_array($h->nodeName, ['b', 'strong', 'em', 'i', 'span', 'del', 'ins'], true)
                ? ' ' . self::juntar($h) . ' ' : self::juntar($h);
        }
        return $t;
    }

    private static function sinTildes($s)
    {
        return strtr($s, ['á' => 'a', 'é' => 'e', 'í' => 'i', 'ó' => 'o', 'ú' => 'u', 'ñ' => 'n', 'Á' => 'a', 'É' => 'e', 'Í' => 'i', 'Ó' => 'o', 'Ú' => 'u', 'Ñ' => 'n', 'ü' => 'u']);
    }
}
