-- =====================================================================
--  Multipagos C&G - Sistema de gestión operativa
--  Script 01: esquema de base de datos (Sprint 1)
--  Motor: MySQL 5.7+ / MariaDB 10.3+   |   Juego de caracteres: utf8mb4
--  Contenido: seguridad (usuarios, roles, permisos, bitácora),
--             consola de módulos y parametrización (categorías,
--             servicios y productos).
-- =====================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS multipagos_cyg
  DEFAULT CHARACTER SET utf8mb4
  DEFAULT COLLATE utf8mb4_unicode_ci;

USE multipagos_cyg;

-- ---------------------------------------------------------------------
--  Módulos del sistema (controlados desde la consola del propietario)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS modulos (
  codigo          VARCHAR(30)  NOT NULL,
  nombre          VARCHAR(60)  NOT NULL,
  descripcion     VARCHAR(255) NOT NULL DEFAULT '',
  icono           VARCHAR(30)  NOT NULL DEFAULT 'grid',
  orden           SMALLINT     NOT NULL DEFAULT 0,
  sprint          TINYINT      NOT NULL DEFAULT 1,
  construido      TINYINT(1)   NOT NULL DEFAULT 0 COMMENT '1 = funcionalidad ya entregada',
  habilitado      TINYINT(1)   NOT NULL DEFAULT 1 COMMENT 'interruptor de la consola',
  fijo            TINYINT(1)   NOT NULL DEFAULT 0 COMMENT '1 = no se puede apagar',
  actualizado_por VARCHAR(60)  NULL,
  actualizado_en  DATETIME     NULL,
  PRIMARY KEY (codigo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Roles y matriz de permisos por módulo
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS roles (
  id          TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  codigo      VARCHAR(20)  NOT NULL,
  nombre      VARCHAR(60)  NOT NULL,
  descripcion VARCHAR(255) NOT NULL DEFAULT '',
  es_admin    TINYINT(1)   NOT NULL DEFAULT 0,
  PRIMARY KEY (id),
  UNIQUE KEY uq_roles_codigo (codigo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS rol_permisos (
  rol_id        TINYINT UNSIGNED NOT NULL,
  modulo_codigo VARCHAR(30) NOT NULL,
  ver           TINYINT(1)  NOT NULL DEFAULT 0,
  crear         TINYINT(1)  NOT NULL DEFAULT 0,
  editar        TINYINT(1)  NOT NULL DEFAULT 0,
  PRIMARY KEY (rol_id, modulo_codigo),
  CONSTRAINT fk_rp_rol    FOREIGN KEY (rol_id)        REFERENCES roles (id)       ON DELETE CASCADE,
  CONSTRAINT fk_rp_modulo FOREIGN KEY (modulo_codigo) REFERENCES modulos (codigo) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Usuarios de la operación (administrador, cajero, auditoría)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS usuarios (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  usuario            VARCHAR(40)  NOT NULL,
  nombre             VARCHAR(100) NOT NULL,
  correo             VARCHAR(120) NULL,
  password_hash      VARCHAR(255) NOT NULL,
  rol_id             TINYINT UNSIGNED NOT NULL,
  estado             TINYINT(1)   NOT NULL DEFAULT 1,
  debe_cambiar_clave TINYINT(1)   NOT NULL DEFAULT 1,
  intentos_fallidos  TINYINT UNSIGNED NOT NULL DEFAULT 0,
  bloqueado_hasta    DATETIME     NULL,
  ultimo_acceso      DATETIME     NULL,
  ultimo_ip          VARCHAR(45)  NULL,
  clave_cambiada_en  DATETIME     NULL,
  creado_en          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_en     DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_usuarios_usuario (usuario),
  KEY ix_usuarios_rol (rol_id),
  CONSTRAINT fk_usuarios_rol FOREIGN KEY (rol_id) REFERENCES roles (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Usuarios de la consola de módulos (propietario). Tabla separada:
--  no comparten credenciales, sesión ni pantalla con la operación.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS consola_usuarios (
  id                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  usuario            VARCHAR(40)  NOT NULL,
  nombre             VARCHAR(100) NOT NULL,
  password_hash      VARCHAR(255) NOT NULL,
  estado             TINYINT(1)   NOT NULL DEFAULT 1,
  debe_cambiar_clave TINYINT(1)   NOT NULL DEFAULT 1,
  intentos_fallidos  TINYINT UNSIGNED NOT NULL DEFAULT 0,
  bloqueado_hasta    DATETIME     NULL,
  ultimo_acceso      DATETIME     NULL,
  ultimo_ip          VARCHAR(45)  NULL,
  creado_en          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_consola_usuario (usuario)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Intentos de acceso (limitación por IP y por cuenta)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS login_intentos (
  id        BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  ambito    ENUM('app','consola') NOT NULL,
  usuario   VARCHAR(40) NOT NULL,
  ip        VARCHAR(45) NOT NULL,
  exito     TINYINT(1)  NOT NULL DEFAULT 0,
  creado_en DATETIME    NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_li_ip (ambito, ip, creado_en)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Bitácora de auditoría (solo inserción; ver triggers al final)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS bitacora (
  id             BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  ambito         ENUM('app','consola') NOT NULL DEFAULT 'app',
  usuario_id     INT UNSIGNED NULL,
  usuario_nombre VARCHAR(100) NOT NULL DEFAULT '',
  accion         VARCHAR(40)  NOT NULL,
  modulo         VARCHAR(30)  NOT NULL DEFAULT '',
  entidad        VARCHAR(40)  NOT NULL DEFAULT '',
  entidad_id     VARCHAR(40)  NULL,
  descripcion    VARCHAR(255) NOT NULL DEFAULT '',
  detalle        TEXT         NULL COMMENT 'JSON con valores antes/después',
  ip             VARCHAR(45)  NOT NULL DEFAULT '',
  user_agent     VARCHAR(255) NOT NULL DEFAULT '',
  creado_en      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  KEY ix_bit_amb_fecha (ambito, creado_en),
  KEY ix_bit_usuario (usuario_id, id),
  KEY ix_bit_accion (ambito, accion, creado_en),
  KEY ix_bit_modulo (modulo, accion),
  KEY ix_bit_entidad (entidad, entidad_id, id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Parametrización: categorías (RF-PAR-CAT)
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS categorias (
  id             SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  codigo         VARCHAR(10)  NOT NULL COMMENT 'prefijo del SKU de productos, ej. LLA',
  nombre         VARCHAR(100) NOT NULL,
  descripcion    VARCHAR(500) NOT NULL DEFAULT '',
  estado         TINYINT(1)   NOT NULL DEFAULT 1,
  creado_por     INT UNSIGNED NULL,
  creado_en      DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_en DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_cat_codigo (codigo),
  UNIQUE KEY uq_cat_nombre (nombre)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Parametrización: servicios (RF-PAR-SER). El id es el código
--  numérico autoincremental de hasta 10 dígitos.
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS servicios (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  nombre          VARCHAR(100) NOT NULL,
  tipo            ENUM('Billetera','Papelería') NOT NULL,
  precio_unitario INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'COP; aplica a Papelería (PD-09)',
  estado          TINYINT(1)   NOT NULL DEFAULT 1,
  descripcion     VARCHAR(500) NOT NULL DEFAULT '',
  creado_por      INT UNSIGNED NULL,
  creado_en       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_en  DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_serv_nombre (nombre),
  KEY ix_serv_tipo (tipo, estado)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
--  Parametrización: productos (RF-PAR-PRO / 6.3). El id es el código
--  numérico; el SKU es el código por categoría (LLA-001).
-- ---------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS productos (
  id              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  sku             VARCHAR(16)  NOT NULL,
  nombre          VARCHAR(100) NOT NULL,
  categoria_id    SMALLINT UNSIGNED NOT NULL,
  costo           INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'COP costo de adquisición',
  precio          INT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'COP precio de venta',
  stock_inicial   INT UNSIGNED NOT NULL DEFAULT 0,
  stock_actual    INT          NOT NULL DEFAULT 0 COMMENT 'calculado por movimientos',
  stock_minimo    INT UNSIGNED NOT NULL DEFAULT 0,
  stock_bloqueado TINYINT(1)   NOT NULL DEFAULT 0 COMMENT '1 = ya tiene movimientos; stock inicial no editable',
  estado          TINYINT(1)   NOT NULL DEFAULT 1,
  descripcion     VARCHAR(500) NOT NULL DEFAULT '',
  creado_por      INT UNSIGNED NULL,
  creado_en       DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  actualizado_en  DATETIME     NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (id),
  UNIQUE KEY uq_prod_sku (sku),
  UNIQUE KEY uq_prod_nombre (nombre),
  KEY ix_prod_cat (categoria_id, estado),
  CONSTRAINT fk_prod_cat FOREIGN KEY (categoria_id) REFERENCES categorias (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
--  La bitácora es inmutable: no admite UPDATE ni DELETE (RN-GEN-07).
-- ---------------------------------------------------------------------
DROP TRIGGER IF EXISTS trg_bitacora_no_update;
DROP TRIGGER IF EXISTS trg_bitacora_no_delete;

DELIMITER $$
CREATE TRIGGER trg_bitacora_no_update BEFORE UPDATE ON bitacora
FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La bitacora de auditoria no se puede modificar';
END$$

CREATE TRIGGER trg_bitacora_no_delete BEFORE DELETE ON bitacora
FOR EACH ROW
BEGIN
  SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'La bitacora de auditoria no se puede eliminar';
END$$
DELIMITER ;
