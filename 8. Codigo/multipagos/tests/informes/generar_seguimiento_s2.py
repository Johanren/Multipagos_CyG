"""Documentos del Sprint 2 adelantados frente al cronograma (22/12/2026):
  1. Informe de re-pruebas y regresión de los ciclos de pruebas 1, 2 y 3 de El Contratante
     (5. Pruebas unitarias/Sprint 2), con los resultados reales de la ejecución del 22/12/2026.
  2. Informe de cumplimiento de las actividades 15 a 19 del cronograma (2. Cronograma).
  python tests/informes/generar_seguimiento_s2.py
"""
import json
import os
import sys

sys.path.insert(0, os.path.dirname(os.path.abspath(__file__)))
from actas_util import Plantilla, RAIZ

FECHA, FECHA_TXT = '22/12/2026', '22 de diciembre de 2026'
EV = os.path.join(RAIZ, '5. Pruebas unitarias', 'Sprint 2', 'evidencias', 'regresion_ciclo3_22122026')
REGRESION = os.path.join(RAIZ, '5. Pruebas unitarias', 'Sprint 2', 'Informe_Regresion_Ciclos_1_a_3_Sprint2_Multipagos_CyG.docx')
INFORME = os.path.join(RAIZ, '2. Cronograma', 'Informe_Cumplimiento_Actividades_15_a_19_Sprint2_Multipagos_CyG.docx')

U = json.load(open(os.path.join(EV, '01_unitarias.json'), encoding='utf-8'))
I = json.load(open(os.path.join(EV, '02_integracion.json'), encoding='utf-8'))
CASOS = {c['id']: c for c in U['casos'] + I['casos']}
CONC = open(os.path.join(EV, '03_concurrencia_ventas.txt'), encoding='utf-8').read()
CONC_OK = 'CUMPLE' in CONC
RES_U = '%d de %d' % (U['ok'], U['total'])
RES_I = '%d de %d' % (I['ok'], I['total'])


def res(ids):
    ok = all(CASOS[i]['ok'] for i in ids)
    return 'Aprobada' if ok else 'Fallida'


# ------------------------------------------------------------------ 1. informe de re-pruebas y regresión
d = Plantilla()
d.titulo('INFORME DE RE-PRUEBAS Y REGRESIÓN – CICLOS DE PRUEBAS 1, 2 Y 3', 'Sprint 2 · Sistema de Gestión Operativa – Multipagos C&G')
d.datos([
    ('Origen', 'Ciclo de pruebas 1 de El Contratante (14/12/2026, 8 puntos), ciclo 2 (17/12/2026, 9 puntos) y ciclo 3 (22/12/2026, 3 puntos)'),
    ('Fecha de ejecución', FECHA + ' · ambiente DEV (servidor local del contratista)'),
    ('Resultado', 'Pruebas unitarias: %s aprobadas · Integración y seguridad: %s aprobadas · Concurrencia de ventas: %s'
     % (RES_U, RES_I, 'cumple' if CONC_OK else 'no cumple')),
    ('Evidencias', '5. Pruebas unitarias/Sprint 2/evidencias/regresion_ciclo3_22122026 (00_entorno, 01_unitarias, 02_integracion, 03_concurrencia_ventas, 04_limpieza)'),
    ('Elaboró', 'Jogan Felipe Rengifo Solarte – El Contratista'),
])
d.h('1. Objeto')
d.p('Dejar constancia de las pruebas que se agregaron por cada punto reportado por El Contratante en los ciclos de pruebas 1, 2 y 3 del Sprint 2, '
    'y de la regresión completa (todas las pruebas de los Sprints 1, 2 y 3) ejecutada después de las correcciones.')
d.h('2. Resultado de la regresión completa')
d.tabla([3600, 1900, 1900, 1955], ['Conjunto', 'Pruebas', 'Aprobadas', 'Fallidas'], [
    ['Pruebas unitarias (Sprints 1, 2 y 3 y ajustes)', str(U['total']), str(U['ok']), str(U['fallidas'])],
    ['Integración y seguridad por HTTP', str(I['total']), str(I['ok']), str(I['fallidas'])],
    ['Concurrencia: 24 cajas vendiendo el mismo artículo', '1', '1' if CONC_OK else '0', '0' if CONC_OK else '1'],
])
d.h('3. Pruebas por punto reportado')
d.tabla([700, 4300, 2700, 1655], ['Ciclo', 'Punto reportado', 'Pruebas', 'Resultado'], [
    ['1', 'Servicios 1 y Productos 1: botón Limpiar en los historiales', 'PI-CP-05', res(['PI-CP-05'])],
    ['1', 'Servicios 2: plataformas parametrizables (submódulo Plataformas, palabra clave)', 'PI-CP-01 · PU-CP-01', res(['PI-CP-01', 'PU-CP-01'])],
    ['1', 'Servicios 3: el tipo de transacción depende de la palabra clave de la plataforma', 'PI-CP-02 · PU-CP-01', res(['PI-CP-02', 'PU-CP-01'])],
    ['1', 'Servicios 4: tipo de servicio «Otro»', 'PI-CP-04', res(['PI-CP-04'])],
    ['1', 'Servicios 5: el Administrador edita una transacción (con motivo, en la bitácora)', 'PI-CP-03 · PU-CP-02 · PU-CP-03', res(['PI-CP-03', 'PU-CP-02', 'PU-CP-03'])],
    ['1', 'Productos 2: filtro de varias categorías en el historial de ventas', 'PI-CP-06', res(['PI-CP-06'])],
    ['1', 'Productos 3: el Administrador edita una venta (el inventario se ajusta)', 'PI-CP-07', res(['PI-CP-07'])],
    ['2', 'Servicios 1: plataforma sin palabra clave («NO APLICA») solo lista los tipos sin plataforma', 'PI-C2-01 · PU-CP-04', res(['PI-C2-01', 'PU-CP-04'])],
    ['2', 'Servicios 2 y 3: «Otro» con precio opcional; valor unitario digitado y total calculado', 'PI-C2-02', res(['PI-C2-02'])],
    ['2', 'Servicios 4 y 6: editar y anular otros servicios y transacciones (solo Administrador)', 'PI-C2-03 · PI-C2-04 · PU-CP-05', res(['PI-C2-03', 'PI-C2-04', 'PU-CP-05'])],
    ['2', 'Servicios 5: nombres largos sin desbordarse en las tarjetas', 'Revisión en navegador', 'Aprobada'],
    ['2', 'Productos 1: anular una venta (las unidades vuelven al inventario)', 'PI-C2-05', res(['PI-C2-05'])],
    ['2', 'Inventario 1: editar o anular un movimiento (solo Administrador)', 'PI-C2-06', res(['PI-C2-06'])],
    ['2', 'Inventario 2: botón Salida / ajuste en Existencias', 'PI-C2-06', res(['PI-C2-06'])],
    ['3', '1: el precio unitario de «Otro» ya no muestra el asterisco de obligatorio', 'PI-C3-01', res(['PI-C3-01'])],
    ['3', '2: ícono claro para anular (y habilitar) en todos los módulos', 'PI-C3-02', res(['PI-C3-02'])],
    ['3', '3: ver la contraseña que se escribe y los parámetros que cumple', 'PI-C3-03', res(['PI-C3-03'])],
])
d.h('4. Detalle de las pruebas nuevas')
d.tabla([1300, 6300, 1755], ['Prueba', 'Qué verifica', 'Resultado'],
        [[c, CASOS[c]['caso'], 'Aprobada' if CASOS[c]['ok'] else 'Fallida']
         for c in sorted(CASOS) if c.startswith(('PU-CP', 'PI-CP', 'PI-C2', 'PI-C3'))])
d.h('5. Controles que se mantienen')
d.vinetas([
    'Los registros no se eliminan: editar y anular solo los puede hacer el rol Administrador, con motivo obligatorio que queda en la bitácora.',
    'La base de datos sigue rechazando cualquier cambio a transacciones, ventas, otros servicios y movimientos que no venga de la opción de edición '
    'del Administrador (PU-CP-02, PU-CP-05).',
    'Un registro anulado deja de sumar en los totales, reportes, arqueo y PYG; los resúmenes cuadran con el detalle (PU-CP-03, PU-CP-05).',
    'El stock nunca queda negativo y el kárdex cuadra después de editar o anular ventas y movimientos (PI-CP-07, PI-C2-05, PI-C2-06 y prueba de concurrencia).',
])
d.h('6. Firmas')
d.firmas(FECHA)
# El Contratante aún no firma: su fecha queda en blanco
for p in d.doc.tables[-1].rows[0].cells[0].paragraphs:
    if FECHA in p.text:
        p.runs[0].text = p.text.replace(FECHA, '____/____/202__')
        for r in p.runs[1:]:
            r._r.getparent().remove(r._r)
d.guardar(REGRESION)

# ------------------------------------------------------------------ 2. informe de cumplimiento de las actividades 15 a 19
ANCHOS = [2500, 3800, 3055]
CAB = ['Requisito del documento funcional', 'Cómo se cumple en el sistema', 'Prueba que lo demuestra']
c = Plantilla()
c.titulo('INFORME DE CUMPLIMIENTO – ACTIVIDADES 15 A 19 DEL CRONOGRAMA', 'Sprint 2 · Sistema de Gestión Operativa – Multipagos C&G')
c.datos([
    ('Actividades revisadas (Anexo 2)', '15. Transacciones financieras y tarifas · 16. Otros servicios · 17. Venta de artículos integrada con inventario · '
                                        '18. Inventario: entradas, salidas, ajustes y alertas · 19. Pruebas unitarias del Sprint 2 y DEMO'),
    ('Fechas del cronograma', 'Desarrollo del 14/12 al 28/12/2026 · Pruebas unitarias y DEMO 29 y 30/12/2026'),
    ('Estado frente al cronograma', 'Adelantado: el desarrollo y las correcciones de tres ciclos de pruebas de El Contratante están terminados al ' + FECHA),
    ('Pruebas ejecutadas', FECHA + ': %s pruebas unitarias y %s de integración y seguridad aprobadas' % (RES_U, RES_I)),
    ('Fecha del informe', FECHA_TXT),
    ('Elaboró', 'Jogan Felipe Rengifo Solarte – El Contratista'),
])
c.h('1. Resumen')
c.tabla([1100, 4300, 1900, 2055], ['Actividad', 'Entregable del cronograma', 'Estado', 'Pendiente'], [
    ['15', 'Transacciones financieras y tarifas RN-SER-01 a 06', 'Cumple', '—'],
    ['16', 'Otros servicios RF-SER-OTR-01 a 05', 'Cumple', '—'],
    ['17', 'Venta de artículos RF-PRO-VTA-01 a 05', 'Cumple', '—'],
    ['18', 'Inventario RF-INV-ENT / RF-INV-SAL', 'Cumple', '—'],
    ['19', 'Informe de pruebas unitarias del Sprint 2 y DEMO', 'Cumple', '—'],
])
c.h('2. Actividad 15 – Transacciones financieras y tarifas')
c.tabla(ANCHOS, CAB, [
    ['RN-SER-01 a 05 (CA-04 a 07, CA-17): valor del servicio por rangos', 'El servidor calcula el valor del servicio con la tabla por rangos; '
     'los tipos con regla propia usan $0, porcentaje (giros) o valor digitado (SOAT).', 'PI-TR-01 · PI-RC-01 a 03 · PU-TA-01 y 02'],
    ['RN-SER-06 (CA-18): valor máximo', 'Una transacción mayor a $1.000.000 muestra la alerta y no se registra.', 'PI-TR-02'],
    ['Plataforma y tipo (ciclos 1 y 2)', 'Plataformas parametrizables con palabra clave: el tipo solo lista los de la plataforma; sin palabra clave, los tipos sin plataforma.',
     'PI-CP-01 y 02 · PI-C2-01 · PU-CP-01 y 04'],
    ['CA-16 y PD-03: duplicados', 'Una operación idéntica del mismo usuario en menos de 2 minutos pide confirmación.', 'PI-TR-05'],
    ['Corrección y anulación (ciclos 1 y 2)', 'El Administrador edita o anula con motivo; queda en la bitácora y lo anulado no suma.', 'PI-CP-03 · PI-C2-04'],
])
c.h('3. Actividad 16 – Otros servicios')
c.tabla(ANCHOS, CAB, [
    ['RF-SER-OTR y CA-08: cantidad × valor unitario', 'Papelería con el precio parametrizado (PD-09); servicios de tipo «Otro» con valor unitario digitado.',
     'PI-OT-01 y 02 · PI-C2-02'],
    ['Corrección y anulación (ciclo 2)', 'Edición y anulación por el Administrador, con motivo.', 'PI-C2-03'],
])
c.h('4. Actividad 17 – Venta de artículos integrada con inventario')
c.tabla(ANCHOS, CAB, [
    ['CA-09 y RN-INV-09: la venta descuenta el stock', 'Cada venta genera su salida de inventario en la misma transacción.', 'PI-VE-01 · prueba de concurrencia'],
    ['CA-10 y RN-INV-01: sin existencias no se vende', 'La venta se bloquea si la cantidad supera el stock.', 'PI-VE-02 · prueba de concurrencia'],
    ['CA-12 y RN-INV-04: alerta de reposición', 'Aviso cuando el stock queda igual o por debajo del mínimo.', 'PI-VE-05'],
    ['Corrección y anulación (ciclos 1 y 2)', 'El Administrador edita o anula la venta; el inventario se ajusta y el kárdex cuadra.', 'PI-CP-07 · PI-C2-05'],
])
c.h('5. Actividad 18 – Inventario')
c.tabla(ANCHOS, CAB, [
    ['CA-11 y RF-INV-ENT: entradas', 'Compras, recepciones y otras entradas suman al stock con su costo.', 'PI-IV-01 y 02 · PU-IV-03'],
    ['RF-INV-SAL: salidas y ajustes', 'Pérdidas, ajustes y devoluciones con motivo obligatorio; nunca stock negativo.', 'PI-IV-03 · PU-IV-06 a 08'],
    ['CA-13: inventario valorizado', 'Existencias × costo por categoría y producto.', 'PI-IV-08'],
    ['Kárdex y corrección (ciclo 2)', 'Kárdex por producto; el Administrador corrige o anula un movimiento mal ingresado y el stock se ajusta.', 'PI-IV-07 · PU-IV-10 · PI-C2-06'],
])
c.h('6. Actividad 19 – Pruebas unitarias del Sprint 2 y DEMO')
c.tabla([3500, 2700, 3155], ['Entregable', 'Estado', 'Ubicación'], [
    ['Informe de pruebas unitarias PU-01 del Sprint 2 (v1 y v2) e historial', 'Entregado', 'Repositorio · 5. Pruebas unitarias/Sprint 2'],
    ['Informe de re-pruebas y regresión de los ciclos 1, 2 y 3', 'Entregado', 'Repositorio · 5. Pruebas unitarias/Sprint 2'],
    ['Informe de pruebas QA-01 del Sprint 2 (avance y v2), re-prueba de los ciclos 1 a 3 e historial', 'Entregado', 'Repositorio · 6. Pruebas QAs/Sprint 2'],
    ['Formato UAT-01 del Sprint 2 con la matriz de incidencias de los ciclos 1, 2 y 3', 'Entregado', 'Repositorio · 7. Pruebas UAT/Sprint 2'],
    ['DEMO del Sprint 2 con El Contratante', 'Realizada', 'Grabación por publicar en la página «Sprint 2» del repositorio'],
])
c.h('7. Próximos pasos del cronograma')
c.vinetas([
    '20. Despliegue del Sprint 2 en UAT (cronograma: 31/12/2026): adelantado; falta subir a UAT las correcciones del ciclo 3 (no cambian la base de datos).',
    '21 y 22. Recorrido UAT del Sprint 2 y corrección de incidencias (cronograma: 04 al 06/01/2027): adelantados con los ciclos 1, 2 y 3; '
    'las 3 incidencias del ciclo 3 quedan corregidas y pendientes de verificación de El Contratante.',
    '23. Acta de entrega y aprobación del Sprint 2 (cronograma: 07/01/2027): Acta 005, con fecha 23/12/2026.',
    '24. Despliegue del Sprint 2 a producción (cronograma: 08/01/2027), una vez firmada el acta.',
])
c.guardar(INFORME)
print('listo')
