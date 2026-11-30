-- =====================================================================
--  Multipagos C&G - Sistema de gestión operativa
--  Script 08: resúmenes diarios para reportes, PYG y arqueo (re-ejecutable)
--
--  Requisito 13.1: reportes por período en menos de 3 s. Con un año de
--  operación (cientos de miles de registros) los totales se leen de estos
--  resúmenes por día en lugar de recorrer cada registro.
--  Los mantiene la propia base de datos con triggers en la misma transacción
--  de cada registro: no pueden quedar desfasados respecto del detalle.
-- =====================================================================
SET NAMES utf8mb4;
USE multipagos_cyg;

CREATE TABLE IF NOT EXISTS resumen_transacciones (
  fecha             DATE NOT NULL,
  tipo_id           SMALLINT UNSIGNED NOT NULL,
  plataforma_id     TINYINT UNSIGNED NOT NULL,
  n                 INT NOT NULL DEFAULT 0,
  valor_transaccion BIGINT NOT NULL DEFAULT 0,
  valor_servicio    BIGINT NOT NULL DEFAULT 0,
  PRIMARY KEY (fecha, tipo_id, plataforma_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS resumen_otros (
  fecha       DATE NOT NULL,
  servicio_id INT UNSIGNED NOT NULL,
  n           INT NOT NULL DEFAULT 0,
  cantidad    BIGINT NOT NULL DEFAULT 0,
  total       BIGINT NOT NULL DEFAULT 0,
  PRIMARY KEY (fecha, servicio_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS resumen_ventas (
  fecha          DATE NOT NULL,
  producto_id    INT UNSIGNED NOT NULL,
  valor_unitario INT UNSIGNED NOT NULL,
  n              INT NOT NULL DEFAULT 0,
  cantidad       BIGINT NOT NULL DEFAULT 0,
  total          BIGINT NOT NULL DEFAULT 0,
  costo          BIGINT NOT NULL DEFAULT 0 COMMENT 'cantidad × costo de adquisición de cada venta',
  PRIMARY KEY (fecha, producto_id, valor_unitario),
  KEY ix_rv_producto (producto_id, fecha)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS resumen_movimientos (
  fecha       DATE NOT NULL,
  tipo        VARCHAR(20) NOT NULL,
  sentido     TINYINT NOT NULL,
  n           INT NOT NULL DEFAULT 0,
  cantidad    BIGINT NOT NULL DEFAULT 0,
  valor_costo BIGINT NOT NULL DEFAULT 0,
  PRIMARY KEY (fecha, tipo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TRIGGER IF EXISTS trg_tra_resumen_ins;
DROP TRIGGER IF EXISTS trg_tra_resumen_del;
DROP TRIGGER IF EXISTS trg_vs_resumen_ins;
DROP TRIGGER IF EXISTS trg_vs_resumen_del;
DROP TRIGGER IF EXISTS trg_ven_resumen_ins;
DROP TRIGGER IF EXISTS trg_ven_resumen_del;
DROP TRIGGER IF EXISTS trg_mov_resumen_ins;
DROP TRIGGER IF EXISTS trg_mov_resumen_del;

DELIMITER $$
CREATE TRIGGER trg_tra_resumen_ins AFTER INSERT ON transacciones FOR EACH ROW
BEGIN
  INSERT INTO resumen_transacciones (fecha, tipo_id, plataforma_id, n, valor_transaccion, valor_servicio)
  VALUES (NEW.fecha, NEW.tipo_id, NEW.plataforma_id, 1, NEW.valor_transaccion, NEW.valor_servicio)
  ON DUPLICATE KEY UPDATE n = n + 1, valor_transaccion = valor_transaccion + NEW.valor_transaccion, valor_servicio = valor_servicio + NEW.valor_servicio;
END$$
CREATE TRIGGER trg_tra_resumen_del AFTER DELETE ON transacciones FOR EACH ROW
BEGIN
  UPDATE resumen_transacciones SET n = n - 1, valor_transaccion = valor_transaccion - OLD.valor_transaccion, valor_servicio = valor_servicio - OLD.valor_servicio
  WHERE fecha = OLD.fecha AND tipo_id = OLD.tipo_id AND plataforma_id = OLD.plataforma_id;
END$$
CREATE TRIGGER trg_vs_resumen_ins AFTER INSERT ON ventas_servicios FOR EACH ROW
BEGIN
  INSERT INTO resumen_otros (fecha, servicio_id, n, cantidad, total) VALUES (NEW.fecha, NEW.servicio_id, 1, NEW.cantidad, NEW.valor_total)
  ON DUPLICATE KEY UPDATE n = n + 1, cantidad = cantidad + NEW.cantidad, total = total + NEW.valor_total;
END$$
CREATE TRIGGER trg_vs_resumen_del AFTER DELETE ON ventas_servicios FOR EACH ROW
BEGIN
  UPDATE resumen_otros SET n = n - 1, cantidad = cantidad - OLD.cantidad, total = total - OLD.valor_total
  WHERE fecha = OLD.fecha AND servicio_id = OLD.servicio_id;
END$$
CREATE TRIGGER trg_ven_resumen_ins AFTER INSERT ON ventas FOR EACH ROW
BEGIN
  INSERT INTO resumen_ventas (fecha, producto_id, valor_unitario, n, cantidad, total, costo)
  VALUES (NEW.fecha, NEW.producto_id, NEW.valor_unitario, 1, NEW.cantidad, NEW.valor_total, NEW.cantidad * NEW.costo_unitario)
  ON DUPLICATE KEY UPDATE n = n + 1, cantidad = cantidad + NEW.cantidad, total = total + NEW.valor_total, costo = costo + NEW.cantidad * NEW.costo_unitario;
END$$
CREATE TRIGGER trg_ven_resumen_del AFTER DELETE ON ventas FOR EACH ROW
BEGIN
  UPDATE resumen_ventas SET n = n - 1, cantidad = cantidad - OLD.cantidad, total = total - OLD.valor_total, costo = costo - OLD.cantidad * OLD.costo_unitario
  WHERE fecha = OLD.fecha AND producto_id = OLD.producto_id AND valor_unitario = OLD.valor_unitario;
END$$
CREATE TRIGGER trg_mov_resumen_ins AFTER INSERT ON movimientos FOR EACH ROW
BEGIN
  INSERT INTO resumen_movimientos (fecha, tipo, sentido, n, cantidad, valor_costo)
  VALUES (NEW.fecha, NEW.tipo, NEW.sentido, 1, NEW.cantidad, NEW.cantidad * NEW.costo_unitario)
  ON DUPLICATE KEY UPDATE n = n + 1, cantidad = cantidad + NEW.cantidad, valor_costo = valor_costo + NEW.cantidad * NEW.costo_unitario;
END$$
CREATE TRIGGER trg_mov_resumen_del AFTER DELETE ON movimientos FOR EACH ROW
BEGIN
  UPDATE resumen_movimientos SET n = n - 1, cantidad = cantidad - OLD.cantidad, valor_costo = valor_costo - OLD.cantidad * OLD.costo_unitario
  WHERE fecha = OLD.fecha AND tipo = OLD.tipo;
END$$
DELIMITER ;

-- Carga inicial de los resúmenes con los registros que ya existían (una sola vez)
INSERT IGNORE INTO migraciones (codigo, descripcion) VALUES ('resumenes-diarios-v1', 'Carga inicial de los resúmenes diarios');
SET @aplicar = ROW_COUNT();
INSERT INTO resumen_transacciones (fecha, tipo_id, plataforma_id, n, valor_transaccion, valor_servicio)
  SELECT fecha, tipo_id, plataforma_id, COUNT(*), SUM(valor_transaccion), SUM(valor_servicio) FROM transacciones WHERE @aplicar = 1 GROUP BY fecha, tipo_id, plataforma_id;
INSERT INTO resumen_otros (fecha, servicio_id, n, cantidad, total)
  SELECT fecha, servicio_id, COUNT(*), SUM(cantidad), SUM(valor_total) FROM ventas_servicios WHERE @aplicar = 1 GROUP BY fecha, servicio_id;
INSERT INTO resumen_ventas (fecha, producto_id, valor_unitario, n, cantidad, total, costo)
  SELECT fecha, producto_id, valor_unitario, COUNT(*), SUM(cantidad), SUM(valor_total), SUM(cantidad * costo_unitario) FROM ventas WHERE @aplicar = 1
  GROUP BY fecha, producto_id, valor_unitario;
INSERT INTO resumen_movimientos (fecha, tipo, sentido, n, cantidad, valor_costo)
  SELECT fecha, tipo, MAX(sentido), COUNT(*), SUM(cantidad), SUM(cantidad * costo_unitario) FROM movimientos WHERE @aplicar = 1 GROUP BY fecha, tipo;
