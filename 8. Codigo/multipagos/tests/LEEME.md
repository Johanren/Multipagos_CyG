# Pruebas — Multipagos C&G (Sprints 1, 2 y 3)

Ejecutar desde `8. Codigo/multipagos` (solo en DEV/UAT, nunca en producción):

| Comando | Qué prueba |
|---|---|
| `php tests/unitarias.php` | 118 pruebas: Sprint 1 (formato COP, validaciones, contraseñas, bloqueos, CSRF, permisos, bitácora inmutable, SKU) y Sprint 2 (`unitarias_sprint2.inc.php`: tarifa RN-SER, venta integrada, entradas/salidas, kárdex, inmutabilidad, duplicados, ajustes v1.2) y Sprint 3 (`unitarias_sprint3.inc.php`: conciliación del arqueo, PYG, los 10 reportes y el Excel). Usa la base aparte `multipagos_cyg_test`. |
| `php tests/integracion.php` | 132 pruebas HTTP contra el servidor: las del Sprint 1 y las del Sprint 2 (`integracion_sprint2.inc.php`: CA-04 a CA-18, permisos por rol, CSRF, doble envío, XSS e inyección en historiales, módulo apagado) y del Sprint 3 (`integracion_sprint3.inc.php`: CA-14, CA-15, CA-19, CA-20, gastos, reportes y descarga a Excel, permisos 2.2). |
| `php tests/carga/concurrencia_sku.php --procesos=24 --por=40` | 960 productos creados en paralelo: sin códigos duplicados ni huecos. |
| `php tests/carga/concurrencia_ventas.php --vendedores=24 --intentos=15 --stock=200 --entradas=6` | Muchas cajas vendiendo el mismo artículo mientras otras registran entradas: nunca stock negativo, no se vende más de lo disponible, el kárdex cuadra. |
| `php tests/carga/sembrar_volumen.php --operaciones=200000` | Siembra 5.000 productos, 300 usuarios, 300.000 registros de bitácora y un año de operaciones (200.000 transacciones, 50.000 otros servicios, 50.000 ventas con su salida, 365 arqueos y los gastos semanales). |
| `php tests/carga/carga.php --usuarios=30 --solicitudes=2000` | 30 sesiones simultáneas consultando (incluye historiales, reportes y Excel de un año); exige p95 < 3 s y 0 errores. |
| `php tests/carga/carga_operaciones.php --sesiones=20 --operaciones=800` | 20 cajas registrando transacciones, otros servicios y ventas a la vez; verifica en la base cada registro y el stock. |
| `php tests/carga/limpiar_volumen.php --dejar=1000` | Retira los datos sintéticos y los de las pruebas QA, y deja N productos. |
| `php tests/limpiar_qa.php` | Retira solo los registros de las cuentas `qa_*` (ventas, transacciones, movimientos) y los productos de prueba QAP. |
| `php tests/qa_usuarios.php --desactivar` | Desactiva las cuentas `qa_*` al terminar. |

Ventas, transacciones, otros servicios y movimientos son inmutables en la base de datos (triggers).
Las herramientas de limpieza los quitan un momento, borran solo datos de prueba y los vuelven a
crear; al final verifican que sigan activos.

## Ejecución oficial de un sprint y formatos del contrato

```
bash tests/ejecutar_sprint.sh 3 "/c/xampp/htdocs/harol_soft/5. Pruebas unitarias/Sprint 3/evidencias"
python tests/informes/generar_pu_s3.py  "C:/xampp/htdocs/harol_soft"   # 5. Pruebas unitarias/Sprint 3/Informe_PU-01…
python tests/informes/generar_qa_s3.py  "C:/xampp/htdocs/harol_soft"   # 6. Pruebas QAs/Sprint 3/Informe_QA-01_Avance…
python tests/informes/generar_uat_s3.py "C:/xampp/htdocs/harol_soft"   # 7. Pruebas UAT/Sprint 3/Acta_UAT-01… (la diligencia El Contratante)
powershell -ExecutionPolicy Bypass -File tests/informes/a_pdf.ps1 "<archivo.docx>"   # PDF (uno por llamada)
```

Sprint 1: `generar_pu.py`, `generar_qa.py`, `generar_uat.py` con `ejecutar_sprint.sh 1`. Sprint 2: los `*_s2.py` con `ejecutar_sprint.sh 2`.
Los informes se llenan con los resultados reales (archivos .json y .txt de evidencias). Las
descripciones de cada caso y las fallas de cada sprint están en `tests/informes/casos_sprint1.py`
`casos_sprint2.py` y `casos_sprint3.py`.

Resultados oficiales del Sprint 1 (18/11/2026): unitarias 61/61, integración 71/71, concurrencia
960/960 sin duplicados, carga con 6.000 productos y 300.000 registros de bitácora: 0 errores,
p95 699 ms. El primer intento de carga registró 75 respuestas 404 por un id fijo en el guion de
prueba (no de la aplicación); se corrigió el guion y se repitió (evidencia 05a y 05).

Resultados oficiales del Sprint 2 (19/11/2026): unitarias 94/94, integración 109/109, 24 cajas
vendiendo el mismo artículo sin stock negativo, carga de consultas con un año de operación 0
errores (p95 1,8 s) y 20 cajas registrando a la vez 0 errores. La primera corrida encontró los
historiales de un año en 30 s; se corrigió y se repitió (falla QA-S2-001).

Resultados oficiales del Sprint 3 (19/11/2026): unitarias 120/120, integración 132/132,
concurrencia y carga de operaciones sin errores, carga de consultas con un año de operación,
reportes y Excel: 0 errores, p95 general 1,8 s. Bajo 30 sesiones simultáneas, 4 reportes de un año
superan 3 s en p95 por pantalla (máx. 4,4 s, inventario valorizado); se re-mide en el servidor UAT.
