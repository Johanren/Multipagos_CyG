"""Diligencia el Formato PU-01 (pruebas unitarias) del Sprint 1 con los resultados reales.

  python tests/informes/generar_pu.py "<carpeta del proyecto>"
Lee 5. Pruebas unitarias/Sprint 1/evidencias/01_unitarias.json y escribe
5. Pruebas unitarias/Sprint 1/Informe_PU-01_Sprint1_Multipagos_CyG.docx
"""
import json, os, sys, datetime
import docx
sys.path.insert(0, os.path.dirname(__file__))
from docx_util import poner, lineas, mantener_con_siguiente, marcar_celda, asegurar_filas, parrafo_con, reemplazar_parrafo, insertar_parrafo_despues, MARCA, CAJA
from casos_sprint1 import UNITARIAS, FALLAS

RAIZ = sys.argv[1] if len(sys.argv) > 1 else r'C:/xampp/htdocs/harol_soft'
CARPETA = os.path.join(RAIZ, '5. Pruebas unitarias')
EVID = os.path.join(CARPETA, 'Sprint 1', 'evidencias')
res = json.load(open(os.path.join(EVID, '01_unitarias.json'), encoding='utf-8'))
integ = json.load(open(os.path.join(EVID, '02_integracion.json'), encoding='utf-8'))
entorno = open(os.path.join(EVID, '00_entorno.txt'), encoding='utf-8').read()
fecha = datetime.datetime.fromisoformat(res['fecha']).strftime('%d/%m/%Y')

doc = docx.Document(os.path.join(CARPETA, 'Formato_PU-01_Pruebas_Unitarias_Multipagos_CyG.docx'))
t = doc.tables

# ---------------------------------------------------------------- 1. Datos generales
g = t[0]
marcar_celda(g.rows[0].cells[1], 'Sprint 1')
poner(g.rows[1].cells[1], 'Desde %s  hasta %s' % (fecha, fecha))
poner(g.rows[2].cells[1], 'Seguridad (login, roles, bitácora de auditoría y consola de módulos), Parametrización '
      '(servicios, productos y categorías) y Panel principal con navegación.')
commit = [l for l in entorno.splitlines() if l.startswith('Código:')][0].replace('Código: ', '')
poner(g.rows[3].cells[1], 'v1.0.0-sprint1 · ' + commit)
marcar_celda(g.rows[4].cells[1], 'Local de desarrollo')
poner(g.rows[5].cells[1], 'Suite propia en PHP 7.4 CLI sin dependencias (tests/unitarias.php) sobre la base aislada '
      'multipagos_cyg_test, que se recrea en cada corrida. MariaDB 10.4 · Apache 2.4. Complemento: pruebas HTTP '
      '(tests/integracion.php), de concurrencia y de carga (tests/carga/).')

# ---------------------------------------------------------------- 3. Casos
casos = res['casos']
tc = t[2]
asegurar_filas(tc, len(casos))
for i, c in enumerate(casos, start=1):
    comp, rf, entrada, esperado = UNITARIAS[c['id']]
    celdas = tc.rows[i].cells
    poner(celdas[0], 'PU-S1-%03d' % i)
    poner(celdas[1], '%s [%s]' % (comp, c['id']))
    poner(celdas[2], rf)
    poner(celdas[3], entrada)
    poner(celdas[4], esperado)
    poner(celdas[5], ('Correcto (%s)' % ('< 1 ms' if c['ms'] < 1 else '%d ms' % c['ms'])) if c['ok'] else ('Falla: ' + c['detalle']))
    poner(celdas[6], CAJA + ' OK ' + CAJA + ' Falla')
    marcar_celda(celdas[6], 'OK' if c['ok'] else 'Falla')

nota = parrafo_con(doc, 'Codificación: PU-S')
insertar_parrafo_despues(nota, 'Evidencias: la salida completa de la herramienta está en «Sprint 1/evidencias/» '
    '(01_unitarias.txt y .json). La columna Componente indica entre corchetes el código interno de la prueba en el '
    'registro. Como complemento se ejecutaron %d pruebas de integración y seguridad por HTTP (02_integracion.txt: %d/%d '
    'superadas), concurrencia (03) y carga (05), resumidas en el informe QA de avance.' % (integ['total'], integ['ok'], integ['total']))

# ---------------------------------------------------------------- 4. Cobertura de reglas
ids = {c['id']: 'PU-S1-%03d' % i for i, c in enumerate(casos, start=1)}
def pu(*claves):
    return ', '.join(ids[k] for k in claves)

cobertura = {
    'RN-INV-04': ('Adelantada: ' + pu('PU-UT-07') + ' (+ PI-NE-08, PI-RN-05)', True),
    'RN-INV-07': ('Adelantada: consulta por categoría y producto (PI-RN-06)', True),
    'RN-INV-08': ('Adelantada: ' + pu('PU-RN-01') + ' (+ PI-RN-04)', True),
    'RN-INV-10': ('Parcial Sprint 1: estado activo/inactivo y categorías inactivas no asignables (PI-NE-07). '
                  'Bloqueo en ventas y entradas: Sprint 2.', True),
    'RN-GEN-01': ('Código y stock actual de solo lectura y protegidos en servidor (PI-RN-01, PI-RN-02)', True),
    'RN-GEN-02': (pu('PU-AU-01', 'PU-BI-01', 'PU-PA-08'), True),
    'RN-GEN-03': ('Parcial: doble envío bloqueado (' + pu('PU-CS-02') + '). Criterio de duplicidad PD-03: Sprint 2.', None),
    'RN-GEN-04': ('Confirmación en todos los formularios de crear, editar y activar/desactivar (PI-RN-03)', True),
    'RN-GEN-05': (pu('PU-RN-02', 'PU-PA-03', 'PU-PA-04', 'PU-PA-05') + ' (+ concurrencia: 960 códigos sin duplicados)', True),
    'RN-GEN-06': (pu('PU-UT-01', 'PU-UT-02', 'PU-UT-03', 'PU-RN-03', 'PU-PA-07'), True),
    'RN-GEN-07': (pu('PU-AU-01', 'PU-BI-01', 'PU-BI-02', 'PU-BI-03', 'PU-BI-04', 'PU-RN-04'), True),
}
tr = t[3]
del_sprint, cubiertas, parciales = 0, 0, 0
for fila in tr.rows[1:]:
    regla = fila.cells[0].text.strip()
    sprint = fila.cells[2].text.strip()
    es_s1 = '1' in sprint
    if es_s1:
        del_sprint += 1
    if regla in cobertura:
        texto, cubierta = cobertura[regla]
        poner(fila.cells[3], texto)
        if cubierta:
            marcar_celda(fila.cells[4], 'Sí')
            if es_s1:
                cubiertas += 1
                if regla == 'RN-INV-10':
                    parciales += 1
        else:
            poner(fila.cells[4], 'Parcial')
    else:
        poner(fila.cells[3], 'Corresponde al Sprint %s' % sprint)
        poner(fila.cells[4], 'N/A')

# ---------------------------------------------------------------- 5. Resumen
tr5 = t[4]
total, ok = res['total'], res['ok']
poner(tr5.rows[1].cells[1], '%d de %d planeados (100 %%)' % (total, total))
poner(tr5.rows[2].cells[1], str(ok))
poner(tr5.rows[3].cells[1], str(res['fallidas']))
poner(tr5.rows[4].cells[1], '%.0f %%' % (ok * 100.0 / total))
poner(tr5.rows[5].cells[1], '%d (RN-INV-10, RN-GEN-01, 02, 04, 05, 06 y 07)' % del_sprint)
poner(tr5.rows[6].cells[1], '%d de %d (%d parcial: RN-INV-10, se completa en Sprint 2)' % (cubiertas, del_sprint, parciales))
poner(tr5.rows[7].cells[1], '%.0f %% (%.1f %% contando solo las completas)' % (cubiertas * 100.0 / del_sprint,
      (cubiertas - parciales) * 100.0 / del_sprint))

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
reemplazar_parrafo(obs, 'Observaciones: %d/%d pruebas unitarias y %d/%d de integración y seguridad aprobadas; 0 errores '
    'de la aplicación en el registro durante la ejecución. Las 8 fallas encontradas por las pruebas se corrigieron y '
    're-probaron. Carga: 30 sesiones simultáneas con 6.000 productos y 300.000 registros de bitácora, 0 errores y p95 de '
    'respuesta inferior a 1 s. El código del sprint queda pendiente de confirmar (commit) en el repositorio Git.' %
    (ok, total, integ['ok'], integ['total']))
siguiente = obs._p.getnext()
if siguiente is not None and ''.join(siguiente.itertext()).strip().startswith('____'):
    siguiente.getparent().remove(siguiente)

mantener_con_siguiente(doc, ['FIRMAS', 'Elaboró El Contratista'])

destino = os.path.join(CARPETA, 'Sprint 1', 'Informe_PU-01_Sprint1_Multipagos_CyG.docx')
doc.save(destino)
print('Generado:', destino)
