"""Historial de pruebas y trazabilidad POR SPRINT, separado en unitarias (PU) y QA (integración, seguridad,
concurrencia y carga). Cada documento muestra solo los casos, requisitos y fallas de su sprint.

También genera los formatos en blanco PU-02 y QA-02.
  python tests/informes/generar_historiales.py            -> 6 historiales diligenciados + 2 formatos
  python tests/informes/generar_historiales.py formatos   -> solo los formatos
"""
import copy
import json
import os
import re
import sys

import docx
from docx.oxml.ns import qn
from docx.table import Table
from docx.text.paragraph import Paragraph

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import generar_formatos_v2 as F
from docx_util import poner, reemplazar_parrafo, asegurar_filas, MARCA, CAJA
import casos_sprint1, casos_sprint2, casos_sprint3
from evidencias_v2 import PU, QA

RAIZ = r'C:\xampp\htdocs\harol_soft'
EV = os.path.join(RAIZ, '5. Pruebas unitarias', 'Sprint %d', 'evidencias')
HOY = os.environ.get('EV_HOY', r'C:\Users\felip\AppData\Local\Temp\claude\3387aba30bf0e631\e8181071-68fb-4205-8dd2-60c99b316bc3\scratchpad\ev')
PLANTILLA = os.path.join(RAIZ, '5. Pruebas unitarias', 'Formato_PU-01_v2_Pruebas_Unitarias_por_Sprint_Multipagos_CyG.docx')
CONSOLA = {'PU-PW-04', 'PU-AU-09', 'PU-SE-05', 'PU-PE-04', 'PU-PE-05', 'PI-AU-09', 'PI-CO-01', 'PI-CO-02', 'PI-CO-03', 'PI-CO-04',
           'PI-CO-05', 'PI-CO-06', 'PI-CO-07', 'PI-S2-09', 'PI-S3-04'}
ELABORO = 'Jogan Felipe Rengifo Solarte – El Contratista'
AMBIENTE = 'Local de desarrollo (XAMPP): PHP 7.4, MariaDB 10.4, Apache 2.4 · navegador Chromium'


# ------------------------------------------------------------------ resultados
def crudo(sp, archivo):
    d = json.load(open(os.path.join(EV % sp, archivo), encoding='utf-8'))
    return {c['id']: c for c in d['casos']}


def de_texto(archivo):
    t = open(os.path.join(HOY, archivo), encoding='utf-8').read()
    return {m.group(2): m.group(1) == '✔' for m in re.finditer(r'^\s+([✔✘]) (P[UI]-[A-Z0-9]+-\d+)', t, re.M)}


R = {(s, k): crudo(s, a) for s in (1, 2, 3) for k, a in (('PU', '01_unitarias.json'), ('QA', '02_integracion.json'))}
R23A = {'PU': de_texto('despues_unitarias.txt'), 'QA': de_texto('despues_integracion.txt')}
R23B = {'PU': de_texto('final_unitarias.txt'), 'QA': de_texto('final_integracion.txt')}


def casos_de(n, tipo):
    """Casos introducidos en el sprint n (sin la consola del propietario)."""
    previos = set(R[(n - 1, tipo)]) if n > 1 else set()
    return {i: c for i, c in R[(n, tipo)].items() if i not in previos and i not in CONSOLA}


def estado(m, i):
    v = m.get(i)
    if v is None:
        return '—'
    ok = v['ok'] if isinstance(v, dict) else v
    return 'OK' if ok else 'Falla'


REQ_UNIT = {1: casos_sprint1.UNITARIAS, 2: casos_sprint2.NUEVAS, 3: casos_sprint3.NUEVAS}
GRUPO_REQ = {
    'Servidor y superficie expuesta': '13.1 Seguridad',
    'Autenticación y sesión': 'RF-SEG · 13.1 Seguridad',
    'Autorización por rol': 'PD-10 · matriz 2.2',
    'CSRF, doble envío y validaciones': '13.1 Seguridad · 10.1',
    'Inyección (XSS y SQL)': '13.1 Seguridad',
    'Listados por bloques y ventanas modales': '13.1 Rendimiento · Usabilidad',
    'Parametrización: criterios de aceptación': 'RF-PAR',
    'Administración de usuarios': 'RF-SEG · PD-10',
    'Permisos y seguridad': '13.1 Seguridad · PD-10',
    'Seguridad y reglas transversales': '13.1 Seguridad · RN-GEN',
}


def req_integracion(c):
    codigos = re.findall(r'\b(CA-\d+|RN-[A-Z]+-\d+|RF-[A-Z]+(?:-[A-Z]+)?-?\d*|PD-\d+)', c['caso'])
    if codigos:
        return ' · '.join(dict.fromkeys(codigos))
    g = re.sub(r'^Sprint \d+ · ', '', c['grupo'])
    if g in GRUPO_REQ:
        return GRUPO_REQ[g]
    m = re.search(r'\(([^)]*)\)', g)
    if m:
        return ' · '.join(x.strip() for x in re.split(r'[/,]', m.group(1)))
    return g


def req_caso(n, tipo, i, c):
    if tipo == 'PU':
        return REQ_UNIT[n][i][1] if i in REQ_UNIT[n] else ''
    return req_integracion(c)


# ------------------------------------------------------------------ bitácora por sprint
# Cada ejecución: clave, fecha, ámbito (PU / QA / ambos), tipo, motivo, resultado, acción.
# Un campo puede ser un dict {'PU': ..., 'QA': ...}. {clave} se reemplaza por el código E.. del documento.
# Resultado 'REG' = se calcula con los casos del sprint en ese ciclo.
AMBOS = ('PU', 'QA')
UI = {'PU': 'Unitaria', 'QA': 'Integración'}
EJEC = {
    1: [
        ('e01', '18/11/2026 08:30', ('PU',), 'Unitaria', 'Primera ejecución del sprint', '4 fallas: PU-UT-03, PU-PW-01, PU-PW-05, PU-PA-01',
         'Ajuste del script de prueba (interpolación de variables y un dato esperado mal escrito). No eran defectos del sistema.'),
        ('e02', '18/11/2026 08:31', ('PU',), 'Unitaria', 'Re-ejecución tras ajustar el script', 'Sin fallas', '—'),
        ('e03', '18/11/2026 08:32', ('QA',), 'Navegador', 'Recorrido de Inicio con stock bajo el mínimo', 'Error 500 en Inicio', 'Incidencia QA-S1-001, corregida 08:32'),
        ('e04', '18/11/2026 08:36', ('QA',), 'Integración', 'Primera ejecución del sprint', '4 fallas: PI-SV-05, PI-FO-01, PI-FO-02, PI-US-05',
         'Incidencias QA-S1-002, QA-S1-004 y QA-S1-005'),
        ('e05', '18/11/2026 08:47', AMBOS, UI, {'PU': 'Regresión tras las correcciones de QA', 'QA': 'Re-prueba de QA-S1-002, 004 y 005'},
         'Sin fallas', {'PU': '—', 'QA': 'Incidencias cerradas'}),
        ('e06', '18/11/2026 08:48', AMBOS, UI, {'PU': 'Nuevo caso PU-AU-11 (sesiones tras restablecer la contraseña)', 'QA': 'Regresión'},
         'Sin fallas', {'PU': 'Falla PU-S1-F01 corregida en Auth.php y re-probada', 'QA': '—'}),
        ('e07', '18/11/2026 08:53', ('QA',), 'Concurrencia (SKU)', 'Primera ejecución', 'NO CUMPLE',
         'Ajuste del script: los procesos se lanzaban a través del intérprete de comandos. No era defecto del sistema.'),
        ('e08', '18/11/2026 08:54', ('QA',), 'Concurrencia (SKU)', 'Re-ejecución tras ajustar el script', 'CUMPLE: 960 de 960, sin duplicados', '—'),
        ('e09', '18/11/2026 08:57', ('QA',), 'Carga', '30 sesiones, 300.000 registros de bitácora', 'NO CUMPLE: Bitácora > 30 s, 40 errores', 'Incidencia QA-S1-003'),
        ('e10', '18/11/2026 08:58', ('QA',), 'Navegador', 'Panel con inventario > $1.000 millones', 'Cifra montada sobre el ícono', 'Incidencia QA-S1-007, corregida 08:58'),
        ('e11', '18/11/2026 09:04', ('QA',), 'Carga', 'Re-prueba de QA-S1-003', 'CUMPLE: 0 errores, p95 631 ms', 'Incidencia cerrada'),
        ('e12', '18/11/2026 09:09', ('QA',), 'Navegador', 'Paginación de la página 10 a la 11', 'La tabla se vaciaba y la pantalla saltaba',
         'Incidencia QA-S1-006, corregida 09:09'),
        ('e13', '18/11/2026 09:10', AMBOS, UI, 'Regresión tras QA-S1-006', 'Sin fallas', '—'),
        ('e14', '18/11/2026 09:12', ('QA',), 'Integración', 'Nuevos casos: listados por bloques, ventanas y reglas en pantalla', 'Sin fallas', '—'),
        ('e15', '18/11/2026 09:25', ('QA',), 'Integración', 'Regresión', 'Sin fallas', '—'),
        ('of', '18/11/2026 09:34', AMBOS, 'OFICIAL SPRINT 1', 'Ejecución oficial con evidencias (5. Pruebas unitarias/Sprint 1/evidencias)',
         {'PU': 'REG', 'QA': 'REG; concurrencia CUMPLE'}, {'PU': '—', 'QA': 'Carga del mismo ciclo: ver {e17} y {e18}'}),
        ('e17', '18/11/2026 09:42', ('QA',), 'Carga (oficial)', 'Primer intento de la carga oficial', 'NO CUMPLE: 75 respuestas 404',
         'Ajuste del script: pedía una categoría con un código que ya no existía (05a_carga_primer_intento_id_inexistente.txt).'),
        ('e18', '18/11/2026 09:48', ('QA',), 'Carga (oficial)', 'Repetición de la carga oficial', 'CUMPLE: 2.000 solicitudes, 0 errores, p95 699 ms',
         'Evidencia 05_carga.txt'),
        ('e19', '18/11/2026 15:48', AMBOS, UI, 'Regresión tras el cambio de diseño (colores y logo)', 'Sin fallas', '—'),
        ('r1', '19/11/2026 09:04', AMBOS, 'REGRESIÓN', 'Re-ejecución de los casos del Sprint 1', 'REG', '—'),
        ('r2', '19/11/2026 09:52', AMBOS, 'REGRESIÓN', 'Re-ejecución de los casos del Sprint 1', 'REG', '—'),
        ('a', '23/11/2026 09:13', AMBOS, 'RE-PRUEBA', 'Re-ejecución completa sobre el sistema actual (evidencias «después»)', 'REG', '—'),
        ('rep', '23/11/2026 09:17–09:25', AMBOS, 'Reproducción', 'Copia aislada sin cada corrección, para las capturas «antes»',
         {'PU': 'Falla reproducida: PU-S1-F01', 'QA': 'Incidencias reproducidas: QA-S1-006, QA-S1-007'}, 'El sistema real no se modificó; la copia se eliminó'),
        ('e26', '23/11/2026 09:21', ('QA',), 'Navegador', 'Re-prueba de QA-S1-007', 'La cifra volvió a salirse de su espacio',
         'Incidencia QA-S1-008 (reabierta), corregida 09:23 en app.js'),
        ('b', '23/11/2026 09:32', AMBOS, 'RE-PRUEBA FINAL', {'PU': 'Regresión completa', 'QA': 'Regresión completa después de QA-S1-008'}, 'REG', '—'),
    ],
    2: [
        ('u1', '19/11/2026 08:34', ('PU',), 'Unitaria', 'Primera ejecución del sprint', '1 falla: PU-IV-10 (kárdex)', 'Falla PU-S2-F01'),
        ('i1', '19/11/2026 08:38', ('QA',), 'Integración', 'Primera ejecución del sprint', '1 falla: PI-VE-06 (stock editable tras la primera venta)',
         'Incidencia QA-S2-002, corregida 08:38'),
        ('i2', '19/11/2026 08:38', ('QA',), 'Integración', 'Re-prueba de QA-S2-002', 'Sin fallas', 'Incidencia cerrada'),
        ('cv', '19/11/2026 08:40', ('QA',), 'Concurrencia (ventas)', '16 cajas vendiendo el mismo artículo y 4 procesos de entradas',
         'CUMPLE: sin stock negativo y kárdex cuadrado', '—'),
        ('co', '19/11/2026 08:42', ('QA',), 'Carga (operaciones)', '20 sesiones registrando a la vez', 'CUMPLE: 0 errores, p95 < 3 s', '—'),
        ('o1', '19/11/2026 08:43', AMBOS, 'Oficial (1.er intento)', 'Primera ejecución oficial con evidencias',
         {'PU': 'Sin fallas (PU-IV-10 aprobado)', 'QA': 'Integración y concurrencia sin fallas; carga de consultas NO CUMPLE: esperas de 30 s'},
         {'PU': 'Re-prueba de PU-S2-F01. La ejecución oficial se repitió en {of} por la carga', 'QA': 'Incidencia QA-S2-001 (resultado revisado 08:52)'}),
        ('of', '19/11/2026 09:04', AMBOS, 'OFICIAL SPRINT 2', 'Ejecución oficial con evidencias (5. Pruebas unitarias/Sprint 2/evidencias)',
         {'PU': 'REG', 'QA': 'REG; concurrencia CUMPLE; carga CUMPLE: 0 errores, p95 1.803 ms'}, {'PU': '—', 'QA': 'QA-S2-001 cerrada'}),
        ('i3', '19/11/2026 09:23', ('QA',), 'Integración', 'Re-ejecución tras los ajustes del documento funcional v1.2', '1 falla: PI-IV-02',
         'Ajuste del script: cambió el texto esperado del rastro de «actualizar costo». No era defecto del sistema; re-ejecutado 09:23 sin fallas.'),
        ('r1', '19/11/2026 09:52', AMBOS, 'REGRESIÓN', 'Re-ejecución de los casos del Sprint 2', 'REG', '—'),
        ('a', '23/11/2026 09:13', AMBOS, 'RE-PRUEBA', 'Re-ejecución completa sobre el sistema actual (evidencias «después»)', 'REG', '—'),
        ('rep', '23/11/2026 09:24', ('QA',), 'Reproducción', 'Copia aislada sin cada corrección, para las capturas «antes»',
         'Incidencias reproducidas: QA-S2-003, QA-S2-004', 'Verificadas también en el sistema actual; la copia se eliminó'),
        ('b', '23/11/2026 09:32', AMBOS, 'RE-PRUEBA FINAL', 'Regresión completa', 'REG', '—'),
    ],
    3: [
        ('x1', '19/11/2026 09:17', ('PU',), 'Revisión del libro Excel', 'Validación de la hoja de estilos del archivo exportado',
         'Estilo base «Normal» ausente', 'Falla PU-S3-F02, corregida 09:17'),
        ('u1', '19/11/2026 09:20', ('PU',), 'Unitaria', 'Primera ejecución del sprint', '3 fallas: PU-RP-04, PU-RP-06, PU-RP-07',
         'Ajuste del script: los datos de prueba no aislaban las ventas del caso. No eran defectos del sistema.'),
        ('u2', '19/11/2026 09:20', ('PU',), 'Unitaria', 'Re-ejecución tras ajustar el script', 'Sin fallas', '—'),
        ('i1', '19/11/2026 09:23', ('QA',), 'Integración', 'Primera ejecución del sprint', 'Casos del sprint: sin fallas', '—'),
        ('xl', '19/11/2026 09:27', ('QA',), 'Rendimiento (Excel)', 'Exportación de un año de transacciones',
         'Lenta y con el archivo armado en memoria', 'Incidencia QA-S3-002'),
        ('u3', '19/11/2026 09:34', ('PU',), 'Unitaria', 'Revisión de código del escape en Excel y re-ejecución', 'Sin fallas',
         'Falla PU-S3-F01 corregida en Xlsx.php'),
        ('u4', '19/11/2026 09:35', AMBOS, UI, 'Re-prueba tras exportar por flujo', {'PU': 'Sin fallas', 'QA': 'Exportación: 5,6 s y sin carga en memoria'},
         {'PU': '—', 'QA': 'QA-S3-002 corregida'}),
        ('o1', '19/11/2026 09:36–09:49', AMBOS, 'Oficial (1.er intento)', 'Primera ejecución oficial con evidencias',
         {'PU': 'Sin fallas', 'QA': 'Sin fallas; carga general p95 2.535 ms, pero reportes de un año entre 3,5 y 5,3 s'},
         {'PU': 'La ejecución oficial se repitió en {of} por la carga', 'QA': 'Incidencia QA-S3-001'}),
        ('of', '19/11/2026 09:52', AMBOS, 'OFICIAL SPRINT 3', 'Ejecución oficial con evidencias (5. Pruebas unitarias/Sprint 3/evidencias)',
         {'PU': 'REG', 'QA': 'REG; carga CUMPLE: 0 errores, p95 1.817 ms'},
         {'PU': '—', 'QA': 'QA-S3-001 corregida con observación: 4 pantallas de un año sobre 3 s en p95'}),
        ('a', '23/11/2026 09:13', AMBOS, 'RE-PRUEBA', 'Re-ejecución completa sobre el sistema actual (evidencias «después»)', 'REG', '—'),
        ('rep', '23/11/2026 09:18–09:27', AMBOS, 'Reproducción', 'Copia aislada sin cada corrección, para las capturas «antes»',
         {'PU': 'Fallas reproducidas: PU-S3-F01, PU-S3-F02', 'QA': 'Reproducidas: QA-S3-002 (13,3 s → 4,7 s), QA-S3-003'},
         'El sistema real no se modificó; la copia se eliminó'),
        ('b', '23/11/2026 09:32', AMBOS, 'RE-PRUEBA FINAL', 'Regresión completa', 'REG', '—'),
    ],
}

# Ciclos de la matriz caso por caso: (clave de ejecución, resultados)
def ciclos(n, tipo):
    c = [('of', R[(n, tipo)])] + [('r%d' % k, R[(m, tipo)]) for k, m in enumerate(range(n + 1, 4), 1)]
    return c + [('a', R23A[tipo]), ('b', R23B[tipo])]


# Ciclo de vida: código -> (detectada, corregida, re-prueba, regresión que la confirma)
VIDA = {
    'PU-S1-F01': ('Revisión de seguridad 18/11, antes de {e06}', '18/11 08:48', '{e06} (PU-AU-11)', '{of} · {r1} · {r2} · {a} · {b}'),
    'QA-S1-001': ('{e03} · 18/11 08:32', '18/11 08:32', '{e03} · PI-RN-05 desde {e14}', '{of} · {r1} · {r2} · {a} · {b}'),
    'QA-S1-002': ('{e04} · 18/11 08:36', '18/11 entre 08:36 y 08:47', '{e05}', '{of} · {r1} · {r2} · {a} · {b}'),
    'QA-S1-003': ('{e09} · 18/11 08:57', '18/11 entre 08:57 y 09:04', '{e11}', '{e18} (carga oficial)'),
    'QA-S1-004': ('{e04} · 18/11 08:36', '18/11 entre 08:36 y 08:47', '{e05}', '{of} · {r1} · {r2} · {a} · {b}'),
    'QA-S1-005': ('{e04} · 18/11 08:36', '18/11 entre 08:36 y 08:47', '{e05}', '{of} · {r1} · {r2} · {a} · {b}'),
    'QA-S1-006': ('{e12} · 18/11 09:09', '18/11 09:09', '{e13} · navegador', 'Navegador 23/11 ({rep})'),
    'QA-S1-007': ('{e10} · 18/11 08:58', '18/11 08:58', 'Navegador 18/11', 'Reabierta en {e26} → QA-S1-008'),
    'QA-S1-008': ('{e26} · 23/11 09:21', '23/11 09:23', 'Navegador 23/11 09:23', '{b}'),
    'PU-S2-F01': ('{u1} · 19/11 08:34', '19/11 entre 08:34 y 08:43', '{o1} (PU-IV-10)', '{of} · {r1} · {a} · {b}'),
    'QA-S2-001': ('{o1} · 19/11 08:52', '19/11 entre 08:52 y 09:02', '{of} (carga oficial)', '{r1} (carga)'),
    'QA-S2-002': ('{i1} · 19/11 08:38', '19/11 08:38', '{i2} (PI-VE-06)', '{of} · {r1} · {a} · {b}'),
    'QA-S2-003': ('Revisión visual 19/11', '19/11', 'Navegador 23/11 09:24 ({rep})', 'Navegador 23/11'),
    'QA-S2-004': ('Revisión visual 19/11', '19/11', 'Navegador 23/11 09:24 ({rep})', 'Navegador 23/11'),
    'PU-S3-F01': ('Revisión de código 19/11 ({u3})', '19/11 09:34', '{u3} · PU-XL-02', '{of} · {a} · {b}'),
    'PU-S3-F02': ('{x1} · 19/11 09:17', '19/11 09:17', '{x1} · PU-XL-01', '{of} · {a} · {b}'),
    'QA-S3-001': ('{o1} · 19/11 09:49', '19/11 entre 09:49 y 09:52', '{of} (carga oficial)', 'Observación abierta: re-medir en UAT'),
    'QA-S3-002': ('{xl} · 19/11 09:27', '19/11 entre 09:27 y 09:35', '{u4}', '{of} (carga) · {rep}'),
    'QA-S3-003': ('Revisión visual 19/11', '19/11', 'Navegador 23/11 09:24 ({rep})', 'Navegador 23/11'),
}
AJUSTES = {
    (1, 'PU'): 'Ajuste de las pruebas (error del script, no del sistema): {e01} (4 casos unitarios), re-ejecutado en {e02}.',
    (1, 'QA'): 'Ajustes de las pruebas (errores del script, no del sistema): {e07} (concurrencia) y {e17} (carga oficial), re-ejecutados en {e08} y {e18}.',
    (2, 'QA'): 'Ajuste de las pruebas (error del script, no del sistema): {i3} (PI-IV-02), re-ejecutado el mismo minuto sin fallas.',
    (3, 'PU'): 'Ajuste de las pruebas (error del script, no del sistema): {u1} (PU-RP-04, 06 y 07), re-ejecutado en {u2}.',
}
NO_FUNCIONALES = {
    1: [('Concurrencia: creación de productos (SKU)', 'RN-PAR · 13.1', ['{e07}: NO CUMPLE (ajuste del script)', '{e08}: CUMPLE', '{of}: CUMPLE']),
        ('Carga: 30 sesiones con volumen', '13.1 Rendimiento', ['{e09}: NO CUMPLE (QA-S1-003)', '{e11}: CUMPLE, p95 631 ms',
                                                             '{e17}: NO CUMPLE (ajuste del script)', '{e18}: CUMPLE, p95 699 ms'])],
    2: [('Concurrencia: ventas del mismo artículo', 'RN-INV-02 · RN-GEN-01', ['{cv}: CUMPLE', '{o1}: CUMPLE', '{of}: CUMPLE']),
        ('Carga: operaciones simultáneas', '13.1 Rendimiento', ['{co}: CUMPLE', '{of}: CUMPLE']),
        ('Carga: historiales de un año, 30 sesiones', '13.1 Rendimiento', ['{o1}: NO CUMPLE (QA-S2-001)', '{of}: CUMPLE, p95 1.803 ms'])],
    3: [('Exportación a Excel de un año', '13.1 Rendimiento · PD-11', ['{xl}: lenta (QA-S3-002)', '{u4}: 5,6 s', '{rep}: 13,3 s → 4,7 s']),
        ('Carga: reportes de un año, 30 sesiones', '13.1 Rendimiento', ['{o1}: p95 por pantalla 3,5 a 5,3 s (QA-S3-001)',
                                                                      '{of}: CUMPLE, p95 1.817 ms (4 pantallas sobre 3 s)']),
        ('Carga: operaciones simultáneas', '13.1 Rendimiento', ['{of}: CUMPLE'])],
}
ALCANCE = {
    1: 'Seguridad y acceso (login, sesiones, bloqueos), roles y permisos, bitácora de auditoría, parametrización (servicios, '
       'productos y categorías) y panel principal.',
    2: 'Servicios (transacciones financieras con tarifa y otros servicios), venta de artículos integrada con inventario, inventario '
       '(entradas, salidas, ajustes, existencias y kárdex), control de duplicados y ajustes del documento funcional v1.2.',
    3: 'Arqueo de caja, PYG mensual (gastos y consolidado), reportes RF-REP-01 a 10, exportación a Excel y resúmenes diarios.',
}
NOMBRE = {'PU': ('PRUEBAS UNITARIAS', 'pruebas unitarias'), 'QA': ('PRUEBAS QA', 'pruebas QA (integración, seguridad, concurrencia y carga)')}


# ------------------------------------------------------------------ documento
class Doc:
    def __init__(self):
        self.doc = docx.Document(PLANTILLA)
        body = self.doc.element.body
        els = list(body)
        m = {'titulo': els[1], 'sub': els[2], 'proy': els[3], 'h': els[4], 'datos': els[5], 'nota': els[13],
             'firmas_t': els[32], 'firmas_p': els[33], 'firmas': els[34]}
        self.M = {k: copy.deepcopy(v) for k, v in m.items()}
        self.modelo_tabla = Table(copy.deepcopy(els[18]), self.doc._body)
        for e in els[1:-1]:
            body.remove(e)
        self.sect = body[-1]

    def p(self, modelo, texto, negrita=None):
        e = copy.deepcopy(self.M[modelo])
        self.sect.addprevious(e)
        par = Paragraph(e, self.doc._body)
        reemplazar_parrafo(par, texto)
        if negrita is not None:
            par.runs[0].bold = negrita
        return par

    def tabla(self, anchos, encabezado, filas):
        t = F.nueva_tabla(self.modelo_tabla, anchos, [('enc', [(x, 1) for x in encabezado], None)] +
                          [('dato', [(str(c), 1) for c in f], None) for f in filas])
        self.sect.addprevious(t)

    def espacio(self):
        e = copy.deepcopy(self.M['nota'])
        for r in e.findall(qn('w:r')):
            e.remove(r)
        self.sect.addprevious(e)

    def datos(self, filas):
        dt = copy.deepcopy(self.M['datos'])
        self.sect.addprevious(dt)
        dt = Table(dt, self.doc._body)
        asegurar_filas(dt, len(filas), encabezado=0)
        for r, (a, b) in zip(dt.rows, filas):
            poner(r.cells[0], a)
            poner(r.cells[1], b)

    def firmas(self):
        for k in ('firmas_t', 'firmas_p', 'firmas'):
            self.sect.addprevious(copy.deepcopy(self.M[k]))


def marcas(n):
    return '    '.join((MARCA if k == n else CAJA) + ' Sprint %d' % k for k in (1, 2, 3))


ANCHO_BIT = [560, 1250, 1250, 2100, 2000, 2195]
CAB_BIT = ['N.º', 'Fecha y hora', 'Tipo', 'Motivo', 'Resultado', 'Acción / incidencia']
ANCHO_VIDA = [900, 900, 700, 2130, 1150, 800, 1000, 1150, 625]
CAB_VIDA = ['Código', 'RF / RN', 'Sev.', 'Falla', 'Detectada', 'Corregida', 'Re-prueba', 'Regresión', 'Evidencia']
ANCHO_RES = [1600, 700, 3700, 1700, 1655]
CAB_RES = ['Requisito', 'Casos', 'Casos que lo prueban', 'Fallas asociadas', 'Estado']


def historial(n, tipo):
    casos = casos_de(n, tipo)
    fallas = PU[n] if tipo == 'PU' else QA[n]
    ejec = [e for e in EJEC[n] if tipo in e[2]]
    cod = {e[0]: 'E%02d' % k for k, e in enumerate(ejec, 1)}
    fmt = lambda s: s.format(**cod)
    val = lambda x: x[tipo] if isinstance(x, dict) else x
    cyc = [(k, m) for k, m in ciclos(n, tipo) if k in cod]
    oficial, final = cyc[0][1], cyc[-1][1]
    titulo, largo = NOMBRE[tipo]
    pref = 'PU' if tipo == 'PU' else 'PI'

    d = Doc()
    d.p('titulo', 'HISTORIAL DE %s – SPRINT %d' % (titulo, n))
    d.p('sub', 'Todas las ejecuciones de las %s del Sprint %d: pruebas iniciales, fallas, correcciones, re-pruebas y regresión' % (largo, n))
    d.p('proy', 'Proyecto: Sistema de Gestión Operativa Multipagos C&G  ·  Contrato del 13/11/2026  ·  DFR v1.2')

    d.p('h', '1. DATOS GENERALES')
    d.datos([
        ('Sprint', marcas(n)),
        ('Alcance', ALCANCE[n]),
        ('Período cubierto', 'Desde %s (primera ejecución) hasta %s (re-prueba final)' % (ejec[0][1][:10], ejec[-1][1][:10])),
        ('Casos del sprint', ('%d pruebas unitarias' % len(casos)) if tipo == 'PU' else
         ('%d pruebas de integración y seguridad, más concurrencia y carga con volumen' % len(casos))),
        ('Ciclos de la matriz', ' · '.join('%s (%s)' % (cod[k], next(e[1] for e in ejec if e[0] == k)) for k, _ in cyc)),
        ('Ambiente', AMBIENTE),
        ('Elaboró', ELABORO),
    ])

    d.p('h', '2. CÓMO LEER LA TRAZABILIDAD')
    d.p('nota', 'Cada requisito del Documento Funcional del sprint (RF, RN, CA o requisito no funcional) se prueba con uno o más casos '
                '(%s-xx-nn). Cada caso se ejecuta en varias fechas (sección 3). Cuando un caso falla, se abre una falla con su evidencia; '
                'se corrige, se re-prueba y queda vigilada por las regresiones posteriores (sección 5). La sección 4 muestra el resultado '
                'de cada caso en cada ciclo y la sección 6 el resumen por requisito.' % pref)
    d.tabla([1700, 1900, 1900, 1900, 1955], ['Requisito', 'Caso de prueba', 'Ejecución', 'Falla', 'Corrección y re-prueba'],
            [['RF · RN · CA', '%s-xx-nn' % pref, 'E01 … E%02d (sección 3)' % len(ejec), '%s-S%d-%s' % (tipo, n, 'Fnn' if tipo == 'PU' else 'nnn'),
              'Re-prueba y regresión (sección 5)']])
    d.espacio()

    d.p('h', '3. BITÁCORA DE EJECUCIONES')
    d.p('nota', 'En orden cronológico. «Oficial» es la ejecución con evidencias guardadas en «5. Pruebas unitarias/Sprint %d/evidencias/». '
                '«Regresión» y «Re-prueba» son re-ejecuciones de los casos de este sprint en fechas posteriores; solo se informa el '
                'resultado de los casos del Sprint %d.' % (n, n))
    filas = []
    for k, fecha, _, tp, motivo, res, acc in ejec:
        res = val(res)
        if res.startswith('REG'):
            ok = sum(1 for i in casos if estado(dict(cyc).get(k, {}), i) == 'OK')
            res = ('Sin fallas: %d de %d casos del sprint aprobados' % (ok, len(casos)) if ok == len(casos)
                   else '%d de %d casos aprobados' % (ok, len(casos))) + res[3:]
        filas.append([cod[k], fecha, val(tp), fmt(val(motivo)), fmt(res), fmt(val(acc))])
    d.tabla(ANCHO_BIT, CAB_BIT, filas)
    d.espacio()

    d.p('h', '4. MATRIZ DE TRAZABILIDAD CASO POR CASO')
    d.p('nota', 'Resultado de cada caso del Sprint %d en cada ciclo (%s). OK = aprobado.' % (n, ', '.join(cod[k] for k, _ in cyc)))
    nc = len(cyc)
    anchos = [900, 3300 + (5 - nc) * 360, 1555 + (5 - nc) * 360] + [720] * nc
    titulo_casos = 'Pruebas unitarias' if tipo == 'PU' else 'Pruebas de integración y seguridad'
    d.p('h', '4.1 %s (%d casos)' % (titulo_casos, len(casos)), negrita=True)
    d.tabla(anchos, ['Caso', 'Descripción', 'Requisito'] + [cod[k] for k, _ in cyc],
            [[i, c['caso'], req_caso(n, tipo, i, c)] + [estado(m, i) for _, m in cyc] for i, c in casos.items()])
    d.espacio()
    if tipo == 'QA':
        d.p('h', '4.2 Pruebas de concurrencia, carga y rendimiento', negrita=True)
        d.tabla([2600, 1700, 5055], ['Prueba', 'Requisito', 'Ejecuciones y resultado'],
                [[a, b, ' · '.join(fmt(x) for x in c)] for a, b, c in NO_FUNCIONALES[n]])
        d.espacio()

    d.p('h', '5. CICLO DE VIDA DE LAS FALLAS')
    d.p('nota', 'Cada falla con su detección, corrección, re-prueba y la regresión que confirma que no volvió. La evidencia (captura antes '
                'y después) está en el informe %s v2 del Sprint %d.' % ('PU-01' if tipo == 'PU' else 'QA-01', n))
    filas = []
    for f in fallas:
        det, cor, rep, reg = [fmt(x) for x in VIDA[f['codigo']]]
        txt = f['falla'].split('. ')[0].rstrip('.')
        if len(txt) > 140:
            txt = txt[:140].rsplit(' ', 1)[0].rstrip(',;:') + ' …'
        filas.append([f['codigo'], f['rfrn'], f['severidad'], txt, det, cor, rep, reg, f['ev']])
    d.tabla(ANCHO_VIDA, CAB_VIDA, filas)
    d.espacio()
    if (n, tipo) in AJUSTES:
        d.p('nota', fmt(AJUSTES[(n, tipo)]))

    d.p('h', '6. RESUMEN POR REQUISITO')
    reqs = {}
    for i, c in casos.items():
        for r in [x.strip() for x in req_caso(n, tipo, i, c).split('·') if x.strip()] or ['—']:
            reqs.setdefault(r, []).append(i)
    inc = {}
    for f in fallas:
        for r in [x.strip() for x in f['rfrn'].split('·')]:
            inc.setdefault(r, []).append(f['codigo'])
    filas = []
    for r in sorted(reqs, key=lambda x: (not x.startswith('CA'), not x.startswith('RN'), not x.startswith('RF'), x)):
        cs = reqs[r]
        todos = all(estado(oficial, k) == 'OK' and estado(final, k) == 'OK' for k in cs)
        filas.append([r, len(cs), ', '.join(cs[:8]) + (' …' if len(cs) > 8 else ''), ', '.join(inc.get(r, [])) or '—',
                      'Cumple' if todos else 'Revisar'])
    d.tabla(ANCHO_RES, CAB_RES, filas)
    d.espacio()

    d.p('h', '7. CONCLUSIÓN')
    todos = all(estado(m, i) == 'OK' for _, m in cyc for i in casos)
    txt = ('Los %d casos de %s del Sprint %d se aprobaron en la ejecución oficial y en %s, sin ninguna falla. ' % (
        len(casos), 'prueba unitaria' if tipo == 'PU' else 'integración y seguridad', n,
        'las %d re-ejecuciones posteriores' % (nc - 1)) if todos else 'Hay casos con falla en algún ciclo: ver sección 4. ')
    txt += 'Las %d fallas del sprint se corrigieron y se re-probaron.' % len(fallas)
    if n == 1 and tipo == 'QA':
        txt += ' La única que reapareció (QA-S1-007, por el cambio de diseño) se reabrió como QA-S1-008 y quedó corregida el 23/11/2026.'
    if n == 3 and tipo == 'QA':
        txt += (' Queda una observación abierta de QA-S3-001: con 30 sesiones, 4 pantallas de un año siguen sobre 3 s en p95 por pantalla; '
                'el promedio general cumple. Se volverá a medir en el ambiente UAT.')
    txt += ' Pendiente: recorrido UAT del Sprint %d con El Contratante.' % n
    d.p('nota', txt)
    d.firmas()

    carpeta = '5. Pruebas unitarias' if tipo == 'PU' else '6. Pruebas QAs'
    nombre = 'Historial_Pruebas_%s_Sprint%d_Multipagos_CyG.docx' % ('Unitarias' if tipo == 'PU' else 'QA', n)
    F.guardar(d.doc, os.path.join(RAIZ, carpeta, 'Sprint %d' % n, nombre))


def formato(tipo):
    titulo, largo = NOMBRE[tipo]
    cod = 'PU-02' if tipo == 'PU' else 'QA-02'
    pref = 'PU' if tipo == 'PU' else 'PI'
    linea = '_' * 70
    d = Doc()
    d.p('titulo', 'FORMATO %s – HISTORIAL DE %s POR SPRINT' % (cod, titulo))
    d.p('sub', 'Un historial independiente por sprint. Solo se registran los casos, requisitos y fallas del sprint que se informa.')
    d.p('proy', 'Proyecto: Sistema de Gestión Operativa Multipagos C&G  ·  Contrato del 13/11/2026  ·  DFR v1.2')

    d.p('h', '1. DATOS GENERALES')
    d.datos([('Sprint', marcas(0)), ('Alcance', ''), ('Período cubierto', 'Desde __/__/____ hasta __/__/____'),
             ('Casos del sprint', ''), ('Ciclos de la matriz', ''), ('Ambiente', ''), ('Elaboró', '')])

    d.p('h', '2. CÓMO LEER LA TRAZABILIDAD')
    d.p('nota', 'Requisito del sprint (RF, RN, CA o requisito no funcional) → caso de prueba (%s-xx-nn) → ejecución (E01, E02…) → falla '
                '(%s-S<sprint>-%s) → corrección → re-prueba → regresión. No registre casos ni fallas de otros sprints.'
          % (pref, tipo, 'Fnn' if tipo == 'PU' else 'nnn'))
    d.espacio()

    d.p('h', '3. BITÁCORA DE EJECUCIONES')
    d.p('nota', 'Todas las ejecuciones del sprint en orden cronológico, incluidas las que fallaron por un error del script de prueba '
                '(anótelas como «ajuste del script»). Tipo: %s, Oficial, Regresión o Re-prueba.' %
          ('Unitaria' if tipo == 'PU' else 'Integración, Navegador, Concurrencia, Carga'))
    d.tabla(ANCHO_BIT, CAB_BIT, [['E%02d' % k, '__/__/____ __:__', '', '', '', ''] for k in range(1, 7)])
    d.espacio()

    d.p('h', '4. MATRIZ DE TRAZABILIDAD CASO POR CASO')
    d.p('nota', 'Una fila por caso del sprint y una columna por ciclo (oficial, regresiones y re-pruebas). OK = aprobado; Falla = no aprobado.')
    d.tabla([900, 3300, 1555, 720, 720, 720, 720, 720], ['Caso', 'Descripción', 'Requisito', 'E__', 'E__', 'E__', 'E__', 'E__'],
            [['%s-__-__' % pref, '', '', '', '', '', '', ''] for _ in range(5)])
    d.espacio()
    if tipo == 'QA':
        d.p('h', '4.2 Pruebas de concurrencia, carga y rendimiento', negrita=True)
        d.tabla([2600, 1700, 5055], ['Prueba', 'Requisito', 'Ejecuciones y resultado'], [['', '', ''] for _ in range(3)])
        d.espacio()

    d.p('h', '5. CICLO DE VIDA DE LAS FALLAS')
    d.p('nota', 'Una fila por falla del sprint. La evidencia (captura antes y después) va en el informe %s v2 del mismo sprint.'
          % ('PU-01' if tipo == 'PU' else 'QA-01'))
    d.tabla(ANCHO_VIDA, CAB_VIDA, [['%s-S_-%s' % (tipo, 'F0%d' % k if tipo == 'PU' else '00%d' % k), '', '', '', '', '', '', '', 'EV-0%d' % k]
                                   for k in range(1, 4)])
    d.espacio()

    d.p('h', '6. RESUMEN POR REQUISITO')
    d.tabla(ANCHO_RES, CAB_RES, [['', '', '', '', '☐ Cumple  ☐ Revisar'] for _ in range(4)])
    d.espacio()

    d.p('h', '7. CONCLUSIÓN')
    d.p('nota', linea)
    d.p('nota', linea)
    d.firmas()
    carpeta = '5. Pruebas unitarias' if tipo == 'PU' else '6. Pruebas QAs'
    nombre = 'Formato_%s_Historial_%s_por_Sprint_Multipagos_CyG.docx' % (cod, 'Pruebas_Unitarias' if tipo == 'PU' else 'Pruebas_QA')
    F.guardar(d.doc, os.path.join(RAIZ, carpeta, nombre))


if __name__ == '__main__':
    formato('PU')
    formato('QA')
    if 'formatos' not in sys.argv:
        for n in (1, 2, 3):
            for t in ('PU', 'QA'):
                historial(n, t)
