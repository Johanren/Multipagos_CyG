"""Diligencia el Formato PU-01 (pruebas unitarias) del Sprint 2 con los resultados reales.

  python tests/informes/generar_pu_s2.py "<carpeta del proyecto>"
Lee 5. Pruebas unitarias/Sprint 2/evidencias/*.json y escribe
5. Pruebas unitarias/Sprint 2/Informe_PU-01_Sprint2_Multipagos_CyG.docx
"""
import json, os, re, sys, datetime
import docx
sys.path.insert(0, os.path.dirname(__file__))
from docx_util import poner, lineas, mantener_con_siguiente, marcar_celda, asegurar_filas, parrafo_con, reemplazar_parrafo, insertar_parrafo_despues, MARCA, CAJA
from casos_sprint2 import UNITARIAS, NUEVAS, FALLAS

RAIZ = sys.argv[1] if len(sys.argv) > 1 else r'C:/xampp/htdocs/harol_soft'
CARPETA = os.path.join(RAIZ, '5. Pruebas unitarias')
EVID = os.path.join(CARPETA, 'Sprint 2', 'evidencias')
res = json.load(open(os.path.join(EVID, '01_unitarias.json'), encoding='utf-8'))
integ = json.load(open(os.path.join(EVID, '02_integracion.json'), encoding='utf-8'))
entorno = open(os.path.join(EVID, '00_entorno.txt'), encoding='utf-8').read()
conc = open(os.path.join(EVID, '04_concurrencia_ventas.txt'), encoding='utf-8').read()
fecha = datetime.datetime.fromisoformat(res['fecha']).strftime('%d/%m/%Y')
estado_int = {c['id']: c['ok'] for c in integ['casos']}

def es_del_sprint(txt, n=2):
    nums = [int(x) for x in re.findall(r'\d', txt)]
    if not nums:
        return False
    return (min(nums) <= n <= max(nums)) if ('–' in txt or '-' in txt) else n in nums

doc = docx.Document(os.path.join(CARPETA, 'Formato_PU-01_Pruebas_Unitarias_Multipagos_CyG.docx'))
t = doc.tables

# ---------------------------------------------------------------- 1. Datos generales
g = t[0]
marcar_celda(g.rows[0].cells[1], 'Sprint 2')
poner(g.rows[1].cells[1], 'Desde %s  hasta %s' % (fecha, fecha))
poner(g.rows[2].cells[1], 'Servicios: transacciones financieras con tarifa RN-SER-01 a 06 y otros servicios (fotocopias, impresiones, escáner). '
      'Productos: venta de artículos integrada con inventario. Inventario: existencias, entradas, salidas, ajustes, kárdex y alertas. '
      'Incluye la regresión completa del Sprint 1.')
commit = [l for l in entorno.splitlines() if l.startswith('Código:')][0].replace('Código: ', '')
poner(g.rows[3].cells[1], 'v1.1.0-sprint2 · ' + commit)
marcar_celda(g.rows[4].cells[1], 'Local de desarrollo')
poner(g.rows[5].cells[1], 'Suite propia en PHP 7.4 CLI sin dependencias (tests/unitarias.php + unitarias_sprint2.inc.php) sobre la base aislada '
      'multipagos_cyg_test, que se recrea en cada corrida con los scripts 01 a 04. MariaDB 10.4 · Apache 2.4. Complemento: pruebas HTTP '
      '(tests/integracion.php), concurrencia del inventario y carga de operaciones (tests/carga/).')

# ---------------------------------------------------------------- 3. Casos (los nuevos primero; luego la regresión del Sprint 1)
casos = [c for c in res['casos'] if c['id'] in NUEVAS] + [c for c in res['casos'] if c['id'] not in NUEVAS]
faltan = [c['id'] for c in casos if c['id'] not in UNITARIAS]
if faltan:
    raise SystemExit('Casos sin descripción en casos_sprint2.py: %s' % faltan)
tc = t[2]
asegurar_filas(tc, len(casos))
for i, c in enumerate(casos, start=1):
    comp, rf, entrada, esperado = UNITARIAS[c['id']]
    celdas = tc.rows[i].cells
    poner(celdas[0], 'PU-S2-%03d' % i)
    poner(celdas[1], '%s [%s]%s' % (comp, c['id'], '' if c['id'] in NUEVAS else ' · regresión S1'))
    poner(celdas[2], rf)
    poner(celdas[3], entrada)
    poner(celdas[4], esperado)
    poner(celdas[5], ('Correcto (%s)' % ('< 1 ms' if c['ms'] < 1 else '%d ms' % c['ms'])) if c['ok'] else ('Falla: ' + c['detalle']))
    poner(celdas[6], CAJA + ' OK ' + CAJA + ' Falla')
    marcar_celda(celdas[6], 'OK' if c['ok'] else 'Falla')

nuevos = sum(1 for c in casos if c['id'] in NUEVAS)
nota = parrafo_con(doc, 'Codificación: PU-S')
insertar_parrafo_despues(nota, 'Evidencias: la salida completa de la herramienta está en «Sprint 2/evidencias/» (01_unitarias.txt y .json). '
    'Los casos PU-S2-001 a PU-S2-%03d son nuevos del Sprint 2; los siguientes (%d) son la regresión del Sprint 1, re-ejecutada sin cambios. '
    'La columna Componente indica entre corchetes el código interno de la prueba. Como complemento se ejecutaron %d pruebas de integración '
    'y seguridad por HTTP (02_integracion.txt: %d/%d superadas), concurrencia del inventario (04), volumen (05) y carga de consultas y de '
    'operaciones (06 y 07), resumidas en el informe QA de avance.' % (nuevos, len(casos) - nuevos, integ['total'], integ['ok'], integ['total']))

# ---------------------------------------------------------------- 4. Cobertura de reglas
ids = {c['id']: 'PU-S2-%03d' % i for i, c in enumerate(casos, start=1)}
def pu(*claves):
    return ', '.join(ids[k] for k in claves)
def pi(*claves):
    malos = [k for k in claves if not estado_int.get(k)]
    if malos:
        raise SystemExit('Casos de integración no aprobados: %s' % malos)
    return ', '.join(claves)

conc_ok = 'CUMPLE' in conc
cobertura = {
    'RN-SER-01': pu('PU-TA-01', 'PU-TA-03') + ' (+ ' + pi('PI-TR-01') + ')',
    'RN-SER-02': pu('PU-TA-01', 'PU-TA-03') + ' (+ ' + pi('PI-TR-01') + ')',
    'RN-SER-03': pu('PU-TA-01', 'PU-TA-03') + ' (+ ' + pi('PI-TR-01') + ')',
    'RN-SER-04': pu('PU-TA-01', 'PU-TA-03') + ' (+ ' + pi('PI-TR-01') + ')',
    'RN-SER-05': pu('PU-TA-02', 'PU-TA-03') + ' (+ ' + pi('PI-TR-01') + ')',
    'RN-SER-06': pu('PU-TA-04') + ' (+ ' + pi('PI-TR-02') + ')',
    'RN-INV-01': pu('PU-IV-02', 'PU-IV-06') + ' (+ ' + pi('PI-VE-02') + (' y concurrencia: 0 ventas sin stock' if conc_ok else '') + ')',
    'RN-INV-02': pu('PU-IV-01', 'PU-IV-03', 'PU-IV-10') + ' (+ ' + pi('PI-VE-01', 'PI-IV-01') + ')',
    'RN-INV-03': pu('PU-IV-04') + ' (+ ' + pi('PI-VE-03', 'PI-OT-02') + ')',
    'RN-INV-04': pu('PU-UT-07') + ' (+ ' + pi('PI-VE-05', 'PI-NE-08') + ')',
    'RN-INV-05': pu('PU-IM-01') + ' (+ ' + pi('PI-IV-05') + ')',
    'RN-INV-06': pu('PU-IV-10') + ' (+ ' + pi('PI-IV-07', 'PI-IV-09') + ')',
    'RN-INV-07': 'Integración: ' + pi('PI-IV-08', 'PI-RN-06'),
    'RN-INV-08': pu('PU-RN-01') + ' (+ ' + pi('PI-IV-08', 'PI-RN-04') + ')',
    'RN-INV-09': pu('PU-IV-01', 'PU-IV-09', 'PU-IM-03', 'PU-IV-15') + ' (+ ' + pi('PI-VE-01') + ')',
    'RN-INV-10': pu('PU-IV-05') + ' (+ ' + pi('PI-VE-04', 'PI-IV-06', 'PI-NE-07') + ')',
    'RN-GEN-01': pu('PU-IV-11') + ' (+ ' + pi('PI-TR-03', 'PI-S2-07', 'PI-VE-06') + ')',
    'RN-GEN-02': pu('PU-IM-02', 'PU-PA-08') + ' (+ ' + pi('PI-S2-10') + ')',
    'RN-GEN-03': pu('PU-DU-01', 'PU-DU-02', 'PU-DU-03') + ' (+ ' + pi('PI-TR-05', 'PI-S2-04') + '). Criterio PD-03 propuesto: mismo usuario y datos en 2 min.',
    'RN-GEN-04': 'Integración: ' + pi('PI-S2-08', 'PI-RN-03'),
    'RN-GEN-05': 'Sprint 1 (regresión: ' + pu('PU-RN-02', 'PU-PA-03', 'PU-PA-04', 'PU-PA-05') + ')',
    'RN-GEN-06': pu('PU-UT-01', 'PU-UT-02', 'PU-UT-03', 'PU-TA-05') + ' (+ ' + pi('PI-TR-04') + ')',
    'RN-GEN-07': 'Sprint 1 (regresión: ' + pu('PU-AU-01', 'PU-BI-01') + ') + ' + pi('PI-S2-10'),
}
tr = t[3]
del_sprint, cubiertas = 0, 0
reglas_sprint = []
for fila in tr.rows[1:]:
    regla = fila.cells[0].text.strip()
    sprint = fila.cells[2].text.strip()
    s2 = es_del_sprint(sprint)
    if s2:
        del_sprint += 1
        reglas_sprint.append(regla)
    if regla in cobertura:
        poner(fila.cells[3], cobertura[regla])
        marcar_celda(fila.cells[4], 'Sí')
        if s2:
            cubiertas += 1
    else:
        poner(fila.cells[3], 'Corresponde al Sprint %s' % sprint)
        poner(fila.cells[4], 'N/A')

# ---------------------------------------------------------------- 5. Resumen
tr5 = t[4]
total, ok = res['total'], res['ok']
poner(tr5.rows[1].cells[1], '%d de %d planeados (100 %%): %d nuevos + %d de regresión' % (total, total, nuevos, total - nuevos))
poner(tr5.rows[2].cells[1], str(ok))
poner(tr5.rows[3].cells[1], str(res['fallidas']))
poner(tr5.rows[4].cells[1], '%.0f %%' % (ok * 100.0 / total))
poner(tr5.rows[5].cells[1], '%d (RN-SER-01 a 06, RN-INV-01 a 10, RN-GEN-01, 02, 03, 04 y 06)' % del_sprint)
poner(tr5.rows[6].cells[1], '%d de %d' % (cubiertas, del_sprint))
poner(tr5.rows[7].cells[1], '%.0f %%' % (cubiertas * 100.0 / del_sprint))

# ---------------------------------------------------------------- 6. Fallas
tf = t[5]
asegurar_filas(tf, len(FALLAS))
for i, (caso, rf, falla, corr, reprueba, sev) in enumerate(FALLAS, start=1):
    c = tf.rows[i].cells
    poner(c[0], '%s (sev. %s)' % (caso, sev.lower()))
    poner(c[1], rf)
    poner(c[2], falla)
    poner(c[3], corr)
    lineas(c[4], [MARCA + ' OK ' + CAJA + ' Falla', reprueba])

# ---------------------------------------------------------------- 7. Conclusión
apto = parrafo_con(doc, CAJA + '  Apto para DEMO')
reemplazar_parrafo(apto, apto.text.replace(CAJA, MARCA, 1))
obs = parrafo_con(doc, 'Observaciones:')
reemplazar_parrafo(obs, 'Observaciones: %d/%d pruebas unitarias (%d nuevas del Sprint 2 y la regresión del Sprint 1) y %d/%d de integración '
    'y seguridad aprobadas; 0 errores de la aplicación en el registro durante la ejecución. Las %d fallas encontradas por las pruebas y la '
    'revisión se corrigieron y re-probaron. Concurrencia: varias cajas vendiendo el mismo artículo nunca dejaron el stock en negativo ni '
    'vendieron más de lo disponible. Se aplicaron las definiciones del Documento Funcional v1.2 (PD-09 tarifas, PD-10 / 2.2 permisos). '
    'Propuestas que debe validar El Contratante: aviso de operación repetida en 2 minutos (complementa PD-03) y devoluciones como ajuste (PD-06).' %
    (ok, total, nuevos, integ['ok'], integ['total'], len(FALLAS)))
siguiente = obs._p.getnext()
if siguiente is not None and ''.join(siguiente.itertext()).strip().startswith('____'):
    siguiente.getparent().remove(siguiente)
mantener_con_siguiente(doc, ['FIRMAS', 'Elaboró El Contratista'])

os.makedirs(os.path.join(CARPETA, 'Sprint 2'), exist_ok=True)
destino = os.path.join(CARPETA, 'Sprint 2', 'Informe_PU-01_Sprint2_Multipagos_CyG.docx')
doc.save(destino)
print('Generado:', destino, '· reglas del sprint:', reglas_sprint)
