"""Prepara el Formato UAT-01 del Sprint 2 para que El Contratante lo diligencie en su recorrido.
Solo se completan los datos generales y una guía de recorrido; los resultados, incidencias
y dictamen los registra El Contratante.

  python tests/informes/generar_uat_s2.py "<carpeta del proyecto>"
"""
import copy, os, sys
import docx
from docx.text.paragraph import Paragraph
sys.path.insert(0, os.path.dirname(__file__))
from docx_util import poner, marcar_celda, parrafo_con, reemplazar_parrafo, mantener_con_siguiente

RAIZ = sys.argv[1] if len(sys.argv) > 1 else r'C:/xampp/htdocs/harol_soft'
CARPETA = os.path.join(RAIZ, '7. Pruebas UAT')
doc = docx.Document(os.path.join(CARPETA, 'Formato_UAT-01_Recorrido_UAT_Multipagos_CyG.docx'))
g = doc.tables[0]
marcar_celda(g.rows[0].cells[1], 'Sprint 2')
poner(g.rows[1].cells[1], 'Desde 04/01/2027  hasta 05/01/2027 (programado, cronograma ítem 21)')
poner(g.rows[2].cells[1], 'Se informa al desplegar el Sprint 2 en UAT (31/12/2026).')
poner(g.rows[3].cells[1], 'v1.1.0-sprint2 (informe PU-01 Sprint 2: apto para DEMO y UAT)')

pasos = [
    'GUÍA PARA EL RECORRIDO DEL SPRINT 2',
    'Use el usuario administrador y un usuario Cajero. Las cuentas se entregan por un canal privado. Antes de empezar, con el administrador, en '
    'Inventario › Entradas cargue existencias a 2 o 3 artículos (por ejemplo 20 unidades a uno de ellos).',
    '1. Servicios › Transacciones: registre $10.000, $400.000, $600.000 y $800.000 y verifique que el valor del servicio sea $1.000, $1.500, $2.000 y $3.000 (CA-04 a 07).',
    '2. Registre una transacción de $5.000 (servicio $0, CA-17) e intente una de $1.000.001: debe aparecer la alerta del valor máximo y no registrarse (CA-18).',
    '3. Repita exactamente la última transacción: el sistema avisa que puede estar duplicada y pide confirmar (CA-16). Revise el «Total del día».',
    '4. Servicios › Otros servicios: registre 3 fotocopias y verifique que el total sea cantidad × valor unitario parametrizado (CA-08).',
    '5. Productos › Venta de artículos: al artículo con 20 unidades véndale 2; el stock debe quedar en 18 (CA-09). Intente vender más de lo disponible: debe bloquearse (CA-10).',
    '6. Con el administrador, en Inventario › Entradas registre 10 unidades al mismo artículo; el stock debe pasar a la suma (CA-11).',
    '7. Con el administrador, en Inventario › Salidas y ajustes registre una pérdida con su motivo. Verifique que el Cajero solo consulta el inventario (PD-10 / 2.2).',
    '8. Inventario › Existencias: revise las existencias por categoría y producto, el valor a costo (CA-13) y las alertas de reposición (CA-12).',
    '9. Abra el kárdex del artículo (ícono de la columna Kárdex): debe mostrar cada venta, entrada y pérdida con el stock antes y después.',
    '10. En Inicio revise «Movimiento de hoy» y en los historiales filtre por fecha, tipo, plataforma y artículo.',
    'Aplicado según el Documento Funcional v1.2: tarifas PD-09 (B/N $500, color $700, escáner $800) y permisos 2.2 / PD-10 (el inventario lo '
    'registra el administrador). Propuestas para su aprobación: además de impedir parámetros repetidos (PD-03), el sistema avisa si el mismo usuario '
    'registra la misma operación en menos de 2 minutos; las devoluciones se registran como ajuste de inventario (PD-06).',
]
ancla = parrafo_con(doc, '4. INCIDENCIAS REPORTADAS')
modelo = parrafo_con(doc, 'Diligencie solo el bloque')
for i, texto in enumerate(pasos):
    nuevo = copy.deepcopy(modelo._p)
    ancla._p.addprevious(nuevo)
    p = Paragraph(nuevo, ancla._parent)
    reemplazar_parrafo(p, texto)
    p.runs[0].italic = (i == len(pasos) - 1)
    p.runs[0].bold = (i == 0)
    if i == 0:
        p.paragraph_format.space_before = docx.shared.Pt(10)
        p.paragraph_format.keep_with_next = True
mantener_con_siguiente(doc, ['FIRMAS'])

os.makedirs(os.path.join(CARPETA, 'Sprint 2'), exist_ok=True)
destino = os.path.join(CARPETA, 'Sprint 2', 'Acta_UAT-01_Sprint2_Multipagos_CyG.docx')
doc.save(destino)
print('Generado:', destino)
