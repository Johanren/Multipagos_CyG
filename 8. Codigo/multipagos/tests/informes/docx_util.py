"""Utilidades para diligenciar los formatos .docx del proyecto sin alterar su diseño."""
import copy
from docx.oxml.ns import qn

MARCA = '☒'   # ☒
CAJA = '☐'    # ☐


def poner(celda, texto, negrita=None):
    """Escribe texto en una celda conservando el formato del primer run."""
    parrafos = celda.paragraphs
    p = parrafos[0]
    for extra in parrafos[1:]:
        extra._p.getparent().remove(extra._p)
    runs = p.runs
    if not runs:
        r = p.add_run('')
        runs = [r]
    runs[0].text = texto
    if negrita is not None:
        runs[0].bold = negrita
    for r in runs[1:]:
        r._r.getparent().remove(r._r)


def lineas(celda, textos):
    """Varias líneas en una celda: un párrafo por línea, con el formato del primero."""
    poner(celda, textos[0])
    base = celda.paragraphs[0]._p
    for t in textos[1:]:
        nuevo = copy.deepcopy(base)
        base.getparent().append(nuevo)
        for tnode in nuevo.iter(qn('w:t')):
            tnode.text = ''
        nuevo.findall('.//' + qn('w:t'))[0].text = t
        nuevo.findall('.//' + qn('w:t'))[0].set('{http://www.w3.org/XML/1998/namespace}space', 'preserve')


def marcar(texto, opcion):
    """'☐ OK ☐ Falla' + 'OK' -> '☒ OK ☐ Falla'."""
    i = texto.find(CAJA + ' ' + opcion)
    if i < 0:
        i = texto.find(CAJA + '  ' + opcion)
    if i < 0:
        raise ValueError('Opción no encontrada: %s en %r' % (opcion, texto))
    return texto[:i] + MARCA + texto[i + 1:]


def marcar_celda(celda, opcion):
    poner(celda, marcar(celda.text, opcion))


def asegurar_filas(tabla, n_datos, encabezado=1):
    """Clona la última fila hasta tener n_datos filas de datos (además del encabezado)."""
    while len(tabla.rows) - encabezado < n_datos:
        tr = copy.deepcopy(tabla.rows[-1]._tr)
        tabla._tbl.append(tr)
    while len(tabla.rows) - encabezado > n_datos:
        tabla._tbl.remove(tabla.rows[-1]._tr)


def parrafo_con(doc, inicio):
    for p in doc.paragraphs:
        if p.text.strip().startswith(inicio):
            return p
    raise ValueError('Párrafo no encontrado: ' + inicio)


def reemplazar_parrafo(p, texto):
    runs = p.runs
    runs[0].text = texto
    for r in runs[1:]:
        r._r.getparent().remove(r._r)


def insertar_parrafo_despues(p, texto, negrita=False, tam=None):
    nuevo = copy.deepcopy(p._p)
    p._p.addnext(nuevo)
    from docx.text.paragraph import Paragraph
    np = Paragraph(nuevo, p._parent)
    reemplazar_parrafo(np, texto)
    np.runs[0].bold = negrita
    if tam:
        from docx.shared import Pt
        np.runs[0].font.size = Pt(tam)
    return np


def mantener_con_siguiente(doc, inicios):
    """Evita que un título quede separado de lo que sigue (p. ej. FIRMAS y su tabla)."""
    for p in doc.paragraphs:
        if any(p.text.strip().startswith(i) for i in inicios):
            p.paragraph_format.keep_with_next = True
