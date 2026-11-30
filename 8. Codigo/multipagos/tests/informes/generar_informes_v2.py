"""Informes PU-01 v2 y QA-01 v2 por sprint, con la evidencia de cada falla (captura antes y después).

Parte de los informes ya diligenciados de cada sprint (casos, cobertura, criterios, resumen) y les
aplica la estructura v2: tabla de fallas con su evidencia y bloques «antes / después» con las imágenes
de «<carpeta>/Sprint n/evidencias/EV-xx_antes.png | _despues.png».

  python tests/informes/generar_informes_v2.py
"""
import copy
import os
import sys

import docx
from docx.oxml.ns import qn
from docx.shared import Cm
from docx.table import Table
from docx.text.paragraph import Paragraph

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
import generar_formatos_v2 as F
from docx_util import poner, lineas, parrafo_con, reemplazar_parrafo, MARCA, CAJA
from evidencias_v2 import PU, QA

RAIZ = r'C:\xampp\htdocs\harol_soft'
PU_DIR = os.path.join(RAIZ, '5. Pruebas unitarias')
QA_DIR = os.path.join(RAIZ, '6. Pruebas QAs')
REPRUEBA = ('Re-prueba de regresión del 23/11/2026 09:32 sobre el sistema actual: 115/115 pruebas unitarias y 122/122 de integración y '
            'seguridad superadas, 0 fallidas (incluye la corrección QA-S1-008 del mismo día).')
SPRINT_CA = F.SPRINT_CA
MODULOS = {
    1: 'Seguridad y acceso, roles y permisos, bitácora de auditoría, parametrización (servicios, productos y categorías) y panel principal.',
    2: 'Transacciones financieras con tarifa automática, otros servicios, venta de artículos integrada con inventario, entradas, salidas, '
       'ajustes y existencias.',
    3: 'Reportes RF-REP-01 a 10 con exportación a Excel, arqueo de caja y PYG mensual. Incluye la regresión de los Sprints 1 y 2.',
}


def tabla(tbl, doc):
    return Table(tbl, doc._body)


def sev_marcada(sev):
    return '  '.join((MARCA if s == sev else CAJA) + ' ' + s for s in ('Crítica', 'Alta', 'Media', 'Baja'))


def poner_imagen(celda, ruta, ancho_cm=7.7):
    p = celda.paragraphs[0]
    for r in list(p.runs):
        r._r.getparent().remove(r._r)
    for br in p._p.findall('.//' + qn('w:br')):
        br.getparent().remove(br)
    p.add_run().add_picture(ruta, width=Cm(ancho_cm))


def llenar_bloque(t, f, carpeta_ev, rel):
    r = t.rows
    poner(r[0].cells[0], '%s  ·  Falla %s  ·  Caso %s  ·  RF / RN %s' % (f['ev'], f['codigo'], f['caso'], f['rfrn']), negrita=True)
    poner(r[1].cells[0], 'Severidad: %s        Detectada: %s    Corregida: %s' % (sev_marcada(f['severidad']), f['detectada'], f['corregida']))
    lineas(r[2].cells[0], ['Falla encontrada: ' + f['falla'], 'Pasos: ' + f['pasos']])
    for k, lado in enumerate(('antes', 'despues')):
        poner_imagen(r[4].cells[k], os.path.join(carpeta_ev, '%s_%s.png' % (f['ev'], lado)))
        lineas(r[5].cells[k], ['Archivo: %s/%s_%s.png' % (rel, f['ev'], lado), 'Origen: ' + f['origen_' + lado]])
    poner(r[6].cells[0], 'Causa: ' + f['causa'])
    poner(r[7].cells[0], 'Corrección aplicada: ' + f['correccion'])
    poner(r[8].cells[0], 'Re-prueba: %s OK  %s Falla      Caso(s) re-ejecutado(s): %s' % (MARCA, CAJA, f['reprueba']))


def seccion_evidencias(doc, antes_de, titulo, intro, modelo_tabla, modelo_p, fallas, prefijo, carpeta_ev, rel):
    """Inserta la sección de evidencias (título, introducción y un bloque lleno por falla) antes del párrafo `antes_de`."""
    nueva_tit = copy.deepcopy(antes_de._p)
    antes_de._p.addprevious(nueva_tit)
    reemplazar_parrafo(Paragraph(nueva_tit, antes_de._parent), titulo)
    ancla = F.parrafo_tras(nueva_tit, modelo_p, intro)
    elementos = []
    for tbl, f in zip(F.bloques_evidencia(modelo_tabla, prefijo, len(fallas)), fallas):
        F.separar_saltos(tbl)
        llenar_bloque(tabla(tbl, doc), f, carpeta_ev, rel)
        elementos += [tbl, F.espacio(modelo_p)]
    F.insertar_tras(ancla, elementos)


def anexar_observacion(doc, texto):
    obs = parrafo_con(doc, 'Observaciones:')
    reemplazar_parrafo(obs, obs.text.rstrip() + ' ' + texto)


# ====================================================================== PU-01 v2
def informe_pu(n):
    doc = docx.Document(os.path.join(PU_DIR, 'Sprint %d' % n, 'Informe_PU-01_Sprint%d_Multipagos_CyG.docx' % n))
    fallas = PU[n]
    F.renombrar(doc, 'FORMATO PU-01', 'FORMATO PU-01 v2 – INFORME DE PRUEBAS UNITARIAS · SPRINT %d' % n)
    F.renombrar(doc, 'Se diligencia uno por sprint',
                'Informe independiente del Sprint %d, con la captura de cada falla y la captura después de corregirla' % n)

    # 6. Fallas: tabla v2 (ID, caso, RF/RN, severidad, falla, corrección, evidencia, re-prueba)
    t6 = doc.tables[5]
    filas = [('enc', [(x, 1) for x in ['ID falla', 'Caso', 'RF / RN', 'Severidad', 'Falla encontrada', 'Corrección aplicada', 'Evidencia',
                                        'Re-prueba']], None)]
    for f in fallas:
        filas.append(('dato', [(f['codigo'], 1), (f['caso'], 1), (f['rfrn'], 1), (f['severidad'], 1), (f['falla'], 1),
                               (f['correccion'], 1), (f['ev'], 1), (MARCA + ' OK ' + CAJA + ' Falla', 1)], None))
    nuevo6 = F.nueva_tabla(t6, [1050, 850, 800, 950, 1855, 1850, 900, 1100], filas)
    t6._tbl.addprevious(nuevo6)
    t6._tbl.getparent().remove(t6._tbl)
    nota_modelo = parrafo_con(doc, 'El contrato exige una cobertura')
    F.parrafo_tras(nuevo6, nota_modelo,
                   'Aquí van las fallas que detectaron las pruebas unitarias del sprint. Las que detectaron las pruebas de integración, carga '
                   'y navegador están, con su evidencia, en el informe QA-01 v2 del Sprint %d («6. Pruebas QAs/Sprint %d/»).' % (n, n))

    carpeta_ev = os.path.join(PU_DIR, 'Sprint %d' % n, 'evidencias')
    seccion_evidencias(doc, parrafo_con(doc, '7. CONCLUSIÓN'), '7. EVIDENCIAS DE FALLAS Y CORRECCIONES',
                       'Un bloque por cada falla de la sección 6. A la izquierda, la captura del error; a la derecha, la misma prueba después de '
                       'la corrección. «Reproducción» significa que la prueba se ejecutó en una copia aislada del sistema a la que se le quitó '
                       'solo esa corrección; el sistema real no se modificó. Las imágenes están en «5. Pruebas unitarias/Sprint %d/evidencias/».' % n,
                       doc.tables[5], nota_modelo, fallas, 'PU-S%d' % n, carpeta_ev, 'evidencias')
    F.renombrar(doc, '7. CONCLUSIÓN', '8. CONCLUSIÓN')
    anexar_observacion(doc, 'Cada falla tiene su evidencia antes y después (sección 7). ' + REPRUEBA)
    destino = os.path.join(PU_DIR, 'Sprint %d' % n, 'Informe_PU-01_v2_Sprint%d_Multipagos_CyG.docx' % n)
    F.guardar(doc, destino)
    return destino


# ====================================================================== QA-01 v2
def informe_qa(n):
    doc = docx.Document(os.path.join(QA_DIR, 'Sprint %d' % n, 'Informe_QA-01_Avance_Sprint%d_Multipagos_CyG.docx' % n))
    fallas = QA[n]
    F.renombrar(doc, 'FORMATO QA-01', 'FORMATO QA-01 v2 – INFORME DE PRUEBAS QA · SPRINT %d' % n)
    F.renombrar(doc, 'INFORME DE AVANCE',
                'Informe independiente del Sprint %d, con la captura de cada incidencia y la captura después de corregirla%s. La QA integral '
                'de la Fase 3 (25/01/2027 – 02/02/2027) repite la regresión completa en UAT.' % (n, '; incluye la regresión de los Sprints 1 y 2' if n > 1 else ''))

    # 1. Datos generales: Sprint y módulos probados
    t1 = doc.tables[0]
    for etiqueta, valor in (('Módulos probados', MODULOS[n]),
                            ('Sprint', '  '.join((MARCA if k == n else CAJA) + ' Sprint %d' % k for k in (1, 2, 3)))):
        tr = copy.deepcopy(t1.rows[0]._tr)
        t1._tbl.find(qn('w:tr')).addprevious(tr)
        poner(t1.rows[0].cells[0], etiqueta)
        poner(t1.rows[0].cells[1], valor)

    # 2. CA: sprint de cada criterio; los de sprints posteriores, N/A
    for r in doc.tables[1].rows[1:]:
        ca = r.cells[0].text.strip()
        sp = int(SPRINT_CA[ca][1])
        poner(r.cells[0], '%s (S%d)' % (ca, sp))
        if sp > n:
            poner(r.cells[4], 'N/A (Sprint %d)' % sp)
    F.renombrar(doc, 'CA-16 depende',
                'Entre paréntesis, el sprint de cada criterio. Los de sprints posteriores figuran como N/A; los de sprints anteriores se '
                're-ejecutaron como regresión. Estado: Aprobado / Fallido / N/A.')

    # 5. Matriz de incidencias del sprint, con su evidencia
    tin = doc.tables[4]
    F.asegurar_filas(tin, len(fallas))
    for i, f in enumerate(fallas, start=1):
        c = tin.rows[i].cells
        poner(c[0], f['codigo'])
        poner(c[1], f['rfrn'])
        poner(c[2], f['severidad'])
        corto = f['falla'].split('. ')[0].split(' Medido')[0]
        poner(c[3], (corto if len(corto) <= 170 else corto[:167].rsplit(' ', 1)[0] + '…') + ' (detalle en %s)' % f['ev'])
        poner(c[4], f['pasos'])
        poner(c[5], f['ev'])
        poner(c[6], 'Cerrada con observación' if 'observación' in f['corregida'] else 'Cerrada')
        poner(c[7], f['corregida'].split(' ')[0] if 'observación' in f['corregida'] else f['corregida'].split(' · ')[-1])

    # 6. Evidencias (nueva), antes del resumen
    carpeta_ev = os.path.join(QA_DIR, 'Sprint %d' % n, 'evidencias')
    seccion_evidencias(doc, parrafo_con(doc, '6. RESUMEN DE RESULTADOS'), '6. EVIDENCIAS DE INCIDENCIAS Y CORRECCIONES',
                       'Un bloque por cada incidencia de la sección 5. A la izquierda, la captura del error; a la derecha, la misma pantalla o prueba '
                       'después de la corrección y la re-prueba. «Ejecución real» es la salida guardada cuando apareció la falla; «reproducción» '
                       'significa que se ejecutó en una copia aislada del sistema a la que se le quitó solo esa corrección (el sistema real no se '
                       'modificó). Las imágenes están en «6. Pruebas QAs/Sprint %d/evidencias/».' % n,
                       tin, parrafo_con(doc, 'Severidad (Cláusula 6)'), fallas, 'QA-S%d' % n, carpeta_ev, 'evidencias')
    F.renombrar(doc, '6. RESUMEN DE RESULTADOS', '7. RESUMEN DE RESULTADOS')
    F.renombrar(doc, '7. CRITERIO DE SALIDA', '8. CRITERIO DE SALIDA Y DICTAMEN')

    # 7. Incidencias por severidad del sprint
    ts = [t for t in doc.tables if t.rows[0].cells[0].text.startswith('Incidencias por severidad')]
    ts = ts[0] if ts else [t for t in doc.tables if t.rows and t.rows[-1].cells[0].text.strip() == 'Baja'][0]
    for r in ts.rows:
        s = r.cells[0].text.strip()
        if s in ('Crítica', 'Alta', 'Media', 'Baja'):
            k = sum(1 for f in fallas if f['severidad'] == s)
            poner(r.cells[1], str(k))
            poner(r.cells[2], str(k))
            poner(r.cells[3], '0')
    anexar_observacion(doc, 'Cada incidencia tiene su evidencia antes y después (sección 6). ' + REPRUEBA)
    destino = os.path.join(QA_DIR, 'Sprint %d' % n, 'Informe_QA-01_v2_Sprint%d_Multipagos_CyG.docx' % n)
    F.guardar(doc, destino)
    return destino


if __name__ == '__main__':
    for n in (1, 2, 3):
        informe_pu(n)
        informe_qa(n)
