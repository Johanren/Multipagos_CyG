"""Prepara el Formato UAT-01 del Sprint 1 para que El Contratante lo diligencie en su recorrido.
Solo se completan los datos generales y una guía de recorrido; los resultados, incidencias
y dictamen los registra El Contratante.

  python tests/informes/generar_uat.py "<carpeta del proyecto>"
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
marcar_celda(g.rows[0].cells[1], 'Sprint 1')
poner(g.rows[1].cells[1], 'Desde 14/12/2026  hasta 15/12/2026 (programado, Cláusula 3)')
poner(g.rows[2].cells[1], 'Se informa al desplegar el Sprint 1 en UAT (11/12/2026).')
poner(g.rows[3].cells[1], 'v1.0.0-sprint1 (informe PU-01 Sprint 1: apto para DEMO y UAT)')

pasos = [
    'GUÍA PARA EL RECORRIDO DEL SPRINT 1',
    'Las cuentas y contraseñas iniciales se entregan por un canal privado; el sistema pide cambiar la contraseña temporal en el primer ingreso.',
    '1. Ingrese a la operación con el usuario administrador. Pruebe también una contraseña errada: el sistema la rechaza con un mensaje genérico.',
    '2. En Seguridad › Usuarios cree un usuario Cajero y uno de Consulta/Auditoría. Ingrese con cada uno y verifique qué ve y qué puede hacer.',
    '3. Con un usuario de prueba escriba 5 veces una contraseña errada: la cuenta se bloquea 15 minutos. Desbloquéela desde Seguridad › Usuarios.',
    '4. En Parametrización › Servicios cree un servicio de Papelería con precio. Intente guardar otro sin nombre o sin tipo: no lo permite y avisa.',
    '5. Edite el servicio creado: el código no cambia y el sistema pide confirmación antes de guardar.',
    '6. En Parametrización › Productos cree, edite, desactive y active un producto. Busque por nombre, código y categoría y recorra varias páginas.',
    '7. En Parametrización › Categorías revise las 5 categorías del catálogo; cree una nueva y desactívela.',
    '8. En Inicio revise el panel: productos y servicios activos, valor del inventario y alertas de reposición.',
    '9. En Seguridad › Bitácora confirme que sus acciones quedaron registradas con fecha, hora, usuario y valores antes/después.',
    '10. En la Consola del propietario (dirección /consola/, cuenta aparte) apague y encienda un módulo y verifique el efecto en el menú.',
]
ancla = parrafo_con(doc, '4. INCIDENCIAS REPORTADAS')
modelo = parrafo_con(doc, 'Diligencie solo el bloque')
for i, texto in enumerate(pasos):
    nuevo = copy.deepcopy(modelo._p)
    ancla._p.addprevious(nuevo)
    p = Paragraph(nuevo, ancla._parent)
    reemplazar_parrafo(p, texto)
    p.runs[0].italic = False
    p.runs[0].bold = (i == 0)
    if i == 0:
        p.paragraph_format.space_before = docx.shared.Pt(10)
        p.paragraph_format.keep_with_next = True
mantener_con_siguiente(doc, ['FIRMAS'])

os.makedirs(os.path.join(CARPETA, 'Sprint 1'), exist_ok=True)
destino = os.path.join(CARPETA, 'Sprint 1', 'Acta_UAT-01_Sprint1_Multipagos_CyG.docx')
doc.save(destino)
print('Generado:', destino)
