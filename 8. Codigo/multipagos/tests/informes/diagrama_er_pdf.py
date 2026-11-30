"""Modelo entidad-relación de Multipagos C&G en PDF VECTORIAL (A3 horizontal): se puede ampliar sin
perder nitidez. También deja una imagen PNG de alta resolución (300 dpi) para insertar en documentos.
Lee la estructura real de la base DEV (information_schema; sin las tablas de los ambientes qa_/uat_/prod_).
  python tests/informes/diagrama_er_pdf.py SALIDA.pdf [SALIDA.png]
"""
import subprocess
import sys
import warnings

warnings.filterwarnings('ignore')
import pymupdf as fitz

BD = 'multipagos_cyg'
MYSQL = r'C:\xampp\mysql\bin\mysql.exe'
SIN_AMB = "AND TABLE_NAME NOT LIKE 'qa\\_%' AND TABLE_NAME NOT LIKE 'uat\\_%' AND TABLE_NAME NOT LIKE 'prod\\_%'"


def consulta(sql):
    r = subprocess.run([MYSQL, '-uroot', '--default-character-set=utf8mb4', '-N', '-B', '-e', sql], capture_output=True, check=True)
    return [l.split('\t') for l in r.stdout.decode('utf-8').splitlines() if l.strip()]


COLS = {}
for t, c, k, tipo in consulta("SELECT TABLE_NAME, COLUMN_NAME, COLUMN_KEY, COLUMN_TYPE FROM information_schema.COLUMNS "
                              "WHERE TABLE_SCHEMA='%s' %s ORDER BY TABLE_NAME, ORDINAL_POSITION" % (BD, SIN_AMB)):
    COLS.setdefault(t, []).append((c, k, tipo))
FK = [tuple(x) for x in consulta("SELECT TABLE_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME FROM information_schema.KEY_COLUMN_USAGE "
                                 "WHERE TABLE_SCHEMA='%s' %s AND REFERENCED_TABLE_NAME IS NOT NULL" % (BD, SIN_AMB))]
FKCOL = {(t, c) for t, c, _ in FK}

GRUPO = {
    'Seguridad y auditoría': ((12, 31, 92), ['usuarios', 'roles', 'rol_permisos', 'modulos', 'consola_usuarios', 'bitacora', 'login_intentos']),
    'Parametrización': ((184, 134, 11), ['tipos_transaccion', 'plataformas', 'servicios', 'productos', 'categorias', 'conceptos_arqueo']),
    'Operación': ((200, 16, 46), ['transacciones', 'ventas_servicios', 'ventas', 'movimientos']),
    'Caja y PYG': ((31, 122, 77), ['arqueos', 'arqueo_detalle', 'gastos']),
    'Resúmenes (rendimiento)': ((91, 100, 117), ['resumen_transacciones', 'resumen_otros', 'resumen_ventas', 'resumen_movimientos', 'migraciones']),
}
COLOR = {t: tuple(v / 255 for v in c) for c, ts in GRUPO.values() for t in ts}
POS = {
    'roles': (0, 0), 'usuarios': (2.5, 0), 'gastos': (5, 0), 'consola_usuarios': (6, 0),
    'rol_permisos': (0, 1), 'transacciones': (1, 1), 'ventas_servicios': (2, 1), 'ventas': (3, 1), 'movimientos': (4, 1), 'arqueos': (5, 1), 'bitacora': (6, 1),
    'tipos_transaccion': (0, 2), 'plataformas': (1, 2), 'servicios': (2, 2), 'productos': (3, 2), 'categorias': (4, 2), 'arqueo_detalle': (5, 2), 'login_intentos': (6, 2),
    'modulos': (0, 3), 'resumen_transacciones': (1, 3), 'resumen_otros': (2, 3), 'resumen_ventas': (3, 3), 'resumen_movimientos': (4, 3),
    'conceptos_arqueo': (5, 3), 'migraciones': (6, 3),
}
# Página A3 horizontal (puntos)
PW, PH = 1190.55, 841.89
M = 26                          # margen
ANCHO, PASO = 150, 162          # ancho de caja y paso entre columnas
LINEA = 11.2                    # alto de cada campo
FILAS = [72, 270, 468, 660]
F_TIT, F_COL, F_PEQ = 9.6, 7.6, 6.6
AZUL = (12 / 255, 31 / 255, 92 / 255)
GRIS = (0.48, 0.52, 0.6)


def lineas(t):
    cols = COLS[t]
    pk = [c for c in cols if c[1] == 'PRI']
    fk = [c for c in cols if (t, c[0]) in FKCOL and c[1] != 'PRI']
    otros = [c for c in cols if c not in pk and c not in fk]
    sel = pk + fk + otros[:max(0, 7 - len(pk) - len(fk))]
    res = [('PK' if c[1] == 'PRI' else ('FK' if (t, c[0]) in FKCOL else ''), c[0], c[2].split('(')[0].replace(' unsigned', '')) for c in sel]
    if len(cols) > len(sel):
        res.append(('', '+ %d campos más' % (len(cols) - len(sel)), ''))
    return res


CAJA = {}
for t, (cx, fila) in POS.items():
    x = M + 14 + cx * PASO
    y = FILAS[fila]
    ancho = ANCHO if t != 'usuarios' else ANCHO + 20
    CAJA[t] = fitz.Rect(x, y, x + ancho, y + 19 + LINEA * len(lineas(t)) + 6)

doc = fitz.open()
pg = doc.new_page(width=PW, height=PH)


def texto(x, y, s, size, bold=False, color=(0, 0, 0), alinear='izq'):
    fuente = 'hebo' if bold else 'helv'
    w = fitz.get_text_length(s, fontname=fuente, fontsize=size)
    if alinear == 'centro':
        x -= w / 2
    elif alinear == 'der':
        x -= w
    pg.insert_text((x, y), s, fontsize=size, fontname=fuente, color=color)


def centro(b):
    return ((b.x0 + b.x1) / 2, (b.y0 + b.y1) / 2)


def etiqueta(p, q, s):
    vx, vy = q[0] - p[0], q[1] - p[1]
    n = max((vx * vx + vy * vy) ** .5, 1)
    x, y = p[0] + vx / n * 10, p[1] + vy / n * 10
    pg.draw_circle((x, y), 5.4, color=GRIS, fill=(1, 1, 1), width=0.6)
    texto(x, y + 2.3, s, F_PEQ, True, (0.2, 0.2, 0.2), 'centro')


texto(PW / 2, 34, 'Modelo entidad-relación · Sistema de Gestión Operativa Multipagos C&G', 15, True, AZUL, 'centro')
texto(PW / 2, 50, '%d tablas · %d relaciones de llave foránea · estructura común a los ambientes DEV, QA, UAT y PROD' % (len(COLS), len(FK)), 8.5, False, (0.3, 0.3, 0.35), 'centro')

# Relaciones
W_ = PW - 2 * M
for t, c, ref in FK:
    a, b = CAJA[t], CAJA[ref]
    if t == 'rol_permisos' and ref == 'modulos':
        p1, p2 = (a.x0, (a.y0 + a.y1) / 2), (b.x0, (b.y0 + b.y1) / 2)
        pg.draw_polyline([p1, (M + 4, p1[1]), (M + 4, p2[1]), p2], color=GRIS, width=1.1)
        etiqueta(p1, (M + 4, p1[1]), 'N')
        etiqueta(p2, (M + 4, p2[1]), '1')
        continue
    if abs(a.y0 - b.y0) < 2:
        izq = a.x1 < b.x0
        p = (a.x1 if izq else a.x0, (a.y0 + a.y1) / 2)
        q = (b.x0 if izq else b.x1, (b.y0 + b.y1) / 2)
        if t == 'gastos':
            dy = 12 if c == 'anulado_por' else 0
            p, q = (p[0], p[1] + dy - 8), (q[0], p[1] + dy - 8)
    else:
        arriba = a.y0 > b.y0
        x_en = lambda caja, otra: caja.x0 + 10 + (centro(otra)[0] - M) / W_ * (caja.width - 20)
        p = (x_en(a, b), a.y0 if arriba else a.y1)
        q = (x_en(b, a), b.y1 if arriba else b.y0)
    pg.draw_line(p, q, color=GRIS, width=1.1)
    if abs(p[0] - q[0]) < 30 and abs(p[1] - q[1]) < 2:
        # Tablas vecinas: «N» encima de la línea y «1» debajo, para que no se monten
        xm = (p[0] + q[0]) / 2
        texto(xm, p[1] - 3, 'N', F_PEQ, True, (0.2, 0.2, 0.2), 'centro')
        texto(xm, p[1] + 8, '1', F_PEQ, True, (0.2, 0.2, 0.2), 'centro')
    else:
        etiqueta(p, q, 'N')
        etiqueta(q, p, '1')

# Entidades
for t, b in CAJA.items():
    col = COLOR[t]
    pg.draw_rect(b, color=col, fill=(1, 1, 1), width=1.3, radius=0.06)
    cab = fitz.Rect(b.x0, b.y0, b.x1, b.y0 + 17)
    pg.draw_rect(cab, color=col, fill=col, width=1.3, radius=(0.04, 0.35))
    pg.draw_rect(fitz.Rect(b.x0, b.y0 + 9, b.x1, b.y0 + 17), color=col, fill=col, width=0)
    texto((b.x0 + b.x1) / 2, b.y0 + 12, t, F_TIT, True, (1, 1, 1), 'centro')
    y = b.y0 + 17 + LINEA - 2
    for marca, nombre, tipo in lineas(t):
        if marca:
            texto(b.x0 + 5, y, marca, F_PEQ, True, (0.78, 0.06, 0.18) if marca == 'PK' else (0.05, 0.36, 0.78))
        texto(b.x0 + 21, y, nombre, F_COL, marca == 'PK', (0.45, 0.45, 0.45) if nombre.startswith('+') else (0.07, 0.07, 0.07))
        if tipo:
            texto(b.x1 - 5, y, tipo, F_COL - 0.4, False, (0.45, 0.45, 0.45), 'der')
        y += LINEA

# Convenciones
y = PH - 46
texto(M + 14, y, 'Convenciones:', 8, True)
x = M + 90
for nombre, (c, _) in GRUPO.items():
    pg.draw_rect(fitz.Rect(x, y - 8, x + 11, y + 2), color=tuple(v / 255 for v in c), fill=tuple(v / 255 for v in c), width=0, radius=0.2)
    texto(x + 15, y, nombre, 8)
    x += 28 + fitz.get_text_length(nombre, fontname='helv', fontsize=8)
texto(M + 14, y + 16, 'PK = llave primaria · FK = llave foránea · 1 y N en cada línea = relación de uno a muchos. Las tablas resumen_* se alimentan por triggers desde las '
      'operaciones (sin llave foránea). Cada ambiente usa estas mismas tablas con su prefijo (qa_, uat_, prod_).', 7.5, False, (0.25, 0.25, 0.3))

salida = sys.argv[1] if len(sys.argv) > 1 else 'Modelo_ER.pdf'
doc.save(salida, deflate=True)
if len(sys.argv) > 2:
    pg.get_pixmap(dpi=300).save(sys.argv[2])
print('ok', len(COLS), 'tablas', len(FK), 'relaciones')
