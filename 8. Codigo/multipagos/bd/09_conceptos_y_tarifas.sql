-- =====================================================================
--  Multipagos C&G - Sistema de gestión operativa
--  Script 09: conceptos de arqueo y regla de cobro por tipo de transacción
--  (solicitud de El Contratante del 25/11/2026). Re-ejecutable.
--
--  1. Paramétrica de conceptos de arqueo de caja (crear, editar, eliminar).
--     Se cargan los conceptos que hoy trae el arqueo. «Valor total Ventas del
--     día» no está aquí: lo calcula el sistema y siempre va primero.
--  2. Regla de cobro del valor del servicio en cada tipo de transacción:
--       rangos      tabla RN-SER-01 a 05 (como hasta ahora)
--       cero        no se calcula valor de venta: siempre $0
--       porcentaje  porcentaje sobre el valor de la transacción
--       manual      el usuario digita el valor del servicio
--  Los valores iniciales se aplican UNA sola vez (tabla migraciones): si el
--  administrador los cambia desde la aplicación, re-ejecutar no los pisa.
-- =====================================================================
SET NAMES utf8mb4;
USE multipagos_cyg;

CREATE TABLE IF NOT EXISTS migraciones (
  codigo       VARCHAR(60)  NOT NULL,
  descripcion  VARCHAR(255) NOT NULL DEFAULT '',
  aplicada_en  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (codigo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ------------------------------------------------------------ 1. conceptos de arqueo
CREATE TABLE IF NOT EXISTS conceptos_arqueo (
  id              SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  codigo          VARCHAR(30)  NOT NULL,
  nombre          VARCHAR(200) NOT NULL,
  grupo           ENUM('Plataformas','Billetes','Monedas','Otros') NOT NULL DEFAULT 'Otros',
  orden           SMALLINT     NOT NULL DEFAULT 0,
  estado          TINYINT(1)   NOT NULL DEFAULT 1,
  creado_por      INT UNSIGNED NULL,
  creado_en       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_en  DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_concepto_arqueo_codigo (codigo),
  UNIQUE KEY uq_concepto_arqueo_nombre (nombre),
  KEY ix_concepto_arqueo_orden (estado, orden)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO migraciones (codigo, descripcion) VALUES ('2026-11-25-conceptos-arqueo', 'Conceptos iniciales del arqueo de caja (8.2)');
SET @aplicar = ROW_COUNT();
INSERT IGNORE INTO conceptos_arqueo (codigo, nombre, grupo, orden)
SELECT x.codigo, x.nombre, x.grupo, x.orden FROM (
            SELECT 'practi' codigo, 'Valor total en PRACTI' nombre, 'Plataformas' grupo, 10 orden
  UNION ALL SELECT 'puntored', 'Valor total en PUNTORED', 'Plataformas', 20
  UNION ALL SELECT 'ptm', 'Valor total en PTM', 'Plataformas', 30
  UNION ALL SELECT 'moviired', 'Valor total en MOVIIRED', 'Plataformas', 40
  UNION ALL SELECT 'tudinero', 'Valor total en TUDINERO', 'Plataformas', 50
  UNION ALL SELECT 'b100_50', 'Billetes de $100.000 y $50.000', 'Billetes', 60
  UNION ALL SELECT 'b20', 'Billetes de $20.000', 'Billetes', 70
  UNION ALL SELECT 'b10', 'Billetes de $10.000', 'Billetes', 80
  UNION ALL SELECT 'b5', 'Billetes de $5.000', 'Billetes', 90
  UNION ALL SELECT 'b2', 'Billetes de $2.000', 'Billetes', 100
  UNION ALL SELECT 'm500_1000', 'Monedas de $500 y $1.000', 'Monedas', 110
  UNION ALL SELECT 'm200', 'Monedas de $200', 'Monedas', 120
  UNION ALL SELECT 'm100_50', 'Monedas de $100 y $50', 'Monedas', 130
  UNION ALL SELECT 'moneda_interna', 'Moneda interna', 'Otros', 140
  UNION ALL SELECT 'hay_por_ahi', 'Hay por ahí', 'Otros', 150
  UNION ALL SELECT 'otros', 'Otros conceptos', 'Otros', 160
) x WHERE @aplicar = 1;

-- ------------------------------------------------------------ 2. regla de cobro por tipo
ALTER TABLE tipos_transaccion
  ADD COLUMN IF NOT EXISTS regla ENUM('rangos','cero','porcentaje','manual') NOT NULL DEFAULT 'rangos' AFTER nombre,
  ADD COLUMN IF NOT EXISTS porcentaje DECIMAL(5,2) NOT NULL DEFAULT 0 AFTER regla;

INSERT IGNORE INTO migraciones (codigo, descripcion) VALUES ('2026-11-25-reglas-cobro', 'Recargas, apuestas y transacción familiar en $0; giros 8 %; SOAT digitado');
SET @aplicar = ROW_COUNT();
-- Recargas de celular y recargas de apuestas: sin valor de venta ($0)
UPDATE tipos_transaccion SET regla = 'cero', porcentaje = 0
  WHERE @aplicar = 1 AND (nombre LIKE 'Recargas Y Paquetes%' OR nombre LIKE 'Apuestas%');
-- Giros a Venezuela: 8 % del valor de la transacción ($100.000 → $8.000; $30.000 → $2.400)
UPDATE tipos_transaccion SET regla = 'porcentaje', porcentaje = 8 WHERE @aplicar = 1 AND nombre = 'Giro Venezuela';
-- SOAT: pendiente el cambio de proveedor; mientras tanto el usuario digita el valor
UPDATE tipos_transaccion SET regla = 'manual', porcentaje = 0 WHERE @aplicar = 1 AND nombre LIKE 'Soat%';
-- Nuevo concepto: Transacción familiar, sin valor de venta ($0)
INSERT IGNORE INTO tipos_transaccion (nombre, regla, porcentaje, estado, orden)
SELECT 'Transacción familiar', 'cero', 0, 1, 335 FROM DUAL WHERE @aplicar = 1;
-- Servicios por aprobar (sin tarifa definida): quedan creados pero inactivos
INSERT IGNORE INTO tipos_transaccion (nombre, regla, porcentaje, estado, orden)
SELECT 'Recarga Tu Llave', 'manual', 0, 0, 336 FROM DUAL WHERE @aplicar = 1;
INSERT IGNORE INTO tipos_transaccion (nombre, regla, porcentaje, estado, orden)
SELECT 'Transacciones Efecty', 'manual', 0, 0, 337 FROM DUAL WHERE @aplicar = 1;
