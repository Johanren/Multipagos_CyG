-- =====================================================================
--  Multipagos C&G - Sistema de gestión operativa
--  Script 10: ajustes del ciclo de pruebas 1 del Sprint 2 (14/12/2026).
--  Re-ejecutable.
--
--  1. Plataformas parametrizables: palabra clave para filtrar los tipos de
--     transacción de cada plataforma (p. ej. PUNTORED solo muestra los tipos
--     que contienen «PUNTORED»). Vacía = se muestran todos los tipos.
--  2. Servicios: tercer tipo «Otro», además de Billetera y Papelería.
--  3. Edición de transacciones y ventas por el Administrador: los registros
--     siguen protegidos en la base de datos y solo se pueden modificar
--     desde la opción de edición de la aplicación (variable de sesión
--     @mp_edicion = 1), que deja la trazabilidad en la bitácora. Los
--     resúmenes se mantienen al día con triggers de actualización.
-- =====================================================================
SET NAMES utf8mb4;
USE multipagos_cyg;

-- ------------------------------------------------------------ 1. plataformas
ALTER TABLE plataformas
  ADD COLUMN IF NOT EXISTS palabra_clave VARCHAR(100) NOT NULL DEFAULT '' AFTER nombre;

INSERT IGNORE INTO migraciones (codigo, descripcion) VALUES ('2026-12-14-palabra-clave-plataformas', 'Palabra clave inicial de cada plataforma');
SET @aplicar = ROW_COUNT();
UPDATE plataformas SET palabra_clave = 'PUNTORED' WHERE @aplicar = 1 AND nombre = 'Puntored';
UPDATE plataformas SET palabra_clave = 'PRACTI'   WHERE @aplicar = 1 AND nombre = 'Practi';
UPDATE plataformas SET palabra_clave = 'PTM'      WHERE @aplicar = 1 AND nombre = 'PTM';
UPDATE plataformas SET palabra_clave = 'MOVI'     WHERE @aplicar = 1 AND nombre = 'Movii';

-- ------------------------------------------------------------ 2. tipo de servicio «Otro»
ALTER TABLE servicios MODIFY tipo ENUM('Billetera','Papelería','Otro') NOT NULL;

-- ------------------------------------------------------------ 3. edición controlada
DROP TRIGGER IF EXISTS trg_tra_no_update;
DROP TRIGGER IF EXISTS trg_ven_no_update;
DROP TRIGGER IF EXISTS trg_tra_resumen_upd;
DROP TRIGGER IF EXISTS trg_ven_resumen_upd;

DELIMITER $$
CREATE TRIGGER trg_tra_no_update BEFORE UPDATE ON transacciones FOR EACH ROW
BEGIN
  IF COALESCE(@mp_edicion, 0) <> 1 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Las transacciones confirmadas solo se modifican desde la edición del Administrador';
  END IF;
END$$
CREATE TRIGGER trg_ven_no_update BEFORE UPDATE ON ventas FOR EACH ROW
BEGIN
  IF COALESCE(@mp_edicion, 0) <> 1 THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Las ventas confirmadas solo se modifican desde la edición del Administrador';
  END IF;
END$$
CREATE TRIGGER trg_tra_resumen_upd AFTER UPDATE ON transacciones FOR EACH ROW
BEGIN
  UPDATE resumen_transacciones SET n = n - 1, valor_transaccion = valor_transaccion - OLD.valor_transaccion, valor_servicio = valor_servicio - OLD.valor_servicio
  WHERE fecha = OLD.fecha AND tipo_id = OLD.tipo_id AND plataforma_id = OLD.plataforma_id;
  INSERT INTO resumen_transacciones (fecha, tipo_id, plataforma_id, n, valor_transaccion, valor_servicio)
  VALUES (NEW.fecha, NEW.tipo_id, NEW.plataforma_id, 1, NEW.valor_transaccion, NEW.valor_servicio)
  ON DUPLICATE KEY UPDATE n = n + 1, valor_transaccion = valor_transaccion + NEW.valor_transaccion, valor_servicio = valor_servicio + NEW.valor_servicio;
END$$
CREATE TRIGGER trg_ven_resumen_upd AFTER UPDATE ON ventas FOR EACH ROW
BEGIN
  UPDATE resumen_ventas SET n = n - 1, cantidad = cantidad - OLD.cantidad, total = total - OLD.valor_total, costo = costo - OLD.cantidad * OLD.costo_unitario
  WHERE fecha = OLD.fecha AND producto_id = OLD.producto_id AND valor_unitario = OLD.valor_unitario;
  INSERT INTO resumen_ventas (fecha, producto_id, valor_unitario, n, cantidad, total, costo)
  VALUES (NEW.fecha, NEW.producto_id, NEW.valor_unitario, 1, NEW.cantidad, NEW.valor_total, NEW.cantidad * NEW.costo_unitario)
  ON DUPLICATE KEY UPDATE n = n + 1, cantidad = cantidad + NEW.cantidad, total = total + NEW.valor_total, costo = costo + NEW.cantidad * NEW.costo_unitario;
END$$
DELIMITER ;
