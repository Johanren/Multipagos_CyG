"""Casos automatizados del Sprint 2 para los formatos PU-01 / QA-01 / UAT-01.
UNITARIAS: id interno -> (componente / función, RF / RN, datos de entrada, resultado esperado).
Se suman a los del Sprint 1 (casos_sprint1.UNITARIAS), que se re-ejecutan como regresión.
"""
from casos_sprint1 import UNITARIAS as UNITARIAS_S1

NUEVAS = {
    'PU-TA-01': ('Tarifa del servicio · Tarifa::servicio()', 'RN-SER-01 a 04 · CA-04 a 07', '$10.000, $400.000, $600.000, $800.000', '$1.000 · $1.500 · $2.000 · $3.000'),
    'PU-TA-02': ('Tarifa del servicio', 'RN-SER-05 · CA-17', '$5.000, $9.999, $0', '$0 en los tres casos'),
    'PU-TA-03': ('Tarifa del servicio · bordes', 'RN-SER-01 a 05', '9.999 / 10.000 / 399.999 / 400.000 / 599.999 / 600.000 / 799.999 / 800.000 / 1.000.000', 'Cada borde cae en su rango (inclusive)'),
    'PU-TA-04': ('Tarifa del servicio · máximo', 'RN-SER-06 · CA-18', '$1.000.001 y $26.000.000', 'Sin tarifa: no se registra; mensaje «El valor máximo… $1.000.000»'),
    'PU-TA-05': ('Tarifa del servicio · tipos', 'RN-GEN-06', '-1, "400000" (texto), 400000,5', 'Rechazados (sin tarifa)'),
    'PU-TA-06': ('Tarifa del servicio · tabla', 'RN-SER-01 a 05', 'Rangos configurados', 'Continuos, sin huecos ni traslapes de $0 a $1.000.000'),
    'PU-IV-01': ('Venta integrada · Inventario::vender()', 'RF-PRO-VTA · RN-INV-09 · CA-09', 'Stock 20, vender 2 a $6.000', 'Stock 18; venta $12.000 con su salida (20 → 18)'),
    'PU-IV-02': ('Venta integrada', 'RN-INV-01 · CA-10', 'Stock 5, vender 6', 'Bloqueada: «Existencias disponibles: 5»; nada guardado'),
    'PU-IV-03': ('Entrada · Inventario::mover()', 'RF-INV-ENT · CA-11', 'Stock 20, compra de 10 a $3.000', 'Stock 30; total $30.000'),
    'PU-IV-04': ('Cantidades', 'RN-INV-03 · RF-PRO-VTA-03', '0, -3, 2,5, "4", 10.000', 'Todas rechazadas; stock sin cambio'),
    'PU-IV-05': ('Productos inactivos', 'RN-INV-10', 'Producto inactivo: venta, entrada, pérdida', 'Venta y entrada rechazadas; pérdida permitida'),
    'PU-IV-06': ('Salidas y ajustes', 'RN-INV-01 · RF-INV-SAL-04', 'Stock 3, ajuste negativo de 4', 'Rechazado: «Stock actual: 3»'),
    'PU-IV-07': ('Observación obligatoria', 'RF-INV-SAL-07', 'Pérdida, ajustes y devolución sin motivo', 'Rechazados en el campo Observación'),
    'PU-IV-08': ('Sentido de los movimientos', 'RF-INV-SAL-04', 'Devolución +2, ajuste +3, pérdida −1, ajuste −4', 'Stock vuelve a 10; 4 movimientos'),
    'PU-IV-09': ('Atomicidad venta-inventario', 'RN-INV-09 · 13.1 Integridad', 'Falla simulada después de vender', 'No queda venta, ni salida, ni descuento'),
    'PU-IV-10': ('Kárdex', 'RN-INV-06 · RN-INV-02', 'Venta, recepción, venta y pérdida sobre stock 15', 'Saldos encadenados; inicial + movimientos = actual'),
    'PU-IV-11': ('Bloqueo del stock inicial', 'RN-GEN-01', 'Primer movimiento del producto', 'El stock inicial deja de ser editable'),
    'PU-IV-12': ('Precio y costo de la venta', 'RF-PRO-VTA-04 · RF-REP-10', 'Vender y luego cambiar precio y costo', 'La venta conserva $9.000 / $4.000'),
    'PU-IV-13': ('Diseño transaccional', '13.1 Integridad', 'Mover inventario sin transacción', 'Rechazado por diseño'),
    'PU-IV-14': ('Validación de datos', 'RF-INV-SAL-02', 'Tipo «regalo», producto inexistente', 'Rechazados'),
    'PU-IV-15': ('Tipos de movimiento', 'RN-INV-09', 'Listas de entrada y de salida', '«Venta» no es salida manual; entradas = compra, recepción, otra'),
    'PU-IM-01': ('Inmutabilidad (base de datos)', 'RN-INV-05', 'UPDATE y DELETE de un movimiento', 'Bloqueados por la base de datos'),
    'PU-IM-02': ('Inmutabilidad (base de datos)', 'RN-GEN-02 · RN-GEN-07', 'UPDATE y DELETE de venta, transacción y otro servicio', 'Bloqueados; los registros se conservan'),
    'PU-IM-03': ('Integridad venta-salida', 'RN-INV-09', 'Segunda salida para la misma venta', 'Rechazada (una venta = una salida)'),
    'PU-DU-01': ('Duplicados · Operacion::duplicado()', 'RN-GEN-03 · PD-03 · CA-16', 'Misma transacción del mismo usuario en < 2 min', 'Detectada como posible duplicado'),
    'PU-DU-02': ('Duplicados', 'RN-GEN-03 · PD-03', 'Cambia valor, plataforma o usuario', 'No es duplicado'),
    'PU-DU-03': ('Duplicados', 'PD-03', 'Misma operación hace más de 2 min', 'No es duplicado'),
    'PU-DU-04': ('Duplicados · seguridad', '13.1 Seguridad', 'Nombre de tabla con SQL', 'Rechazado (solo tablas autorizadas)'),
    'PU-FE-01': ('Filtros de fecha · rangoFechas()', '5.3 · 13.1 Rendimiento', 'Vacío, 30/02, rango invertido, texto con SQL', 'Mes en curso por defecto; errores marcados; sin SQL'),
    'PU-FE-02': ('Día de operación', 'PD-12', 'Zona horaria del sistema', 'America/Bogota; corte a medianoche'),
    'PU-V12-01': ('Tarifas de otros servicios', 'PD-09 (v1.2)', 'Precios de papelería cargados', 'B/N $500 · color $700 · escáner $800'),
    'PU-V12-02': ('Matriz de permisos del cajero', 'PD-10 · 2.2 (v1.2)', 'Permisos del rol Cajero', 'Registra servicios, ventas y arqueo; inventario solo consulta'),
    'PU-V12-03': ('Ajustes de una sola vez', 'PD-09 · PD-10', 'Cambio del administrador y reinstalación', 'El cambio del administrador se conserva'),
}

UNITARIAS = dict(UNITARIAS_S1)
UNITARIAS.update(NUEVAS)
UNITARIAS['PU-IN-02'] = ('Instalador · idempotencia', 'RN-GEN-02', 'Ejecutar de nuevo los scripts 01 a 04 sobre una base con datos',
                         'Sin cambios en productos, catálogos, movimientos, ventas ni stock')

# (módulo, RF/RN, falla, corrección, re-prueba, severidad)
FALLAS = [
    ('Inventario (base de datos)', 'RN-INV-06 · RF-REP-07', 'Sumar movimientos con signo (sentido × cantidad) fallaba por desbordamiento: la cantidad se guardaba sin signo. '
     'Habría roto el kárdex consolidado y los reportes de movimientos.',
     'La columna cantidad pasa a entero con signo (siempre > 0 por validación).', 'PU-IV-10 · PI-IV-07', 'Alta'),
    ('Historiales con volumen', '13.1 Rendimiento', 'Con un año de operación (200.000 transacciones, 100.000 ventas y servicios) y 30 sesiones '
     'simultáneas, los historiales de un año tardaban hasta 30 s y 20 solicitudes se agotaron (1 %): la consulta unía catálogos y ordenaba todo el rango.',
     'El historial recorre el índice por fecha (más recientes primero), los totales usan índices de cobertura y los nombres se agregan solo a las 100 filas visibles.',
     'Carga de consultas repetida: p95 < 3 s y 0 errores', 'Alta'),
    ('Parametrización › Productos', 'RN-INV-02 · RN-GEN-01', 'Si alguien editaba un producto nuevo justo cuando otra caja hacía su primera venta, '
     'al guardar la edición se podía sobrescribir el stock ya descontado.',
     'La edición relee el producto con bloqueo y solo cambia el stock inicial si aún no tiene movimientos.', 'PI-VE-06 · PU-IV-11', 'Alta'),
    ('Inventario › Salidas y ajustes', '13.1 Usabilidad', 'Sin tipo de movimiento elegido, el panel «Efecto en el inventario» mostraba la cantidad como suma (+3).',
     'Muestra ±3 y el stock nuevo en blanco hasta elegir el tipo.', 'Verificado en navegador', 'Baja'),
    ('Inventario › Existencias', '13.1 Usabilidad', 'El código del producto (GOR-002) se partía en dos líneas en las tablas.',
     'El código no se divide.', 'Verificado en navegador', 'Baja'),
]

# Pasos para reproducir cada falla (mismo orden que FALLAS)
PASOS = [
    'Sembrar un año de operaciones y abrir con 30 sesiones a la vez el historial de transacciones con fecha inicial de hace un año.',
    'Registrar una venta y una recepción de un producto y consultar SUM(sentido * cantidad) de sus movimientos.',
    'Abrir la edición de un producto sin movimientos; en otra caja venderlo; guardar la edición con el stock inicial original.',
    'Inventario › Salidas y ajustes › elegir producto y escribir una cantidad sin elegir el tipo.',
    'Inventario › Existencias en una pantalla de 1440 px: ver la columna Código.',
]
