"""Genera los formatos v2 por sprint (PU-01 y QA-01) con evidencias de fallas: captura antes y después.

Parte de los formatos v1 de las carpetas 5 y 6 (mismo diseño) y los guarda como archivos nuevos:
  5. Pruebas unitarias/Formato_PU-01_v2_Pruebas_Unitarias_por_Sprint_Multipagos_CyG.docx
  6. Pruebas QAs/Formato_QA-01_v2_Pruebas_QA_por_Sprint_Multipagos_CyG.docx
"""
import copy
import os
import docx
from docx.oxml.ns import qn
from docx.text.paragraph import Paragraph
from docx.table import Table

from docx_util import poner, asegurar_filas, parrafo_con, reemplazar_parrafo

RAIZ = os.path.abspath(os.path.join(os.path.dirname(__file__), '..', '..', '..', '..'))
PU_DIR = os.path.join(RAIZ, '5. Pruebas unitarias')
QA_DIR = os.path.join(RAIZ, '6. Pruebas QAs')
W = qn('w:val')
ANCHO = 9355


# ---------------------------------------------------------------- utilidades XML

def _el(tag, **attrs):
    from docx.oxml import OxmlElement
    e = OxmlElement(tag)
    for k, v in attrs.items():
        e.set(qn(k), str(v))
    return e


def celda_base(tabla, fila):
    return tabla.rows[fila].cells[0]._tc


def nueva_tabla(modelo, anchos, filas):
    """Tabla con el estilo de `modelo`. filas: [(tipo, [(texto, span), ...], alto_twips)]
    tipo: 'enc' (gris, negrita), 'dato', 'foto' (alto fijo, texto gris centrado)."""
    tbl = copy.deepcopy(modelo._tbl)
    for tr in tbl.findall(qn('w:tr')):
        tbl.remove(tr)
    grid = tbl.find(qn('w:tblGrid'))
    for g in list(grid):
        grid.remove(g)
    for a in anchos:
        grid.append(_el('w:gridCol', **{'w:w': a}))
    tc_enc = celda_base(modelo, 0)
    tc_dat = celda_base(modelo, 1)
    for tipo, celdas, alto in filas:
        tr = _el('w:tr')
        trpr = _el('w:trPr')
        trpr.append(_el('w:cantSplit'))
        if alto:
            trpr.append(_el('w:trHeight', **{'w:val': alto, 'w:hRule': 'atLeast'}))
        tr.append(trpr)
        col = 0
        for texto, span in celdas:
            tc = copy.deepcopy(tc_enc if tipo == 'enc' else tc_dat)
            tcpr = tc.find(qn('w:tcPr'))
            ancho = sum(anchos[col:col + span])
            tcpr.find(qn('w:tcW')).set(qn('w:w'), str(ancho))
            for gs in tcpr.findall(qn('w:gridSpan')):
                tcpr.remove(gs)
            if span > 1:
                tcpr.insert(1, _el('w:gridSpan', **{'w:val': span}))
            if tipo == 'foto':
                va = tcpr.find(qn('w:vAlign'))
                if va is None:
                    va = _el('w:vAlign')
                    tcpr.append(va)
                va.set(qn('w:val'), 'center')
            # deja un solo párrafo
            ps = tc.findall(qn('w:p'))
            for p in ps[1:]:
                tc.remove(p)
            p = ps[0]
            for r in p.findall(qn('w:r')):
                p.remove(r)
            ppr = p.find(qn('w:pPr'))
            if ppr is None:
                ppr = _el('w:pPr')
                p.insert(0, ppr)
            if tipo == 'foto':
                ppr.append(_el('w:jc', **{'w:val': 'center'}))
            r = _el('w:r')
            rpr = _el('w:rPr')
            if tipo == 'enc':
                rpr.append(_el('w:b'))
            if tipo == 'foto':
                rpr.append(_el('w:i'))
                rpr.append(_el('w:color', **{'w:val': '8C8C8C'}))
            rpr.append(_el('w:sz', **{'w:val': 16}))
            r.append(rpr)
            t = _el('w:t')
            t.text = texto
            t.set('{http://www.w3.org/XML/1998/namespace}space', 'preserve')
            r.append(t)
            p.append(r)
            tr.append(tc)
            col += span
        tbl.append(tr)
    return tbl


def parrafo_tras(ancla_el, modelo_p, texto, negrita=None):
    nuevo = copy.deepcopy(modelo_p._p)
    ancla_el.addnext(nuevo)
    p = Paragraph(nuevo, modelo_p._parent)
    reemplazar_parrafo(p, texto)
    if negrita is not None:
        p.runs[0].bold = negrita
    return nuevo


def bloques_evidencia(modelo, prefijo, n):
    """n bloques EV-xx: datos de la falla, captura ANTES y DESPUÉS, causa y corrección."""
    mitad = ANCHO // 2
    anchos = [mitad, ANCHO - mitad]
    sev = '☐ Crítica  ☐ Alta  ☐ Media  ☐ Baja'
    tablas = []
    for i in range(1, n + 1):
        ev = 'EV-%02d' % i
        filas = [
            ('enc', [('%s  ·  Falla %s-F%02d  ·  Caso ____________  ·  RF / RN ____________' % (ev, prefijo, i), 2)], None),
            ('dato', [('Severidad: ' + sev + '        Detectada: ____/____/______    Corregida: ____/____/______', 2)], None),
            ('dato', [('Falla encontrada (qué se probó, qué se esperaba y qué pasó):', 2)], 560),
            ('enc', [('ANTES – captura del error', 1), ('DESPUÉS – captura tras la corrección', 1)], None),
            ('foto', [('Pegue aquí la captura del error\n(pantalla, mensaje o salida de la prueba)', 1),
                      ('Pegue aquí la captura con la falla corregida\n(misma pantalla o prueba en verde)', 1)], 3600),
            ('dato', [('Archivo: evidencias/%s_antes.png' % ev, 1), ('Archivo: evidencias/%s_despues.png' % ev, 1)], None),
            ('dato', [('Causa:', 2)], 420),
            ('dato', [('Corrección aplicada (archivo / función y commit Git):', 2)], 420),
            ('dato', [('Re-prueba: ☐ OK  ☐ Falla      Caso(s) re-ejecutado(s): ______________________', 2)], None),
        ]
        tbl = nueva_tabla(modelo, anchos, filas)
        # el bloque no se parte entre páginas
        for tr in tbl.findall(qn('w:tr'))[:-1]:
            for p in tr.iter(qn('w:p')):
                ppr = p.find(qn('w:pPr'))
                ppr.append(_el('w:keepNext'))
        tablas.append(tbl)
    return tablas


def insertar_tras(ancla_el, elementos):
    for e in elementos:
        ancla_el.addnext(e)
        ancla_el = e
    return ancla_el


def espacio(modelo_p):
    e = copy.deepcopy(modelo_p._p)
    for r in e.findall(qn('w:r')):
        e.remove(r)
    return e


def renombrar(doc, inicio, nuevo):
    reemplazar_parrafo(parrafo_con(doc, inicio), nuevo)


def separar_saltos(tbl):
    """Convierte '\n' de los textos en saltos de línea de Word."""
    for t in list(tbl.iter(qn('w:t'))):
        if t.text and '\n' in t.text:
            partes = t.text.split('\n')
            t.text = partes[0]
            ultimo = t
            for parte in partes[1:]:
                br = _el('w:br')
                ultimo.addnext(br)
                nt = _el('w:t')
                nt.text = parte
                nt.set('{http://www.w3.org/XML/1998/namespace}space', 'preserve')
                br.addnext(nt)
                ultimo = nt


def guardar(doc, ruta):
    for tbl in doc.element.body.iter(qn('w:tbl')):
        separar_saltos(tbl)
    doc.save(ruta)
    print('DOCX:', ruta)


# ---------------------------------------------------------------- PU-01 v2

def formato_pu():
    doc = docx.Document(os.path.join(PU_DIR, 'Formato_PU-01_Pruebas_Unitarias_Multipagos_CyG.docx'))
    renombrar(doc, 'FORMATO PU-01', 'FORMATO PU-01 v2 – INFORME DE PRUEBAS UNITARIAS POR SPRINT')
    renombrar(doc, 'Se diligencia uno por sprint',
              'Un informe independiente por sprint, con la captura de cada falla y la captura después de corregirla')
    p = parrafo_con(doc, 'Proyecto:')
    reemplazar_parrafo(p, p.text.replace('DFR v1.1', 'DFR v1.2'))

    nota = parrafo_con(doc, 'Codificación: PU-S')
    reemplazar_parrafo(nota, 'Codificación: PU-S<sprint>-<consecutivo>, por ejemplo PU-S2-014. Agregue las filas que necesite. '
                             'Cada caso debe citar el RF o la RN que valida. Guarde la salida de la herramienta y las capturas en '
                             '«5. Pruebas unitarias/Sprint <n>/evidencias/».')

    # 6. Fallas: tabla con ID de falla, severidad y referencia a la evidencia
    t6 = doc.tables[5]
    filas = [('enc', [(x, 1) for x in ['ID falla', 'Caso', 'RF / RN', 'Severidad', 'Falla encontrada', 'Corrección aplicada', 'Evidencia', 'Re-prueba']], None)]
    for i in range(1, 6):
        filas.append(('dato', [('PU-S_-F%02d' % i, 1), ('', 1), ('', 1), ('', 1), ('', 1), ('', 1), ('EV-%02d' % i, 1), ('☐ OK ☐ Falla', 1)], None))
    nuevo6 = nueva_tabla(t6, [1050, 850, 800, 950, 1855, 1850, 900, 1100], filas)
    t6._tbl.addprevious(nuevo6)
    t6._tbl.getparent().remove(t6._tbl)

    tit7 = parrafo_con(doc, '7. CONCLUSIÓN')
    modelo_nota = parrafo_con(doc, 'El contrato exige una cobertura')
    # 7. Evidencias (nueva), antes de la conclusión
    nueva_tit = copy.deepcopy(tit7._p)
    tit7._p.addprevious(nueva_tit)
    reemplazar_parrafo(Paragraph(nueva_tit, tit7._parent), '7. EVIDENCIAS DE FALLAS Y CORRECCIONES')
    ancla = parrafo_tras(nueva_tit, modelo_nota,
                         'Un bloque por cada falla de la sección 6. A la izquierda la captura del error tal como apareció; a la derecha la '
                         'misma pantalla o prueba después de la corrección. Copie el bloque las veces que necesite. Si el sprint no tuvo '
                         'fallas, escriba «Sin fallas en el sprint» y elimine los bloques.')
    elementos = []
    for tbl in bloques_evidencia(t6, 'PU-S_', 3):
        elementos += [tbl, espacio(modelo_nota)]
    insertar_tras(ancla, elementos)
    reemplazar_parrafo(tit7, '8. CONCLUSIÓN')
    renombrar(doc, '☐  Apto para DEMO',
              '☐  Apto para DEMO y despliegue en UAT: todos los casos aprobados, cobertura de reglas ≥ 70 % y cada falla con su evidencia antes y después.')
    ruta = os.path.join(PU_DIR, 'Formato_PU-01_v2_Pruebas_Unitarias_por_Sprint_Multipagos_CyG.docx')
    guardar(doc, ruta)
    return ruta


# ---------------------------------------------------------------- QA-01 v2

SPRINT_CA = {**{'CA-%02d' % i: 'S1' for i in (1, 2, 3)},
             **{'CA-%02d' % i: 'S2' for i in (4, 5, 6, 7, 8, 9, 10, 11, 12, 13, 16, 17, 18)},
             **{'CA-%02d' % i: 'S3' for i in (14, 15, 19, 20)}}
SPRINT_MOD = {'Seguridad y acceso': 'S1', 'Parametrización': 'S1', 'Servicios': 'S2', 'Productos e inventario': 'S2',
              'Reportes': 'S3', 'Arqueo de caja': 'S3', 'PYG': 'S3', 'Transversal': 'S1–S3'}


def formato_qa():
    doc = docx.Document(os.path.join(QA_DIR, 'Formato_QA-01_Pruebas_QA_Integrales_Multipagos_CyG.docx'))
    pu = docx.Document(os.path.join(PU_DIR, 'Formato_PU-01_Pruebas_Unitarias_Multipagos_CyG.docx'))
    renombrar(doc, 'FORMATO QA-01', 'FORMATO QA-01 v2 – INFORME DE PRUEBAS QA POR SPRINT')
    renombrar(doc, 'Regresión de todo el sistema',
              'Un informe independiente por sprint, con la captura de cada incidencia y la captura después de corregirla. '
              'El del Sprint 3 incluye la regresión completa (Fase 3)')
    p = parrafo_con(doc, 'Proyecto:')
    reemplazar_parrafo(p, p.text.replace('DFR v1.1', 'DFR v1.2'))

    # 1. Datos generales: fila «Sprint» y «Módulos probados» al inicio (copiadas del PU-01)
    t1 = doc.tables[0]
    for etiqueta, valor in (('Módulos probados', ''), ('Sprint', '☐ Sprint 1    ☐ Sprint 2    ☐ Sprint 3')):
        tr = copy.deepcopy(t1.rows[0]._tr)
        t1._tbl.find(qn('w:tr')).addprevious(tr)
        poner(t1.rows[0].cells[0], etiqueta)
        poner(t1.rows[0].cells[1], valor)
    fila_amb = [r for r in t1.rows if r.cells[0].text.startswith('Ambiente')][0]
    poner(fila_amb.cells[1], '☐ Local    ☐ UAT – URL: ______________________')

    # 2. CA: sprint en el ID y opción N/A
    t2 = doc.tables[1]
    for r in t2.rows[1:]:
        ca = r.cells[0].text.strip()
        poner(r.cells[0], '%s (%s)' % (ca, SPRINT_CA[ca]))
        poner(r.cells[4], '☐ Aprob. ☐ Fall. ☐ N/A')
    renombrar(doc, 'CA-16 depende',
              'Entre paréntesis, el sprint al que pertenece cada CA. Ejecute los del sprint y marque N/A los demás; en el Sprint 3 se '
              'ejecutan los 20 como regresión. Estado: Aprobado / Fallido / N/A. Un CA fallido debe tener su incidencia en la sección 5 '
              'y su evidencia en la sección 6.')

    # 3. Regresión por módulo: sprint y N/A
    t3 = doc.tables[2]
    for r in t3.rows[1:]:
        m = r.cells[0].text.strip()
        poner(r.cells[0], '%s (%s)' % (m, SPRINT_MOD.get(m, '')))
        poner(r.cells[2], '☐ OK ☐ Falla ☐ N/A')

    # 4. No funcionales: N/A
    t4 = doc.tables[3]
    for r in t4.rows[1:]:
        poner(r.cells[2], '☐ OK ☐ Falla ☐ N/A')

    # 5. Matriz de incidencias: código por sprint y referencia a la evidencia
    t5 = doc.tables[4]
    for i, r in enumerate(t5.rows[1:], 1):
        poner(r.cells[0], 'QA-S_-%03d' % i)
        poner(r.cells[5], 'EV-%02d' % i)

    # 6. Evidencias (nueva), antes del resumen
    tit_res = parrafo_con(doc, '6. RESUMEN DE RESULTADOS')
    nota_sev = parrafo_con(doc, 'Severidad (Cláusula 6)')
    nueva_tit = copy.deepcopy(tit_res._p)
    tit_res._p.addprevious(nueva_tit)
    reemplazar_parrafo(Paragraph(nueva_tit, tit_res._parent), '6. EVIDENCIAS DE INCIDENCIAS Y CORRECCIONES')
    ancla = parrafo_tras(nueva_tit, nota_sev,
                         'Un bloque por cada incidencia de la sección 5. A la izquierda la captura del error tal como lo vio el probador; a la '
                         'derecha la misma pantalla después de la corrección y la re-prueba. Copie el bloque las veces que necesite. Guarde las '
                         'imágenes en «6. Pruebas QAs/Sprint <n>/evidencias/». Si el sprint no tuvo incidencias, escriba «Sin incidencias» y '
                         'elimine los bloques.')
    elementos = []
    for tbl in bloques_evidencia(t5, 'QA-S_', 3):
        elementos += [tbl, espacio(nota_sev)]
    insertar_tras(ancla, elementos)
    reemplazar_parrafo(tit_res, '7. RESUMEN DE RESULTADOS')

    # 7. Resumen: totales del sprint
    t_res = [t for t in doc.tables if t.rows[0].cells[0].text.startswith('Indicador')][0]
    for r in t_res.rows:
        c0 = r.cells[0].text
        if c0.startswith('Criterios de aceptación'):
            poner(r.cells[0], 'Criterios de aceptación del sprint')
            poner(r.cells[1], '')
        elif c0.startswith('Regresión funcional') or c0.startswith('Requisitos no funcionales'):
            poner(r.cells[1], '')

    renombrar(doc, '7. CRITERIO DE SALIDA', '8. CRITERIO DE SALIDA Y DICTAMEN')
    renombrar(doc, 'El informe QA se aprueba',
              'Cada sprint se aprueba con el 100 % de sus CA ejecutados, 0 incidencias críticas o altas abiertas y cada incidencia con su '
              'evidencia antes y después. El informe del Sprint 3, con la regresión completa de CA-01 a CA-20, habilita el Hito 2 – QA '
              'aprobado (25 %, $375.000 COP) (Cláusula 3, Fase 3).')
    renombrar(doc, '☐  QA APROBADO', '☐  QA DEL SPRINT APROBADO: se cumplen los criterios de salida.')
    ruta = os.path.join(QA_DIR, 'Formato_QA-01_v2_Pruebas_QA_por_Sprint_Multipagos_CyG.docx')
    guardar(doc, ruta)
    return ruta


if __name__ == '__main__':
    formato_pu()
    formato_qa()
