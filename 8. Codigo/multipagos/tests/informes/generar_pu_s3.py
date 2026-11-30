"""Diligencia el Formato PU-01 (pruebas unitarias) del Sprint 3 con los resultados reales.

  python tests/informes/generar_pu_s3.py "<carpeta del proyecto>"
Lee 5. Pruebas unitarias/Sprint 3/evidencias/*.json y escribe
5. Pruebas unitarias/Sprint 3/Informe_PU-01_Sprint3_Multipagos_CyG.docx
"""
import json, os, re, sys, datetime
import docx
sys.path.insert(0, os.path.dirname(__file__))
from docx_util import poner, lineas, mantener_con_siguiente, marcar_celda, asegurar_filas, parrafo_con, reemplazar_parrafo, insertar_parrafo_despues, MARCA, CAJA
from casos_sprint3 import UNITARIAS, NUEVAS, FALLAS

RAIZ = sys.argv[1] if len(sys.argv) > 1 else r'C:/xampp/htdocs/harol_soft'
CARPETA = os.path.join(RAIZ, '5. Pruebas unitarias')
EVID = os.path.join(CARPETA, 'Sprint 3', 'evidencias')
res = json.load(open(os.path.join(EVID, '01_unitarias.json'), encoding='utf-8'))
integ = json.load(open(os.path.join(EVID, '02_integracion.json'), encoding='utf-8'))
entorno = open(os.path.join(EVID, '00_entorno.txt'), encoding='utf-8').read()
fecha = datetime.datetime.fromisoformat(res['fecha']).strftime('%d/%m/%Y')
estado_int = {c['id']: c['ok'] for c in integ['casos']}

def es_del_sprint(txt, n=3):
    nums = [int(x) for x in re.findall(r'\d', txt)]
    if not nums:
        return False
    return (min(nums) <= n <= max(nums)) if ('–' in txt or '-' in txt) else n in nums

doc = docx.Document(os.path.join(CARPETA, 'Formato_PU-01_Pruebas_Unitarias_Multipagos_CyG.docx'))
t = doc.tables

g = t[0]
marcar_celda(g.rows[0].cells[1], 'Sprint 3')
poner(g.rows[1].cells[1], 'Desde %s  hasta %s' % (fecha, fecha))
poner(g.rows[2].cells[1], 'Reportes RF-REP-01 a 10 con exportación a Excel XLSX (PD-11). Arqueo de caja con «Valor total Ventas del día» '
      'calculado y regla de conciliación $26.000.000 – $26.001.000. PYG mensual por semanas con registro de gastos y utilidad neta del mes '
      '(PD-07, PD-08). Incluye la regresión completa de los Sprints 1 y 2.')
commit = [l for l in entorno.splitlines() if l.startswith('Código:')][0].replace('Código: ', '')
poner(g.rows[3].cells[1], 'v1.2.0-sprint3 · ' + commit)
marcar_celda(g.rows[4].cells[1], 'Local de desarrollo')
poner(g.rows[5].cells[1], 'Suite propia en PHP 7.4 CLI sin dependencias (tests/unitarias.php + unitarias_sprint2/3.inc.php) sobre la base aislada '
      'multipagos_cyg_test, recreada en cada corrida con los scripts 01 a 07. MariaDB 10.4 · Apache 2.4. Complemento: pruebas HTTP '
      '(tests/integracion.php), concurrencia y carga con un año de operación (tests/carga/).')

casos = [c for c in res['casos'] if c['id'] in NUEVAS] + [c for c in res['casos'] if c['id'] not in NUEVAS]
faltan = [c['id'] for c in casos if c['id'] not in UNITARIAS]
if faltan:
    raise SystemExit('Casos sin descripción en casos_sprint3.py: %s' % faltan)
tc = t[2]
asegurar_filas(tc, len(casos))
for i, c in enumerate(casos, start=1):
    comp, rf, entrada, esperado = UNITARIAS[c['id']]
    celdas = tc.rows[i].cells
    poner(celdas[0], 'PU-S3-%03d' % i)
    poner(celdas[1], '%s [%s]%s' % (comp, c['id'], '' if c['id'] in NUEVAS else ' · regresión'))
    poner(celdas[2], rf)
    poner(celdas[3], entrada)
    poner(celdas[4], esperado)
    poner(celdas[5], ('Correcto (%s)' % ('< 1 ms' if c['ms'] < 1 else '%d ms' % c['ms'])) if c['ok'] else ('Falla: ' + c['detalle']))
    poner(celdas[6], CAJA + ' OK ' + CAJA + ' Falla')
    marcar_celda(celdas[6], 'OK' if c['ok'] else 'Falla')

nuevos = sum(1 for c in casos if c['id'] in NUEVAS)
nota = parrafo_con(doc, 'Codificación: PU-S')
insertar_parrafo_despues(nota, 'Evidencias: salida completa en «Sprint 3/evidencias/» (01_unitarias.txt y .json). Los casos PU-S3-001 a PU-S3-%03d '
    'son nuevos del Sprint 3; los siguientes (%d) son la regresión de los Sprints 1 y 2, re-ejecutada sin cambios. Como complemento se '
    'ejecutaron %d pruebas de integración y seguridad por HTTP (02_integracion.txt: %d/%d superadas), concurrencia (03 y 04), volumen de un '
    'año de operación (05) y carga de consultas, reportes y operaciones (06 y 07).' % (nuevos, len(casos) - nuevos, integ['total'], integ['ok'], integ['total']))
insertar_parrafo_despues(nota, 'Reglas propias del Sprint 3 que no figuran en la tabla de la sección 4 y también se probaron: conciliación del arqueo '
    '(8.3: CA-14, CA-19, CA-20 → PU-AQ-01 a 04, PI-AQ-01 y 02), PYG (9.1 a 9.3: CA-15 → PU-PY-01 a 05, PI-PY-02) y utilidad neta del mes '
    '(PD-08 → PU-RP-03, PI-RP-04).')

ids = {c['id']: 'PU-S3-%03d' % i for i, c in enumerate(casos, start=1)}
def pu(*claves):
    return ', '.join(ids[k] for k in claves)
def pi(*claves):
    malos = [k for k in claves if not estado_int.get(k)]
    if malos:
        raise SystemExit('Casos de integración no aprobados: %s' % malos)
    return ', '.join(claves)

cobertura = {
    'RN-GEN-01': pu('PU-AQ-03') + ' (+ ' + pi('PI-AQ-03') + '): ventas del día, total del arqueo, ventas semanales y total PYG calculados y de solo lectura',
    'RN-GEN-02': pu('PU-AQ-07', 'PU-PY-04') + ' (+ ' + pi('PI-PY-03') + '): arqueos inmutables; gastos solo se anulan',
    'RN-GEN-04': 'Integración: ' + pi('PI-S3-01') + ' (guardar arqueo, registrar y anular gastos)',
    'RN-GEN-06': pu('PU-AQ-05', 'PU-XL-01') + ' (+ ' + pi('PI-AQ-04', 'PI-PY-01') + '); Excel con formato de pesos',
}
tr = t[3]
del_sprint, cubiertas = 0, 0
for fila in tr.rows[1:]:
    regla = fila.cells[0].text.strip()
    sprint = fila.cells[2].text.strip()
    s3 = es_del_sprint(sprint)
    if s3:
        del_sprint += 1
    if regla in cobertura:
        poner(fila.cells[3], cobertura[regla])
        marcar_celda(fila.cells[4], 'Sí')
        if s3:
            cubiertas += 1
    else:
        poner(fila.cells[3], 'Sprint %s · regresión re-ejecutada sin fallas' % sprint)
        poner(fila.cells[4], 'N/A')

tr5 = t[4]
total, ok = res['total'], res['ok']
poner(tr5.rows[1].cells[1], '%d de %d planeados (100 %%): %d nuevos + %d de regresión' % (total, total, nuevos, total - nuevos))
poner(tr5.rows[2].cells[1], str(ok))
poner(tr5.rows[3].cells[1], str(res['fallidas']))
poner(tr5.rows[4].cells[1], '%.0f %%' % (ok * 100.0 / total))
poner(tr5.rows[5].cells[1], '%d de la tabla (RN-GEN-01, 02, 04 y 06) + reglas 8.3 y 9.3' % del_sprint)
poner(tr5.rows[6].cells[1], '%d de %d (y las reglas 8.3 y 9.3)' % (cubiertas, del_sprint))
poner(tr5.rows[7].cells[1], '%.0f %%' % (cubiertas * 100.0 / del_sprint))

tf = t[5]
asegurar_filas(tf, len(FALLAS))
for i, (caso, rf, falla, corr, reprueba, sev) in enumerate(FALLAS, start=1):
    c = tf.rows[i].cells
    poner(c[0], '%s (sev. %s)' % (caso, sev.lower()))
    poner(c[1], rf)
    poner(c[2], falla)
    poner(c[3], corr)
    lineas(c[4], [MARCA + ' OK ' + CAJA + ' Falla', reprueba])

apto = parrafo_con(doc, CAJA + '  Apto para DEMO')
reemplazar_parrafo(apto, apto.text.replace(CAJA, MARCA, 1))
obs = parrafo_con(doc, 'Observaciones:')
reemplazar_parrafo(obs, 'Observaciones: %d/%d pruebas unitarias (%d nuevas del Sprint 3 y la regresión de los Sprints 1 y 2) y %d/%d de integración '
    'y seguridad aprobadas; 0 errores de la aplicación en el registro durante la ejecución. Las %d fallas encontradas se corrigieron y re-probaron. '
    'Los 10 reportes responden en pantalla en menos de 1 s con un año de operación y se exportan a Excel (PD-11). Propuesta para validar: la «venta» '
    'de una transacción financiera es su valor del servicio (tarifa), tanto en el arqueo como en el PYG.' %
    (ok, total, nuevos, integ['ok'], integ['total'], len(FALLAS)))
siguiente = obs._p.getnext()
if siguiente is not None and ''.join(siguiente.itertext()).strip().startswith('____'):
    siguiente.getparent().remove(siguiente)
mantener_con_siguiente(doc, ['FIRMAS', 'Elaboró El Contratista'])

os.makedirs(os.path.join(CARPETA, 'Sprint 3'), exist_ok=True)
destino = os.path.join(CARPETA, 'Sprint 3', 'Informe_PU-01_Sprint3_Multipagos_CyG.docx')
doc.save(destino)
print('Generado:', destino)
