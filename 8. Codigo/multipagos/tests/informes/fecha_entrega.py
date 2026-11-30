"""Ajusta los informes PU-01 y QA-01 (v1 y v2) de los tres sprints para su entrega:
  - «Fechas de ejecución»: 28/11/2026
  - «Ambiente» (QA): ambiente QA del hosting
Las evidencias de cada falla conservan sus fechas y horas originales.
Se ejecuta después de generar los informes (regenerar_sin_consola.py lo llama al final).
  python tests/informes/fecha_entrega.py
"""
import glob
import os
import re

import docx

RAIZ = r'C:\xampp\htdocs\harol_soft'
FECHA = '28/11/2026'
URL_QA = 'https://multipago.creativapublicidadytecnologia.com/qa/'
AMBIENTE = 'Hosting · ambiente QA – URL: ' + URL_QA


def parrafos(doc):
    for p in doc.paragraphs:
        yield p
    for t in doc.tables:
        for r in t.rows:
            for c in r.cells:
                for p in c.paragraphs:
                    yield p


def cambiar(p, nuevo):
    runs = p.runs
    if not runs:
        return
    runs[0].text = nuevo
    for r in runs[1:]:
        r._r.getparent().remove(r._r)


def ajustar(ruta):
    d = docx.Document(ruta)
    n = 0
    for p in parrafos(d):
        t = p.text
        if re.fullmatch(r'\s*Desde \d{2}/\d{2}/\d{4}\s+hasta \d{2}/\d{2}/\d{4}\s*', t):
            cambiar(p, 'Desde %s  hasta %s' % (FECHA, FECHA))
            n += 1
        elif 'localhost/harol_soft' in t or t.strip().startswith('Local de desarrollo (XAMPP)') or t.strip().startswith('Hosting · ambiente QA'):
            cambiar(p, AMBIENTE)
            n += 1
    d.save(ruta)
    return n


if __name__ == '__main__':
    archivos = sorted(glob.glob(os.path.join(RAIZ, '5. Pruebas unitarias', 'Sprint *', 'Informe_PU-01*.docx'))
                      + glob.glob(os.path.join(RAIZ, '6. Pruebas QAs', 'Sprint *', 'Informe_QA-01*.docx')))
    for a in archivos:
        print(ajustar(a), 'cambios ·', os.path.relpath(a, RAIZ))
