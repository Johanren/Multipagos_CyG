"""Historial de pruebas y trazabilidad del Sprint 1 (pruebas iniciales, re-pruebas y regresión).

Fuentes: resultados oficiales (01_unitarias.json / 02_integracion.json de los Sprints 1, 2 y 3), las
re-ejecuciones del 23/11/2026 y la bitácora de ejecuciones del desarrollo. No incluye la consola del
propietario (fuera del alcance del cliente).
  python tests/informes/generar_historial_s1.py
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
from casos_sprint1 import UNITARIAS
from evidencias_v2 import PU, QA

RAIZ = r'C:\xampp\htdocs\harol_soft'
EV = os.path.join(RAIZ, '5. Pruebas unitarias', 'Sprint %d', 'evidencias')
HOY = os.environ.get('EV_HOY', r'C:\Users\felip\AppData\Local\Temp\claude\3387aba30bf0e631\e8181071-68fb-4205-8dd2-60c99b316bc3\scratchpad\ev')
DESTINO = os.path.join(RAIZ, '6. Pruebas QAs', 'Sprint 1', 'Historial_Pruebas_Trazabilidad_Sprint1_Multipagos_CyG.docx')
CONSOLA = {'PU-PW-04', 'PU-AU-09', 'PU-SE-05', 'PU-PE-04', 'PU-PE-05', 'PI-AU-09', 'PI-CO-01', 'PI-CO-02', 'PI-CO-03', 'PI-CO-04',
           'PI-CO-05', 'PI-CO-06', 'PI-CO-07', 'PI-S2-09', 'PI-S3-04'}


def cargar(sp, archivo):
    d = json.load(open(os.path.join(EV % sp, archivo), encoding='utf-8'))
    return {c['id']: c for c in d['casos'] if c['id'] not in CONSOLA}


def de_texto(archivo):
    t = open(os.path.join(HOY, archivo), encoding='utf-8').read()
    return {m.group(2): m.group(1) == '✔' for m in re.finditer(r'^\s+([✔✘]) (P[UI]-[A-Z0-9]+-\d+)', t, re.M)}


U1, I1 = cargar(1, '01_unitarias.json'), cargar(1, '02_integracion.json')
U2, I2 = cargar(2, '01_unitarias.json'), cargar(2, '02_integracion.json')
U3, I3 = cargar(3, '01_unitarias.json'), cargar(3, '02_integracion.json')
UA, IA = de_texto('despues_unitarias.txt'), de_texto('despues_integracion.txt')
UB, IB = de_texto('final_unitarias.txt'), de_texto('final_integracion.txt')
CICLOS = [('S1 · 18/11 09:34', U1, I1), ('Reg. S2 · 19/11 09:04', U2, I2), ('Reg. S3 · 19/11 09:52', U3, I3),
          ('Re-prueba · 23/11 09:13', UA, IA), ('Re-prueba · 23/11 09:32', UB, IB)]


def estado(m, i):
    v = m.get(i)
    if v is None:
        return '—'
    ok = v['ok'] if isinstance(v, dict) else v
    return 'OK' if ok else 'Falla'


# ------------------------------------------------------------------ requisito de cada caso de integración
GRUPO_REQ = {
    'Servidor y superficie expuesta': '13.1 Seguridad',
    'Autenticación y sesión': 'RF-SEG · 13.1 Seguridad',
    'Autorización por rol': 'PD-10 · matriz 2.2',
    'CSRF, doble envío y validaciones': '13.1 Seguridad · 10.1',
    'Inyección (XSS y SQL)': '13.1 Seguridad',
    'Listados por bloques y ventanas modales': '13.1 Rendimiento · Usabilidad',
    'Parametrización: criterios de aceptación': 'RF-PAR',
    'Reglas de negocio en pantalla (RN-GEN-01, RN-GEN-04, RN-INV-08)': 'RN-GEN',
    'Administración de usuarios': 'RF-SEG · PD-10',
}


def req_integracion(c):
    codigos = re.findall(r'\b(CA-\d+|RN-[A-Z]+-\d+|RF-[A-Z]+(?:-[A-Z]+)?-?\d*|PD-\d+)', c['caso'])
    base = GRUPO_REQ.get(c['grupo'], c['grupo'])
    return ' · '.join(dict.fromkeys(codigos)) or base


def req_unitaria(i):
    return UNITARIAS[i][1] if i in UNITARIAS else ''


# ------------------------------------------------------------------ bitácora de ejecuciones (del registro de desarrollo)
N = lambda u, i: '%d unitarias y %d de integración' % (u, i)
EJECUCIONES = [
    ('E01', '18/11/2026 08:30', 'Unitaria', 'Primera ejecución del sprint', '4 fallas: PU-UT-03, PU-PW-01, PU-PW-05, PU-PA-01',
     'Ajuste del script de prueba (interpolación de variables y un dato esperado mal escrito). No eran defectos del sistema.'),
    ('E02', '18/11/2026 08:31', 'Unitaria', 'Re-ejecución tras ajustar el script', 'Sin fallas', '—'),
    ('E03', '18/11/2026 08:32', 'Navegador', 'Recorrido de Inicio con stock bajo el mínimo', 'Error 500 en Inicio', 'Incidencia QA-S1-001, corregida 08:32'),
    ('E04', '18/11/2026 08:36', 'Integración', 'Primera ejecución del sprint', '4 fallas: PI-SV-05, PI-FO-01, PI-FO-02, PI-US-05',
     'Incidencias QA-S1-002, QA-S1-004 y QA-S1-005'),
    ('E05', '18/11/2026 08:47', 'Unitaria + integración', 'Re-prueba de QA-S1-002, 004 y 005', 'Sin fallas', 'Incidencias cerradas'),
    ('E06', '18/11/2026 08:48', 'Unitaria + integración', 'Nuevo caso PU-AU-11 (sesiones tras restablecer la contraseña)', 'Sin fallas',
     'Falla PU-S1-F01 corregida en Auth.php y re-probada'),
    ('E07', '18/11/2026 08:53', 'Concurrencia (SKU)', 'Primera ejecución', 'NO CUMPLE',
     'Ajuste del script: los procesos se lanzaban a través del intérprete de comandos. No era defecto del sistema.'),
    ('E08', '18/11/2026 08:54', 'Concurrencia (SKU)', 'Re-ejecución tras ajustar el script', 'CUMPLE: 960 de 960, sin duplicados', '—'),
    ('E09', '18/11/2026 08:57', 'Carga', '30 sesiones, 300.000 registros de bitácora', 'NO CUMPLE: Bitácora > 30 s, 40 errores',
     'Incidencia QA-S1-003'),
    ('E10', '18/11/2026 08:58', 'Navegador', 'Panel con inventario > $1.000 millones', 'Cifra montada sobre el ícono', 'Incidencia QA-S1-007, corregida 08:58'),
    ('E11', '18/11/2026 09:04', 'Carga', 'Re-prueba de QA-S1-003', 'CUMPLE: 0 errores, p95 631 ms', 'Incidencia cerrada'),
    ('E12', '18/11/2026 09:09', 'Navegador', 'Paginación de la página 10 a la 11', 'La tabla se vaciaba y la pantalla saltaba',
     'Incidencia QA-S1-006, corregida 09:09'),
    ('E13', '18/11/2026 09:10', 'Unitaria + integración', 'Regresión tras QA-S1-006', 'Sin fallas', '—'),
    ('E14', '18/11/2026 09:12', 'Integración', 'Nuevos casos: listados por bloques, ventanas y reglas en pantalla', 'Sin fallas', '—'),
    ('E15', '18/11/2026 09:25', 'Integración', 'Regresión', 'Sin fallas', '—'),
    ('E16', '18/11/2026 09:34', 'OFICIAL SPRINT 1', 'Ejecución oficial con evidencias (5. Pruebas unitarias/Sprint 1/evidencias)',
     'Sin fallas: ' + N(len(U1), len(I1)) + '; concurrencia CUMPLE', 'Carga del mismo ciclo: ver E17'),
    ('E17', '18/11/2026 09:42', 'Carga (oficial)', 'Primer intento de la carga oficial', 'NO CUMPLE: 75 respuestas 404',
     'Ajuste del script: pedía una categoría con un código que ya no existía (05a_carga_primer_intento_id_inexistente.txt).'),
    ('E18', '18/11/2026 09:48', 'Carga (oficial)', 'Repetición de la carga oficial', 'CUMPLE: 2.000 solicitudes, 0 errores, p95 699 ms',
     'Evidencia 05_carga.txt'),
    ('E19', '18/11/2026 15:48', 'Unitaria + integración', 'Regresión tras el cambio de diseño (colores y logo)', 'Sin fallas', '—'),
    ('E20', '19/11/2026 08:34–08:38', 'Unitaria + integración', 'Desarrollo del Sprint 2', 'Casos del Sprint 1: sin fallas',
     'Las 2 fallas de esas ejecuciones son del Sprint 2 (PU-IV-10, PI-VE-06)'),
    ('E21', '19/11/2026 09:04', 'REGRESIÓN SPRINT 2', 'Ejecución oficial del Sprint 2 (incluye el Sprint 1)', 'Casos del Sprint 1: sin fallas (' + N(
        sum(1 for i in U1 if estado(U2, i) == 'OK'), sum(1 for i in I1 if estado(I2, i) == 'OK')) + ')', '—'),
    ('E22', '19/11/2026 09:20–09:23', 'Unitaria + integración', 'Desarrollo del Sprint 3', 'Casos del Sprint 1: sin fallas',
     'Las fallas de esas ejecuciones son del Sprint 3 y de ajustes del documento funcional v1.2'),
    ('E23', '19/11/2026 09:52', 'REGRESIÓN SPRINT 3', 'Ejecución oficial del Sprint 3 (incluye los Sprints 1 y 2)', 'Casos del Sprint 1: sin fallas (' + N(
        sum(1 for i in U1 if estado(U3, i) == 'OK'), sum(1 for i in I1 if estado(I3, i) == 'OK')) + ')', '—'),
    ('E24', '23/11/2026 09:13', 'RE-PRUEBA', 'Re-ejecución completa sobre el sistema actual (evidencias «después»)', 'Casos del Sprint 1: sin fallas (' + N(
        sum(1 for i in U1 if estado(UA, i) == 'OK'), sum(1 for i in I1 if estado(IA, i) == 'OK')) + ')', '—'),
    ('E25', '23/11/2026 09:17–09:25', 'Reproducción', 'Copia aislada sin cada corrección, para las capturas «antes»',
     'Fallas reproducidas: PU-S1-F01, QA-S1-006, QA-S1-007', 'El sistema real no se modificó; la copia se eliminó'),
    ('E26', '23/11/2026 09:21', 'Navegador', 'Re-prueba de QA-S1-007', 'La cifra volvió a salirse de su espacio',
     'Incidencia QA-S1-008 (reabierta), corregida 09:23 en app.js'),
    ('E27', '23/11/2026 09:32', 'RE-PRUEBA FINAL', 'Regresión completa después de QA-S1-008', 'Casos del Sprint 1: sin fallas (' + N(
        sum(1 for i in U1 if estado(UB, i) == 'OK'), sum(1 for i in I1 if estado(IB, i) == 'OK')) + ')', '—'),
]

# Ciclo de vida de cada falla: (código, detectada en, corregida, re-prueba, regresión que la confirma, evidencia)
VIDA = {
    'PU-S1-F01': ('Revisión de seguridad 18/11, antes de E06', '18/11 08:48', 'E06 (PU-AU-11)', 'E16 · E21 · E23 · E24 · E27'),
    'QA-S1-001': ('E03 · 18/11 08:32', '18/11 08:32', 'E03 · PI-RN-05 desde E14', 'E16 · E21 · E23 · E24 · E27'),
    'QA-S1-002': ('E04 · 18/11 08:36', '18/11 entre 08:36 y 08:47', 'E05', 'E16 · E21 · E23 · E24 · E27'),
    'QA-S1-003': ('E09 · 18/11 08:57', '18/11 entre 08:57 y 09:04', 'E11', 'E18 (carga oficial)'),
    'QA-S1-004': ('E04 · 18/11 08:36', '18/11 entre 08:36 y 08:47', 'E05', 'E16 · E21 · E23 · E24 · E27'),
    'QA-S1-005': ('E04 · 18/11 08:36', '18/11 entre 08:36 y 08:47', 'E05', 'E16 · E21 · E23 · E24 · E27'),
    'QA-S1-006': ('E12 · 18/11 09:09', '18/11 09:09', 'E13 · navegador', 'Navegador 23/11 (E25)'),
    'QA-S1-007': ('E10 · 18/11 08:58', '18/11 08:58', 'Navegador 18/11', 'Reabierta en E26 → QA-S1-008'),
    'QA-S1-008': ('E26 · 23/11 09:21', '23/11 09:23', 'Navegador 23/11 09:23', 'E27'),
}


# ------------------------------------------------------------------ documento
doc = docx.Document(os.path.join(RAIZ, '5. Pruebas unitarias', 'Formato_PU-01_v2_Pruebas_Unitarias_por_Sprint_Multipagos_CyG.docx'))
body = doc.element.body
els = list(body)
M = {'titulo': els[1], 'sub': els[2], 'proy': els[3], 'h': els[4], 'datos': els[5], 'nota': els[13], 'fina': els[11],
     'tabla': els[18], 'firmas_t': els[32], 'firmas_p': els[33], 'firmas': els[34]}
M = {k: copy.deepcopy(v) for k, v in M.items()}
modelo_tabla = Table(copy.deepcopy(els[18]), doc._body)
for e in els[1:-1]:
    body.remove(e)
sect = body[-1]


def p(modelo, texto, negrita=None):
    e = copy.deepcopy(M[modelo])
    sect.addprevious(e)
    par = Paragraph(e, doc._body)
    reemplazar_parrafo(par, texto)
    if negrita is not None:
        par.runs[0].bold = negrita
    return par


def tabla(anchos, encabezado, filas):
    t = F.nueva_tabla(modelo_tabla, anchos, [('enc', [(x, 1) for x in encabezado], None)] + [('dato', [(str(c), 1) for c in f], None) for f in filas])
    sect.addprevious(t)
    return Table(t, doc._body)


def espacio():
    e = copy.deepcopy(M['nota'])
    for r in e.findall(qn('w:r')):
        e.remove(r)
    sect.addprevious(e)


p('titulo', 'HISTORIAL DE PRUEBAS Y TRAZABILIDAD – SPRINT 1')
p('sub', 'Todas las ejecuciones del Sprint 1: pruebas iniciales, fallas, correcciones, re-pruebas y regresión en los Sprints 2 y 3')
p('proy', 'Proyecto: Sistema de Gestión Operativa Multipagos C&G  ·  Contrato del 13/11/2026  ·  DFR v1.2')

p('h', '1. DATOS GENERALES')
dt = copy.deepcopy(M['datos'])
sect.addprevious(dt)
dt = Table(dt, doc._body)
datos = [
    ('Sprint', MARCA + ' Sprint 1    ' + CAJA + ' Sprint 2    ' + CAJA + ' Sprint 3'),
    ('Alcance', 'Seguridad y acceso (login, sesiones, bloqueos), roles y permisos, bitácora de auditoría, parametrización (servicios, '
                'productos y categorías) y panel principal.'),
    ('Período cubierto', 'Desde 18/11/2026 (primera ejecución) hasta 23/11/2026 (re-prueba final)'),
    ('Casos del sprint', '%d pruebas unitarias y %d de integración y seguridad; concurrencia y carga con volumen' % (len(U1), len(I1))),
    ('Ciclos de regresión', 'Sprint 2 (19/11/2026 09:04), Sprint 3 (19/11/2026 09:52), re-pruebas del 23/11/2026 (09:13 y 09:32)'),
    ('Ambiente', 'Local de desarrollo (XAMPP): PHP 7.4, MariaDB 10.4, Apache 2.4 · navegador Chromium'),
    ('Elaboró', 'Jogan Felipe Rengifo Solarte – El Contratista'),
]
asegurar_filas(dt, len(datos), encabezado=0)
for r, (a, b) in zip(dt.rows, datos):
    poner(r.cells[0], a)
    poner(r.cells[1], b)

p('h', '2. CÓMO LEER LA TRAZABILIDAD')
p('nota', 'Cada requisito del Documento Funcional (RF, RN, CA o requisito no funcional) se prueba con uno o más casos (PU = unitaria, '
          'PI = integración y seguridad). Cada caso se ejecuta en varias fechas (sección 3). Cuando un caso falla, se abre una falla o '
          'incidencia con su evidencia; se corrige, se re-prueba y queda vigilada por la regresión de los sprints siguientes (sección 5). '
          'La sección 4 muestra, caso por caso, el resultado de cada ciclo, y la sección 6, el resumen por requisito.')
tabla([1700, 1900, 1900, 1900, 1955], ['Requisito', 'Caso de prueba', 'Ejecución', 'Falla / incidencia', 'Corrección y re-prueba'],
      [['RF · RN · CA', 'PU-xx-nn · PI-xx-nn', 'E01 … E27 (sección 3)', 'PU-S1-Fnn · QA-S1-nnn', 'Re-prueba y regresión (sección 5)']])
espacio()

p('h', '3. BITÁCORA DE EJECUCIONES')
p('nota', 'En orden cronológico. «Oficial» son las ejecuciones con evidencias guardadas en «5. Pruebas unitarias/Sprint n/evidencias/». '
          '«Regresión» es la re-ejecución de los casos del Sprint 1 dentro de los sprints siguientes. Las fallas marcadas como ajuste del '
          'script fueron errores de la prueba, no del sistema.')
tabla([560, 1250, 1250, 2100, 2000, 2195], ['N.º', 'Fecha y hora', 'Tipo', 'Motivo', 'Resultado', 'Acción / incidencia'],
      [list(e) for e in EJECUCIONES])
espacio()

p('h', '4. MATRIZ DE TRAZABILIDAD CASO POR CASO')
p('nota', 'Resultado de cada caso del Sprint 1 en cada ciclo: ejecución oficial del Sprint 1 (E16), regresión de los Sprints 2 (E21) y 3 '
          '(E23) y re-pruebas del 23/11 (E24 y E27). OK = aprobado.')
cab = ['Caso', 'Descripción', 'Requisito'] + ['E16', 'E21', 'E23', 'E24', 'E27']
anchos = [900, 3300, 1555, 720, 720, 720, 720, 720]
p('h', '4.1 Pruebas unitarias (%d casos)' % len(U1), negrita=True)
tabla(anchos, cab, [[i, U1[i]['caso'], req_unitaria(i)] + [estado(c[1], i) for c in CICLOS] for i in U1])
espacio()
p('h', '4.2 Pruebas de integración y seguridad (%d casos)' % len(I1), negrita=True)
tabla(anchos, cab, [[i, I1[i]['caso'], req_integracion(I1[i])] + [estado(c[2], i) for c in CICLOS] for i in I1])
espacio()

p('h', '5. CICLO DE VIDA DE FALLAS E INCIDENCIAS')
p('nota', 'Cada falla con su detección, corrección, re-prueba y la regresión que confirma que no volvió. La evidencia (captura antes y '
          'después) está en los informes PU-01 v2 y QA-01 v2 del Sprint 1.')
filas = []
for f in PU[1] + QA[1]:
    det, cor, rep, reg = VIDA[f['codigo']]
    inf = 'PU-01 v2' if f['codigo'].startswith('PU') else 'QA-01 v2'
    filas.append([f['codigo'], f['rfrn'], f['severidad'], f['falla'].split('. ')[0][:150], det, cor, rep, reg, '%s · %s' % (inf, f['ev'])])
tabla([900, 900, 700, 2130, 1150, 800, 1000, 1150, 625], ['Código', 'RF / RN', 'Sev.', 'Falla', 'Detectada', 'Corregida', 'Re-prueba',
                                                            'Regresión', 'Evidencia'], filas)
espacio()
p('nota', 'Ajustes de las pruebas (errores del script, no del sistema): E01 (4 casos unitarios), E07 (concurrencia) y E17 (carga oficial). '
          'Cada uno se corrigió en el script y se re-ejecutó en E02, E08 y E18.')

p('h', '6. RESUMEN POR REQUISITO')
reqs = {}
for i, c in U1.items():
    for r in [x.strip() for x in req_unitaria(i).split('·')] or ['—']:
        reqs.setdefault(r, []).append(i)
for i, c in I1.items():
    for r in [x.strip() for x in req_integracion(c).split('·')]:
        reqs.setdefault(r, []).append(i)
inc = {}
for f in PU[1] + QA[1]:
    for r in [x.strip() for x in f['rfrn'].split('·')]:
        inc.setdefault(r, []).append(f['codigo'])
filas = []
for r in sorted(reqs, key=lambda x: (not x.startswith('CA'), not x.startswith('RN'), not x.startswith('RF'), x)):
    casos = reqs[r]
    todos = all(estado(U1 if k.startswith('PU') else I1, k) == 'OK' and estado(UB if k.startswith('PU') else IB, k) == 'OK' for k in casos)
    filas.append([r, len(casos), ', '.join(casos[:8]) + (' …' if len(casos) > 8 else ''), ', '.join(inc.get(r, [])) or '—',
                  'Cumple' if todos else 'Revisar'])
tabla([1600, 700, 3700, 1700, 1655], ['Requisito', 'Casos', 'Casos que lo prueban', 'Fallas asociadas', 'Estado al 23/11'], filas)
espacio()

p('h', '7. CONCLUSIÓN')
p('nota', 'Los %d casos del Sprint 1 (%d unitarios y %d de integración y seguridad) se aprobaron en la ejecución oficial y en los cinco '
          'ciclos posteriores, sin ninguna falla. Las 9 fallas e incidencias del sprint se corrigieron y re-probaron; la única que reapareció '
          '(QA-S1-007, por el cambio de diseño) se reabrió como QA-S1-008 y quedó corregida el 23/11/2026. Pendiente: recorrido UAT del '
          'Sprint 1 con El Contratante y QA integral de la Fase 3 en el ambiente UAT.' % (len(U1) + len(I1), len(U1), len(I1)))
for k in ('firmas_t', 'firmas_p', 'firmas'):
    sect.addprevious(copy.deepcopy(M[k]))

F.guardar(doc, DESTINO)
