"""Documentos de las actividades 6 a 9 del cronograma (Sprint 1):
  1. Informe de cumplimiento de las actividades 6 a 9 (2. Cronograma)
  2. Acta 005 – DEMO del Sprint 1 (10. Actas): guion de la demostración, observaciones y firmas
  python tests/informes/generar_seguimiento_s1.py
"""
import os
import sys

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from actas_util import Plantilla, RAIZ

FECHA, FECHA_TXT = '30/11/2026', '30 de noviembre de 2026'
EN_BLANCO = '____ / ____ / 2026'
CAJA = '☐'
DEV = 'https://multipago.creativapublicidadytecnologia.com/dev/'
UAT = 'https://multipago.creativapublicidadytecnologia.com/uat/'
INFORME = os.path.join(RAIZ, '2. Cronograma', 'Informe_Cumplimiento_Actividades_6_a_9_Sprint1_Multipagos_CyG.docx')
ACTA = os.path.join(RAIZ, '10. Actas', 'Acta_005_DEMO_Sprint1_Multipagos_CyG.docx')
ANCHOS = [2500, 3800, 3055]
CAB = ['Requisito del documento funcional', 'Cómo se cumple en el sistema', 'Prueba que lo demuestra']

# ------------------------------------------------------------------ 1. informe de cumplimiento
d = Plantilla()
d.titulo('INFORME DE CUMPLIMIENTO – ACTIVIDADES 6 A 9 DEL CRONOGRAMA', 'Sprint 1 · Sistema de Gestión Operativa – Multipagos C&G')
d.datos([
    ('Actividades revisadas (Anexo 2)', '6. Seguridad: login, roles y bitácora · 7. Parametrización: servicios, productos y categorías · '
                                        '8. Panel principal y navegación · 9. Pruebas unitarias del Sprint 1 y DEMO'),
    ('Base de la revisión', 'Documento Funcional de Requerimientos v1.2 (Acta 002): secciones 2.2, 3, 4, 10, 12.1, 13 y 14'),
    ('Pruebas ejecutadas', FECHA + ': 125 de 125 pruebas unitarias y 130 de 130 pruebas de integración y seguridad aprobadas'),
    ('Fecha del informe', FECHA_TXT),
    ('Elaboró', 'Jogan Felipe Rengifo Solarte – El Contratista'),
])

d.h('1. Resumen')
d.tabla([1500, 4100, 1900, 1855], ['Actividad', 'Entregable del cronograma', 'Estado', 'Pendiente'], [
    ['6', 'Módulo de seguridad: ingreso, roles y bitácora de auditoría', 'Cumple', '—'],
    ['7', 'Parametrización: RF-PAR-SER, RF-PAR-PRO y RF-PAR-CAT', 'Cumple', '—'],
    ['8', 'Panel de inicio y navegación', 'Cumple', '—'],
    ['9', 'Informe de pruebas unitarias del Sprint 1 y DEMO', 'Cumple parcialmente', 'DEMO con El Contratante (Acta 005)'],
])

d.h('2. Actividad 6 – Seguridad: ingreso, roles y bitácora de auditoría')
d.tabla(ANCHOS, CAB, [
    ['13.1 Seguridad: acceso autenticado', 'Ingreso con usuario y contraseña; bloqueo tras 5 intentos fallidos; cierre de sesión por inactividad (30 minutos) '
     'y por duración máxima; contraseñas cifradas con Argon2id.', 'PU-AU-01 a 08, 10 y 11 · PU-SE-01 a 04 · PU-PW-01 a 03, 05 y 06 · PI-AU-01 a 08 y 10'],
    ['13.1 Seguridad, 2.2 y PD-10: permisos por rol', 'Administrador: todo. Cajero: registra operaciones y solo consulta catálogos. Auditoría: solo consulta. '
     'El control también aplica si se intenta entrar por la dirección o con un envío directo.', 'PU-PE-01 a 03 · PI-RO-01 a 05 · PI-US-05 y 06'],
    ['RN-GEN-07 y 13.1 Auditoría: fecha y hora, usuario, operación y valores', 'La bitácora guarda fecha y hora, usuario, IP, acción y valores antes y después; '
     'la base de datos impide modificarla o borrarla.', 'PU-BI-01 a 04 · PU-RN-04 · PI-RO-04 y 05'],
    ['Administración de usuarios', 'Creación con clave temporal que se cambia en el primer ingreso; desactivación con cierre de la sesión abierta; '
     'el administrador no puede desactivarse a sí mismo.', 'PI-US-01 a 04'],
])

d.h('3. Actividad 7 – Parametrización: servicios, productos y categorías')
d.tabla(ANCHOS, CAB, [
    ['RF-PAR-SER-01 a 04: crear, editar, consultar y listar servicios', 'Código numérico automático y único; nombre (100), tipo Billetera o Papelería, '
     'estado y descripción (500); listado con filtros por código, nombre, tipo y estado.', 'PI-NE-01 a 04 · PU-RN-02 · PU-PA-06'],
    ['CA-01, CA-02 y CA-03', 'Al crear se asigna código único y aparece en el listado; sin nombre o tipo no guarda e informa los campos; al editar el '
     'código no cambia y queda el registro de antes y después.', 'PI-NE-01 · PI-FO-04 · PI-NE-02'],
    ['RF-PAR-PRO-01 a 04: productos', 'Código automático: SKU por categoría (por ejemplo LLA-012) y número consecutivo; categoría, estado y descripción; '
     'filtros por código o nombre, categoría y estado.', 'PU-PA-03 y 05 · PI-NE-05 a 07'],
    ['RF-PAR-CAT-01 y 02: categorías', 'Código único, nombre, descripción y estado; una categoría inactiva no se asigna a productos nuevos.', 'PI-NE-07 · PU-PA-05'],
    ['Catálogo unificado de categorías (4.3)', 'Llaveros, Gorras, Mugs, Velas Arcoiris personalizadas y Caimanes/moñas.', 'PU-PA-01'],
    ['RN-GEN-04 y PD-04: confirmación', 'Crear, editar y activar o desactivar piden confirmación en ventana emergente.', 'PI-RN-03'],
    ['RN-GEN-05 y PD-03: sin duplicados', 'Códigos y nombres únicos; un nombre repetido se rechaza.', 'PI-NE-04 · PU-PA-05'],
    ['10.1 Validaciones comunes', 'Obligatorios, longitudes máximas, rechazo de texto y negativos en campos numéricos y protección contra doble envío.',
     'PU-VA-01 a 03 · PI-FO-01 a 06'],
])

d.h('4. Actividad 8 – Panel principal y navegación')
d.tabla(ANCHOS, CAB, [
    ['3. Navegación: menú lateral, encabezado con fecha y usuario', 'Menú lateral persistente con Inicio, Parametrización (Servicios, Productos y Categorías) '
     'y los demás módulos; encabezado con fecha, hora, usuario y rol.', 'PI-AU-04 · revisión en pantalla'],
    ['12.1 Panel principal: resumen diario y accesos rápidos', 'Tarjetas con los datos del día, accesos rápidos según el rol y alertas de stock.',
     'PI-RN-04 · PI-RN-05 · PI-S2-11'],
    ['13.1 Compatibilidad: escritorio y tableta', 'Diseño adaptable, revisado en pantallas de 1366, 1600, 1920 y 1024 px de ancho y en celular.',
     'Revisión en navegador'],
])

d.h('5. Actividad 9 – Pruebas unitarias del Sprint 1 y DEMO')
d.tabla([3500, 2700, 3155], ['Entregable', 'Estado', 'Ubicación'], [
    ['Informe de pruebas unitarias PU-01 del Sprint 1 (v1 y v2) e historial', 'Entregado', 'Repositorio · 5. Pruebas unitarias/Sprint 1'],
    ['Informe de pruebas QA-01 del Sprint 1 (avance y v2) e historial', 'Entregado', 'Repositorio · 6. Pruebas QAs/Sprint 1'],
    ['Evidencias de ejecución y capturas antes y después', 'Entregadas', 'Repositorio · carpetas evidencias del Sprint 1'],
    ['DEMO del Sprint 1 con El Contratante', 'Pendiente', 'Acta 005 – DEMO del Sprint 1'],
])

d.h('6. Observaciones')
d.vinetas([
    'El desarrollo del Sprint 1 está terminado antes de las fechas del cronograma (30/11 al 07/12/2026), por lo que la DEMO y el recorrido UAT pueden adelantarse.',
    'El pie de página del Documento Funcional en PDF indica «Versión 1.1»; se recomienda corregirlo en el original para que coincida con la versión 1.2 aprobada.',
    'Para cerrar el Sprint 1 quedan: la DEMO (Acta 005), el recorrido UAT de El Contratante (Acta UAT-01) y el Acta 004 de entrega y aprobación.',
])
d.guardar(INFORME)

# ------------------------------------------------------------------ 2. acta 005 – DEMO del Sprint 1
a = Plantilla()
a.titulo('ACTA # 005 - DEMO DEL SPRINT 1', 'Sistema de Gestión Operativa – Multipagos C&G')
a.datos([
    ('Actividad del cronograma (Anexo 2)', '9. Pruebas unitarias del Sprint 1 y DEMO'),
    ('Módulos demostrados', 'Seguridad, roles y bitácora de auditoría · Parametrización (servicios, productos y categorías) · Panel principal'),
    ('Ambiente de la demostración', UAT + '   (o ' + DEV + ')'),
    ('Fecha y hora de la DEMO', EN_BLANCO + '      Hora: ____ : ____'),
    ('Asistentes', 'Harol Alberto Páez H. – El Contratante · Jogan Felipe Rengifo Solarte – El Contratista'),
])
a.h('1. Objeto del acta')
a.p('Dejar constancia de la demostración (DEMO) de las funcionalidades del Sprint 1 a El Contratante, como cierre de la actividad 9 del cronograma y '
    'paso previo al recorrido de pruebas de aceptación (UAT) del mismo sprint.')
a.h('2. Guion de la demostración')
a.p('El Contratista muestra cada punto en el sistema y El Contratante marca la casilla cuando lo ha visto funcionar.')
a.tabla([500, 5000, 1700, 2155], ['N.º', 'Qué se demuestra', 'Referencia', 'Visto por El Contratante'], [
    ['1', 'Ingreso con usuario y contraseña; mensaje genérico con clave errada y bloqueo tras 5 intentos.', '13.1 Seguridad', CAJA + ' Sí   ' + CAJA + ' No'],
    ['2', 'Menú, permisos y opciones de cada rol: Administrador, Cajero y Consulta/Auditoría.', 'PD-10 · 2.2', CAJA + ' Sí   ' + CAJA + ' No'],
    ['3', 'Bitácora de auditoría: quién hizo qué, cuándo, desde dónde y con qué valores antes y después.', 'RN-GEN-07', CAJA + ' Sí   ' + CAJA + ' No'],
    ['4', 'Crear un servicio con todos los campos: recibe código único y aparece en el listado.', 'CA-01', CAJA + ' Sí   ' + CAJA + ' No'],
    ['5', 'Intentar crear un servicio sin nombre o sin tipo: no guarda y avisa qué falta.', 'CA-02', CAJA + ' Sí   ' + CAJA + ' No'],
    ['6', 'Editar un servicio: el código no cambia y se pide confirmación.', 'CA-03', CAJA + ' Sí   ' + CAJA + ' No'],
    ['7', 'Crear, editar, activar e inactivar un producto; código por categoría y filtros del listado.', 'RF-PAR-PRO', CAJA + ' Sí   ' + CAJA + ' No'],
    ['8', 'Las 5 categorías del catálogo unificado y sus productos.', 'RF-PAR-CAT', CAJA + ' Sí   ' + CAJA + ' No'],
    ['9', 'Panel principal: resumen del día, accesos rápidos y alertas de stock.', '12.1', CAJA + ' Sí   ' + CAJA + ' No'],
    ['10', 'Uso en pantalla de escritorio, tableta y celular.', '13.1 Compatibilidad', CAJA + ' Sí   ' + CAJA + ' No'],
])
a.h('3. Observaciones de El Contratante')
a.tabla([500, 6200, 2655], ['N.º', 'Observación o solicitud', 'Tratamiento acordado'], [['1', '', ''], ['2', '', ''], ['3', '', '']])
a.h('4. Resultado')
a.vinetas([
    CAJA + '  DEMO realizada sin observaciones: se continúa con el recorrido UAT del Sprint 1.',
    CAJA + '  DEMO realizada con observaciones: se atienden según la sección 3 antes del recorrido UAT.',
])
a.p('Con la firma de la presente acta, las partes dejan constancia de que la DEMO del Sprint 1 se realizó en la fecha indicada.')
a.h('5. Firmas')
a.firmas(EN_BLANCO)
a.guardar(ACTA)
print('listo')
