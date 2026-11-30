-- =====================================================================
--  Multipagos C&G - Script 02: datos iniciales (Sprint 1)
--  Módulos, roles, matriz de permisos y catálogos de parametrización.
--  Los usuarios NO se crean aquí: el instalador genera las cuentas
--  iniciales con contraseñas aleatorias (ver 8. Codigo/multipagos/instalar.php).
--  Script idempotente: puede ejecutarse varias veces.
-- =====================================================================

SET NAMES utf8mb4;
USE multipagos_cyg;

-- ---------------------------------------------------------------------
--  Módulos (sección 3 del documento funcional)
-- ---------------------------------------------------------------------
INSERT INTO modulos (codigo, nombre, descripcion, icono, orden, sprint, construido, habilitado, fijo) VALUES
 ('inicio',          'Inicio',          'Panel resumen y alertas del día',                         'home',     10, 1, 1, 1, 1),
 ('parametrizacion', 'Parametrización', 'Servicios, productos y categorías',                       'sliders',  20, 1, 1, 1, 0),
 ('servicios',       'Servicios',       'Transacciones financieras y otros servicios',             'wallet',   30, 2, 1, 1, 0),
 ('productos',       'Productos',       'Venta de artículos integrada con inventario',             'bag',      40, 2, 1, 1, 0),
 ('inventario',      'Inventario',      'Existencias, entradas, salidas, ajustes y movimientos',   'boxes',    50, 2, 1, 1, 0),
 ('reportes',        'Reportes',        'Ventas, utilidad, rotación, inventario y movimientos',    'chart',    60, 3, 1, 1, 0),
 ('arqueo',          'Arqueo de caja',  'Arqueo diario e histórico',                               'cash',     70, 3, 1, 1, 0),
 ('pyg',             'PYG',             'Consolidado mensual y registro de gastos',                'scale',    80, 3, 1, 1, 0),
 ('seguridad',       'Seguridad',       'Usuarios, roles y bitácora de auditoría',                 'shield',   90, 1, 1, 1, 0)
ON DUPLICATE KEY UPDATE nombre = VALUES(nombre), descripcion = VALUES(descripcion), icono = VALUES(icono),
  orden = VALUES(orden), sprint = VALUES(sprint), construido = VALUES(construido), fijo = VALUES(fijo);

-- ---------------------------------------------------------------------
--  Roles (matriz 2.2)
-- ---------------------------------------------------------------------
INSERT INTO roles (id, codigo, nombre, descripcion, es_admin) VALUES
 (1, 'ADMIN',   'Administrador',            'Parametriza servicios, productos, categorías, precios y estados; consulta reportes y realiza ajustes autorizados.', 1),
 (2, 'CAJERO',  'Usuario operativo / cajero','Registra transacciones, servicios, ventas, entradas/salidas permitidas y arqueo diario.', 0),
 (3, 'AUDITOR', 'Consulta / auditoría',     'Consulta información histórica y reportes sin modificar operaciones.', 0)
ON DUPLICATE KEY UPDATE nombre = VALUES(nombre), descripcion = VALUES(descripcion), es_admin = VALUES(es_admin);

-- ---------------------------------------------------------------------
--  Permisos por rol y módulo (ver, crear, editar)
-- ---------------------------------------------------------------------
INSERT IGNORE INTO rol_permisos (rol_id, modulo_codigo, ver, crear, editar) VALUES
 -- Administrador: todo
 (1,'inicio',1,1,1),(1,'parametrizacion',1,1,1),(1,'servicios',1,1,1),(1,'productos',1,1,1),
 (1,'inventario',1,1,1),(1,'reportes',1,1,1),(1,'arqueo',1,1,1),(1,'pyg',1,1,1),(1,'seguridad',1,1,1),
 -- Cajero: opera, consulta catálogos, no administra
 (2,'inicio',1,0,0),(2,'parametrizacion',1,0,0),(2,'servicios',1,1,0),(2,'productos',1,1,0),
 (2,'inventario',1,0,0),(2,'reportes',0,0,0),(2,'arqueo',1,1,0),(2,'pyg',0,0,0),(2,'seguridad',0,0,0),
 -- Auditoría: solo lectura de todo
 (3,'inicio',1,0,0),(3,'parametrizacion',1,0,0),(3,'servicios',1,0,0),(3,'productos',1,0,0),
 (3,'inventario',1,0,0),(3,'reportes',1,0,0),(3,'arqueo',1,0,0),(3,'pyg',1,0,0),(3,'seguridad',1,0,0);

-- ---------------------------------------------------------------------
--  Categorías (catálogo unificado, sección 4.3)
-- ---------------------------------------------------------------------
INSERT INTO categorias (codigo, nombre, descripcion) VALUES
 ('LLA', 'Llaveros',                     'Llaveros de equipos, selección y muñecos'),
 ('GOR', 'Gorras',                       'Gorras de la Selección y equipos de Colombia'),
 ('MUG', 'Mugs',                         'Mugs económicos, de oreja a color y manija de corazón'),
 ('VEL', 'Velas Arcoiris personalizadas','Paquetes de velas navideñas con sticker de leyenda y figura'),
 ('CAI', 'Caimanes/moñas',               'Caimanes y moñas para el cabello')
ON DUPLICATE KEY UPDATE nombre = VALUES(nombre);

-- ---------------------------------------------------------------------
--  Servicios (Billetera: según aviso del local; Papelería: 5.2)
--  Precios de papelería: definidos en PD-09 (Documento Funcional v1.2).
-- ---------------------------------------------------------------------
INSERT IGNORE INTO servicios (nombre, tipo, precio_unitario, descripcion) VALUES
 ('Nequi',                         'Billetera', 0, 'Retiros, depósitos y QR Nequi'),
 ('Daviplata',                     'Billetera', 0, 'Retiros y depósitos Daviplata'),
 ('Dale',                          'Billetera', 0, 'Retiros y depósitos Dale'),
 ('Movii',                         'Billetera', 0, 'Retiros y depósitos Movii'),
 ('Retiro y depósito bancos',      'Billetera', 0, 'Operaciones bancarias por corresponsal'),
 ('Pago de servicios públicos',    'Billetera', 0, 'Recaudo de servicios públicos'),
 ('Recargas y paquetes celular',   'Billetera', 0, 'Recargas y paquetes de operadores'),
 ('Compra de SOAT',                'Billetera', 0, 'Expedición de SOAT'),
 ('Giros a Venezuela',             'Billetera', 0, 'Envío de giros'),
 ('Apuestas deportivas',           'Billetera', 0, 'Recaudo de apuestas'),
 ('Subsidio Compensar',            'Billetera', 0, 'Pago de subsidios'),
 ('Fotocopia B/N',                 'Papelería', 500, 'Fotocopia en blanco y negro, carta/oficio'),
 ('Fotocopia color',               'Papelería', 700, 'Fotocopia a color'),
 ('Impresión B/N',                 'Papelería', 500, 'Impresión en blanco y negro'),
 ('Impresión color',               'Papelería', 700, 'Impresión a color'),
 ('Escáner',                       'Papelería', 800, 'Escaneo de documento');

-- ---------------------------------------------------------------------
--  Productos (catálogo 6.1.1 / 6.2). Costos y precios de referencia
--  tomados del prototipo; deben validarse con PD-01 antes de operar.
--  Stock inicial en 0: se carga al habilitar inventario.
-- ---------------------------------------------------------------------
INSERT IGNORE INTO productos (sku, nombre, categoria_id, costo, precio, stock_minimo)
SELECT v.sku, v.nombre, c.id, v.costo, v.precio, v.minimo
FROM (
  SELECT 'LLA-001' sku, 'Llavero Santafé' nombre, 'LLA' cat, 3000 costo, 6000 precio, 5 minimo UNION ALL
  SELECT 'LLA-002', 'Llavero América',            'LLA', 3000, 6000, 5 UNION ALL
  SELECT 'LLA-003', 'Llavero Millonarios',        'LLA', 3000, 6000, 5 UNION ALL
  SELECT 'LLA-004', 'Llavero Bucaramanga',        'LLA', 3000, 6000, 5 UNION ALL
  SELECT 'LLA-005', 'Llavero Nacional',           'LLA', 3000, 6000, 5 UNION ALL
  SELECT 'LLA-006', 'Llavero Cali',               'LLA', 3000, 6000, 5 UNION ALL
  SELECT 'LLA-007', 'Llavero Barcelona',          'LLA', 3000, 6000, 5 UNION ALL
  SELECT 'LLA-008', 'Llavero Real Madrid',        'LLA', 3000, 6000, 5 UNION ALL
  SELECT 'LLA-009', 'Llavero Colombia James',     'LLA', 3000, 6000, 5 UNION ALL
  SELECT 'LLA-010', 'Llavero Colombia Lucho',     'LLA', 3000, 6000, 5 UNION ALL
  SELECT 'LLA-011', 'Llavero muñecos',            'LLA', 3000, 6000, 5 UNION ALL
  SELECT 'GOR-001', 'Gorra Selección y Equipos de Colombia', 'GOR', 18000, 35000, 2 UNION ALL
  SELECT 'GOR-002', 'Gorra República de Colombia','GOR', 18000, 35000, 2 UNION ALL
  SELECT 'MUG-001', 'Mug económico blanco 11 oz con dulces', 'MUG', 9000, 18000, 4 UNION ALL
  SELECT 'MUG-002', 'Mug económico blanco 11 oz sin dulces', 'MUG', 7000, 14000, 4 UNION ALL
  SELECT 'MUG-003', 'Mug oreja y fondo a color con dulces',  'MUG', 10000, 20000, 3 UNION ALL
  SELECT 'MUG-004', 'Mug oreja y fondo a color sin dulces',  'MUG', 9000, 18000, 3 UNION ALL
  SELECT 'MUG-005', 'Mug manija de corazón con dulces',      'MUG', 10000, 22000, 3 UNION ALL
  SELECT 'MUG-006', 'Mug manija de corazón sin dulces',      'MUG', 9000, 20000, 3 UNION ALL
  SELECT 'VEL-001', 'Velas navideñas x5 con sticker',        'VEL', 4000, 8000, 6 UNION ALL
  SELECT 'VEL-002', 'Velas navideñas x12 con sticker',       'VEL', 8000, 16000, 6
) v
JOIN categorias c ON c.codigo = v.cat;

-- ---------------------------------------------------------------------
--  La carga masiva reserva identificadores en bloque; se reajusta el
--  contador para que los próximos códigos sean consecutivos.
-- ---------------------------------------------------------------------
ALTER TABLE categorias AUTO_INCREMENT = 1;
ALTER TABLE servicios  AUTO_INCREMENT = 1;
ALTER TABLE productos  AUTO_INCREMENT = 1;
