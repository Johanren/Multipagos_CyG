"""Fallas de cada sprint con su evidencia antes / después (formatos PU-01 v2 y QA-01 v2).

Origen de cada imagen:
  - «registro real» / «ejecución real»: salida guardada en el momento en que apareció la falla.
  - «reproducción»: la misma prueba ejecutada el 23/11/2026 en una copia aislada del sistema
    (8. Codigo/mp_repro) a la que se le quitó solo esa corrección; el sistema real no se tocó.
  - «después»: ejecución sobre el sistema actual (23/11/2026) u oficial del sprint.
Campos: ev, codigo, caso, rfrn, severidad, detectada, corregida, falla, pasos, causa, correccion,
        reprueba, origen_antes, origen_despues
"""
SIN_COMMIT = 'el código aún no está versionado en Git'

PU = {
    1: [
        dict(ev='EV-01', codigo='PU-S1-F01', caso='PU-AU-11', rfrn='13.1 Seguridad', severidad='Alta',
             detectada='18/11/2026', corregida='18/11/2026',
             falla='Se abrió sesión con un usuario y, desde otra sesión de administrador, se le restableció la contraseña. Se esperaba que la '
                   'sesión abierta se cerrara; siguió activa (la prueba obtuvo el usuario en lugar de «sin sesión»).',
             pasos='Abrir sesión con un usuario; desde otra sesión de administrador restablecer su contraseña; volver a la primera.',
             causa='La sesión solo validaba que el usuario existiera y estuviera activo; no comprobaba que la contraseña siguiera siendo la misma.',
             correccion='app/lib/Auth.php · Auth::user() y huellaClave(): cada sesión guarda una huella de la contraseña vigente; si cambia, '
                        'la sesión se cierra (' + SIN_COMMIT + ').',
             reprueba='PU-AU-11 · PI-AU-10',
             origen_antes='Reproducción 23/11/2026 09:17 en copia aislada sin la corrección',
             origen_despues='Ejecución 23/11/2026 09:13 sobre el sistema actual'),
    ],
    2: [
        dict(ev='EV-01', codigo='PU-S2-F01', caso='PU-IV-10', rfrn='RN-INV-06 · RF-REP-07', severidad='Alta',
             detectada='19/11/2026', corregida='19/11/2026',
             falla='El kárdex suma los movimientos con signo (sentido × cantidad). La base de datos rechazó la operación por desbordamiento '
                   '(BIGINT UNSIGNED out of range): habría roto el kárdex consolidado y los reportes de movimientos.',
             pasos='Registrar una venta y una recepción de un producto y consultar SUM(sentido * cantidad) de sus movimientos.',
             causa='La columna movimientos.cantidad se definió sin signo; al multiplicarla por −1 el resultado no cabe en un entero sin signo.',
             correccion='9. Base de datos/03_esquema_sprint2.sql: cantidad pasa a entero con signo (siempre > 0 por validación y restricción) '
                        '(' + SIN_COMMIT + ').',
             reprueba='PU-IV-10 · PI-IV-07',
             origen_antes='Ejecución real 19/11/2026 08:34',
             origen_despues='Ejecución 23/11/2026 09:13 sobre el sistema actual'),
    ],
    3: [
        dict(ev='EV-01', codigo='PU-S3-F01', caso='PU-XL-02', rfrn='13.1 Seguridad · PD-11', severidad='Media',
             detectada='19/11/2026', corregida='19/11/2026',
             falla='Revisión de código de la exportación a Excel: un texto con bytes UTF-8 inválidos y caracteres especiales (<b>, &, ") '
                   'salía SIN escapar dentro del XML de la hoja.',
             pasos='Exportar un valor con bytes UTF-8 inválidos y revisar el XML de la hoja (demo_xlsx_x.php).',
             causa='La verificación rápida usaba !preg_match(…): con UTF-8 inválido preg_match devuelve false (error), !false es verdadero '
                   'y el texto se devolvía tal cual.',
             correccion='app/lib/Xlsx.php · Xlsx::x(): solo se omite el escape cuando preg_match(…) === 0 (sin caracteres especiales); en '
                        'cualquier otro caso se limpia y se escapa (' + SIN_COMMIT + ').',
             reprueba='PU-XL-02 · demo_xlsx_x.php',
             origen_antes='Reproducción 23/11/2026 09:18 en copia aislada sin la corrección',
             origen_despues='Demostración 23/11/2026 09:18 y ejecución 09:13 sobre el sistema actual'),
        dict(ev='EV-02', codigo='PU-S3-F02', caso='PU-XL-01 · PI-RP-02', rfrn='PD-11', severidad='Media',
             detectada='19/11/2026', corregida='19/11/2026',
             falla='La hoja de estilos del libro no declaraba el estilo base «Normal», el estilo base estaba vacío (<xf/>), los formatos no '
                   'apuntaban a él (xfId) y el borde por defecto no tenía sus partes. Algunas versiones de Excel ofrecen «reparar» un libro así. '
                   'Nota: el Excel instalado en este equipo abre ambos libros; la falla se verifica revisando la estructura de xl/styles.xml.',
             pasos='Generar un libro con los estilos originales y revisar xl/styles.xml (revisar_estilos.py).',
             causa='Hoja de estilos mínima escrita a mano, sin los elementos que Excel espera en un libro estándar.',
             correccion='app/lib/Xlsx.php · Xlsx::estilos(): estilo Normal (cellStyles), estilo base completo (cellStyleXfs), xfId en cada '
                        'formato y borde con sus partes (' + SIN_COMMIT + ').',
             reprueba='PU-XL-01 · PI-RP-02 · revisar_estilos.py',
             origen_antes='Libro generado 23/11/2026 09:27 con los estilos originales',
             origen_despues='Libro generado 23/11/2026 09:27 por el sistema actual'),
    ],
}

QA = {
    1: [
        dict(ev='EV-01', codigo='QA-S1-001', caso='PI-RN-05 · CA-12', rfrn='RN-INV-04', severidad='Crítica',
             detectada='18/11/2026', corregida='18/11/2026',
             falla='Con un producto con stock menor al mínimo, Inicio respondía error 500 al armar las alertas (registro: BIGINT UNSIGNED value '
                   'is out of range in stock_actual − stock_minimo).',
             pasos='Tener un producto activo con stock menor al mínimo y abrir Inicio.',
             causa='La consulta ordenaba por la resta de dos columnas sin signo; con stock < mínimo el resultado es negativo y no cabe.',
             correccion='app/pages/inicio.php (y app/lib/Reportes.php): la resta se hace con valores con signo (CAST … AS SIGNED) '
                        '(' + SIN_COMMIT + ').',
             reprueba='PI-RN-05',
             origen_antes='Registro real de la aplicación 18/11/2026 08:32',
             origen_despues='Ejecución 23/11/2026 09:13 sobre el sistema actual'),
        dict(ev='EV-02', codigo='QA-S1-002', caso='PI-RO-04 · PI-US-05', rfrn='PD-10 · RN-GEN-07', severidad='Alta',
             detectada='18/11/2026', corregida='18/11/2026',
             falla='Seguridad › Roles y permisos y Seguridad › Bitácora respondían error 500 («Array to string conversion» en layout.php:106).',
             pasos='Ingresar como administrador y abrir Seguridad › Roles y permisos o Seguridad › Bitácora.',
             causa='Una variable de esas páginas tenía el mismo nombre que una del diseño general y la reemplazaba por un arreglo.',
             correccion='app/views/layout.php: variable del diseño renombrada (' + SIN_COMMIT + ').',
             reprueba='PI-RO-04 · PI-US-05',
             origen_antes='Registro real y ejecución real 18/11/2026 08:36',
             origen_despues='Ejecución 23/11/2026 09:13 sobre el sistema actual'),
        dict(ev='EV-03', codigo='QA-S1-003', caso='Carga (tests/carga/carga.php)', rfrn='13.1 Rendimiento', severidad='Alta',
             detectada='18/11/2026', corregida='18/11/2026',
             falla='Con 300.000 registros de bitácora y 30 sesiones simultáneas, Seguridad › Bitácora tardaba más de 30 s (p95 30.015 ms) y '
                   'hubo 40 solicitudes agotadas (2,67 %): no cumple p95 < 3 s y 0 errores.',
             pasos='Sembrar 300.000 registros de bitácora y abrir Seguridad › Bitácora con 30 sesiones simultáneas.',
             causa='El filtro de acciones se armaba con una consulta DISTINCT sobre toda la tabla y faltaban índices por ámbito, acción y fecha.',
             correccion='app/pages/seguridad/bitacora.php: catálogo fijo de acciones; 9. Base de datos/01_esquema.sql: índices por '
                        'ámbito/acción/fecha y por entidad (' + SIN_COMMIT + ').',
             reprueba='Carga repetida: 2.000 solicitudes, 0 errores, Bitácora p95 647 ms',
             origen_antes='Ejecución real 18/11/2026 08:57',
             origen_despues='Ejecución real 18/11/2026 09:48 con la corrección'),
        dict(ev='EV-04', codigo='QA-S1-004', caso='PI-FO-01 · PI-FO-02', rfrn='13.1 Seguridad', severidad='Media',
             detectada='18/11/2026', corregida='18/11/2026',
             falla='Un formulario enviado sin token CSRF o desde otro sitio se rechazaba, pero con error 500 en lugar de la pantalla de rechazo '
                   '(se esperaba 419 y se obtuvo 500).',
             pasos='Enviar un formulario sin token CSRF o con Origin de otro sitio.',
             causa='El rechazo usaba el código 419, que Apache no reconoce y convierte en 500.',
             correccion='app/lib/Csrf.php: responde 403 con la pantalla «Formulario vencido» (' + SIN_COMMIT + ').',
             reprueba='PI-FO-01 · PI-FO-02',
             origen_antes='Ejecución real 18/11/2026 08:36',
             origen_despues='Ejecución 23/11/2026 09:13 sobre el sistema actual'),
        dict(ev='EV-05', codigo='QA-S1-005', caso='PI-SV-05', rfrn='13.1 Seguridad', severidad='Baja',
             detectada='18/11/2026', corregida='18/11/2026',
             falla='La dirección index.php?r=inicio%00 (byte nulo) se limpiaba y se aceptaba (200) en lugar de rechazarse (se esperaba 404).',
             pasos='Abrir la dirección index.php?r=inicio%00.',
             causa='La ruta se limpiaba de caracteres extraños antes de validarla.',
             correccion='index.php: la ruta se valida tal como llega (solo a-z y /, hasta 40 caracteres) (' + SIN_COMMIT + ').',
             reprueba='PI-SV-05',
             origen_antes='Ejecución real 18/11/2026 08:36',
             origen_despues='Ejecución 23/11/2026 09:13 sobre el sistema actual'),
        dict(ev='EV-06', codigo='QA-S1-006', caso='Navegador · Parametrización › Productos', rfrn='13.1 Usabilidad', severidad='Baja',
             detectada='18/11/2026', corregida='18/11/2026',
             falla='Al pasar de la página 10 a la 11 (nuevo bloque de 100 registros), la tabla se vaciaba mientras cargaba y la pantalla saltaba. '
                   'Medido en la reproducción: de 10 filas a 1 («Cargando registros 101–200…»), alto de página de 1.069 a 800 px y '
                   'desplazamiento de 164 a 0 px. Con la corrección: 10 filas, 1.069 px y 164 px (0 px de salto).',
             pasos='Con más de 100 productos, abrir la página 10 del listado y pulsar «siguiente» (red lenta simulada: 4 s).',
             causa='Mientras llegaba el bloque nuevo, la tabla se reemplazaba por una fila de «Cargando…».',
             correccion='assets/js/app.js · listados por bloques: se conservan las filas (atenuadas) y la posición hasta que llega el bloque '
                        'nuevo (' + SIN_COMMIT + ').',
             reprueba='Verificado en navegador 23/11/2026 (0 px de salto)',
             origen_antes='Reproducción 23/11/2026 09:25 en copia aislada sin la corrección',
             origen_despues='Sistema actual 23/11/2026 09:25, mismo procedimiento'),
        dict(ev='EV-07', codigo='QA-S1-007', caso='Navegador · Inicio', rfrn='13.1 Usabilidad', severidad='Baja',
             detectada='18/11/2026', corregida='18/11/2026 · 23/11/2026',
             falla='Con un inventario valorizado superior a $1.000 millones (cifra de prueba $1.264.572.500 escrita en la tarjeta), la cifra '
                   '«Valor del inventario» se montaba sobre el ícono y se cortaba (ventana de 1366 px).',
             pasos='Con un valor de inventario superior a $1.000 millones, ver Inicio en una ventana de 1366 px.',
             causa='Cifra de tamaño fijo (34 px) sin espacio reservado para el ícono de la tarjeta.',
             correccion='18/11: assets/css/app.css · tamaño adaptable y espacio para el ícono. 23/11: ajuste automático del tamaño de la cifra '
                        '(ver EV-08) (' + SIN_COMMIT + ').',
             reprueba='Verificado en navegador 23/11/2026: la cifra termina 39 px antes del ícono',
             origen_antes='Reproducción 23/11/2026 09:19 en copia aislada con el estilo anterior',
             origen_despues='Sistema actual 23/11/2026 09:23'),
        dict(ev='EV-08', codigo='QA-S1-008', caso='Re-prueba de QA-S1-007', rfrn='13.1 Usabilidad', severidad='Baja',
             detectada='23/11/2026', corregida='23/11/2026',
             falla='Re-prueba del 23/11/2026: tras el cambio de diseño del 18/11 (colores y tarjetas), la misma cifra volvió a salirse de su '
                   'espacio: medía 183 px en un espacio de 142 px y terminaba 7 px dentro del ícono. Incidencia reabierta.',
             pasos='Igual que QA-S1-007, sobre el sistema del 23/11/2026 antes del ajuste.',
             causa='El tamaño adaptable dependía solo del ancho de la ventana; no garantizaba que una cifra de 13 caracteres cupiera.',
             correccion='assets/js/app.js · ajustarCifras(): si una cifra no cabe, se reduce su tamaño hasta que quepa (mínimo 14 px), al cargar '
                        'y al cambiar el tamaño de la ventana; las demás cifras no cambian (' + SIN_COMMIT + ').',
             reprueba='Verificado en navegador 23/11/2026 (183 → 142 px, sin desborde) · suite completa re-ejecutada',
             origen_antes='Sistema del 23/11/2026 09:21, antes del ajuste',
             origen_despues='Sistema actual 23/11/2026 09:23'),
    ],
    2: [
        dict(ev='EV-01', codigo='QA-S2-001', caso='Carga (tests/carga/carga.php)', rfrn='13.1 Rendimiento', severidad='Alta',
             detectada='19/11/2026', corregida='19/11/2026',
             falla='Con un año de operación (200.000 transacciones, 100.000 ventas y servicios) y 30 sesiones simultáneas, los historiales de un '
                   'año tardaban hasta 30 s y 20 solicitudes se agotaron (1 %): no cumple p95 < 3 s y 0 errores.',
             pasos='Sembrar un año de operaciones y abrir con 30 sesiones a la vez el historial de transacciones con fecha inicial de hace un año.',
             causa='La consulta del historial unía los catálogos y ordenaba todo el rango antes de paginar.',
             correccion='app/pages/servicios/transacciones.php, otros.php y productos/ventas.php: el historial recorre el índice por fecha, los '
                        'totales usan índices de cobertura y los nombres se agregan solo a las 100 filas visibles (' + SIN_COMMIT + ').',
             reprueba='Carga oficial 19/11/2026 09:04: 2.000 solicitudes, 0 errores, p95 1.803 ms',
             origen_antes='Ejecución real 19/11/2026 08:52',
             origen_despues='Ejecución oficial del Sprint 2, 19/11/2026 09:04'),
        dict(ev='EV-02', codigo='QA-S2-002', caso='PI-VE-06 · PU-IV-11', rfrn='RN-INV-02 · RN-GEN-01', severidad='Alta',
             detectada='19/11/2026', corregida='19/11/2026',
             falla='Si alguien editaba un producto nuevo justo cuando otra caja hacía su primera venta, al guardar la edición se podía '
                   'sobrescribir el stock ya descontado.',
             pasos='Abrir la edición de un producto sin movimientos; en otra caja venderlo; guardar la edición con el stock inicial original.',
             causa='La edición guardaba el stock inicial sin volver a leer el producto ni comprobar si ya tenía movimientos.',
             correccion='app/pages/parametrizacion/productos.php: la edición relee el producto con bloqueo (SELECT … FOR UPDATE) y solo cambia '
                        'el stock inicial si aún no tiene movimientos (' + SIN_COMMIT + ').',
             reprueba='PI-VE-06 · PU-IV-11',
             origen_antes='Ejecución real 19/11/2026 08:38',
             origen_despues='Ejecución 23/11/2026 09:13 sobre el sistema actual'),
        dict(ev='EV-03', codigo='QA-S2-003', caso='Navegador · Inventario › Salidas y ajustes', rfrn='13.1 Usabilidad', severidad='Baja',
             detectada='19/11/2026', corregida='19/11/2026',
             falla='Sin tipo de movimiento elegido, el panel «Efecto en el inventario» mostraba la cantidad como suma (+3) y un stock nuevo '
                   '(39 → 42), aunque una salida resta.',
             pasos='Inventario › Salidas y ajustes › elegir un producto y escribir una cantidad sin elegir el tipo (no se guardó nada).',
             causa='Sin tipo elegido, el sentido del movimiento se tomaba como entrada (+1).',
             correccion='assets/js/app.js: sin tipo elegido muestra ±3 y el stock nuevo en blanco (—) (' + SIN_COMMIT + ').',
             reprueba='Verificado en navegador 23/11/2026',
             origen_antes='Reproducción 23/11/2026 09:24 en copia aislada sin la corrección',
             origen_despues='Sistema actual 23/11/2026 09:24, mismo producto y cantidad'),
        dict(ev='EV-04', codigo='QA-S2-004', caso='Navegador · Inventario › Existencias', rfrn='13.1 Usabilidad', severidad='Baja',
             detectada='19/11/2026', corregida='19/11/2026',
             falla='En la tabla de existencias, el código del producto (GOR-002) se partía en dos líneas (ventana de 1440 px).',
             pasos='Inventario › Existencias en una ventana de 1440 px: ver la columna Código.',
             causa='La etiqueta del código permitía el salto de línea en el guion.',
             correccion='assets/css/app.css · .codigo: el código no se divide (white-space: nowrap) (' + SIN_COMMIT + ').',
             reprueba='Verificado en navegador 23/11/2026',
             origen_antes='Reproducción 23/11/2026 09:24 en copia aislada sin la corrección',
             origen_despues='Sistema actual 23/11/2026 09:24'),
    ],
    3: [
        dict(ev='EV-01', codigo='QA-S3-001', caso='Carga (tests/carga/carga.php)', rfrn='13.1 Rendimiento', severidad='Alta',
             detectada='19/11/2026', corregida='19/11/2026 (con observación abierta)',
             falla='Con un año de operación y 30 sesiones simultáneas, los reportes de un año tardaban de 3,5 a 5,3 s (p95 por pantalla), por '
                   'encima de los 3 s del requisito, aunque el promedio general cumplía.',
             pasos='Sembrar un año de operaciones y abrir con 30 sesiones a la vez los reportes de ventas, rotación y utilidad desde hace un año.',
             causa='Cada reporte sumaba todos los registros del año en cada consulta.',
             correccion='9. Base de datos/08_resumenes.sql: resúmenes diarios mantenidos por la base de datos en cada registro; app/lib/Reportes.php '
                        'y Consolidado.php leen el resumen (' + SIN_COMMIT + ').',
             reprueba='Carga oficial 19/11/2026 09:52: 0 errores, p95 general 1.817 ms (cumple). Observación abierta: con 30 sesiones, 4 '
                      'pantallas de un año siguen sobre 3 s en p95 por pantalla (valorizado 4.434, transacciones 3.938, artículos 3.473 y '
                      'servicios 3.368 ms); se vuelven a medir en UAT.',
             origen_antes='Ejecución real 19/11/2026 09:49',
             origen_despues='Ejecución oficial del Sprint 3, 19/11/2026 09:52'),
        dict(ev='EV-02', codigo='QA-S3-002', caso='Exportación a Excel', rfrn='13.1 Rendimiento · PD-11', severidad='Media',
             detectada='19/11/2026', corregida='19/11/2026',
             falla='Exportar un año completo de transacciones tardaba 16,4 s (medición real del 19/11) y armaba el archivo en memoria (220 MB '
                   'con 250.000 filas en la reproducción); con varias exportaciones a la vez podía agotar la memoria del servidor.',
             pasos='Exportar a Excel el reporte de ventas de servicios desde hace un año (bench_xlsx.php: 250.000 filas).',
             causa='Cada hoja se construía completa en memoria y se comprimía con el nivel por defecto.',
             correccion='app/lib/Xlsx.php · guardar(): las hojas se escriben a disco fila por fila y se comprimen en modo rápido '
                        '(' + SIN_COMMIT + ').',
             reprueba='bench_xlsx.php 23/11/2026: 13,3 s → 4,7 s; memoria 220 MB → 2 MB; archivo 6,8 → 3,6 MB',
             origen_antes='Medición real 19/11/2026 09:27 y reproducción 23/11/2026 09:27 con el componente original',
             origen_despues='Sistema actual 23/11/2026 09:27 y carga oficial 19/11/2026 09:52'),
        dict(ev='EV-03', codigo='QA-S3-003', caso='Navegador · PYG › Consolidado mensual', rfrn='13.1 Usabilidad', severidad='Baja',
             detectada='19/11/2026', corregida='19/11/2026',
             falla='«Semana 1» y «01 al 08» se partían en dos líneas en la tabla de ventas semanales (alto de fila 66 px; con la corrección 46 px).',
             pasos='PYG › Consolidado mensual en una ventana de 1440 px: ver la tabla de ventas semanales.',
             causa='Las celdas de período y días permitían el salto de línea.',
             correccion='app/views/pyg/consolidado.php: esas columnas no se dividen (clase nowrap) (' + SIN_COMMIT + ').',
             reprueba='Verificado en navegador 23/11/2026',
             origen_antes='Reproducción 23/11/2026 09:24 en copia aislada sin la corrección',
             origen_despues='Sistema actual 23/11/2026 09:24'),
    ],
}
