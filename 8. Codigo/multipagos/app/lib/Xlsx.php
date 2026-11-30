<?php
/**
 * Generador mínimo de libros de Excel (.xlsx, Office Open XML) sin dependencias.
 * PD-11 (v1.2): los reportes se descargan en formato Excel XLSX.
 *
 * Uso:
 *   $x = new Xlsx();
 *   $x->hoja('Resumen', ['Producto' => 'texto', 'Unidades' => 'entero', 'Total' => 'dinero'], $filas, ['Título', 'Filtros…']);
 *   $x->descargar('reporte.xlsx');
 *
 * Los textos se escriben como cadenas en línea: Excel nunca los interpreta como
 * fórmulas (protección contra inyección de fórmulas en hojas de cálculo).
 */
class Xlsx
{
    const MAX_FILAS = 200000;
    private $hojas = [];

    /**
     * @param string $nombre     Nombre de la hoja (máx. 31 caracteres)
     * @param array  $columnas   ['Encabezado' => 'texto'|'entero'|'dinero'|'porcentaje']
     * @param iterable $filas    Filas como listas de valores en el orden de las columnas
     * @param array  $titulo     Líneas de encabezado del reporte (título, filtros, fecha de generación)
     * @param array|null $total  Fila de totales (opcional)
     */
    public function hoja($nombre, array $columnas, $filas, array $titulo = [], array $total = null)
    {
        $nombre = mb_substr(preg_replace('/[\[\]\*\?\/\\\\:]/u', ' ', $nombre), 0, 31);
        $this->hojas[] = compact('nombre', 'columnas', 'filas', 'titulo', 'total');
        return $this;
    }

    private static function x($s)
    {
        $s = (string) $s;
        if (preg_match('/[&<>"\'\p{Cc}\x{FFFE}\x{FFFF}]/u', $s) === 0) {
            return $s;   // caso común: texto sin caracteres especiales
        }
        $s = preg_replace('/[^\x{9}\x{A}\x{D}\x{20}-\x{D7FF}\x{E000}-\x{FFFD}]/u', '', (string) $s);
        return htmlspecialchars($s, ENT_QUOTES | ENT_XML1, 'UTF-8');
    }

    private static function col($i)
    {
        $s = '';
        for ($i++; $i > 0; $i = intdiv($i - 1, 26)) {
            $s = chr(65 + ($i - 1) % 26) . $s;
        }
        return $s;
    }

    /** Estilos: 0 normal, 1 título, 2 subtítulo, 3 encabezado, 4 entero, 5 dinero, 6 porcentaje, 7 total texto, 8 total entero, 9 total dinero */
    private static function estilos()
    {
        return '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<numFmts count="2"><numFmt numFmtId="164" formatCode="&quot;$&quot;#,##0"/><numFmt numFmtId="165" formatCode="0.0&quot; %&quot;"/></numFmts>'
            . '<fonts count="4"><font><sz val="10"/><name val="Calibri"/></font><font><b/><sz val="14"/><color rgb="FF122E86"/><name val="Calibri"/></font>'
            . '<font><i/><sz val="9"/><color rgb="FF4A5677"/><name val="Calibri"/></font><font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font></fonts>'
            . '<fills count="4"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FF1D43B4"/></patternFill></fill><fill><patternFill patternType="solid"><fgColor rgb="FFFFF1A8"/></patternFill></fill></fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="10"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/><xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1"/><xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1"/><xf numFmtId="0" fontId="3" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/><xf numFmtId="3" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/><xf numFmtId="164" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/><xf numFmtId="165" fontId="0" fillId="0" borderId="0" xfId="0" applyNumberFormat="1"/><xf numFmtId="0" fontId="0" fillId="3" borderId="0" xfId="0" applyFill="1"/><xf numFmtId="3" fontId="0" fillId="3" borderId="0" xfId="0" applyNumberFormat="1" applyFill="1"/><xf numFmtId="164" fontId="0" fillId="3" borderId="0" xfId="0" applyNumberFormat="1" applyFill="1"/></cellXfs>'
            . '<cellStyles count="1"><cellStyle name="Normal" xfId="0" builtinId="0"/></cellStyles>'
            . '</styleSheet>';
    }

    /**
     * Escribe la hoja directamente en un archivo temporal, fila por fila: un año de
     * detalle (cientos de miles de filas) no se arma en memoria.
     */
    private function hojaArchivo(array $h, $ruta)
    {
        $fp = fopen($ruta, 'wb');
        if (!$fp) {
            throw new RuntimeException('No se pudo escribir la hoja de Excel.');
        }
        $tipos = array_values($h['columnas']);
        $n = count($tipos);
        $letras = [];
        for ($i = 0; $i < $n; $i++) {
            $letras[$i] = self::col($i);
        }
        $estilo = ['entero' => 4, 'dinero' => 5, 'porcentaje' => 6];
        $estiloTotal = ['entero' => 8, 'dinero' => 9, 'porcentaje' => 6];
        $encabezado = count($h['titulo']) + ($h['titulo'] ? 1 : 0) + 1;
        $buf = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?><worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="' . $encabezado . '" topLeftCell="A' . ($encabezado + 1) . '" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews><cols>';
        foreach (array_keys($h['columnas']) as $i => $etq) {
            $ancho = $tipos[$i] === 'texto' ? max(14, min(48, mb_strlen($etq) + 22)) : 16;
            $buf .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $ancho . '" customWidth="1"/>';
        }
        $buf .= '</cols><sheetData>';
        $fila = 0;
        foreach ($h['titulo'] as $i => $linea) {
            $fila++;
            $buf .= '<row r="' . $fila . '"><c r="A' . $fila . '" t="inlineStr" s="' . ($i === 0 ? 1 : 2) . '"><is><t xml:space="preserve">' . self::x($linea) . '</t></is></c></row>';
        }
        if ($h['titulo']) {
            $fila++;
        }
        $fila++;
        $buf .= '<row r="' . $fila . '">';
        foreach (array_keys($h['columnas']) as $i => $etq) {
            $buf .= '<c r="' . $letras[$i] . $fila . '" t="inlineStr" s="3"><is><t xml:space="preserve">' . self::x($etq) . '</t></is></c>';
        }
        $buf .= '</row>';
        $escribir = function (array $valores, $esTotal) use (&$fila, &$buf, $tipos, $n, $letras, $estilo, $estiloTotal) {
            $fila++;
            $buf .= '<row r="' . $fila . '">';
            for ($i = 0; $i < $n; $i++) {
                $v = isset($valores[$i]) ? $valores[$i] : '';
                if ($v === '' || $v === null) {
                    if ($esTotal) {
                        $buf .= '<c r="' . $letras[$i] . $fila . '" s="7"/>';
                    }
                } elseif ($tipos[$i] === 'texto' || !is_numeric($v)) {
                    $buf .= '<c r="' . $letras[$i] . $fila . '" t="inlineStr"' . ($esTotal ? ' s="7"' : '') . '><is><t xml:space="preserve">' . self::x($v) . '</t></is></c>';
                } else {
                    $buf .= '<c r="' . $letras[$i] . $fila . '" s="' . ($esTotal ? $estiloTotal[$tipos[$i]] : $estilo[$tipos[$i]]) . '"><v>' . (0 + $v) . '</v></c>';
                }
            }
            $buf .= '</row>';
        };
        // Ciclo de datos sin llamadas por fila (rendimiento con cientos de miles de filas)
        $num = [];
        foreach ($tipos as $i => $t) {
            $num[$i] = $t === 'texto' ? 0 : $estilo[$t];
        }
        $cuenta = 0;
        $recortado = false;
        foreach ($h['filas'] as $valores) {
            if (++$cuenta > self::MAX_FILAS) {
                $recortado = true;
                break;
            }
            $fila++;
            $buf .= '<row r="' . $fila . '">';
            $i = 0;
            foreach ($valores as $v) {
                if ($i >= $n) {
                    break;
                }
                // Sin referencia de celda (atributo opcional): las celdas van en orden y una vacía se escribe como <c/>
                if ($v === '' || $v === null) {
                    $buf .= '<c/>';
                } elseif ($num[$i] !== 0 && (is_int($v) || is_float($v) || is_numeric($v))) {
                    $buf .= '<c s="' . $num[$i] . '"><v>' . (0 + $v) . '</v></c>';
                } else {
                    $buf .= '<c t="inlineStr"><is><t xml:space="preserve">' . self::x($v) . '</t></is></c>';
                }
                $i++;
            }
            $buf .= '</row>';
            if (isset($buf[262144])) {
                fwrite($fp, $buf);
                $buf = '';
            }
        }
        if ($h['total']) {
            $escribir(array_values($h['total']), true);
        }
        if ($recortado) {
            $fila++;
            $buf .= '<row r="' . $fila . '"><c r="A' . $fila . '" t="inlineStr" s="2"><is><t>Se exportaron las primeras ' . number_format(self::MAX_FILAS, 0, ',', '.')
                . ' filas. Reduzca el rango de fechas para ver el resto.</t></is></c></row>';
        }
        fwrite($fp, $buf . '</sheetData></worksheet>');
        fclose($fp);
        return $cuenta;
    }

    /** Genera el archivo en $ruta. */
    public function guardar($ruta)
    {
        if (!$this->hojas) {
            throw new LogicException('El libro no tiene hojas.');
        }
        $zip = new ZipArchive();
        if ($zip->open($ruta, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('No se pudo crear el archivo de Excel.');
        }
        $tiposHojas = '';
        $rels = '';
        $lista = '';
        $temporales = [];
        foreach ($this->hojas as $i => $h) {
            $k = $i + 1;
            $tmp = $ruta . '.hoja' . $k;
            $this->hojaArchivo($h, $tmp);
            $temporales[] = $tmp;
            $zip->addFile($tmp, "xl/worksheets/sheet$k.xml");
            $zip->setCompressionName("xl/worksheets/sheet$k.xml", ZipArchive::CM_DEFLATE, 1);   // compresión rápida: hojas grandes
            $tiposHojas .= '<Override PartName="/xl/worksheets/sheet' . $k . '.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>';
            $rels .= '<Relationship Id="rId' . $k . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet' . $k . '.xml"/>';
            $lista .= '<sheet name="' . self::x($h['nombre']) . '" sheetId="' . $k . '" r:id="rId' . $k . '"/>';
        }
        $nEst = count($this->hojas) + 1;
        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/><Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '<Override PartName="/docProps/core.xml" ContentType="application/vnd.openxmlformats-package.core-properties+xml"/>'
            . $tiposHojas . '</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/package/2006/relationships/metadata/core-properties" Target="docProps/core.xml"/>'
            . '</Relationships>');
        $zip->addFromString('docProps/core.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<cp:coreProperties xmlns:cp="http://schemas.openxmlformats.org/package/2006/metadata/core-properties" xmlns:dc="http://purl.org/dc/elements/1.1/" '
            . 'xmlns:dcterms="http://purl.org/dc/terms/" xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">'
            . '<dc:title>Multipagos C&amp;G</dc:title><dc:creator>Multipagos C&amp;G</dc:creator>'
            . '<dcterms:created xsi:type="dcterms:W3CDTF">' . gmdate('Y-m-d\TH:i:s\Z') . '</dcterms:created></cp:coreProperties>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets>' . $lista . '</sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">' . $rels
            . '<Relationship Id="rId' . $nEst . '" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/></Relationships>');
        $zip->addFromString('xl/styles.xml', self::estilos());
        $zip->close();
        foreach ($temporales as $tmp) {
            @unlink($tmp);
        }
        return $ruta;
    }

    /** Envía el libro al navegador como descarga y termina la solicitud. */
    public function descargar($nombreArchivo)
    {
        $dir = APP_ROOT . '/storage/tmp';
        if (!is_dir($dir)) {
            @mkdir($dir, 0700, true);
        }
        $tmp = $dir . '/xlsx_' . bin2hex(random_bytes(8)) . '.xlsx';
        @set_time_limit(300);
        try {
            $this->guardar($tmp);
            $nombreArchivo = preg_replace('/[^A-Za-z0-9._-]/', '_', $nombreArchivo);
            header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
            header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
            header('Content-Length: ' . filesize($tmp));
            readfile($tmp);
        } finally {
            @unlink($tmp);
        }
        exit;
    }
}
