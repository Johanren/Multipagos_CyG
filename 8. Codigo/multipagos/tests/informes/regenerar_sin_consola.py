"""Vuelve a diligenciar los informes PU, QA y UAT de los 3 sprints SIN las pruebas de la consola del
propietario (herramienta interna del desarrollador, fuera del alcance del cliente).

Filtra esos casos de los resultados (01_unitarias.json / 02_integracion.json) y recalcula los totales;
luego genera los informes v2 con sus evidencias.
  python tests/informes/regenerar_sin_consola.py
"""
import io
import json
import os
import sys

AQUI = os.path.dirname(os.path.abspath(__file__))
sys.path.insert(0, AQUI)

CONSOLA = {'PU-PW-04', 'PU-AU-09', 'PU-SE-05', 'PU-PE-04', 'PU-PE-05',
           'PI-AU-09', 'PI-CO-01', 'PI-CO-02', 'PI-CO-03', 'PI-CO-04', 'PI-CO-05', 'PI-CO-06', 'PI-CO-07',
           'PI-S2-09', 'PI-S3-04'}

_load = json.load


def load_sin_consola(fp, *a, **k):
    d = _load(fp, *a, **k)
    if isinstance(d, dict) and isinstance(d.get('casos'), list):
        d['casos'] = [c for c in d['casos'] if c.get('id') not in CONSOLA]
        d['total'] = len(d['casos'])
        d['ok'] = sum(1 for c in d['casos'] if c.get('ok'))
        d['fallidas'] = d['total'] - d['ok']
    return d


# Textos fijos de los generadores que mencionaban la consola
CAMBIOS = {
    'generar_pu.py': [("'Seguridad (login, roles, bitácora de auditoría y consola de módulos), Parametrización '",
                       "'Seguridad (login, roles y permisos, bitácora de auditoría), Parametrización '")],
    'generar_uat.py': [("    '10. En la Consola del propietario (dirección /consola/, cuenta aparte) apague y encienda un módulo y verifique el efecto en el menú.',\n", '')],
}
SCRIPTS = ['generar_pu.py', 'generar_pu_s2.py', 'generar_pu_s3.py', 'generar_qa.py', 'generar_qa_s2.py', 'generar_qa_s3.py',
           'generar_uat.py', 'generar_uat_s2.py', 'generar_uat_s3.py']

json.load = load_sin_consola
try:
    for s in SCRIPTS:
        src = io.open(os.path.join(AQUI, s), encoding='utf-8').read()
        for a, b in CAMBIOS.get(s, []):
            assert a in src, (s, a[:60])
            src = src.replace(a, b)
        sys.argv = [s, r'C:/xampp/htdocs/harol_soft']
        exec(compile(src, s, 'exec'), {'__name__': '__main__', '__file__': os.path.join(AQUI, s)})
finally:
    json.load = _load

import generar_informes_v2 as V
for n in (1, 2, 3):
    V.informe_pu(n)
    V.informe_qa(n)

# Ajustes de entrega: fecha 28/11/2026 y ambiente QA del hosting (ver fecha_entrega.py)
import glob as _glob
import fecha_entrega
for _a in sorted(_glob.glob(os.path.join(fecha_entrega.RAIZ, '5. Pruebas unitarias', 'Sprint *', 'Informe_PU-01*.docx'))
                 + _glob.glob(os.path.join(fecha_entrega.RAIZ, '6. Pruebas QAs', 'Sprint *', 'Informe_QA-01*.docx'))):
    fecha_entrega.ajustar(_a)
