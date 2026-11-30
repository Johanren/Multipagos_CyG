"""Diligencia el Formato QA-01 como INFORME DE AVANCE del Sprint 1.
La QA integral oficial es en la Fase 3 (25/01–02/02/2027); aquí solo se registra
lo que ya es verificable con lo entregado en el Sprint 1.

  python tests/informes/generar_qa.py "<carpeta del proyecto>"
"""
import json, os, re, sys, datetime
import docx
sys.path.insert(0, os.path.dirname(__file__))
from docx_util import poner, lineas, marcar_celda, asegurar_filas, parrafo_con, reemplazar_parrafo, mantener_con_siguiente, MARCA, CAJA
from casos_sprint1 import FALLAS, PASOS

RAIZ = sys.argv[1] if len(sys.argv) > 1 else r'C:/xampp/htdocs/harol_soft'
EVID = os.path.join(RAIZ, '5. Pruebas unitarias', 'Sprint 1', 'evidencias')
CARPETA = os.path.join(RAIZ, '6. Pruebas QAs')
integ = json.load(open(os.path.join(EVID, '02_integracion.json'), encoding='utf-8'))
uni = json.load(open(os.path.join(EVID, '01_unitarias.json'), encoding='utf-8'))
carga = open(os.path.join(EVID, '05_carga.txt'), encoding='utf-8').read()
conc = open(os.path.join(EVID, '03_concurrencia_sku.txt'), encoding='utf-8').read()
entorno = open(os.path.join(EVID, '00_entorno.txt'), encoding='utf-8').read()
estado = {c['id']: c['ok'] for c in integ['casos'] + uni['casos']}
fecha = datetime.datetime.fromisoformat(integ['fecha']).strftime('%d/%m/%Y')
p95 = re.search(r'p95\s+(\d+) ms', carga).group(1)
errores = re.search(r'Errores: (\d+)', carga).group(1)
rend = re.search(r'Rendimiento: ([\d.]+)', carga).group(1)

def ok(*ids):
    faltan = [i for i in ids if not estado.get(i)]
    if faltan:
        raise SystemExit('Casos no aprobados o inexistentes: %s' % faltan)
    return ', '.join(ids)

doc = docx.Document(os.path.join(CARPETA, 'Formato_QA-01_Pruebas_QA_Integrales_Multipagos_CyG.docx'))
t = doc.tables

sub = parrafo_con(doc, 'Regresión de todo el sistema')
reemplazar_parrafo(sub, 'INFORME DE AVANCE – SPRINT 1 (preliminar). No reemplaza la QA integral de la Fase 3 '
                        '(25/01/2027 – 02/02/2027), en la que se ejecuta la regresión completa de los tres sprints.')

# ---------------------------------------------------------------- 1. Datos generales
g = t[0]
poner(g.rows[0].cells[1], 'Desde %s  hasta %s' % (fecha, fecha))
commit = [l for l in entorno.splitlines() if l.startswith('Código:')][0].replace('Código: ', '')
poner(g.rows[1].cells[1], 'v1.0.0-sprint1 · ' + commit)
poner(g.rows[2].cells[1], 'Local de desarrollo (XAMPP) – URL: http://localhost/harol_soft/8.%20Codigo/multipagos/ · '
                          'UAT se repite al desplegar (11/12/2026)')
poner(g.rows[3].cells[1], MARCA + ' Chrome (motor Chromium, 1440×900 y 800 px)  ' + CAJA + ' Edge ____  ' + CAJA + ' Firefox ____')
marcar_celda(g.rows[5].cells[1], 'Ejecución inicial')

# ---------------------------------------------------------------- 2. Criterios de aceptación
ejecutados = {
    'CA-01': ('Código único asignado y visible en el listado (%s).' % ok('PI-NE-01'), True),
    'CA-02': ('No guarda; informa nombre y tipo obligatorios (%s).' % ok('PI-FO-04'), True),
    'CA-03': ('Código sin cambio; cambios guardados tras confirmación; bitácora con antes/después (%s).' % ok('PI-NE-02', 'PI-RN-03'), True),
    'CA-12': ('Alerta «En mínimo» en catálogo y contador «Por reponer» en el panel (%s).' % ok('PI-NE-08', 'PI-RN-05'), True),
    'CA-13': ('Parcial: valor del inventario a costo en el panel (%s). El reporte valorizado RF-REP-06 es del Sprint 3.' % ok('PI-RN-04', 'PU-RN-01'), None),
    'CA-16': ('Parcial: doble envío bloqueado (%s). Criterio de duplicidad PD-03: Sprint 2.' % ok('PI-FO-03', 'PI-MO-04'), None),
}
tca = t[1]
aprob_ca = 0
for fila in tca.rows[1:]:
    ca = fila.cells[0].text.strip()
    if ca in ejecutados:
        txt, aprobado = ejecutados[ca]
        poner(fila.cells[3], txt)
        if aprobado:
            marcar_celda(fila.cells[4], 'Aprob.')
            aprob_ca += 1
        else:
            poner(fila.cells[4], 'Parcial')
    else:
        sprint = '3' if ca in ('CA-14', 'CA-15', 'CA-19', 'CA-20') else '2'
        poner(fila.cells[3], 'Pendiente: funcionalidad del Sprint %s.' % sprint)
        poner(fila.cells[4], 'Pendiente')

# ---------------------------------------------------------------- 3. Regresión por módulo
regresion = {
    0: ('OK', 'Login, cierre por POST con token, redirección sin sesión, fijación de sesión (%s).' % ok('PI-AU-01', 'PI-AU-04', 'PI-AU-05', 'PI-AU-07')),
    1: ('OK', 'Matriz de permisos por rol aplicada en menú, URL y envíos directos (%s).' % ok('PI-RO-01', 'PI-RO-02', 'PI-RO-03', 'PI-RO-04', 'PU-PE-02')),
    2: ('OK', 'Fecha/hora, usuario, IP y valores antes/después; inmutable en base de datos (%s).' % ok('PU-BI-01', 'PU-BI-02', 'PI-RO-05')),
    3: ('OK', 'Crear, editar, ver, activar/inactivar; códigos únicos; listados por bloques de 100 (%s).' % ok('PI-NE-01', 'PI-NE-05', 'PI-NE-07', 'PI-BL-01')),
    11: ('OK', 'Confirmación en crear, editar y activar/desactivar; código y stock no editables (%s).' % ok('PI-RN-01', 'PI-RN-02', 'PI-RN-03')),
    12: ('OK', 'Enteros con separador de miles; rechazo de decimales y negativos (%s).' % ok('PU-UT-01', 'PU-UT-03', 'PI-FO-05')),
}
treg = t[2]
ok_reg = 0
for i, fila in enumerate(treg.rows[1:]):
    if i in regresion:
        est, obs = regresion[i]
        marcar_celda(fila.cells[2], est)
        poner(fila.cells[3], obs)
        ok_reg += 1
    else:
        poner(fila.cells[2], 'Pendiente')
        poner(fila.cells[3], 'Módulo de los Sprints 2 y 3.')

# ---------------------------------------------------------------- 4. No funcionales
nf = {
    0: ('OK', 'Con 6.000 productos y 300.000 registros de bitácora, 30 sesiones simultáneas: %s errores, p95 %s ms, %s solicitudes/s.' % (errores, p95, rend)),
    1: ('Parcial', 'Transacciones atómicas probadas (%s) y SKU concurrente sin duplicados (960 en paralelo). La venta con inventario es del Sprint 2.' % ok('PU-PA-08')),
    2: ('OK', 'Argon2id (más robusto que bcrypt; bcrypt como respaldo) y consultas preparadas; ataques de inyección SQL sin efecto (%s).' % ok('PU-PW-06', 'PI-IN-03', 'PI-IN-04')),
    3: ('Parcial', 'CSRF, origen y doble envío verificados (%s). HTTPS se verifica en UAT (local sin certificado).' % ok('PU-CS-01', 'PU-CS-04', 'PI-FO-01', 'PI-FO-02', 'PI-FO-03')),
    4: ('OK', '30 min de inactividad, 10 h máximo, cambio de navegador y restablecimiento de clave (%s).' % ok('PU-SE-01', 'PU-SE-03', 'PU-SE-04', 'PU-AU-11')),
    5: ('Pendiente', 'Solo se probó en motor Chromium. Edge y Firefox se prueban en UAT.'),
    6: ('OK', 'Verificado en escritorio (1440 px) y ancho de tableta (800 px); menú lateral desplegable.'),
    7: ('OK', 'Servidor y registros en America/Bogota (%s).' % ok('PU-RN-04')),
    8: ('Pendiente', 'Se configura con el hosting de PROD.'),
}
tnf = t[3]
ok_nf = 0
for i, fila in enumerate(tnf.rows[1:]):
    est, obs = nf[i]
    if est == 'OK':
        marcar_celda(fila.cells[2], 'OK')
        ok_nf += 1
    else:
        poner(fila.cells[2], est)
    poner(fila.cells[3], obs)

# ---------------------------------------------------------------- 5. Incidencias
tin = t[4]
asegurar_filas(tin, len(FALLAS))
for i, (caso, rf, falla, corr, reprueba, sev) in enumerate(FALLAS, start=1):
    c = tin.rows[i].cells
    poner(c[0], 'QA-%03d' % i)
    poner(c[1], rf)
    poner(c[2], sev)
    lineas(c[3], ['%s: %s' % (caso, falla), 'Corrección: ' + corr])
    poner(c[4], PASOS[i - 1])
    poner(c[5], reprueba)
    poner(c[6], 'Cerrada')
    poner(c[7], fecha)

# ---------------------------------------------------------------- 6. Resumen
tr = t[5]
def resumen(fila, total, aprob, nota):
    c = tr.rows[fila].cells
    poner(c[2], str(aprob))
    poner(c[3], '0')
    poner(c[4], nota)
resumen(1, 20, aprob_ca, '%d de 20 ejecutados; 100 %% de los ejecutados (resto: Sprints 2 y 3)' % (aprob_ca + 2))
resumen(2, 13, ok_reg, '%d de 13 ejecutadas; 100 %% de las ejecutadas' % ok_reg)
resumen(3, 9, ok_nf, '%d OK, 2 parciales, 2 pendientes de UAT/PROD' % ok_nf)
sev = {}
for f in FALLAS:
    sev[f[5]] = sev.get(f[5], 0) + 1
ts = t[6]
for fila in ts.rows[1:]:
    s = fila.cells[0].text.strip()
    n = sev.get(s, 0)
    poner(fila.cells[1], str(n))
    poner(fila.cells[2], str(n))
    poner(fila.cells[3], '0')

# ---------------------------------------------------------------- 7. Dictamen
obs = parrafo_con(doc, 'Observaciones:')
reemplazar_parrafo(obs, 'Observaciones: informe de avance del Sprint 1; el dictamen QA se emite en la Fase 3. '
    'Ejecutadas %d pruebas de integración y seguridad por HTTP (%d aprobadas) y %d unitarias (%d aprobadas). Las %d '
    'incidencias encontradas quedaron cerradas y re-probadas; no hay incidencias críticas ni altas abiertas. '
    'Evidencias en «5. Pruebas unitarias/Sprint 1/evidencias/».' %
    (integ['total'], integ['ok'], uni['total'], uni['ok'], len(FALLAS)))
sig = obs._p.getnext()
if sig is not None and ''.join(sig.itertext()).strip().startswith('____'):
    sig.getparent().remove(sig)
mantener_con_siguiente(doc, ['FIRMAS'])

os.makedirs(os.path.join(CARPETA, 'Sprint 1'), exist_ok=True)
destino = os.path.join(CARPETA, 'Sprint 1', 'Informe_QA-01_Avance_Sprint1_Multipagos_CyG.docx')
doc.save(destino)
print('Generado:', destino)
