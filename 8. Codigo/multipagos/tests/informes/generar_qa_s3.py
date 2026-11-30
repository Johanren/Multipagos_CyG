"""Diligencia el Formato QA-01 como INFORME DE AVANCE del Sprint 3 (acumulado de los tres sprints).
La QA integral oficial es en la Fase 3 (25/01–02/02/2027); aquí se registra
lo verificable con lo entregado en los Sprints 1 y 2.

  python tests/informes/generar_qa_s2.py "<carpeta del proyecto>"
"""
import json, os, re, sys, datetime
import docx
sys.path.insert(0, os.path.dirname(__file__))
from docx_util import poner, lineas, marcar_celda, asegurar_filas, parrafo_con, reemplazar_parrafo, mantener_con_siguiente, MARCA, CAJA
from casos_sprint3 import FALLAS, PASOS

RAIZ = sys.argv[1] if len(sys.argv) > 1 else r'C:/xampp/htdocs/harol_soft'
EVID = os.path.join(RAIZ, '5. Pruebas unitarias', 'Sprint 3', 'evidencias')
CARPETA = os.path.join(RAIZ, '6. Pruebas QAs')
leer = lambda n: open(os.path.join(EVID, n), encoding='utf-8').read()
integ = json.load(open(os.path.join(EVID, '02_integracion.json'), encoding='utf-8'))
uni = json.load(open(os.path.join(EVID, '01_unitarias.json'), encoding='utf-8'))
consultas, operaciones, conc, entorno, volumen = leer('06_carga_consultas.txt'), leer('07_carga_operaciones.txt'), leer('04_concurrencia_ventas.txt'), leer('00_entorno.txt'), leer('05_volumen.txt')
estado = {c['id']: c['ok'] for c in integ['casos'] + uni['casos']}
fecha = datetime.datetime.fromisoformat(integ['fecha']).strftime('%d/%m/%Y')
for txt, nombre in [(consultas, 'carga de consultas'), (operaciones, 'carga de operaciones'), (conc, 'concurrencia')]:
    if 'NO CUMPLE' in txt or 'CUMPLE' not in txt:
        raise SystemExit('La prueba de %s no cumple: no se genera el informe.' % nombre)
p95c = re.search(r'p95\s+(\d+) ms', consultas).group(1)
rendc = re.search(r'Rendimiento: ([\d.]+)', consultas).group(1)
regs = re.search(r'· (\d+) registros', operaciones).group(1)
rendo = re.search(r'Rendimiento: ([\d.]+)', operaciones).group(1)
p95o = max(int(x) for x in re.findall(r'registrar \w+\s+\d+\s+\d+\s+(\d+)', operaciones))
lentas = {m[0]: int(m[1]) for m in re.findall(r'^(index\.php\S+)\s+\d+\s+\d+\s+(\d+)\s*$', consultas, re.M) if int(m[1]) >= 3000}
vend = re.search(r'(\d+) cajas vendiendo', conc).group(1)
intentos = re.search(r'intentos de venta: (\d+)', conc).group(1)
okv = re.search(r'ventas confirmadas: (\d+)', conc).group(1)

def ok(*ids):
    faltan = [i for i in ids if not estado.get(i)]
    if faltan:
        raise SystemExit('Casos no aprobados o inexistentes: %s' % faltan)
    return ', '.join(ids)

doc = docx.Document(os.path.join(CARPETA, 'Formato_QA-01_Pruebas_QA_Integrales_Multipagos_CyG.docx'))
t = doc.tables
sub = parrafo_con(doc, 'Regresión de todo el sistema')
reemplazar_parrafo(sub, 'INFORME DE AVANCE – SPRINT 3 (preliminar, acumulado de los Sprints 1, 2 y 3). No reemplaza la QA integral de la Fase 3 '
                        '(25/01/2027 – 02/02/2027), en la que se ejecuta la regresión completa de los tres sprints.')

# ---------------------------------------------------------------- 1. Datos generales
g = t[0]
poner(g.rows[0].cells[1], 'Desde %s  hasta %s' % (fecha, fecha))
commit = [l for l in entorno.splitlines() if l.startswith('Código:')][0].replace('Código: ', '')
poner(g.rows[1].cells[1], 'v1.2.0-sprint3 · ' + commit)
poner(g.rows[2].cells[1], 'Local de desarrollo (XAMPP) – URL: http://localhost/harol_soft/8.%20Codigo/multipagos/ · '
                          'UAT se repite al desplegar (18/01/2027)')
poner(g.rows[3].cells[1], MARCA + ' Chrome (motor Chromium, 1440×900, tableta 768 px y móvil 375 px)  ' + CAJA + ' Edge ____  ' + CAJA + ' Firefox ____')
marcar_celda(g.rows[5].cells[1], 'Ejecución inicial')

# ---------------------------------------------------------------- 2. Criterios de aceptación
ejecutados = {
    'CA-01': ('Código único asignado y visible en el listado (%s).' % ok('PI-NE-01'), True),
    'CA-02': ('No guarda; informa nombre y tipo obligatorios (%s).' % ok('PI-FO-04'), True),
    'CA-03': ('Código sin cambio; cambios tras confirmación; bitácora antes/después (%s).' % ok('PI-NE-02', 'PI-RN-03'), True),
    'CA-04': ('$10.000 → servicio $1.000 (%s).' % ok('PI-TR-01', 'PU-TA-01'), True),
    'CA-05': ('$400.000 → servicio $1.500 (%s).' % ok('PI-TR-01', 'PU-TA-01'), True),
    'CA-06': ('$600.000 → servicio $2.000 (%s).' % ok('PI-TR-01', 'PU-TA-01'), True),
    'CA-07': ('$800.000 → servicio $3.000 (%s).' % ok('PI-TR-01', 'PU-TA-01'), True),
    'CA-08': ('Cantidad 3 × $500 = $1.500; unitario desde parametrización (%s).' % ok('PI-OT-01'), True),
    'CA-09': ('Stock 20, venta de 2 → stock 18 con su salida de inventario (%s).' % ok('PI-VE-01', 'PU-IV-01'), True),
    'CA-10': ('Bloqueada; informa «Existencias disponibles» (%s).' % ok('PI-VE-02', 'PU-IV-02'), True),
    'CA-11': ('Stock 20 + entrada de 10 → 30 (%s).' % ok('PI-IV-01', 'PU-IV-03'), True),
    'CA-12': ('Alerta «En mínimo» en catálogo, panel y al vender (%s).' % ok('PI-NE-08', 'PI-RN-05', 'PI-VE-05'), True),
    'CA-13': ('Existencias × costo por producto y categoría (%s). El reporte RF-REP-06 con fecha de corte es del Sprint 3.' % ok('PI-IV-08', 'PI-RN-04'), True),
    'CA-16': ('Detecta la operación idéntica y pide confirmar o corregir (%s). Criterio PD-03 propuesto: mismo usuario y datos en 2 min.' % ok('PI-TR-05', 'PU-DU-01'), True),
    'CA-17': ('$5.000 → servicio $0 (%s).' % ok('PI-TR-01', 'PU-TA-02'), True),
    'CA-18': ('Alerta «El valor máximo de transacción es de $1.000.000» y no registra (%s).' % ok('PI-TR-02', 'PU-TA-04'), True),
    'CA-14': ('Total = suma de conceptos, con «Valor total Ventas del día» calculado; estado según el rango (%s).' % ok('PI-AQ-01', 'PU-AQ-03'), True),
    'CA-15': ('Ventas semanales automáticas, subtotales y total = ventas − gastos (%s).' % ok('PI-PY-02', 'PU-PY-02'), True),
    'CA-19': ('$26.000.000 a $26.001.000: cuadrado, total en verde, sin alerta (%s).' % ok('PI-AQ-01', 'PU-AQ-01'), True),
    'CA-20': ('$25.000.900 y $26.001.001: total en rojo y alerta (%s).' % ok('PI-AQ-02', 'PU-AQ-01'), True),
}
tca = t[1]
aprob_ca = 0
for fila in tca.rows[1:]:
    ca = fila.cells[0].text.strip()
    if ca in ejecutados:
        txt, aprobado = ejecutados[ca]
        poner(fila.cells[3], txt)
        marcar_celda(fila.cells[4], 'Aprob.')
        aprob_ca += 1
    else:
        raise SystemExit('Criterio sin resultado: ' + ca)

# ---------------------------------------------------------------- 3. Regresión por módulo
regresion = {
    0: 'Login, cierre por POST con token, redirección sin sesión, fijación de sesión (%s).' % ok('PI-AU-01', 'PI-AU-04', 'PI-AU-05', 'PI-AU-07'),
    1: 'Permisos por rol en menú, URL y envíos directos, incluidas las pantallas del Sprint 2 (%s).' % ok('PI-RO-01', 'PI-RO-03', 'PI-S2-01', 'PI-S2-02'),
    2: 'Fecha/hora, usuario, IP y valores; cada venta y transacción queda registrada (%s).' % ok('PU-BI-01', 'PU-BI-02', 'PI-S2-10'),
    3: 'CRUD y estados sin cambios; stock inicial bloqueado tras el primer movimiento (%s).' % ok('PI-NE-01', 'PI-NE-05', 'PI-VE-06'),
    4: 'Las 5 plataformas y los 34 tipos; tarifa RN-SER-01 a 06; total del día; historial con filtros (%s).' % ok('PI-TR-01', 'PI-TR-02', 'PI-TR-06', 'PI-TR-07'),
    5: 'Cantidad × unitario parametrizado; validaciones; historial (%s).' % ok('PI-OT-01', 'PI-OT-02', 'PI-OT-03'),
    6: 'Venta con salida automática, entradas, salidas, ajustes, kárdex y alertas (%s); %s cajas simultáneas sin stock negativo.' % (ok('PI-VE-01', 'PI-IV-01', 'PI-IV-03', 'PI-IV-07'), vend),
    11: 'Confirmación en los 5 formularios operativos; valor del servicio, totales y stock de solo lectura (%s).' % ok('PI-S2-08', 'PI-S2-07', 'PI-TR-03'),
    12: 'Enteros con separador de miles; rechazo de texto, decimales y negativos (%s).' % ok('PU-UT-01', 'PU-UT-03', 'PI-TR-04', 'PI-AQ-04'),
    7: 'Los 10 reportes con filtros por período, categoría, tipo y plataforma; coherentes con el PYG y las ventas (%s).' % ok('PI-RP-01', 'PI-RP-04', 'PI-RP-05', 'PU-RP-10'),
    8: 'Exportación a Excel .xlsx de los 10 reportes (%s). PDF no requerido: PD-11 (v1.2) define solo Excel.' % ok('PI-RP-02', 'PU-XL-01', 'PU-XL-02'),
    9: 'Captura por concepto, plataforma y denominación; semáforo verde/rojo y alerta; histórico (%s).' % ok('PI-AQ-01', 'PI-AQ-02', 'PI-AQ-06'),
    10: 'Consolidado de 4 semanas, gastos semanales, anulación con motivo y semáforo (%s).' % ok('PI-PY-01', 'PI-PY-02', 'PI-PY-03'),
}
treg = t[2]
ok_reg = 0
for i, fila in enumerate(treg.rows[1:]):
    if i in regresion:
        marcar_celda(fila.cells[2], 'OK')
        poner(fila.cells[3], regresion[i])
        ok_reg += 1
    else:
        raise SystemExit('Módulo sin resultado: fila %d' % i)

# ---------------------------------------------------------------- 4. No funcionales
nf = {
    0: ('OK', 'Con 6.000 productos, 300.000 registros de bitácora y un año de operación (200.000 transacciones, 100.000 ventas y servicios, '
              '365 arqueos, gastos semanales) y 30 sesiones simultáneas: p95 general %s ms (%s solicitudes/s), registros p95 %d ms; 0 errores. '
              'Observación: por pantalla, %d de las consultas de un año superan 3 s en p95 bajo esa concurrencia (máx. %d ms, %s); su p50 es inferior a 3 s. '
              'Se re-mide en el servidor de UAT.' % (p95c, rendc, p95o, len(lentas), max(lentas.values()) if lentas else 0,
              max(lentas, key=lentas.get).replace('index.php?r=', '') if lentas else '—')),
    1: ('OK', 'Venta y salida de inventario en una sola transacción (%s); %s intentos de venta simultáneos del mismo artículo: %s confirmadas, '
              'ninguna sin stock, kárdex cuadrado.' % (ok('PU-IV-09', 'PU-IM-03'), intentos, okv)),
    2: ('OK', 'Argon2id y consultas preparadas; inyección SQL en los historiales sin efecto (%s).' % ok('PU-PW-06', 'PI-IN-03', 'PI-S2-06')),
    3: ('Parcial', 'CSRF, origen y doble envío también en ventas y movimientos (%s). HTTPS se verifica en UAT.' % ok('PI-S2-03', 'PI-S2-04', 'PI-FO-01')),
    4: ('OK', '30 min de inactividad, 10 h máximo, cambio de navegador y restablecimiento de clave (%s).' % ok('PU-SE-01', 'PU-SE-03', 'PU-SE-04', 'PU-AU-11')),
    5: ('Pendiente', 'Solo se probó en motor Chromium. Edge y Firefox se prueban en UAT.'),
    6: ('OK', 'Pantallas de los tres sprints verificadas en escritorio (1440 px), tableta (768 px) y móvil (375 px).'),
    7: ('OK', 'Día de operación y registros en America/Bogota, corte a medianoche (%s).' % ok('PU-RN-04', 'PU-FE-02')),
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
    poner(c[0], 'QA-S3-%03d' % i)
    poner(c[1], rf)
    poner(c[2], sev)
    lineas(c[3], ['%s: %s' % (caso, falla), 'Corrección: ' + corr])
    poner(c[4], PASOS[i - 1])
    poner(c[5], reprueba)
    poner(c[6], 'Cerrada')
    poner(c[7], fecha)

# ---------------------------------------------------------------- 6. Resumen
tr = t[5]
def resumen(fila, aprob, nota):
    c = tr.rows[fila].cells
    poner(c[2], str(aprob))
    poner(c[3], '0')
    poner(c[4], nota)
resumen(1, aprob_ca, '%d de 20 ejecutados; 100 %%' % aprob_ca)
resumen(2, ok_reg, '%d de 13 ejecutadas; 100 %%' % ok_reg)
resumen(3, ok_nf, '%d OK, 1 parcial, 2 pendientes de UAT/PROD' % ok_nf)
sev = {}
for f in FALLAS:
    sev[f[5]] = sev.get(f[5], 0) + 1
for fila in t[6].rows[1:]:
    n = sev.get(fila.cells[0].text.strip(), 0)
    poner(fila.cells[1], str(n))
    poner(fila.cells[2], str(n))
    poner(fila.cells[3], '0')

# ---------------------------------------------------------------- 7. Dictamen
obs = parrafo_con(doc, 'Observaciones:')
reemplazar_parrafo(obs, 'Observaciones: informe de avance del Sprint 3 (alcance funcional completo); el dictamen QA se emite en la Fase 3. Ejecutadas %d pruebas de '
    'integración y seguridad por HTTP (%d aprobadas) y %d unitarias (%d aprobadas), con la regresión completa de los Sprints 1 y 2. Las %d '
    'incidencias encontradas quedaron cerradas y re-probadas; no hay incidencias críticas ni altas abiertas. Carga de operaciones: %s '
    'registros a %s/s con 0 errores. Evidencias en «5. Pruebas unitarias/Sprint 3/evidencias/».' %
    (integ['total'], integ['ok'], uni['total'], uni['ok'], len(FALLAS), regs, rendo))
sig = obs._p.getnext()
if sig is not None and ''.join(sig.itertext()).strip().startswith('____'):
    sig.getparent().remove(sig)
mantener_con_siguiente(doc, ['FIRMAS'])

os.makedirs(os.path.join(CARPETA, 'Sprint 3'), exist_ok=True)
destino = os.path.join(CARPETA, 'Sprint 3', 'Informe_QA-01_Avance_Sprint3_Multipagos_CyG.docx')
doc.save(destino)
print('Generado:', destino)
