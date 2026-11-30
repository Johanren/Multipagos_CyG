-- =====================================================================
--  Multipagos C&G - Sistema de gestión operativa
--  Script 06: esquema del Sprint 3 (re-ejecutable)
--  Arqueo de caja (sección 8) y PYG: registro de gastos (sección 9).
--  Los reportes (sección 7) consultan las tablas de los Sprints 1 y 2.
-- =====================================================================
SET NAMES utf8mb4;
USE multipagos_cyg;

-- ---------------------------------------------------------------------
--  Arqueo: cabecera (id, fecha/hora, total, estado de conciliación).
--  Se guardan la meta y la tolerancia vigentes para que el histórico no
--  cambie si en el futuro se ajusta la regla (8.3).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS arqueos (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  fecha       DATE         NOT NULL,
  creado_en   DATETIME     NOT NULL,
  ventas_dia  BIGINT UNSIGNED NOT NULL COMMENT 'Valor total Ventas del día (calculado, PD-05)',
  total       BIGINT UNSIGNED NOT NULL,
  meta        BIGINT UNSIGNED NOT NULL,
  tolerancia  INT UNSIGNED NOT NULL,
  estado      ENUM('cuadrado','diferencia') NOT NULL,
  diferencia  BIGINT       NOT NULL COMMENT '0 si cuadra; negativa si falta; positiva si sobra',
  usuario_id  INT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  KEY ix_arq_fecha (fecha, id),
  KEY ix_arq_estado (estado, fecha),
  CONSTRAINT fk_arq_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Detalle por concepto (8.1): concepto 200, valor COP entero, observación 500
CREATE TABLE IF NOT EXISTS arqueo_detalle (
  id          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  arqueo_id   INT UNSIGNED NOT NULL,
  orden       SMALLINT     NOT NULL,
  codigo      VARCHAR(20)  NOT NULL COMMENT 'concepto del catálogo 8.2 o «adicional»',
  concepto    VARCHAR(200) NOT NULL,
  valor       BIGINT UNSIGNED NOT NULL DEFAULT 0,
  observacion VARCHAR(500) NOT NULL DEFAULT '',
  PRIMARY KEY (id),
  UNIQUE KEY uq_arqd_orden (arqueo_id, orden),
  CONSTRAINT fk_arqd_arqueo FOREIGN KEY (arqueo_id) REFERENCES arqueos (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  PYG: gastos por mes y semana (9.2; PD-07: captura semanal).
--  No se borran: se anulan con motivo (estado = 0) y dejan de sumar.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS gastos (
  id               INT UNSIGNED NOT NULL AUTO_INCREMENT,
  anio             SMALLINT UNSIGNED NOT NULL,
  mes              TINYINT UNSIGNED NOT NULL,
  semana           TINYINT UNSIGNED NOT NULL COMMENT '1: 01-08 · 2: 09-16 · 3: 17-24 · 4: 25-fin',
  concepto         ENUM('arriendo','energia','acueducto','internet','donacion','otros') NOT NULL,
  valor            INT UNSIGNED NOT NULL,
  descripcion      VARCHAR(200) NOT NULL DEFAULT '' COMMENT 'obligatoria para «Otros»',
  estado           TINYINT(1)   NOT NULL DEFAULT 1,
  usuario_id       INT UNSIGNED NOT NULL,
  creado_en        DATETIME     NOT NULL,
  anulado_por      INT UNSIGNED NULL,
  anulado_en       DATETIME     NULL,
  motivo_anulacion VARCHAR(200) NOT NULL DEFAULT '',
  PRIMARY KEY (id),
  KEY ix_gas_periodo (anio, mes, estado, semana),
  CONSTRAINT fk_gas_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id),
  CONSTRAINT fk_gas_anulo FOREIGN KEY (anulado_por) REFERENCES usuarios (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Arqueos inmutables; gastos: no se borran y solo se permite anularlos.
-- ---------------------------------------------------------------------
DROP TRIGGER IF EXISTS trg_arq_no_update;
DROP TRIGGER IF EXISTS trg_arq_no_delete;
DROP TRIGGER IF EXISTS trg_arqd_no_update;
DROP TRIGGER IF EXISTS trg_arqd_no_delete;
DROP TRIGGER IF EXISTS trg_gas_no_delete;
DROP TRIGGER IF EXISTS trg_gas_solo_anular;

DELIMITER $$
CREATE TRIGGER trg_arq_no_update BEFORE UPDATE ON arqueos FOR EACH ROW
BEGIN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Los arqueos guardados no se modifican; registre un nuevo arqueo'; END$$
CREATE TRIGGER trg_arq_no_delete BEFORE DELETE ON arqueos FOR EACH ROW
BEGIN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Los arqueos guardados no se eliminan'; END$$
CREATE TRIGGER trg_arqd_no_update BEFORE UPDATE ON arqueo_detalle FOR EACH ROW
BEGIN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El detalle del arqueo no se modifica'; END$$
CREATE TRIGGER trg_arqd_no_delete BEFORE DELETE ON arqueo_detalle FOR EACH ROW
BEGIN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El detalle del arqueo no se elimina'; END$$
CREATE TRIGGER trg_gas_no_delete BEFORE DELETE ON gastos FOR EACH ROW
BEGIN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Los gastos no se eliminan; se anulan con motivo'; END$$
CREATE TRIGGER trg_gas_solo_anular BEFORE UPDATE ON gastos FOR EACH ROW
BEGIN
  IF NOT (OLD.estado = 1 AND NEW.estado = 0 AND NEW.valor = OLD.valor AND NEW.concepto = OLD.concepto AND NEW.anio = OLD.anio
          AND NEW.mes = OLD.mes AND NEW.semana = OLD.semana AND NEW.usuario_id = OLD.usuario_id AND NEW.descripcion = OLD.descripcion) THEN
    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Un gasto solo se puede anular; sus valores no se modifican';
  END IF;
END$$
DELIMITER ;
