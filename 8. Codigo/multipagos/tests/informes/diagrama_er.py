"""Diagrama entidad-relación de la base de Multipagos C&G (leído de information_schema).
  python tests/informes/diagrama_er.py SALIDA.png
"""
import subprocess
import sys

from PIL import Image, ImageDraw, ImageFont

BD = 'multipagos_cyg'
MYSQL = r'C:\xampp\mysql\bin\mysql.exe'


def consulta(sql):
    r = subprocess.run([MYSQL, '-uroot', '--default-character-set=utf8mb4', '-N', '-B', '-e', sql], capture_output=True, check=True)
    return [l.split('\t') for l in r.stdout.decode('utf-8').splitlines() if l.strip()]


COLS = {}
for t, c, k, tipo in consulta("SELECT TABLE_NAME, COLUMN_NAME, COLUMN_KEY, COLUMN_TYPE FROM information_schema.COLUMNS "
                              "WHERE TABLE_SCHEMA='%s' AND TABLE_NAME NOT LIKE 'qa\\_%%' AND TABLE_NAME NOT LIKE 'prod\\_%%' AND TABLE_NAME NOT LIKE 'uat\\_%%' ORDER BY TABLE_NAME, ORDINAL_POSITION" % BD):
    COLS.setdefault(t, []).append((c, k, tipo))
FK = [tuple(x) for x in consulta("SELECT TABLE_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME FROM information_schema.KEY_COLUMN_USAGE "
                                 "WHERE TABLE_SCHEMA='%s' AND TABLE_NAME NOT LIKE 'qa\\_%%' AND TABLE_NAME NOT LIKE 'prod\\_%%' AND TABLE_NAME NOT LIKE 'uat\\_%%' AND REFERENCED_TABLE_NAME IS NOT NULL" % BD)]
FKCOL = {(t, c) for t, c, _ in FK}

# Grupos y colores (encabezado)
GRUPO = {
    'Seguridad y auditoría': ('#0c1f5c', ['usuarios', 'roles', 'rol_permisos', 'modulos', 'consola_usuarios', 'bitacora', 'login_intentos']),
    'Parametrización': ('#b8860b', ['tipos_transaccion', 'plataformas', 'servicios', 'productos', 'categorias', 'conceptos_arqueo']),
    'Operación': ('#c8102e', ['transacciones', 'ventas_servicios', 'ventas', 'movimientos']),
    'Caja y PYG': ('#1f7a4d', ['arqueos', 'arqueo_detalle', 'gastos']),
    'Resúmenes (rendimiento)': ('#5b6475', ['resumen_transacciones', 'resumen_otros', 'resumen_ventas', 'resumen_movimientos', 'migraciones']),
}
COLOR = {t: c for c, ts in GRUPO.values() for t in ts}

W, ANCHO, PASO = 2460, 310, 345
FILAS = [70, 500, 930, 1340]
POS = {
    'roles': (0, 0), 'usuarios': (2.5, 0), 'gastos': (5, 0), 'consola_usuarios': (6, 0),
    'rol_permisos': (0, 1), 'transacciones': (1, 1), 'ventas_servicios': (2, 1), 'ventas': (3, 1), 'movimientos': (4, 1), 'arqueos': (5, 1), 'bitacora': (6, 1),
    'tipos_transaccion': (0, 2), 'plataformas': (1, 2), 'servicios': (2, 2), 'productos': (3, 2), 'categorias': (4, 2), 'arqueo_detalle': (5, 2), 'login_intentos': (6, 2),
    'modulos': (0, 3), 'resumen_transacciones': (1, 3), 'resumen_otros': (2, 3), 'resumen_ventas': (3, 3), 'resumen_movimientos': (4, 3),
    'conceptos_arqueo': (5, 3), 'migraciones': (6, 3),
}
F = 'C:/Windows/Fonts/'
f_tit = ImageFont.truetype(F + 'arialbd.ttf', 21)
f_col = ImageFont.truetype(F + 'arial.ttf', 17)
f_colb = ImageFont.truetype(F + 'arialbd.ttf', 17)
f_peq = ImageFont.truetype(F + 'arialbd.ttf', 15)
f_gr = ImageFont.truetype(F + 'arialbd.ttf', 30)
LINEA = 25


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
    x = 40 + int(cx * PASO)
    y = FILAS[fila]
    ancho = ANCHO if t != 'usuarios' else ANCHO + 40
    alto = 40 + LINEA * len(lineas(t)) + 12
    CAJA[t] = (x, y, x + ancho, y + alto)

H = max(b[3] for b in CAJA.values()) + 170
img = Image.new('RGB', (W, H), 'white')
d = ImageDraw.Draw(img)


def centro(b):
    return ((b[0] + b[2]) / 2, (b[1] + b[3]) / 2)


def borde(b, hacia):
    """Punto del borde de la caja b en dirección al punto 'hacia'."""
    cx, cy = centro(b)
    dx, dy = hacia[0] - cx, hacia[1] - cy
    if dx == 0 and dy == 0:
        return cx, cy
    hw, hh = (b[2] - b[0]) / 2, (b[3] - b[1]) / 2
    s = min(hw / abs(dx) if dx else 1e9, hh / abs(dy) if dy else 1e9)
    return cx + dx * s, cy + dy * s


def etiqueta(p, q, txt):
    """Texto cerca del extremo p de la línea p→q."""
    vx, vy = q[0] - p[0], q[1] - p[1]
    n = max((vx * vx + vy * vy) ** .5, 1)
    x, y = p[0] + vx / n * 22, p[1] + vy / n * 22
    d.ellipse((x - 12, y - 12, x + 12, y + 12), fill='white', outline='#9aa3b5')
    d.text((x, y), txt, font=f_peq, fill='#333', anchor='mm')


# Relaciones (se dibujan primero, quedan detrás de las cajas)
for t, c, ref in FK:
    a, b = CAJA[t], CAJA[ref]
    if t == 'rol_permisos' and ref == 'modulos':
        # rodea por la izquierda para no cruzar la caja de tipos de transacción
        p1 = (a[0], (a[1] + a[3]) / 2)
        p2 = (b[0], (b[1] + b[3]) / 2)
        d.line([p1, (14, p1[1]), (14, p2[1]), p2], fill='#7a8499', width=3)
        etiqueta(p1, (14, p1[1]), 'N')
        etiqueta(p2, (14, p2[1]), '1')
        continue
    # Misma fila: de lado a lado; filas distintas: del centro del borde inferior al superior
    if abs(a[1] - b[1]) < 5:
        izq = a[2] < b[0]
        p = (a[2] if izq else a[0], (a[1] + a[3]) / 2)
        q = (b[0] if izq else b[2], (b[1] + b[3]) / 2)
        if t == 'gastos':
            dy = 30 if c == 'anulado_por' else 0
            p, q = (p[0], p[1] + dy - 20), (q[0], p[1] + dy - 20)
    else:
        arriba = a[1] > b[1]
        # El punto de llegada se reparte a lo ancho del borde según dónde está la otra tabla
        x_en = lambda caja, otra: caja[0] + 24 + (centro(otra)[0] - 40) / (W - 80) * (caja[2] - caja[0] - 48)
        p = (x_en(a, b), a[1] if arriba else a[3])
        q = (x_en(b, a), b[3] if arriba else b[1])
    d.line([p, q], fill='#7a8499', width=3)
    if abs(p[0] - q[0]) < 80 and abs(p[1] - q[1]) < 5:
        # cajas vecinas: la cardinalidad va encima de la línea
        d.text((p[0] + (6 if q[0] > p[0] else -6), p[1] - 14), 'N', font=f_peq, fill='#333', anchor='lm' if q[0] > p[0] else 'rm')
        d.text((q[0] + (-6 if q[0] > p[0] else 6), q[1] - 14), '1', font=f_peq, fill='#333', anchor='rm' if q[0] > p[0] else 'lm')
    else:
        etiqueta(p, q, 'N')
        etiqueta(q, p, '1')

# Entidades
for t, b in CAJA.items():
    col = COLOR[t]
    d.rounded_rectangle(b, radius=10, fill='white', outline=col, width=3)
    d.rounded_rectangle((b[0], b[1], b[2], b[1] + 38), radius=10, fill=col)
    d.rectangle((b[0], b[1] + 26, b[2], b[1] + 38), fill=col)
    d.text(((b[0] + b[2]) / 2, b[1] + 19), t, font=f_tit, fill='white', anchor='mm')
    y = b[1] + 46
    for marca, nombre, tipo in lineas(t):
        if marca:
            d.text((b[0] + 10, y), marca, font=f_peq, fill='#c8102e' if marca == 'PK' else '#0c5cc8')
        d.text((b[0] + 44, y), nombre, font=f_colb if marca == 'PK' else f_col, fill='#666' if nombre.startswith('+') else '#111')
        if tipo:
            d.text((b[2] - 10, y), tipo, font=f_col, fill='#777', anchor='ra')
        y += LINEA

# Leyenda
y = H - 120
d.text((40, y - 8), 'Convenciones:', font=f_colb, fill='#111')
x = 230
for nombre, (col, _) in GRUPO.items():
    d.rounded_rectangle((x, y - 6, x + 26, y + 18), radius=4, fill=col)
    d.text((x + 34, y - 4), nombre, font=f_col, fill='#111')
    x += 60 + int(d.textlength(nombre, font=f_col))
d.text((40, y + 40), 'PK = llave primaria · FK = llave foránea · 1 —— N = uno a muchos. Las tablas resumen_* se alimentan por triggers '
       'desde las operaciones (sin llave foránea).', font=f_col, fill='#333')

img.save(sys.argv[1] if len(sys.argv) > 1 else 'er.png', dpi=(200, 200))
print('ok', img.size, len(FK), 'relaciones')
