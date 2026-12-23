"""Actualiza los documentos del Sprint 2 con los ciclos de pruebas 1 (14/12), 2 (17/12) y 3 (22/12/2026)
de El Contratante, a partir de los resultados reales de las re-ejecuciones del 18/12 y del 22/12/2026:
  1. Historiales de pruebas unitarias y QA: bitácora, casos nuevos y conclusión.
  2. Informe QA de re-prueba de los ciclos 1 a 3 (6. Pruebas QAs/Sprint 2), con capturas antes y después.
  3. Formato UAT-01 del Sprint 2 con la matriz de incidencias.
  python tests/informes/actualizar_ciclos_s2.py
"""
import copy
import json
import os
import sys

import docx
from docx.oxml.ns import qn
from docx.shared import Emu, Pt
from docx.text.paragraph import Paragraph

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from actas_util import Plantilla, RAIZ

PU = os.path.join(RAIZ, '5. Pruebas unitarias', 'Sprint 2')
QA = os.path.join(RAIZ, '6. Pruebas QAs', 'Sprint 2')
UAT = os.path.join(RAIZ, '7. Pruebas UAT', 'Sprint 2')
INC = os.path.join(UAT, 'Incidencias')
R18 = 'regresion_ciclos_18122026'
R22 = 'regresion_ciclo3_22122026'
FECHA = '22/12/2026'


def cargar(carpeta, nombre):
    d = json.load(open(os.path.join(PU, 'evidencias', carpeta, nombre + '.json'), encoding='utf-8'))
    d['por_id'] = {c['id']: c for c in d['casos']}
    f = d['fecha']
    d['fh'] = '%s/%s/%s %s' % (f[8:10], f[5:7], f[:4], f[11:16])
    return d


def ok(d, i):
    return ('OK' if d['por_id'][i]['ok'] else 'FALLA') if i in d['por_id'] else '—'


def concurrencia(carpeta):
    return 'CUMPLE:' in open(os.path.join(PU, 'evidencias', carpeta, '03_concurrencia_ventas.txt'), encoding='utf-8').read()


def poner(cell, texto, pt=None, bold=None):
    """Cambia el texto de una celda conservando el formato del primer texto."""
    p = cell.paragraphs[0]
    rpr = p.runs[0]._r.find(qn('w:rPr')) if p.runs else None
    rpr = copy.deepcopy(rpr) if rpr is not None else None
    for r in list(p._p.findall(qn('w:r'))):
        p._p.remove(r)
    for x in cell.paragraphs[1:]:
        x._p.getparent().remove(x._p)
    for i, linea in enumerate(texto.split('\n')):
        r = p.add_run()
        if rpr is not None:
            r._r.insert(0, copy.deepcopy(rpr))
        if i:
            r.add_break()
        r.add_text(linea)
        if pt:
            r.font.size = Pt(pt)
        if bold is not None:
            r.bold = bold


def parrafo(p, texto):
    p.runs[0].text = texto
    for r in p.runs[1:]:
        r._r.getparent().remove(r._r)


def fila(tabla, textos):
    tr = copy.deepcopy(tabla.rows[-1]._tr)
    tabla._tbl.append(tr)
    for c, t in zip(tabla.rows[-1].cells, textos):
        poner(c, t)


# ------------------------------------------------------------------ 1. historiales
def historial(ruta, archivo, prefijos, titulo_nuevos, tipo):
    d18, d22 = cargar(R18, archivo), cargar(R22, archivo)
    d = docx.Document(ruta)
    pars = d.paragraphs
    if any('ciclos de pruebas de El Contratante' in p.text for p in pars):
        print('ya actualizado:', os.path.basename(ruta))
        return
    base = [r.cells[0].text.strip() for r in d.tables[3].rows[1:]]
    nuevos = [c['id'] for c in d22['casos'] if c['id'].startswith(prefijos)]
    n18 = [i for i in nuevos if i in d18['por_id']]
    for x, dd, ids in (('18/12', d18, base + n18), ('22/12', d22, base + nuevos)):
        mal = [i for i in ids if ok(dd, i) != 'OK']
        if mal:
            raise SystemExit('No aprobados en %s: %s' % (x, mal))
    ult = int(d.tables[2].rows[-1].cells[0].text.strip()[1:])
    e1, e2 = 'E%02d' % (ult + 1), 'E%02d' % (ult + 2)
    g, bit = d.tables[0], d.tables[2]
    poner(g.rows[2].cells[1], 'Desde 19/11/2026 (primera ejecución) hasta %s (regresión después del ciclo de pruebas 3)' % FECHA)
    poner(g.rows[3].cells[1], g.rows[3].cells[1].text + ' · %d casos nuevos por los ciclos de pruebas 1, 2 y 3 (sección 4.%d)' % (len(nuevos), 2 if tipo == 'PU' else 3))
    poner(g.rows[4].cells[1], g.rows[4].cells[1].text + ' · %s (%s) · %s (%s)' % (e1, d18['fh'], e2, d22['fh']))
    extra = '; concurrencia de ventas CUMPLE' if tipo == 'QA' and concurrencia(R18) and concurrencia(R22) else ''
    fila(bit, [e1, d18['fh'], 'REGRESIÓN', 'Correcciones de los ciclos de pruebas 1 (14/12) y 2 (17/12) de El Contratante',
               'Sin fallas: %d de %d casos del sprint y %d de %d casos nuevos%s' % (len(base), len(base), len(n18), len(n18), extra),
               'Incidencias UAT-001 a UAT-017 del formato UAT-01'])
    fila(bit, [e2, d22['fh'], 'REGRESIÓN', 'Correcciones del ciclo de pruebas 3 (22/12) de El Contratante',
               'Sin fallas: %d de %d casos del sprint y %d de %d casos nuevos%s' % (len(base), len(base), len(nuevos), len(nuevos), extra),
               'Incidencias UAT-018 a UAT-020 del formato UAT-01'])
    poner(d.tables[1].rows[1].cells[2], d.tables[1].rows[1].cells[2].text.replace('E%02d' % ult, e2))
    if tipo == 'QA' and extra:
        c = d.tables[4].rows[1].cells[2]
        poner(c, c.text + ' · %s: CUMPLE · %s: CUMPLE' % (e1, e2))
    # Tabla con los casos nuevos, antes de la sección 5
    s5 = next(p for p in pars if p.text.startswith('5. CICLO DE VIDA'))
    sub = next(p for p in pars if p.text.startswith('4.1 '))
    intro = next(p for p in pars if p.text.startswith('Resultado de cada caso'))
    h = copy.deepcopy(sub._p); s5._p.addprevious(h); parrafo(Paragraph(h, s5._parent), titulo_nuevos % len(nuevos))
    i = copy.deepcopy(intro._p); s5._p.addprevious(i)
    parrafo(Paragraph(i, s5._parent), 'Casos agregados por los ciclos de pruebas de El Contratante. Los %d casos de la matriz anterior también se aprobaron en %s y %s. '
            '«—» = el caso aún no existía.' % (len(base), e1, e2))
    tb = copy.deepcopy(d.tables[3]._tbl)
    for tr in tb.findall(qn('w:tr'))[2:]:
        tb.remove(tr)
    s5._p.addprevious(tb)
    from docx.table import Table
    t = Table(tb, s5._parent)
    # 7 columnas -> 5: se quitan dos y su ancho pasa a la descripción
    grid = tb.tblGrid.findall(qn('w:gridCol'))
    sobra = sum(int(x.get(qn('w:w'))) for x in grid[5:])
    grid[1].set(qn('w:w'), str(int(grid[1].get(qn('w:w'))) + sobra))
    for x in grid[5:]:
        tb.tblGrid.remove(x)
    for r in t.rows:
        tcs = r._tr.findall(qn('w:tc'))
        w = tcs[1].tcPr.find(qn('w:tcW')) if tcs[1].tcPr is not None else None
        if w is not None:
            w.set(qn('w:w'), grid[1].get(qn('w:w')))
        for tc in tcs[5:]:
            r._tr.remove(tc)
    modelo = copy.deepcopy(t.rows[1]._tr)
    tb.remove(t.rows[1]._tr)
    t = Table(tb, s5._parent)
    for c, x in zip(t.rows[0].cells, ['Caso', 'Descripción', 'Origen', e1, e2]):
        poner(c, x)
    for n in nuevos:
        tb.append(copy.deepcopy(modelo))
        ciclo = {'PI-CP': 'Ciclo 1', 'PI-C2': 'Ciclo 2', 'PI-C3': 'Ciclo 3'}.get(n[:5], 'Ciclo 1' if n in ('PU-CP-01', 'PU-CP-02', 'PU-CP-03') else 'Ciclo 2')
        for c, x in zip(Table(tb, s5._parent).rows[-1].cells, [n, d22['por_id'][n]['caso'], ciclo, ok(d18, n), ok(d22, n)]):
            poner(c, x)
    v = copy.deepcopy(next(p for p in pars if not p.text.strip())._p); s5._p.addprevious(v)
    con = next(p for p in pars if p.text.startswith('Los 3'))
    antes = con.text.split(' Pendiente:')[0].replace('Las 1 fallas del sprint se corrigieron y se re-probaron', 'La falla del sprint se corrigió y se re-probó')
    parrafo(con, antes + ' Después de los ciclos de pruebas 1, 2 y 3 de El Contratante se repitieron todas las pruebas (%s y %s) sin fallas, con %d casos nuevos. '
            'Las 20 incidencias de esos ciclos están corregidas; su detalle está en el formato UAT-01 del Sprint 2.' % (e1, e2, len(nuevos)))
    fin = d.element.body[-2]
    if fin.tag == qn('w:p') and not Paragraph(fin, d._body).text.strip():   # renglón final mínimo: evita una página en blanco
        pf = Paragraph(fin, d._body)
        pf.paragraph_format.space_before = pf.paragraph_format.space_after = 0
        pf.paragraph_format.line_spacing = Pt(1)
    d.save(ruta)
    print('historial', tipo, len(base), len(nuevos), e1, e2)


historial(os.path.join(PU, 'Historial_Pruebas_Unitarias_Sprint2_Multipagos_CyG.docx'), '01_unitarias', ('PU-CP',),
          '4.2 Casos agregados por los ciclos de pruebas 1, 2 y 3 (%d casos)', 'PU')
historial(os.path.join(QA, 'Historial_Pruebas_QA_Sprint2_Multipagos_CyG.docx'), '02_integracion', ('PI-CP', 'PI-C2', 'PI-C3'),
          '4.3 Casos agregados por los ciclos de pruebas 1, 2 y 3 (%d casos)', 'QA')

# ------------------------------------------------------------------ incidencias de los tres ciclos
C1, C2, C3 = 'Ciclo 1 (14/12)', 'Ciclo 2 (17/12)', 'Ciclo 3 (22/12)'
F1, F2, F3 = 'Corregida 14/12/2026', 'Corregida 18/12/2026', 'Corregida 22/12/2026'
# (requisito, severidad, descripción, pasos, ciclo, punto, estado, cierre, pruebas)
I = [
    ('RF-SER-TRA', 'Baja', 'Falta el botón Limpiar en el historial de transacciones.', 'Servicios › Transacciones › Historial.', C1, 'Servicios 1', 'Cerrada', F1, 'PI-CP-05'),
    ('RF-SER-TRA', 'Media', 'La plataforma debe ser parametrizable (crear, activar o desactivar) y el select debe permitir escribir para buscar.', 'Servicios › Transacciones › campo Plataforma.', C1, 'Servicios 2', 'Cerrada', F1 + '. Nuevo submódulo Plataformas', 'PI-CP-01'),
    ('RF-SER-TRA', 'Media', 'El tipo de transacción debe listar solo los tipos con la palabra clave de la plataforma elegida.', 'Elegir PUNTORED y abrir Tipo de transacción.', C1, 'Servicios 3', 'Cerrada', F1, 'PI-CP-02 · PU-CP-01'),
    ('RF-PAR-SER', 'Baja', 'Incluir un tercer tipo de servicio «Otro», además de Billetera y Papelería.', 'Parametrización › Servicios › Nuevo.', C1, 'Servicios 4', 'Cerrada', F1, 'PI-CP-04'),
    ('RF-SER-TRA\nRN-GEN-07', 'Media', 'El Administrador debe poder editar una transacción registrada.', 'Historial de transacciones › Acciones.', C1, 'Servicios 5', 'Cerrada', F1, 'PI-CP-03 · PU-CP-02 y 03'),
    ('RF-PRO-VTA', 'Baja', 'Falta el botón Limpiar en el historial de ventas.', 'Productos › Venta de artículos › Historial.', C1, 'Productos 1', 'Cerrada', F1, 'PI-CP-05'),
    ('RF-PRO-VTA', 'Baja', 'El filtro Categoría del historial de ventas debe permitir varias categorías.', 'Historial de ventas › Categoría.', C1, 'Productos 2', 'Cerrada', F1, 'PI-CP-06'),
    ('RF-PRO-VTA\nRN-INV-09', 'Media', 'El Administrador debe poder editar una venta registrada.', 'Historial de ventas › Acciones.', C1, 'Productos 3', 'Cerrada', F1 + '. El stock se ajusta', 'PI-CP-07'),
    ('RF-SER-TRA', 'Media', 'Con una plataforma sin palabra clave («NO APLICA») se listan todos los tipos; deben salir solo los que no tienen palabra clave.', 'Elegir NO APLICA y abrir Tipo de transacción.', C2, 'Servicios 1', 'Cerrada', F2, 'PI-C2-01 · PU-CP-04'),
    ('RF-PAR-SER', 'Baja', 'En los servicios de tipo «Otro» el precio unitario debe ser opcional.', 'Parametrización › Servicios › tipo Otro.', C2, 'Servicios 2', 'Cerrada', F2 + '. Ver también UAT-018', 'PI-C2-02'),
    ('RF-SER-OTR', 'Media', 'Para los servicios «Otro» sin precio se debe digitar el valor unitario (obligatorio) y calcular el total.', 'Servicios › Otros servicios › servicio Otro.', C2, 'Servicios 3', 'Cerrada', F2, 'PI-C2-02'),
    ('RF-SER-OTR\nRN-GEN-07', 'Media', 'Los registros de otros servicios deben poder editarse, solo por el Administrador.', 'Historial de otros servicios › Acciones.', C2, 'Servicios 4', 'Cerrada', F2, 'PI-C2-03'),
    ('Usabilidad', 'Baja', 'Los nombres largos de los servicios se desbordan en las tarjetas.', 'Servicios › Otros servicios › tarjetas.', C2, 'Servicios 5', 'Cerrada', F2, 'Revisión en navegador'),
    ('RF-SER-TRA\nRF-SER-OTR', 'Media', 'El Administrador debe poder anular (inhabilitar) una transacción u otro servicio registrado por error.', 'Historiales › Acciones › Anular.', C2, 'Servicios 6', 'Cerrada', F2 + '. Ver también UAT-019', 'PI-C2-03 y 04 · PU-CP-05'),
    ('RF-PRO-VTA\nRN-INV-09', 'Media', 'El Administrador debe poder anular una venta registrada por error.', 'Historial de ventas › Acciones › Anular.', C2, 'Productos 1', 'Cerrada', F2 + '. Las unidades vuelven', 'PI-C2-05'),
    ('RF-INV-ENT\nRF-INV-SAL', 'Media', 'El Administrador debe poder editar o anular un movimiento de inventario mal ingresado.', 'Inventario › Movimientos › Acciones.', C2, 'Inventario 1', 'Cerrada', F2 + '. El stock se ajusta', 'PI-C2-06'),
    ('RF-INV-SAL', 'Baja', 'En Existencias falta un botón directo para Salida / Ajuste.', 'Inventario › Existencias.', C2, 'Inventario 2', 'Cerrada', F2, 'PI-C2-06'),
    ('RF-PAR-SER', 'Baja', 'El precio unitario de los servicios «Otro» ya es opcional, pero conserva el asterisco de obligatorio.', 'Parametrización › Servicios › editar uno de tipo Otro.', C3, '1', 'Corregida', F3, 'PI-C3-01'),
    ('Usabilidad', 'Baja', 'El botón Anular se ve como un punto; no tiene un ícono claro, en todos los módulos que lo usan.', 'Historiales y Movimientos › Acciones.', C3, '2', 'Corregida', F3 + '. También Habilitar', 'PI-C3-02'),
    ('13.1 Seguridad', 'Baja', 'Al definir la contraseña no se puede ver lo que se escribe ni confirmar que cumple los parámetros.', 'Primer ingreso o Cambiar contraseña.', C3, '3', 'Corregida', F3, 'PI-C3-03'),
]

# ------------------------------------------------------------------ 2. informe QA de re-prueba
q18, q22, u22 = cargar(R18, '02_integracion'), cargar(R22, '02_integracion'), cargar(R22, '01_unitarias')
CASOS = dict(u22['por_id'], **q22['por_id'])


def estado(ids):
    return 'Aprobado' if all(CASOS[i]['ok'] for i in ids) else 'Fallido'


q = Plantilla()
q.titulo('INFORME DE PRUEBAS QA – RE-PRUEBA DE LOS CICLOS 1, 2 Y 3', 'Sprint 2 · Sistema de Gestión Operativa – Multipagos C&G')
q.datos([
    ('Ciclo', 'Re-prueba después de las correcciones de los ciclos de pruebas 1 (14/12/2026), 2 (17/12/2026) y 3 (22/12/2026) de El Contratante'),
    ('Fecha de ejecución', q22['fh'] + ' · ambiente local de desarrollo (DEV)'),
    ('Resultado', 'Integración y seguridad: %d de %d aprobadas · Concurrencia de ventas: %s · Incidencias: %d de %d corregidas'
     % (q22['ok'], q22['total'], 'cumple' if concurrencia(R22) else 'no cumple', len(I), len(I))),
    ('Navegador', 'Motor Chromium (escritorio)'),
    ('Evidencias', '5. Pruebas unitarias/Sprint 2/evidencias/%s · 7. Pruebas UAT/Sprint 2/Incidencias' % R22),
    ('Ejecutó', 'Jogan Felipe Rengifo Solarte – El Contratista'),
])
q.h('1. Criterios de aceptación del Sprint 2')
q.tabla([1200, 4900, 1700, 1555], ['Criterio', 'Escenario', 'Prueba', 'Resultado'], [
    [a, b, c, estado([c])] for a, b, c in [
        ('CA-04 a 07', 'Transacciones de $10.000, $400.000, $600.000 y $800.000 → servicio $1.000, $1.500, $2.000 y $3.000', 'PI-TR-01'),
        ('CA-08', 'Otros servicios: 3 × $500 = $1.500', 'PI-OT-01'),
        ('CA-09', 'Vender 2 unidades con stock 20 → stock 18', 'PI-VE-01'),
        ('CA-10', 'Vender más unidades que el stock: se bloquea', 'PI-VE-02'),
        ('CA-11', 'Entrada de 10 unidades a stock 20 → stock 30', 'PI-IV-01'),
        ('CA-12', 'Stock igual al mínimo: alerta de reposición', 'PI-VE-05'),
        ('CA-13', 'Inventario valorizado = cantidad × costo', 'PI-IV-08'),
        ('CA-16', 'Operación duplicada: el sistema la detecta', 'PI-TR-05'),
        ('CA-17', 'Transacción de $5.000 → servicio $0', 'PI-TR-01'),
        ('CA-18', 'Transacción mayor a $1.000.000: alerta y no registra', 'PI-TR-02')]])
q.h('2. Incidencias de los ciclos de pruebas y su re-prueba')
q.tabla([950, 1650, 4200, 1500, 1055], ['ID', 'Origen', 'Incidencia', 'Prueba', 'Resultado'],
        [['UAT-%03d' % n, x[4].split(' (')[0] + ' · ' + x[5], x[2], x[8], 'Aprobado'] for n, x in enumerate(I, 1)])
q.h('3. Ciclo de pruebas 3: antes y después')
for n, t in ((1, 'Punto 1. Precio unitario: el asterisco solo aparece cuando es obligatorio (Papelería); en «Otro» dice «opcional».'),
             (2, 'Punto 2. Ícono de anular en Transacciones, Otros servicios, Venta de artículos y Movimientos. Un registro anulado muestra el ícono de habilitar.'),
             (3, 'Punto 3. Cada campo de contraseña tiene un botón para verla y los parámetros se marcan al cumplirse, mientras se escribe.')):
    q.p(t, negrita=True).paragraph_format.keep_with_next = True
    for cuando, ancho in (('antes', (8.5, 4.2, 6.5)[n - 1]), ('despues', (12.5, 9.5, 7.5)[n - 1])):
        q.p('Antes (captura de El Contratante):' if cuando == 'antes' else 'Después (%s):' % FECHA).paragraph_format.keep_with_next = True
        q.imagen(os.path.join(INC, 'Ciclo_3_punto_%d_%s.png' % (n, cuando)), ancho)
q.h('4. Alcance de esta re-prueba')
q.vinetas([
    'Se repitieron todas las pruebas automáticas de integración, seguridad y concurrencia de ventas. La carga con un año de operación (200.000 transacciones) no se repitió: '
    'su último resultado es el de la ejecución oficial (informe QA-01 v2).',
    'La revisión en pantalla se hizo en motor Chromium. Edge y Firefox siguen pendientes para la QA integral.',
    'Las correcciones del ciclo 3 quedan pendientes de verificación de El Contratante en el ambiente UAT.',
])
q.guardar(os.path.join(QA, 'Informe_QA_Re-prueba_Ciclos_1_a_3_Sprint2_Multipagos_CyG.docx'))

# ------------------------------------------------------------------ 3. formato UAT-01
d = docx.Document(os.path.join(UAT, 'Acta_UAT-01_Sprint2_Multipagos_CyG.docx'))
g = d.tables[0]
poner(g.rows[1].cells[1], 'Ciclos de pruebas de El Contratante: 14/12/2026, 17/12/2026 y 22/12/2026 (cronograma ítem 21: 04 y 05/01/2027)')
poner(g.rows[2].cells[1], 'https://multipago.creativapublicidadytecnologia.com/uat/')
poner(g.rows[3].cells[1], 'v1.2.0-sprint3 (la que muestra el pie del menú en UAT); incluye los módulos del Sprint 2')
t = next(t for t in d.tables if t.cell(0, 0).text.strip() == 'ID')
modelo = copy.deepcopy(t.rows[-1]._tr)
while len(t.rows) - 1 < len(I):
    t._tbl.append(copy.deepcopy(modelo))
for n, x in enumerate(I, 1):
    vals = ['UAT-%03d' % n, x[0], x[1], x[2], x[3], 'Incidencias/\n%s\npunto %s' % (x[4], x[5]), x[6], x[7]]
    for k, (c, v) in enumerate(zip(t.rows[n].cells, vals)):
        poner(c, v, pt=7, bold=(k == 0))
ANCHOS = [520000, 800000, 650000, 1010000, 1050000, 650000, 600000, 665425]
for gc, w in zip(t._tbl.tblGrid.findall(qn('w:gridCol')), ANCHOS):
    gc.set(qn('w:w'), str(int(Emu(w).twips)))
for row in t.rows:
    for c, w in zip(row.cells, ANCHOS):
        c.width = Emu(w)
ref = next(p for p in d.paragraphs if p.text.strip().startswith('10. En Inicio'))
for txt in [
    '11. Parametrización › Plataformas: revise la palabra clave de cada plataforma. En Transacciones, al elegir una plataforma el tipo solo muestra sus tipos; con una plataforma sin palabra clave («NO APLICA») solo salen los tipos que no son de ninguna plataforma.',
    '12. Servicios › Otros servicios: con un servicio de tipo «Otro» sin precio, digite el valor unitario y verifique que el total sea cantidad × valor unitario.',
    '13. Con el administrador, en los historiales de Transacciones, Otros servicios y Venta de artículos y en Inventario › Movimientos, use Editar y Anular (con motivo). Un registro anulado queda marcado y deja de sumar; una venta anulada devuelve las unidades al inventario. Con el Cajero esas opciones no aparecen.',
    '14. Parametrización › Servicios: en un servicio de tipo «Otro» el precio unitario dice «opcional», sin asterisco. En Cambiar contraseña, use el botón del ojo para ver lo que escribe y revise que los parámetros se marquen al cumplirse.',
]:
    n = copy.deepcopy(ref._p); ref._p.addnext(n)
    ref = Paragraph(n, ref._parent); parrafo(ref, txt)
d.save(os.path.join(UAT, 'Formato_UAT-01_Recorrido_Sprint2_Incidencias_Multipagos_CyG.docx'))
print('uat', len(I))
