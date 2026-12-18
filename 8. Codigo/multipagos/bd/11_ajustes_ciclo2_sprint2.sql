-- =====================================================================
--  Multipagos C&G - Sistema de gestión operativa
--  Script 11: ajustes del ciclo de pruebas 2 del Sprint 2 (17/12/2026).
--  Re-ejecutable. Va después del script 10.
--
--  1. Anular (inhabilitar) y volver a habilitar registros por el
--     Administrador: transacciones, otros servicios, ventas y movimientos de
--     inventario tienen ahora un estado (1 = vigente, 0 = anulado). Un
--     registro anulado no suma en los totales, reportes, arqueo ni PYG.
--     Nunca se eliminan: la anulación queda en la bitácora con su motivo.
--  2. Edición controlada también para otros servicios y movimientos de
--     inventario (mismo mecanismo del script 10: @mp_edicion = 1).
--  3. Los resúmenes solo cuentan los registros vigentes: los triggers de
--     actualización restan el registro anterior si estaba vigente y suman el
--     nuevo si queda vigente.
-- =====================================================================
SET NAMES utf8mb4;
USE multipagos_cyg;

-- ------------------------------------------------------------ 1. estado
ALTER TABLE transacciones    ADD COLUMN IF NOT EXISTS estado TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 vigente, 0 anulada' AFTER usuario_id;
ALTER TABLE ventas_servicios ADD COLUMN IF NOT EXISTS estado TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 vigente, 0 anulada' AFTER usuario_id;
ALTER TABLE ventas           ADD COLUMN IF NOT EXISTS estado TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 vigente, 0 anulada' AFTER usuario_id;
ALTER TABLE movimientos      ADD COLUMN IF NOT EXISTS estado TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1 vigente, 0 anulado' AFTER usuario_id;

-- ------------------------------------------------------------ 2 y 3. triggers
DROP TRIGGER IF EXISTS trg_vs_no_update;
DROP TRIGGER IF EXISTS trg_mov_no_update;
DROP TRIGGER IF EXISTS trg_tra_resumen_upd;
DROP TRIGGER IF EXISTS trg_ven_resumen_upd;
DROP TRIGGER IF EXISTS trg_vs_resumen_upd;
DROP TRIGGER IF EXISTS trg_mov_resumen_upd;
-- Borrado (solo lo usa la limpieza de datos de prueba en DEV/UAT): un registro anulado ya no estaba en el resumen
DROP TRIGGER IF EXISTS trg_tra_resumen_del;
DROP TRIGGER IF EXISTS trg_vs_resumen_del;
DROP TRIGGER IF EXISTS trg_ven_resumen_del;
DROP TRIGGER IF EXISTS trg_mov_resumen_del;

DELIMITER $$
CREATE TRIGGER trg_vs_no_update BEFORE UPDATE ON ventas_servicios FOR EACH ROW
BEGIN
  IF COALESCE(@mp_edicion, 0) <> 1 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Los registros de otros servicios solo se modifican desde la edición del Administrador';
  END IF;
END$$
CREATE TRIGGER trg_mov_no_update BEFORE UPDATE ON movimientos FOR EACH ROW
BEGIN
  IF COALESCE(@mp_edicion, 0) <> 1 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Los movimientos solo se modifican desde la edición del Administrador';
  END IF;
END$$
CREATE TRIGGER trg_tra_resumen_upd AFTER UPDATE ON transacciones FOR EACH ROW
BEGIN
  IF OLD.estado = 1 THEN
    UPDATE resumen_transacciones SET n = n - 1, valor_transaccion = valor_transaccion - OLD.valor_transaccion, valor_servicio = valor_servicio - OLD.valor_servicio
    WHERE fecha = OLD.fecha AND tipo_id = OLD.tipo_id AND plataforma_id = OLD.plataforma_id;
  END IF;
  IF NEW.estado = 1 THEN
    INSERT INTO resumen_transacciones (fecha, tipo_id, plataforma_id, n, valor_transaccion, valor_servicio)
    VALUES (NEW.fecha, NEW.tipo_id, NEW.plataforma_id, 1, NEW.valor_transaccion, NEW.valor_servicio)
    ON DUPLICATE KEY UPDATE n = n + 1, valor_transaccion = valor_transaccion + NEW.valor_transaccion, valor_servicio = valor_servicio + NEW.valor_servicio;
  END IF;
END$$
CREATE TRIGGER trg_ven_resumen_upd AFTER UPDATE ON ventas FOR EACH ROW
BEGIN
  IF OLD.estado = 1 THEN
    UPDATE resumen_ventas SET n = n - 1, cantidad = cantidad - OLD.cantidad, total = total - OLD.valor_total, costo = costo - OLD.cantidad * OLD.costo_unitario
    WHERE fecha = OLD.fecha AND producto_id = OLD.producto_id AND valor_unitario = OLD.valor_unitario;
  END IF;
  IF NEW.estado = 1 THEN
    INSERT INTO resumen_ventas (fecha, producto_id, valor_unitario, n, cantidad, total, costo)
    VALUES (NEW.fecha, NEW.producto_id, NEW.valor_unitario, 1, NEW.cantidad, NEW.valor_total, NEW.cantidad * NEW.costo_unitario)
    ON DUPLICATE KEY UPDATE n = n + 1, cantidad = cantidad + NEW.cantidad, total = total + NEW.valor_total, costo = costo + NEW.cantidad * NEW.costo_unitario;
  END IF;
END$$
CREATE TRIGGER trg_vs_resumen_upd AFTER UPDATE ON ventas_servicios FOR EACH ROW
BEGIN
  IF OLD.estado = 1 THEN
    UPDATE resumen_otros SET n = n - 1, cantidad = cantidad - OLD.cantidad, total = total - OLD.valor_total
    WHERE fecha = OLD.fecha AND servicio_id = OLD.servicio_id;
  END IF;
  IF NEW.estado = 1 THEN
    INSERT INTO resumen_otros (fecha, servicio_id, n, cantidad, total) VALUES (NEW.fecha, NEW.servicio_id, 1, NEW.cantidad, NEW.valor_total)
    ON DUPLICATE KEY UPDATE n = n + 1, cantidad = cantidad + NEW.cantidad, total = total + NEW.valor_total;
  END IF;
END$$
CREATE TRIGGER trg_mov_resumen_upd AFTER UPDATE ON movimientos FOR EACH ROW
BEGIN
  IF OLD.estado = 1 THEN
    UPDATE resumen_movimientos SET n = n - 1, cantidad = cantidad - OLD.cantidad, valor_costo = valor_costo - OLD.cantidad * OLD.costo_unitario
    WHERE fecha = OLD.fecha AND tipo = OLD.tipo;
  END IF;
  IF NEW.estado = 1 THEN
    INSERT INTO resumen_movimientos (fecha, tipo, sentido, n, cantidad, valor_costo)
    VALUES (NEW.fecha, NEW.tipo, NEW.sentido, 1, NEW.cantidad, NEW.cantidad * NEW.costo_unitario)
    ON DUPLICATE KEY UPDATE n = n + 1, cantidad = cantidad + NEW.cantidad, valor_costo = valor_costo + NEW.cantidad * NEW.costo_unitario;
  END IF;
END$$
CREATE TRIGGER trg_tra_resumen_del AFTER DELETE ON transacciones FOR EACH ROW
BEGIN
  IF OLD.estado = 1 THEN
    UPDATE resumen_transacciones SET n = n - 1, valor_transaccion = valor_transaccion - OLD.valor_transaccion, valor_servicio = valor_servicio - OLD.valor_servicio
    WHERE fecha = OLD.fecha AND tipo_id = OLD.tipo_id AND plataforma_id = OLD.plataforma_id;
  END IF;
END$$
CREATE TRIGGER trg_vs_resumen_del AFTER DELETE ON ventas_servicios FOR EACH ROW
BEGIN
  IF OLD.estado = 1 THEN
    UPDATE resumen_otros SET n = n - 1, cantidad = cantidad - OLD.cantidad, total = total - OLD.valor_total
    WHERE fecha = OLD.fecha AND servicio_id = OLD.servicio_id;
  END IF;
END$$
CREATE TRIGGER trg_ven_resumen_del AFTER DELETE ON ventas FOR EACH ROW
BEGIN
  IF OLD.estado = 1 THEN
    UPDATE resumen_ventas SET n = n - 1, cantidad = cantidad - OLD.cantidad, total = total - OLD.valor_total, costo = costo - OLD.cantidad * OLD.costo_unitario
    WHERE fecha = OLD.fecha AND producto_id = OLD.producto_id AND valor_unitario = OLD.valor_unitario;
  END IF;
END$$
CREATE TRIGGER trg_mov_resumen_del AFTER DELETE ON movimientos FOR EACH ROW
BEGIN
  IF OLD.estado = 1 THEN
    UPDATE resumen_movimientos SET n = n - 1, cantidad = cantidad - OLD.cantidad, valor_costo = valor_costo - OLD.cantidad * OLD.costo_unitario
    WHERE fecha = OLD.fecha AND tipo = OLD.tipo;
  END IF;
END$$
DELIMITER ;
