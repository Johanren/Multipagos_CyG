"""Plantilla de actas de Multipagos C&G (formato del Acta 002: logos, títulos, tablas y firmas).
Incluye la firma de El Contratista; la de El Contratante queda en blanco para firmar.
"""
import copy
import os
import sys

import docx
from docx.oxml.ns import qn
from docx.shared import Cm
from docx.table import Table
from docx.text.paragraph import Paragraph

AQUI = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, AQUI)
import generar_formatos_v2 as F
from docx_util import reemplazar_parrafo

RAIZ = r'C:\xampp\htdocs\harol_soft'
PLANTILLA = os.path.join(RAIZ, '10. Actas', 'Acta_002_Aprobacion_Documento_Funcional_Multipagos_CyG_20112026.docx')
# Firma de El Contratista (no se versiona)
FIRMA = os.path.join(AQUI, 'firma_contratista.png')


# ------------------------------------------------------------------ plantilla
class Plantilla:
    def __init__(self):
        self.doc = docx.Document(PLANTILLA)
        b = list(self.doc.element.body)
        self.M = {k: copy.deepcopy(b[i]) for k, i in {'titulo': 1, 'sub': 2, 'datos': 3, 'h': 4, 'p': 5, 'tabla': 8, 'vineta': 10,
                                                        'firmas': 27, 'vacio': 28, 'fin': 30}.items()}
        self.modelo = Table(copy.deepcopy(b[8]), self.doc._body)
        for e in b[1:-1]:
            self.doc.element.body.remove(e)
        self.sect = self.doc.element.body[-1]

    def _p(self, k, texto):
        e = copy.deepcopy(self.M[k])
        self.sect.addprevious(e)
        p = Paragraph(e, self.doc._body)
        if texto is not None:
            reemplazar_parrafo(p, texto)
        return p

    def titulo(self, t, sub):
        p = self._p('titulo', t)
        for r in p.runs:
            r.bold = True
        self._p('sub', sub)

    def h(self, t):
        return self._p('h', t)

    def p(self, t, negrita=None):
        par = self._p('p', t)
        if negrita:
            par.runs[0].bold = True
        return par

    def vinetas(self, items):
        for i in items:
            self._p('vineta', i)

    def datos(self, filas):
        e = copy.deepcopy(self.M['datos'])
        self.sect.addprevious(e)
        t = Table(e, self.doc._body)
        modelo = copy.deepcopy(t.rows[0]._tr)
        for tr in list(e.findall(qn('w:tr'))):
            e.remove(tr)
        for a, b in filas:
            tr = copy.deepcopy(modelo)
            e.append(tr)
            from docx.table import _Row
            fila = _Row(tr, t)
            for celda, txt in zip(fila.cells, (a, b)):
                pars = celda.paragraphs
                for extra in pars[1:]:
                    extra._p.getparent().remove(extra._p)
                reemplazar_parrafo(pars[0], txt)

    def tabla(self, anchos, encabezado, filas):
        t = F.nueva_tabla(self.modelo, anchos, [('enc', [(x, 1) for x in encabezado], None)] + [('dato', [(str(c), 1) for c in f], None) for f in filas])
        # el encabezado se repite en cada página
        trpr = t.findall(qn('w:tr'))[0].find(qn('w:trPr'))
        trpr.append(F._el('w:tblHeader'))
        self.sect.addprevious(t)
        self._p('vacio', None)

    def imagen(self, ruta, ancho_cm):
        par = self._p('p', '')
        par.runs[0].add_picture(ruta, width=Cm(ancho_cm))
        par.alignment = 1

    def firmas(self, fecha, firma_contratista=True):
        e = copy.deepcopy(self.M['firmas'])
        # Se quitan las firmas escaneadas del acta anterior; la de El Contratante queda en blanco para firmar
        for r in list(e.iter(qn('w:r'))):
            if r.find(qn('w:drawing')) is not None or r.find('{http://schemas.openxmlformats.org/markup-compatibility/2006}AlternateContent') is not None:
                r.getparent().remove(r)
        for t in e.iter(qn('w:t')):
            if t.text and '20/11/2026' in t.text:
                t.text = t.text.replace('20/11/2026', fecha)
        self.sect.addprevious(e)
        if firma_contratista and os.path.isfile(FIRMA):
            # Firma de El Contratista (Jogan Felipe Rengifo Solarte) sobre su línea de firma
            celda = Table(e, self.doc._body).rows[0].cells[1]
            pars = celda.paragraphs
            i = next(k for k, p in enumerate(pars) if p.text.strip().startswith('Firma'))
            destino = pars[i - 1] if i > 0 and not pars[i - 1].text.strip() else pars[i].insert_paragraph_before('')
            destino.paragraph_format.space_before = 0
            destino.paragraph_format.space_after = 0
            destino.add_run().add_picture(FIRMA, height=Cm(1.15))
            # El Contratante (sin firma escaneada): el mismo alto en su renglón para que ambas columnas queden alineadas
            c0 = Table(e, self.doc._body).rows[0].cells[0].paragraphs
            j = next(k for k, p in enumerate(c0) if p.text.strip().startswith('Firma'))
            hueco = c0[j - 1] if j > 0 and not c0[j - 1].text.strip() else c0[j].insert_paragraph_before('')
            hueco.paragraph_format.space_before = 0
            hueco.paragraph_format.space_after = 0
            hueco.paragraph_format.line_spacing = Cm(1.22)

    def fin(self):
        self._p('vacio', None)
        self._p('fin', '***** FIN DEL DOCUMENTO  *****')

    def guardar(self, ruta):
        os.makedirs(os.path.dirname(ruta), exist_ok=True)
        F.guardar(self.doc, ruta)
