"""Documento técnico de los Hitos 3 y 4 y Acta 003 de aprobación.

  Hito 3. Diseño técnico: modelo E-R, diccionario de datos, matriz de roles
  Hito 4. Ambiente de desarrollo, repositorio Git y ambientes UAT/PROD en hosting

Toma el formato del Acta 002 (logos, títulos, tablas) y los datos reales de la base
DEV (information_schema). Salidas:
  13. Diseño técnico/Documento_Tecnico_Hitos_3_y_4_Multipagos_CyG.docx
  13. Diseño técnico/Modelo_ER_Multipagos_CyG.png
  10. Actas/Acta_003_Aprobacion_Hitos_3_y_4_Multipagos_CyG_27112026.docx
  python tests/informes/generar_hitos_3_4.py
"""
import copy
import os
import subprocess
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
PLANTILLA = os.path.join(RAIZ, '10. Actas', 'Acta_Aprobacion_Documento_Funcional_Multipagos_CyG_20112026.docx')
CARPETA = os.path.join(RAIZ, '13. Diseño técnico')
DOC = os.path.join(CARPETA, 'Documento_Tecnico_Hitos_3_y_4_Multipagos_CyG.docx')
ER = os.path.join(CARPETA, 'Modelo_ER_Multipagos_CyG.png')
BD_DOCS = os.path.join(RAIZ, '9. Base de datos')
ER_PDF = os.path.join(BD_DOCS, 'Modelo_ER_Multipagos_CyG.pdf')
H7 = os.path.join(BD_DOCS, 'Diseno_Tecnico_Hito3_Modelo_de_Datos_Multipagos_CyG.docx')
ACTA = os.path.join(RAIZ, '10. Actas', 'Acta_003_Aprobacion_Hitos_3_y_4_Multipagos_CyG_27112026.docx')
FECHA, FECHA_TXT = '27/11/2026', '27 de noviembre de 2026'
MYSQL = r'C:\xampp\mysql\bin\mysql.exe'
BD = 'multipagos_cyg'
REPO = 'https://github.com/Johanren/Multipagos_CyG'
# Firma de El Contratista para las actas (no se versiona: está en la carpeta del código)
FIRMA = os.path.join(AQUI, 'firma_contratista.png')


def consulta(sql):
    r = subprocess.run([MYSQL, '-uroot', '--default-character-set=utf8mb4', '-N', '-B', '-e', sql], capture_output=True, check=True)
    return [l.split('\t') for l in r.stdout.decode('utf-8').splitlines() if l.strip()]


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


# ------------------------------------------------------------------ datos de la base
TABLAS = consulta("SELECT TABLE_NAME, TABLE_COMMENT FROM information_schema.TABLES WHERE TABLE_SCHEMA='%s' AND TABLE_NAME NOT LIKE 'qa\\_%%' AND TABLE_NAME NOT LIKE 'prod\\_%%' AND TABLE_NAME NOT LIKE 'uat\\_%%' AND TABLE_TYPE='BASE TABLE'" % BD)
COLS = {}
for t, c, tipo, nulo, llave, defecto, extra, coment in consulta(
        "SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_KEY, IFNULL(COLUMN_DEFAULT,'-'), EXTRA, COLUMN_COMMENT "
        "FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='%s' AND TABLE_NAME NOT LIKE 'qa\\_%%' AND TABLE_NAME NOT LIKE 'prod\\_%%' AND TABLE_NAME NOT LIKE 'uat\\_%%' ORDER BY TABLE_NAME, ORDINAL_POSITION" % BD):
    COLS.setdefault(t, []).append((c, tipo, nulo, llave, defecto, extra, coment))
FK = consulta("SELECT TABLE_NAME, COLUMN_NAME, REFERENCED_TABLE_NAME, REFERENCED_COLUMN_NAME FROM information_schema.KEY_COLUMN_USAGE "
              "WHERE TABLE_SCHEMA='%s' AND TABLE_NAME NOT LIKE 'qa\\_%%' AND TABLE_NAME NOT LIKE 'prod\\_%%' AND TABLE_NAME NOT LIKE 'uat\\_%%' AND REFERENCED_TABLE_NAME IS NOT NULL ORDER BY TABLE_NAME, COLUMN_NAME" % BD)
FKMAP = {(t, c): r for t, c, r, _ in FK}
TRIGGERS = consulta("SELECT EVENT_OBJECT_TABLE, TRIGGER_NAME, ACTION_TIMING, EVENT_MANIPULATION FROM information_schema.TRIGGERS "
                    "WHERE TRIGGER_SCHEMA='%s' AND TRIGGER_NAME NOT LIKE 'qa\\_%%' AND TRIGGER_NAME NOT LIKE 'prod\\_%%' AND TRIGGER_NAME NOT LIKE 'uat\\_%%' ORDER BY EVENT_OBJECT_TABLE, TRIGGER_NAME" % BD)
ROLES = consulta('SELECT id, codigo, nombre, descripcion FROM %s.roles ORDER BY id' % BD)
MODULOS = consulta('SELECT codigo, nombre, sprint, fijo FROM %s.modulos ORDER BY orden' % BD)
PERM = {(r, m): (int(v), int(c), int(e)) for r, m, v, c, e in consulta(
    'SELECT r.codigo, p.modulo_codigo, p.ver, p.crear, p.editar FROM %s.rol_permisos p JOIN %s.roles r ON r.id = p.rol_id' % (BD, BD))}

GRUPOS = [
    ('Seguridad y auditoría', ['usuarios', 'roles', 'rol_permisos', 'modulos', 'consola_usuarios', 'bitacora', 'login_intentos']),
    ('Parametrización', ['categorias', 'productos', 'servicios', 'tipos_transaccion', 'plataformas', 'conceptos_arqueo']),
    ('Operación', ['transacciones', 'ventas_servicios', 'ventas', 'movimientos']),
    ('Caja y PYG', ['arqueos', 'arqueo_detalle', 'gastos']),
    ('Resúmenes de rendimiento y control', ['resumen_transacciones', 'resumen_otros', 'resumen_ventas', 'resumen_movimientos', 'migraciones']),
]
DESC_TABLA = {
    'usuarios': 'Cuentas de la operación (administrador, cajero, auditoría) con su rol, estado y control de acceso.',
    'roles': 'Roles de la matriz 2.2 del Documento Funcional.',
    'rol_permisos': 'Permisos ver / crear / editar de cada rol en cada módulo.',
    'modulos': 'Módulos del sistema; la consola del propietario los enciende o apaga.',
    'consola_usuarios': 'Cuentas de la consola del propietario (acceso separado de la operación).',
    'bitacora': 'Bitácora de auditoría inmutable: quién, qué, cuándo, desde dónde y valores antes/después (RN-GEN-07).',
    'login_intentos': 'Intentos de ingreso (exitosos y fallidos) para bloqueos por cuenta e IP.',
    'categorias': 'Catálogo unificado de categorías de inventario; su código es el prefijo del SKU.',
    'productos': 'Catálogo de artículos con costo, precio, stock y mínimo (RF-PAR-PRO, RN-INV).',
    'servicios': 'Servicios de billetera y papelería (fotocopias, impresiones, escáner) con su precio.',
    'tipos_transaccion': 'Tipos de transacción financiera (conceptos de venta) y su regla de cobro del valor del servicio.',
    'plataformas': 'Plataformas de las transacciones financieras (Puntored, Practi, PTM, Movii, Tu dinero).',
    'conceptos_arqueo': 'Conceptos del arqueo de caja (paramétrica): plataformas, billetes, monedas y otros.',
    'transacciones': 'Transacciones financieras registradas; el valor del servicio lo calcula el servidor (RN-SER).',
    'ventas_servicios': 'Ventas de otros servicios (papelería) por cantidad y precio unitario.',
    'ventas': 'Ventas de artículos; cada venta descuenta inventario con su movimiento.',
    'movimientos': 'Kárdex de inventario: entradas, salidas, ajustes y ventas con stock anterior y nuevo.',
    'arqueos': 'Arqueo de caja diario con total, meta, tolerancia y estado de conciliación (CA-14, CA-19, CA-20).',
    'arqueo_detalle': 'Valores de cada concepto de un arqueo (se conserva el nombre del concepto al guardar).',
    'gastos': 'Gastos del PYG por año, mes y semana; se anulan con motivo, no se borran.',
    'resumen_transacciones': 'Totales diarios de transacciones por tipo y plataforma (alimentado por triggers).',
    'resumen_otros': 'Totales diarios de otros servicios por servicio (alimentado por triggers).',
    'resumen_ventas': 'Totales diarios de ventas por producto y precio (alimentado por triggers).',
    'resumen_movimientos': 'Totales diarios de movimientos de inventario por tipo (alimentado por triggers).',
    'migraciones': 'Control de ajustes de datos aplicados una sola vez por los scripts de base de datos.',
}
GEN = {
    'id': 'Identificador único (llave primaria).', 'codigo': 'Código único.', 'nombre': 'Nombre.', 'descripcion': 'Descripción.',
    'estado': '1 = activo; 0 = inactivo.', 'orden': 'Orden de presentación.', 'creado_en': 'Fecha y hora de creación del registro.',
    'actualizado_en': 'Fecha y hora de la última modificación.', 'creado_por': 'Usuario que creó el registro.',
    'usuario_id': 'Usuario que registró la operación.', 'fecha': 'Día de operación (zona America/Bogota, PD-12).',
    'usuario': 'Nombre de usuario para ingresar (único).', 'password_hash': 'Contraseña cifrada con Argon2id (nunca en texto plano).',
    'debe_cambiar_clave': '1 = debe cambiar la contraseña en el próximo ingreso.', 'intentos_fallidos': 'Intentos fallidos seguidos (bloqueo automático).',
    'bloqueado_hasta': 'Fin del bloqueo temporal de la cuenta.', 'ultimo_acceso': 'Fecha y hora del último ingreso.', 'ultimo_ip': 'IP del último ingreso.',
    'cantidad': 'Cantidad (entero mayor que cero).', 'valor_unitario': 'Valor unitario en COP.', 'valor_total': 'Valor total en COP (calculado por el servidor).',
    'costo_unitario': 'Costo de adquisición unitario en COP al momento de la operación.', 'n': 'Número de registros del día.', 'total': 'Total en COP.',
    'observacion': 'Observación.', 'ip': 'Dirección IP.', 'ambito': 'app = operación; consola = consola del propietario.', 'valor': 'Valor en COP.',
}
ESP = {
    ('usuarios', 'correo'): 'Correo electrónico (opcional).', ('usuarios', 'rol_id'): 'Rol del usuario.',
    ('usuarios', 'clave_cambiada_en'): 'Fecha del último cambio de contraseña.',
    ('roles', 'es_admin'): '1 = administrador con todos los permisos.', ('rol_permisos', 'rol_id'): 'Rol.', ('rol_permisos', 'modulo_codigo'): 'Módulo.',
    ('rol_permisos', 'ver'): 'Puede consultar.', ('rol_permisos', 'crear'): 'Puede registrar.', ('rol_permisos', 'editar'): 'Puede modificar.',
    ('modulos', 'icono'): 'Ícono del menú.', ('modulos', 'sprint'): 'Sprint en que se entrega.', ('modulos', 'actualizado_por'): 'Quién lo encendió o apagó.',
    ('bitacora', 'usuario_nombre'): 'Nombre y usuario al momento del evento.', ('bitacora', 'accion'): 'Acción (ingreso, crear, editar, venta, arqueo…).',
    ('bitacora', 'modulo'): 'Módulo donde ocurrió.', ('bitacora', 'entidad'): 'Tipo de registro afectado.', ('bitacora', 'entidad_id'): 'Identificador del registro afectado.',
    ('bitacora', 'descripcion'): 'Descripción legible del evento.', ('bitacora', 'user_agent'): 'Navegador del usuario.', ('bitacora', 'id'): 'Consecutivo del evento.',
    ('login_intentos', 'usuario'): 'Usuario digitado.', ('login_intentos', 'exito'): '1 = ingreso exitoso.',
    ('categorias', 'nombre'): 'Nombre del grupo (único).', ('productos', 'sku'): 'Código del producto: prefijo de la categoría y consecutivo (LLA-001).',
    ('productos', 'nombre'): 'Nombre del producto (único).', ('productos', 'categoria_id'): 'Categoría del producto.', ('productos', 'stock_inicial'): 'Stock con que se creó.',
    ('productos', 'stock_minimo'): 'Stock mínimo: en o bajo él se alerta reposición (RN-INV-04).',
    ('servicios', 'nombre'): 'Nombre del servicio (único).', ('servicios', 'tipo'): 'Billetera o Papelería.',
    ('tipos_transaccion', 'nombre'): 'Nombre del tipo de transacción (único).',
    ('tipos_transaccion', 'regla'): 'Regla de cobro: rangos (RN-SER-01 a 05), cero ($0), porcentaje o manual (digitado).',
    ('tipos_transaccion', 'porcentaje'): 'Porcentaje para la regla «porcentaje» (giros a Venezuela: 8 %).',
    ('plataformas', 'nombre'): 'Nombre de la plataforma (único).',
    ('conceptos_arqueo', 'nombre'): 'Concepto que aparece en el arqueo (único).', ('conceptos_arqueo', 'grupo'): 'Grupo visual: Plataformas, Billetes, Monedas u Otros.',
    ('conceptos_arqueo', 'codigo'): 'Código interno del concepto (se guarda en el detalle del arqueo).',
    ('transacciones', 'tipo_id'): 'Tipo de transacción.', ('transacciones', 'plataforma_id'): 'Plataforma.',
    ('transacciones', 'valor_transaccion'): 'Valor de la transacción en COP (máximo $1.000.000, RN-SER-06).',
    ('transacciones', 'valor_servicio'): 'Valor del servicio cobrado, según la regla del tipo (calculado por el servidor).',
    ('ventas_servicios', 'servicio_id'): 'Servicio vendido.', ('ventas', 'producto_id'): 'Producto vendido.',
    ('movimientos', 'producto_id'): 'Producto.', ('movimientos', 'tipo'): 'Tipo de movimiento (compra, venta, pérdida, ajuste…).',
    ('movimientos', 'sentido'): '+1 entrada; −1 salida.', ('movimientos', 'stock_anterior'): 'Stock antes del movimiento.',
    ('movimientos', 'stock_nuevo'): 'Stock después del movimiento.', ('movimientos', 'precio_unitario'): 'Precio unitario de venta en COP.',
    ('movimientos', 'venta_id'): 'Venta que originó la salida (si aplica).', ('movimientos', 'total'): 'Valor total del movimiento en COP.',
    ('arqueos', 'total'): 'Suma de todos los conceptos del arqueo.', ('arqueos', 'meta'): 'Meta de conciliación ($26.000.000).',
    ('arqueos', 'tolerancia'): 'Tolerancia hacia arriba ($1.000).', ('arqueos', 'estado'): 'cuadrado o diferencia.',
    ('arqueo_detalle', 'arqueo_id'): 'Arqueo al que pertenece.', ('arqueo_detalle', 'concepto'): 'Nombre del concepto al momento de guardar.',
    ('gastos', 'anio'): 'Año del gasto.', ('gastos', 'mes'): 'Mes (1 a 12).', ('gastos', 'concepto'): 'Concepto del gasto (9.2).',
    ('gastos', 'anulado_por'): 'Usuario que anuló el gasto.', ('gastos', 'anulado_en'): 'Fecha de anulación.', ('gastos', 'motivo_anulacion'): 'Motivo de la anulación.',
    ('gastos', 'estado'): '1 = vigente; 0 = anulado.',
    ('resumen_transacciones', 'valor_transaccion'): 'Suma del valor transado.', ('resumen_transacciones', 'valor_servicio'): 'Suma del valor del servicio.',
    ('resumen_transacciones', 'tipo_id'): 'Tipo de transacción.', ('resumen_transacciones', 'plataforma_id'): 'Plataforma.',
    ('resumen_otros', 'servicio_id'): 'Servicio.', ('resumen_ventas', 'producto_id'): 'Producto.', ('resumen_movimientos', 'tipo'): 'Tipo de movimiento.',
    ('resumen_movimientos', 'sentido'): '+1 entrada; −1 salida.', ('resumen_movimientos', 'valor_costo'): 'Valor a costo.',
    ('migraciones', 'codigo'): 'Código del ajuste aplicado.', ('migraciones', 'aplicada_en'): 'Fecha de aplicación.',
}


def descripcion(t, c, coment):
    base = ESP.get((t, c)) or GEN.get(c) or ''
    if coment and coment not in base:
        base = (base + ' ' if base else '') + coment[0].upper() + coment[1:] + ('' if coment.endswith('.') else '.')
    return base or '—'


def llave(t, c, k):
    m = []
    if k == 'PRI':
        m.append('PK')
    if (t, c) in FKMAP:
        m.append('FK → ' + FKMAP[(t, c)])
    if k == 'UNI':
        m.append('Única')
    return ' · '.join(m) or ('Índice' if k == 'MUL' else '')


def modelo(d, n0):
    """Modelo E-R, relaciones, triggers, diccionario de datos y matriz de roles (secciones n0 a n0 + 2)."""
    d.h('%d. Modelo entidad-relación' % n0)
    d.p('El modelo tiene %d tablas agrupadas en cinco áreas, %d relaciones de llave foránea y %d triggers de integridad y resumen. '
        'El diagrama completo en PDF ampliable (sin pérdida de nitidez) está en la carpeta «9. Base de datos»: Modelo_ER_Multipagos_CyG.pdf.' % (len(TABLAS), len(FK), len(TRIGGERS)))
    d.imagen(ER, 17.0)
    d.p('Relaciones entre tablas (uno a muchos):', negrita=True)
    d.tabla([2300, 2100, 2100, 2855], ['Tabla (muchos)', 'Campo', 'Tabla (uno)', 'Significado'],
            [[t, c, r, {'usuario_id': 'Usuario que registró', 'anulado_por': 'Usuario que anuló', 'rol_id': 'Rol de la cuenta'}.get(c, 'Pertenece a ' + r)]
             for t, c, r, _ in FK])
    d.p('Triggers de la base de datos:', negrita=True)
    tri = {}
    for t, n, cuando, ev in TRIGGERS:
        tri.setdefault(t, []).append(n)
    d.tabla([2600, 6755], ['Tabla', 'Triggers y efecto'], [[t, ', '.join(ns) + ' · ' + (
        'impiden modificar o borrar' if all('no_' in n or 'solo_' in n for n in ns) else 'impiden modificar o borrar y actualizan el resumen diario')]
        for t, ns in tri.items()])

    d.h('%d. Diccionario de datos' % (n0 + 1))
    d.p('Convenciones: los valores en pesos son enteros sin decimales (COP); las fechas usan la zona America/Bogota (PD-12); PK = llave primaria, '
        'FK = llave foránea, «Única» = no admite valores repetidos. «Nulo: Sí» indica que el campo es opcional.')
    n = 0
    for grupo, tablas in GRUPOS:
        for t in tablas:
            n += 1
            d.p('%d.%d %s — %s' % (n0 + 1, n, t, DESC_TABLA.get(t, '')), negrita=True)
            d.tabla([1900, 1650, 650, 1500, 3655], ['Campo', 'Tipo', 'Nulo', 'Llave', 'Descripción'],
                    [[c, tipo.replace(' unsigned', ' sin signo'), 'Sí' if nulo == 'YES' else 'No', llave(t, c, k), descripcion(t, c, com)]
                     for c, tipo, nulo, k, defecto, extra, com in COLS[t]])

    d.h('%d. Matriz de roles y permisos' % (n0 + 2))
    d.p('Roles de la operación (matriz 2.2 del Documento Funcional, ajustada por PD-10 en la versión 1.2):')
    d.tabla([2000, 2600, 4755], ['Código', 'Rol', 'Responsabilidad'], [[c, nm, ds] for _, c, nm, ds in ROLES])
    d.p('Permisos por módulo (V = ver, C = crear/registrar, E = editar; — = sin acceso). El rol Administrador tiene todos los permisos.')
    sig = lambda r, m: (lambda v: '—' if not v or not v[0] else '/'.join(x for x, s in zip('VCE', v) if s))(PERM.get((r, m)))
    d.tabla([2600, 900, 2250, 2250, 1355], ['Módulo', 'Sprint', 'Administrador', 'Cajero', 'Auditoría'],
            [[nm + (' (fijo)' if fijo == '1' else ''), sp, sig('ADMIN', c), sig('CAJERO', c), sig('AUDITOR', c)] for c, nm, sp, fijo in MODULOS])
    d.vinetas([
        'Cajero: registra transacciones, otros servicios, ventas de artículos y arqueos; consulta el inventario y la parametrización sin modificarlos (PD-10).',
        'Auditoría: consulta todos los módulos y reportes; cualquier intento de registrar o modificar es rechazado por el servidor.',
        'Consola del propietario (fuera de la operación): enciende o apaga módulos y administra los ambientes de base de datos. Ningún rol de la operación tiene acceso a ella.',
        'Un módulo apagado desaparece del menú y queda bloqueado para todos, incluido el administrador; «Inicio» es fijo y no se puede apagar.',
    ])


# ------------------------------------------------------------------ documento técnico
os.makedirs(CARPETA, exist_ok=True)
os.makedirs(BD_DOCS, exist_ok=True)
subprocess.run([sys.executable, '-X', 'utf8', os.path.join(AQUI, 'diagrama_er_pdf.py'), ER_PDF, ER], check=True)
d = Plantilla()
d.titulo('DOCUMENTO TÉCNICO – HITOS 3 Y 4', 'Sistema de Gestión Operativa – Multipagos C&G')
d.datos([
    ('Documento', 'Diseño técnico, ambientes y repositorio del sistema'),
    ('Hitos del cronograma (Anexo 2)', 'Hito 3. Diseño técnico: modelo E-R, diccionario de datos, matriz de roles · Hito 4. Ambiente de desarrollo, repositorio Git y ambientes UAT/PROD en hosting'),
    ('Versión y fecha', 'Versión 1.0 – ' + FECHA_TXT),
    ('Base funcional', 'Documento Funcional de Requerimientos v1.2 (aprobado en el Acta 002 del 20/11/2026)'),
    ('Partes', 'Contratante: Multipagos CyG  |  Contratista: Creativa Publicidad & Tecnología'),
])

d.h('1. Objeto y alcance')
d.p('Este documento describe el diseño técnico del Sistema de Gestión Operativa Multipagos C&G y la forma en que están organizados sus '
    'ambientes de trabajo. La Parte A corresponde al Hito 3 (modelo entidad-relación, diccionario de datos y matriz de roles) y la '
    'Parte B al Hito 4 (ambiente de desarrollo, repositorio Git y ambientes UAT/PROD en el hosting). Los datos del modelo se tomaron '
    'directamente de la base de datos del sistema, por lo que corresponden a lo construido.')

d.h('PARTE A – HITO 3. DISEÑO TÉCNICO')
d.h('2. Arquitectura general')
d.vinetas([
    'Aplicación web en PHP 7.4 con controlador frontal, sin dependencias externas, servida por Apache; base de datos MariaDB 10.4 (motor InnoDB, juego de caracteres utf8mb4).',
    'Dos accesos separados: la operación (administrador, cajero y auditoría) y la consola del propietario, con otra tabla de usuarios, otra cookie de sesión y reglas de bloqueo más estrictas.',
    'Seguridad: consultas preparadas (sin inyección SQL), tokens CSRF y de un solo uso en cada formulario, contraseñas cifradas con Argon2id, sesiones con cierre por inactividad, bloqueo por intentos fallidos y encabezados de seguridad (CSP, HSTS con HTTPS).',
    'Integridad: los cálculos (valor del servicio, totales, stock, arqueo) los hace el servidor; las operaciones confirmadas y la bitácora no se pueden modificar ni borrar (triggers de la base de datos).',
    'Rendimiento: tablas de resumen diario alimentadas por triggers, para que los reportes de un año respondan en segundos; listados por bloques de 100 registros.',
    'Ambientes DEV, QA, UAT y PROD en una sola base de datos, con la misma estructura y datos distintos (prefijo de tablas por ambiente), administrados desde la consola (Parte B).',
])

modelo(d, 3)

d.h('PARTE B – HITO 4. AMBIENTES, REPOSITORIO Y HOSTING')
d.h('6. Ambiente de desarrollo')
d.tabla([3000, 6355], ['Elemento', 'Detalle'], [
    ['Equipo y servidor local', 'XAMPP en Windows 10: Apache 2.4.54, PHP 7.4.33 y MariaDB 10.4.27'],
    ['Base de datos', 'Scripts 01 a 09 en la carpeta bd/ del código (8. Codigo/multipagos/bd), re-ejecutables: crean y actualizan la estructura sin borrar datos y viajan con la aplicación al servidor'],
    ['Instalación', 'instalar.php (línea de comandos) o desde la consola: «Instalar ambiente» / «Actualizar base de datos»'],
    ['Pruebas automáticas', '130 pruebas unitarias y 140 de integración y seguridad, más pruebas de concurrencia y carga (informes PU-01 y QA-01 por sprint)'],
    ['Configuración', 'app/config.php (valores por defecto) y app/config.local.php por equipo o servidor, que no se versiona porque contiene las credenciales'],
])

d.h('7. Repositorio Git')
d.tabla([3000, 6355], ['Elemento', 'Detalle'], [
    ['Repositorio', REPO + ' (GitHub)'],
    ['Rama principal', 'main'],
    ['Estructura', '1. Contrato · 2. Cronograma · 3. Requerimientos · 4. Cuentas de cobro · 5. Pruebas unitarias · 6. Pruebas QAs · 7. Pruebas UAT · '
                   '8. Codigo (incluye bd/ con los scripts de base de datos) · 10. Actas · 11. Datos del contratista · 12. Logo · 13. Diseño técnico'],
    ['No se versiona', 'Credenciales y configuración local (config.local.php), registros, respaldos y archivos temporales de storage/'],
    ['Publicación del código', 'El código fuente y los scripts de base de datos se publican en el repositorio según el cronograma (actividad 42: publicación de manuales, código fuente y scripts BD)'],
])

d.h('8. Ambientes DEV, QA, UAT y PROD en el hosting')
d.p('Los cuatro ambientes viven en UNA SOLA base de datos del hosting (cortina3_multipagos_cyg, Latinoamérica Hosting con panel cPanel), '
    'con la misma estructura y datos distintos: cada ambiente tiene su propio juego de tablas, identificado por un prefijo. La aplicación '
    'detecta el ambiente automáticamente por la dirección y antepone su prefijo a cada consulta: producción es la dirección normal; '
    'QA, UAT y DEV llevan /qa, /uat o /dev al final de la dirección. Una sola copia de la aplicación atiende los cuatro ambientes a la vez.')
d.tabla([1300, 2700, 2600, 2755], ['Ambiente', 'Tablas en cortina3_multipagos_cyg', 'Uso', 'Datos y usuarios'], [
    ['DEV', 'Sin prefijo (usuarios, ventas…)', 'Desarrollo y demostraciones del contratista', 'Datos de prueba; todas las cuentas'],
    ['QA', 'Prefijo qa_ (qa_usuarios, qa_ventas…)', 'Pruebas QA del contratista: integración, seguridad, carga y regresión', 'Catálogos iniciales; cuentas copiadas del ambiente desde donde se instala'],
    ['UAT', 'Prefijo uat_ (uat_usuarios, uat_ventas…)', 'Recorridos de aceptación (UAT) de El Contratante antes de producción', 'Catálogos iniciales; cuentas copiadas del ambiente desde donde se instala'],
    ['PROD', 'Prefijo prod_ (prod_usuarios, prod_ventas…)', 'Operación real del local', 'Vacía: solo catálogos iniciales, el usuario administrador y la cuenta de la consola (mismas contraseñas)'],
])
d.p('Operaciones disponibles en la consola (Ambientes y base de datos):', negrita=True)
d.vinetas([
    'Instalar ambiente: crea las tablas, triggers y llaves del ambiente con su prefijo y copia las cuentas (en producción, solo el administrador y la consola).',
    'Actualizar base de datos: aplica los cambios de estructura y de datos base de los scripts cuando se entrega un ajuste; no borra registros.',
    'Dirección de cada ambiente: la consola muestra el enlace de cada uno; cada dirección tiene sus propias sesiones, así que ingresar en QA no abre sesión en producción.',
    'Restablecer (todo menos usuarios): solo afecta las tablas de ese ambiente; guarda primero un respaldo comprimido en storage/respaldos/, borra todos los registros y recarga los catálogos iniciales; conserva las cuentas. Exige escribir el código del ambiente y la contraseña de la consola.',
])
d.p('Direcciones de los ambientes en el hosting:', negrita=True)
d.tabla([3000, 6355], ['Ambiente', 'Dirección'], [
    ['PROD', 'https://multipago.creativapublicidadytecnologia.com/  (dirección normal)'],
    ['UAT', 'https://multipago.creativapublicidadytecnologia.com/uat/'],
    ['QA', 'https://multipago.creativapublicidadytecnologia.com/qa/'],
    ['DEV', 'https://multipago.creativapublicidadytecnologia.com/dev/'],
    ['Consola del propietario', 'La misma dirección del ambiente seguida de /consola/ (por ejemplo …/qa/consola/)'],
])

d.h('9. Procedimiento de despliegue')
d.vinetas([
    'En cPanel → Bases de datos MySQL: una sola base (cortina3_multipagos_cyg) con el usuario de la aplicación asignado con todos los privilegios.',
    'Subir la aplicación (carpeta 8. Codigo/multipagos) al hosting; los scripts de base de datos van incluidos en su carpeta bd/, bloqueada para la web.',
    'Crear app/config.local.php en el servidor con host «localhost», la base, el usuario, la clave, entorno «prod» y forzar_https activado.',
    'Ingresar a la consola de DEV (…/dev/consola/), instalar QA y PROD desde «Ambientes y base de datos» y cambiar las contraseñas iniciales en el primer ingreso.',
    'Para cada ajuste posterior: subir los archivos nuevos y presionar «Actualizar base de datos» en la consola, primero en QA y después en PROD.',
])

d.h('10. Respaldos y seguridad de los ambientes')
d.vinetas([
    'Antes de restablecer un ambiente el sistema guarda un respaldo completo y comprimido (storage/respaldos/, bloqueado para la web).',
    'En producción nunca se muestran detalles técnicos de los errores: el usuario ve un mensaje con un número de referencia y el detalle queda en el registro del servidor.',
    'Cada cambio de ambiente, instalación, actualización y restablecimiento queda en la bitácora de auditoría con fecha, usuario e IP.',
    'Las credenciales de la base de datos solo están en config.local.php del servidor y no se publican en el repositorio.',
])
d.guardar(DOC)

# ------------------------------------------------------------------ documento del Hito 3 (9. Base de datos)
h = Plantilla()
h.titulo('DISEÑO TÉCNICO – HITO 3', 'Modelo entidad-relación, diccionario de datos y matriz de roles · Multipagos C&G')
h.datos([
    ('Documento', 'Modelo de datos y matriz de roles del sistema (Hito 3 del cronograma)'),
    ('Contenido', '1. Objeto · 2. Modelo entidad-relación · 3. Diccionario de datos · 4. Matriz de roles y permisos'),
    ('Versión y fecha', 'Versión 1.0 – ' + FECHA_TXT),
    ('Base funcional', 'Documento Funcional de Requerimientos v1.2 (aprobado en el Acta 002 del 20/11/2026)'),
    ('Archivos de apoyo', 'Modelo_ER_Multipagos_CyG.pdf (diagrama ampliable) y Diccionario_de_Datos_Multipagos_CyG.xlsx (consulta con filtros)'),
])
h.h('1. Objeto')
h.p('Este documento reúne en un solo lugar los tres entregables del Hito 3: el modelo entidad-relación (cómo se relacionan las tablas), '
    'el diccionario de datos (qué guarda cada campo) y la matriz de roles (qué puede hacer cada usuario). Los datos se tomaron directamente '
    'de la base de datos del sistema, por lo que corresponden exactamente a lo construido. Los cuatro ambientes (DEV, QA, UAT y producción) '
    'usan esta misma estructura, cada uno con sus propias tablas.')
modelo(h, 2)
h.guardar(H7)

# ------------------------------------------------------------------ acta 003
a = Plantilla()
a.titulo('ACTA # 003 - APROBACIÓN HITOS 3 Y 4', 'Sistema de Gestión Operativa – Multipagos C&G')
a.datos([
    ('Documento objeto de aprobación', 'Documento_Tecnico_Hitos_3_y_4_Multipagos_CyG (versión 1.0 – ' + FECHA_TXT + ')'),
    ('Hitos del cronograma (Anexo 2)', 'Hito 3. Diseño técnico: modelo E-R, diccionario de datos, matriz de roles · Hito 4. Ambiente de desarrollo, repositorio Git y ambientes UAT/PROD en hosting'),
    ('Fecha del acta', FECHA_TXT),
    ('Partes', 'Contratante: Multipagos CyG  |  Contratista: Creativa Publicidad & Tecnología'),
])
a.h('1. Objeto del acta')
a.p('Por medio de la presente acta, las partes dejan constancia de la revisión y aprobación de los entregables de los Hitos 3 y 4 del '
    'cronograma del proyecto (Anexo 2 del contrato), descritos en el Documento Técnico versión 1.0, que hace parte integral de esta acta.')
a.h('2. Entregables revisados')
a.tabla([1600, 3600, 4155], ['Hito', 'Entregable', 'Evidencia'], [
    ['Hito 3', 'Modelo entidad-relación', 'Diseño Técnico Hito 3 (sección 2) y Modelo_ER_Multipagos_CyG.pdf en «9. Base de datos» (%d tablas, %d relaciones)' % (len(TABLAS), len(FK))],
    ['Hito 3', 'Diccionario de datos', 'Diseño Técnico Hito 3 (sección 3) y Diccionario_de_Datos_Multipagos_CyG.xlsx en «9. Base de datos»'],
    ['Hito 3', 'Matriz de roles y permisos', 'Diseño Técnico Hito 3 (sección 4): Administrador, Cajero y Auditoría por módulo; consola del propietario'],
    ['Hito 4', 'Ambiente de desarrollo', 'Documento Técnico, sección 6; pruebas automáticas ejecutadas'],
    ['Hito 4', 'Repositorio Git', 'Documento Técnico, sección 7; ' + REPO],
    ['Hito 4', 'Ambientes UAT y PROD en hosting', 'Documento Técnico, secciones 8 a 10; ambientes DEV, QA, UAT y PROD administrados desde la consola'],
])
a.h('3. Condiciones y control de cambios')
a.vinetas([
    'La aprobación se refiere a la versión 1.0 del Documento Técnico. Los cambios posteriores de estructura de datos se entregan mediante los scripts de la carpeta bd/ del código y se aplican con la opción «Actualizar base de datos» de la consola.',
    'El diseño técnico se ajusta al Documento Funcional v1.2 y a las solicitudes posteriores de El Contratante (25/11/2026): regla de cobro por tipo de transacción y paramétrica de conceptos de arqueo.',
    'Direcciones en el hosting: PROD https://multipago.creativapublicidadytecnologia.com/ · UAT https://multipago.creativapublicidadytecnologia.com/uat/ (sección 8 del Documento Técnico).',
    'Esta aprobación no sustituye las pruebas unitarias, QA y UAT de cada sprint ni la aceptación de los entregables funcionales.',
])
a.h('4. Declaración de aprobación')
a.p('Con la firma de la presente acta, EL CONTRATANTE y EL CONTRATISTA manifiestan que han revisado el Documento Técnico versión 1.0 y '
    'aprueban los entregables de los Hitos 3 y 4 descritos en él, como base para continuar con las actividades del proyecto.')
a.p('En constancia, se firma en la fecha indicada, dejando un espacio para la suscripción de cada una de las partes.')
a.h('5. Firmas')
a.firmas(FECHA)
a.guardar(ACTA)
print('listo')


# ------------------------------------------------------------------ diccionario de datos en Excel (9. Base de datos)
def diccionario_excel(ruta):
    from openpyxl import Workbook
    from openpyxl.styles import Alignment, Border, Font, PatternFill, Side
    from openpyxl.utils import get_column_letter
    azul, oro = '0C1F5C', 'FFD23F'
    enc_f, enc_r = Font(bold=True, color='FFFFFF'), PatternFill('solid', fgColor=azul)
    borde = Border(bottom=Side(style='thin', color='D5DAE6'))
    area = {t: g for g, ts in GRUPOS for t in ts}
    wb = Workbook()
    primera = [True]

    def hoja(nombre, titulo, cab, filas, anchos):
        if primera[0]:
            ws = wb.active
            primera[0] = False
        else:
            ws = wb.create_sheet()
        ws.title = nombre
        ws['A1'] = titulo
        ws['A1'].font = Font(bold=True, size=14, color=azul)
        ws['A2'] = 'Sistema de Gestión Operativa Multipagos C&G · ' + FECHA_TXT
        ws['A2'].font = Font(italic=True, color='5B6475')
        for i, c in enumerate(cab, 1):
            celda = ws.cell(row=4, column=i, value=c)
            celda.font, celda.fill = enc_f, enc_r
            celda.alignment = Alignment(vertical='center', wrap_text=True)
        for r, f in enumerate(filas, 5):
            for i, v in enumerate(f, 1):
                celda = ws.cell(row=r, column=i, value=v)
                celda.alignment = Alignment(vertical='top', wrap_text=True)
                celda.border = borde
        for i, a in enumerate(anchos, 1):
            ws.column_dimensions[get_column_letter(i)].width = a
        ws.freeze_panes = 'A5'
        ws.auto_filter.ref = 'A4:%s%d' % (get_column_letter(len(cab)), 4 + len(filas))
        ws.sheet_view.showGridLines = False
        return ws

    padres = {}
    for t, c, r, _ in FK:
        padres.setdefault(t, []).append('%s → %s' % (c, r))
    orden = [t for _, ts in GRUPOS for t in ts]
    hoja('Tablas', 'Tablas de la base de datos (%d)' % len(orden), ['Área', 'Tabla', 'Qué guarda', 'Campos', 'Se relaciona con'],
         [[area[t], t, DESC_TABLA.get(t, ''), len(COLS[t]), ', '.join(padres.get(t, [])) or '—'] for t in orden], [24, 24, 70, 9, 46])
    hoja('Campos', 'Diccionario de datos: campo por campo (use los filtros de la fila 4)',
         ['Área', 'Tabla', 'Campo', 'Tipo', 'Obligatorio', 'Llave', 'Descripción'],
         [[area[t], t, c, tipo.replace(' unsigned', ' sin signo'), 'No' if nulo == 'YES' else 'Sí', llave(t, c, k), descripcion(t, c, com)]
          for t in orden for c, tipo, nulo, k, defecto, extra, com in COLS[t]], [22, 22, 22, 20, 12, 22, 70])
    hoja('Relaciones', 'Relaciones entre tablas (uno a muchos)', ['Tabla (muchos)', 'Campo', 'Tabla (uno)', 'Significado'],
         [[t, c, r, {'usuario_id': 'Usuario que registró', 'anulado_por': 'Usuario que anuló', 'rol_id': 'Rol de la cuenta'}.get(c, 'Pertenece a ' + r)]
          for t, c, r, _ in FK], [24, 18, 22, 40])
    sig = lambda r, m: (lambda v: '—' if not v or not v[0] else '/'.join(x for x, s in zip('VCE', v) if s))(PERM.get((r, m)))
    ws = hoja('Roles y permisos', 'Matriz de roles y permisos (V = ver, C = crear, E = editar; — = sin acceso)',
              ['Módulo', 'Sprint', 'Administrador', 'Cajero', 'Auditoría'],
              [[nm + (' (fijo)' if fijo == '1' else ''), int(sp), sig('ADMIN', c), sig('CAJERO', c), sig('AUDITOR', c)] for c, nm, sp, fijo in MODULOS],
              [26, 9, 16, 16, 16])
    fila = 6 + len(MODULOS)
    ws.cell(row=fila, column=1, value='Roles').font = Font(bold=True, color=azul)
    for i, (_, cod, nm, ds) in enumerate(ROLES, fila + 1):
        ws.cell(row=i, column=1, value=nm).font = Font(bold=True)
        ws.cell(row=i, column=2, value=ds).alignment = Alignment(wrap_text=True, vertical='top')
        ws.merge_cells(start_row=i, start_column=2, end_row=i, end_column=5)
        ws.row_dimensions[i].height = 30
    ini = wb.create_sheet('Inicio', 0)
    ini.sheet_view.showGridLines = False
    ini.column_dimensions['A'].width = 4
    ini.column_dimensions['B'].width = 110
    textos = [('Diccionario de datos · Multipagos C&G', Font(bold=True, size=16, color=azul)),
              ('Versión 1.0 – ' + FECHA_TXT + ' · Hito 3 del cronograma', Font(italic=True, color='5B6475')), ('', None),
              ('Cómo usar este archivo:', Font(bold=True, color=azul)),
              ('• Tablas: qué guarda cada tabla, cuántos campos tiene y con qué otras tablas se relaciona.', None),
              ('• Campos: cada campo de cada tabla con su tipo, si es obligatorio y qué significa. Use los filtros (flechas de la fila 4) para ver una sola tabla.', None),
              ('• Relaciones: cómo se conectan las tablas (por ejemplo, cada venta pertenece a un producto y a un usuario).', None),
              ('• Roles y permisos: qué puede ver, registrar o editar cada rol en cada módulo.', None), ('', None),
              ('El diagrama completo está en Modelo_ER_Multipagos_CyG.pdf (se puede ampliar sin perder nitidez).', None),
              ('Los cuatro ambientes (DEV, QA, UAT y producción) usan esta misma estructura, cada uno con sus propias tablas (prefijos qa_, uat_ y prod_).', None)]
    for i, (t, f) in enumerate(textos, 2):
        c = ini.cell(row=i, column=2, value=t)
        if f:
            c.font = f
        c.alignment = Alignment(wrap_text=True)
    ini['B2'].fill = PatternFill('solid', fgColor=oro)
    wb.active = 0
    wb.save(ruta)
    print('XLSX:', ruta)


diccionario_excel(os.path.join(BD_DOCS, 'Diccionario_de_Datos_Multipagos_CyG.xlsx'))
