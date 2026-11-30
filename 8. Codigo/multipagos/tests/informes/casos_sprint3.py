"""Casos automatizados del Sprint 3 para los formatos PU-01 / QA-01 / UAT-01.
UNITARIAS: id interno -> (componente / función, RF / RN, datos de entrada, resultado esperado).
Se suman a los de los Sprints 1 y 2, que se re-ejecutan como regresión.
"""
from casos_sprint2 import UNITARIAS as UNITARIAS_S12

NUEVAS = {
    'PU-AQ-01': ('Conciliación del arqueo · Arqueo::estado()', '8.3 · CA-19 · CA-20', '$26.000.000, $26.000.500, $26.001.000, $25.000.900, $26.001.001, $25.999.999',
                 'Cuadra de $26.000.000 a $26.001.000 inclusive; fuera del rango, «con diferencia» y su faltante/sobrante'),
    'PU-AQ-02': ('Conceptos del arqueo', '8.2 · PD-05 (v1.2)', 'Catálogo de conceptos', '17 conceptos en orden; el primero «Valor total Ventas del día»'),
    'PU-AQ-03': ('Guardar arqueo · Arqueo::guardar()', 'CA-14 · RN-GEN-01', 'Ventas del día manipuladas en el envío; valores por concepto',
                 'Total = suma de conceptos; las ventas del día las calcula el sistema'),
    'PU-AQ-04': ('Arqueo con diferencia', 'CA-20', 'Total de $25.000.900', 'Se guarda «con diferencia» y −$999.100'),
    'PU-AQ-05': ('Validaciones del arqueo', '8.1 · 10.1', 'Texto, negativos, decimales, concepto vacío o > 200, observación > 500', 'Errores por campo; nada guardado'),
    'PU-AQ-06': ('Conceptos adicionales', '8.1', '11 adicionales; filas vacías', 'Máximo 10; las vacías se ignoran'),
    'PU-AQ-07': ('Inmutabilidad del arqueo', 'RN-GEN-02 · RN-GEN-07', 'UPDATE y DELETE de arqueo y detalle', 'Bloqueados por la base de datos'),
    'PU-PY-01': ('Semanas del PYG · Consolidado::semanas()', '9.1', 'Marzo, abril, febrero 2027 y 2028 (bisiesto)', '01–08, 09–16, 17–24, 25–fin (31, 30, 28, 29)'),
    'PU-PY-02': ('Consolidado mensual · Pyg::consolidado()', '9.3 · CA-15 · PD-07', 'Ventas en las 4 semanas de marzo, gastos y un gasto anulado',
                 'Ventas semanales automáticas; total = $79.500 − $45.000 = $34.500; verde'),
    'PU-PY-03': ('Semáforo del PYG', '9.3', 'Total +1, −1 y 0', 'Verde · rojo · neutro'),
    'PU-PY-04': ('Gastos: solo anulación', '9.2 · RN-GEN-02', 'Borrar, editar valor, anular, reactivar', 'Solo se permite anular'),
    'PU-PY-05': ('Mes de consulta', '9.3', '"2026-03", "2026-13", texto con SQL', 'Mes válido o mes en curso'),
    'PU-RP-01': ('RF-REP-01 Ventas de servicios', 'RF-REP-01', 'Marzo 2026', '3 transacciones, $1.400.000 transados, $5.500 de servicio + $2.000 otros'),
    'PU-RP-02': ('RF-REP-02 Ventas de artículos', 'RF-REP-02', 'Marzo 2026', '14 unidades, $72.000; una fila por precio'),
    'PU-RP-03': ('RF-REP-03 Utilidad neta del mes', 'RF-REP-03 · PD-08 (v1.2)', 'Año 2026', 'Marzo: $79.500 − $45.000 = $34.500, igual que el PYG'),
    'PU-RP-04': ('RF-REP-10 Utilidad bruta', 'RF-REP-10', 'Ventas con precio y costo guardados', '(precio − costo) × unidades; margen 66,7 %'),
    'PU-RP-05': ('RF-REP-04 y 08 Rankings', 'RF-REP-04 · RF-REP-08', 'Métrica cantidad y valor', 'Orden descendente por la métrica elegida'),
    'PU-RP-06': ('RF-REP-06 Inventario valorizado', 'RF-REP-06 · RN-INV-08', 'Corte hoy y ayer con una entrada de hoy', '15 × $2.000 hoy; 10 al corte de ayer'),
    'PU-RP-07': ('RF-REP-05 y 09 Inventario y reposición', 'RF-REP-05 · RF-REP-09', 'Stock 3, mínimo 5', 'Aparece por reponer: faltan 2'),
    'PU-RP-08': ('RF-REP-07 Movimientos por período', 'RF-REP-07', 'Agrupar por día, semana y mes', 'Mismos totales en las tres agrupaciones'),
    'PU-RP-09': ('Filtros de reportes', '13.1 Seguridad', 'Fechas con SQL, corte futuro, año 1999, categoría con SQL, arreglos', 'Se descartan; valores por defecto'),
    'PU-RP-10': ('Catálogo de reportes', 'RF-REP-01 a 10 · sección 3', 'Catálogo', 'Los 10 reportes, cada uno en su submenú'),
    'PU-XL-01': ('Excel · Xlsx', 'PD-11 (v1.2)', 'Libro con 2 hojas, números y totales', '.xlsx válido; números como números'),
    'PU-RS-01': ('Resúmenes diarios', '13.1 Rendimiento · RN-GEN-02', 'Detalle de los 4 tipos de registro vs. resúmenes', 'Idénticos (cantidad, unidades, valores y costo)'),
    'PU-RS-02': ('Resúmenes diarios · borrado', '13.1 Rendimiento', 'Registrar y retirar una transacción de prueba', 'El resumen sube y vuelve a su valor'),
    'PU-XL-02': ('Excel · seguridad', '13.1 Seguridad', 'Texto «=HYPERLINK(…)», <b>&, carácter de control, nombre de hoja inválido', 'Texto (no fórmula), escapado y nombre saneado'),
}

UNITARIAS = dict(UNITARIAS_S12)
UNITARIAS.update(NUEVAS)
UNITARIAS['PU-PE-05'] = ('Módulo no construido', 'Consola de módulos', 'Módulo marcado como no construido y encendido', 'No disponible')
UNITARIAS['PU-IN-02'] = ('Instalador · idempotencia', 'RN-GEN-02', 'Ejecutar de nuevo los scripts 01 a 08 sobre una base con datos',
                         'Sin cambios en productos, catálogos, movimientos, ventas, stock ni resúmenes')

# (módulo, RF/RN, falla, corrección, re-prueba, severidad)
FALLAS = [
    ('Reportes y PYG con volumen', '13.1 Rendimiento', 'Con un año de operación y 30 sesiones simultáneas, los reportes de un año tardaban de 3,5 a 5,3 s '
     '(p95 por pantalla), por encima de los 3 s del requisito, aunque el promedio general cumplía.',
     'Resúmenes diarios mantenidos por la base de datos en cada registro (script 08); reportes, PYG y arqueo leen el resumen y no cada registro.',
     'PU-RS-01 · carga de consultas repetida', 'Alta'),
    ('Reportes › Exportar a Excel', '13.1 Rendimiento · PD-11', 'Exportar un año completo de transacciones (250.000 filas) tardaba 16 s y armaba el archivo en memoria; '
     'con varias exportaciones a la vez podía agotar la memoria del servidor.',
     'Las hojas se escriben a disco fila por fila y se comprimen en modo rápido: 5,6 s y 7 MB para un año.', 'Carga con volumen: 0 errores', 'Media'),
    ('Reportes › Exportar a Excel', 'PD-11', 'El archivo no declaraba el estilo base que exige Excel; algunas versiones podían ofrecer «reparar» el libro.',
     'Hoja de estilos completa (estilo Normal, bordes y formatos).', 'PU-XL-01 · PI-RP-02', 'Media'),
    ('Reportes › Exportar a Excel', '13.1 Seguridad', 'Revisión de código: con un texto de codificación inválida, la verificación rápida de caracteres especiales '
     'podía dejarlo sin escapar dentro del archivo.',
     'Solo se omite el escape cuando la verificación confirma que no hay caracteres especiales.', 'PU-XL-02', 'Media'),
    ('PYG › Consolidado mensual', '13.1 Usabilidad', '«Semana 1» y «01 al 08» se partían en dos líneas en la tabla de ventas semanales.',
     'Esas columnas no se dividen.', 'Verificado en navegador', 'Baja'),
]

PASOS = [
    'Sembrar un año de operaciones y abrir con 30 sesiones a la vez los reportes de ventas, rotación y utilidad con fecha inicial de hace un año.',
    'Sembrar un año de operaciones y exportar a Excel el reporte de ventas de servicios con fecha inicial de hace un año.',
    'Abrir el archivo exportado con una herramienta que valide la hoja de estilos.',
    'Exportar un valor con bytes UTF-8 inválidos y revisar el XML de la hoja.',
    'PYG › Consolidado mensual en una pantalla de 1440 px: ver la tabla de ventas semanales.',
]
