"""Quita las pruebas de la consola del propietario de las evidencias de ejecución
(01_unitarias.txt/.json y 02_integracion.txt/.json) de un sprint y recalcula los totales.
La consola es una herramienta interna del contratista, fuera del alcance del cliente.
El original se guarda en storage/evidencias_originales/ (no se versiona).
  python tests/informes/filtrar_evidencias.py 1
"""
import json
import os
import re
import shutil
import sys

RAIZ = r'C:\xampp\htdocs\harol_soft'
APP = os.path.join(RAIZ, '8. Codigo', 'multipagos')
CONSOLA = {'PU-PW-04', 'PU-AU-09', 'PU-SE-05', 'PU-PE-04', 'PU-PE-05',
           'PI-AU-09', 'PI-CO-01', 'PI-CO-02', 'PI-CO-03', 'PI-CO-04', 'PI-CO-05', 'PI-CO-06', 'PI-CO-07',
           'PI-S2-09', 'PI-S3-04'}
GRUPOS_CONSOLA = {'Consola del propietario'}


def respaldar(ruta, sprint):
    destino = os.path.join(APP, 'storage', 'evidencias_originales', 'Sprint %s' % sprint, os.path.basename(ruta))
    os.makedirs(os.path.dirname(destino), exist_ok=True)
    if not os.path.exists(destino):
        shutil.copy2(ruta, destino)


def filtrar_txt(ruta):
    lineas = open(ruta, encoding='utf-8').read().split('\n')
    salida, saltar, ok, mal = [], False, 0, 0
    for l in lineas:
        m = re.match(r'^\s+([✔✘])\s+(P[UI]-[A-Z0-9]+-\d+)\b', l)
        if m:
            saltar = m.group(2) in CONSOLA
            if not saltar:
                ok += m.group(1) == '✔'
                mal += m.group(1) == '✘'
                salida.append(l)
            continue
        if saltar and re.match(r'^\s+→', l):
            continue
        saltar = False
        if l.strip() in GRUPOS_CONSOLA:
            continue
        salida.append(l)
    texto = '\n'.join(salida)
    texto = re.sub(r'\n{3,}', '\n\n', texto)
    total = ok + mal
    texto = re.sub(r'Resultado: \d+/\d+ pruebas superadas, \d+ fallidas',
                   'Resultado: %d/%d pruebas superadas, %d fallidas' % (ok, total, mal), texto)
    open(ruta, 'w', encoding='utf-8', newline='\n').write(texto)
    return total


def filtrar_json(ruta):
    d = json.load(open(ruta, encoding='utf-8'))
    d['casos'] = [c for c in d['casos'] if c.get('id') not in CONSOLA and c.get('grupo') not in GRUPOS_CONSOLA]
    d['total'] = len(d['casos'])
    d['ok'] = sum(1 for c in d['casos'] if c.get('ok'))
    d['fallidas'] = d['total'] - d['ok']
    json.dump(d, open(ruta, 'w', encoding='utf-8', newline='\n'), ensure_ascii=False, indent=1)
    return d['total']


if __name__ == '__main__':
    sprint = sys.argv[1] if len(sys.argv) > 1 else '1'
    ev = os.path.join(RAIZ, '5. Pruebas unitarias', 'Sprint %s' % sprint, 'evidencias')
    for nombre in ('01_unitarias.txt', '01_unitarias.json', '02_integracion.txt', '02_integracion.json'):
        ruta = os.path.join(ev, nombre)
        respaldar(ruta, sprint)
        n = filtrar_txt(ruta) if nombre.endswith('.txt') else filtrar_json(ruta)
        print(nombre, n, 'casos')
