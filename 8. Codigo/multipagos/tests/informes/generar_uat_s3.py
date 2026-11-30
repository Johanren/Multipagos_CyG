"""Prepara el Formato UAT-01 del Sprint 3 para que El Contratante lo diligencie en su recorrido.

  python tests/informes/generar_uat_s3.py "<carpeta del proyecto>"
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
marcar_celda(g.rows[0].cells[1], 'Sprint 3')
poner(g.rows[1].cells[1], 'Desde 19/01/2027  hasta 20/01/2027 (programado, cronograma ítem 30)')
poner(g.rows[2].cells[1], 'Se informa al desplegar el Sprint 3 en UAT (18/01/2027).')
poner(g.rows[3].cells[1], 'v1.2.0-sprint3 (informe PU-01 Sprint 3: apto para DEMO y UAT)')

pasos = [
    'GUÍA PARA EL RECORRIDO DEL SPRINT 3',
    'Use el usuario administrador, un Cajero y uno de Consulta/Auditoría. Las cuentas se entregan por un canal privado. Para que los reportes '
    'muestren datos, registre antes algunas transacciones, otros servicios y ventas (Sprint 2).',
    '1. Arqueo de caja › Arqueo diario: verifique que el primer concepto «Valor total Ventas del día» viene calculado y no se puede editar.',
    '2. Digite valores hasta que el total sea $26.000.000 (o hasta $26.001.000): el total se ve en verde y «Cuadrado», sin alerta. Guárdelo (CA-14, CA-19).',
    '3. Registre otro arqueo con total $25.000.900 y otro con $26.001.001: el total se ve en rojo y aparece la alerta (CA-20).',
    '4. Arqueo de caja › Histórico: consulte los arqueos por fecha y estado y abra el detalle por concepto.',
    '5. PYG › Registro de gastos: registre gastos de Arriendo, Energía e Internet en distintas semanas y uno de «Otros» con su descripción.',
    '6. PYG › Consolidado mensual: verifique las ventas de las 4 semanas (01–08, 09–16, 17–24, 25–fin), los subtotales y que el total sea ventas − gastos, '
    'con semáforo verde o rojo (CA-15).',
    '7. Anule un gasto (con su motivo) y verifique que deja de sumar en el consolidado.',
    '8. Reportes: recorra Ventas, Utilidad, Rotación, Inventario y Movimientos; en cada uno cambie los filtros (fechas, categoría, tipo, plataforma).',
    '9. Exporte a Excel al menos tres reportes y ábralos: deben traer el título, los filtros, la fecha de generación, las cifras y los totales (PD-11).',
    '10. Compare la «Utilidad neta del mes» del reporte con el total del PYG del mismo mes: deben coincidir (PD-08). Verifique que el Cajero no ve Reportes ni PYG.',
    'Propuesta para su aprobación: en el arqueo y en el PYG, la venta de una transacción financiera es su valor del servicio (la tarifa que cobra el local); '
    'el valor transado es dinero del cliente que entra y sale por la plataforma.',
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

os.makedirs(os.path.join(CARPETA, 'Sprint 3'), exist_ok=True)
destino = os.path.join(CARPETA, 'Sprint 3', 'Acta_UAT-01_Sprint3_Multipagos_CyG.docx')
doc.save(destino)
print('Generado:', destino)
