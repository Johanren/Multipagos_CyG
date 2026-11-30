-- =====================================================================
--  Multipagos C&G - Sistema de gestión operativa
--  Script 03: esquema del Sprint 2 (re-ejecutable)
--  Servicios: transacciones financieras (RF-SER-TRA) y otros servicios
--  (RF-SER-OTR). Productos: venta de artículos (RF-PRO-VTA). Inventario:
--  entradas, salidas y ajustes (RF-INV-ENT / RF-INV-SAL).
--
--  Reglas que garantiza la base de datos:
--   - Los registros confirmados no se modifican ni se eliminan
--     (RN-INV-05, RN-GEN-02, RN-GEN-07): triggers al final.
--   - Cada venta tiene exactamente un movimiento de salida (RN-INV-09):
--     movimientos.venta_id es único.
--   - Integridad referencial con los catálogos parametrizados.
--  Índices *_tot: cubren los totales de los historiales por rango de fechas
--  (se calculan sin leer las filas completas; ver pruebas de carga con volumen).
--  La columna «fecha» guarda el día de operación (America/Bogota, corte a
--  medianoche, PD-12) para totales diarios rápidos.
-- =====================================================================

SET NAMES utf8mb4;
USE multipagos_cyg;

-- ---------------------------------------------------------------------
--  Catálogos de transacciones financieras (RF-SER-TRA-02 y 03)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS plataformas (
  id      TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre  VARCHAR(40)  NOT NULL,
  estado  TINYINT(1)   NOT NULL DEFAULT 1,
  orden   SMALLINT     NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_plat_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tipos_transaccion (
  id      SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre  VARCHAR(60)  NOT NULL,
  estado  TINYINT(1)   NOT NULL DEFAULT 1,
  orden   SMALLINT     NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_tt_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Transacciones financieras (5.1). valor_servicio se calcula en el
--  servidor con la tarifa RN-SER-01 a 05; el máximo es $1.000.000 (RN-SER-06).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS transacciones (
  id                INT UNSIGNED NOT NULL AUTO_INCREMENT,
  fecha             DATE         NOT NULL,
  creado_en         DATETIME     NOT NULL,
  tipo_id           SMALLINT UNSIGNED NOT NULL,
  plataforma_id     TINYINT UNSIGNED  NOT NULL,
  valor_transaccion INT UNSIGNED NOT NULL,
  valor_servicio    INT UNSIGNED NOT NULL,
  usuario_id        INT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  KEY ix_tra_fecha (fecha, id),
  KEY ix_tra_tipo (tipo_id, fecha),
  KEY ix_tra_plat (plataforma_id, fecha),
  KEY ix_tra_usuario (usuario_id, creado_en),
  KEY ix_tra_tot (fecha, plataforma_id, tipo_id, valor_servicio, valor_transaccion),
  CONSTRAINT fk_tra_tipo FOREIGN KEY (tipo_id) REFERENCES tipos_transaccion (id),
  CONSTRAINT fk_tra_plat FOREIGN KEY (plataforma_id) REFERENCES plataformas (id),
  CONSTRAINT fk_tra_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Otros servicios: fotocopias, impresiones y escáner (5.2).
--  valor_unitario es el precio vigente del servicio al momento de la venta.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS ventas_servicios (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  fecha          DATE         NOT NULL,
  creado_en      DATETIME     NOT NULL,
  servicio_id    INT UNSIGNED NOT NULL,
  cantidad       INT UNSIGNED NOT NULL,
  valor_unitario INT UNSIGNED NOT NULL,
  valor_total    BIGINT UNSIGNED NOT NULL,
  usuario_id     INT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  KEY ix_vs_fecha (fecha, id),
  KEY ix_vs_servicio (servicio_id, fecha),
  KEY ix_vs_usuario (usuario_id, creado_en),
  KEY ix_vs_tot (fecha, servicio_id, cantidad, valor_total),
  CONSTRAINT fk_vs_servicio FOREIGN KEY (servicio_id) REFERENCES servicios (id),
  CONSTRAINT fk_vs_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Venta de artículos (6.1). costo_unitario queda congelado para la
--  utilidad bruta del Sprint 3 (RF-REP-10).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS ventas (
  id             INT UNSIGNED NOT NULL AUTO_INCREMENT,
  fecha          DATE         NOT NULL,
  creado_en      DATETIME     NOT NULL,
  producto_id    INT UNSIGNED NOT NULL,
  cantidad       INT UNSIGNED NOT NULL,
  valor_unitario INT UNSIGNED NOT NULL,
  costo_unitario INT UNSIGNED NOT NULL,
  valor_total    BIGINT UNSIGNED NOT NULL,
  usuario_id     INT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  KEY ix_ven_fecha (fecha, id),
  KEY ix_ven_producto (producto_id, fecha),
  KEY ix_ven_usuario (usuario_id, creado_en),
  KEY ix_ven_tot (fecha, producto_id, cantidad, valor_total),
  CONSTRAINT fk_ven_producto FOREIGN KEY (producto_id) REFERENCES productos (id),
  CONSTRAINT fk_ven_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Movimientos de inventario (6.4, 6.5, RN-INV-06): historial completo.
--  sentido = +1 entra, -1 sale. stock_anterior/stock_nuevo dejan el kárdex
--  verificable registro a registro.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS movimientos (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  fecha           DATE         NOT NULL,
  creado_en       DATETIME     NOT NULL,
  producto_id     INT UNSIGNED NOT NULL,
  tipo            ENUM('compra','recepcion','entrada','venta','perdida','ajuste_negativo','devolucion','ajuste_positivo') NOT NULL,
  sentido         TINYINT      NOT NULL,
  cantidad        INT          NOT NULL COMMENT 'siempre > 0; con signo para poder operar sentido * cantidad',
  stock_anterior  INT          NOT NULL,
  stock_nuevo     INT          NOT NULL,
  costo_unitario  INT UNSIGNED NOT NULL DEFAULT 0,
  precio_unitario INT UNSIGNED NOT NULL DEFAULT 0,
  total           BIGINT UNSIGNED NOT NULL DEFAULT 0,
  observacion     VARCHAR(500) NOT NULL DEFAULT '',
  venta_id        INT UNSIGNED NULL,
  usuario_id      INT UNSIGNED NOT NULL,
  PRIMARY KEY (id),
  UNIQUE KEY uq_mov_venta (venta_id),
  KEY ix_mov_producto (producto_id, id),
  KEY ix_mov_fecha (fecha, id),
  KEY ix_mov_tipo (tipo, fecha),
  KEY ix_mov_tot (fecha, sentido, tipo, cantidad),
  CONSTRAINT fk_mov_producto FOREIGN KEY (producto_id) REFERENCES productos (id),
  CONSTRAINT fk_mov_venta FOREIGN KEY (venta_id) REFERENCES ventas (id),
  CONSTRAINT fk_mov_usuario FOREIGN KEY (usuario_id) REFERENCES usuarios (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Registros confirmados: inmutables (RN-INV-05). Una corrección se hace
--  con un movimiento de ajuste, nunca editando o borrando.
-- ---------------------------------------------------------------------
DROP TRIGGER IF EXISTS trg_mov_no_update;
DROP TRIGGER IF EXISTS trg_mov_no_delete;
DROP TRIGGER IF EXISTS trg_ven_no_update;
DROP TRIGGER IF EXISTS trg_ven_no_delete;
DROP TRIGGER IF EXISTS trg_tra_no_update;
DROP TRIGGER IF EXISTS trg_tra_no_delete;
DROP TRIGGER IF EXISTS trg_vs_no_update;
DROP TRIGGER IF EXISTS trg_vs_no_delete;

DELIMITER $$
CREATE TRIGGER trg_mov_no_update BEFORE UPDATE ON movimientos FOR EACH ROW
BEGIN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Los movimientos confirmados no se modifican; registre un ajuste'; END$$
CREATE TRIGGER trg_mov_no_delete BEFORE DELETE ON movimientos FOR EACH ROW
BEGIN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Los movimientos confirmados no se eliminan; registre un ajuste'; END$$
CREATE TRIGGER trg_ven_no_update BEFORE UPDATE ON ventas FOR EACH ROW
BEGIN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Las ventas confirmadas no se modifican'; END$$
CREATE TRIGGER trg_ven_no_delete BEFORE DELETE ON ventas FOR EACH ROW
BEGIN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Las ventas confirmadas no se eliminan'; END$$
CREATE TRIGGER trg_tra_no_update BEFORE UPDATE ON transacciones FOR EACH ROW
BEGIN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Las transacciones confirmadas no se modifican'; END$$
CREATE TRIGGER trg_tra_no_delete BEFORE DELETE ON transacciones FOR EACH ROW
BEGIN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Las transacciones confirmadas no se eliminan'; END$$
CREATE TRIGGER trg_vs_no_update BEFORE UPDATE ON ventas_servicios FOR EACH ROW
BEGIN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Los registros de otros servicios no se modifican'; END$$
CREATE TRIGGER trg_vs_no_delete BEFORE DELETE ON ventas_servicios FOR EACH ROW
BEGIN SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Los registros de otros servicios no se eliminan'; END$$
DELIMITER ;
