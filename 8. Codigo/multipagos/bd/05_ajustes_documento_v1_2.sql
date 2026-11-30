-- =====================================================================
--  Multipagos C&G - Sistema de gestión operativa
--  Script 05: ajustes por el Documento Funcional v1.2 (re-ejecutable)
--
--  Cada ajuste se aplica UNA sola vez (tabla migraciones): si después el
--  administrador cambia un precio o un permiso desde la aplicación, volver a
--  ejecutar los scripts no lo sobrescribe.
-- =====================================================================
SET NAMES utf8mb4;
USE multipagos_cyg;

CREATE TABLE IF NOT EXISTS migraciones (
  codigo       VARCHAR(60)  NOT NULL,
  descripcion  VARCHAR(255) NOT NULL DEFAULT '',
  aplicada_en  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (codigo)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- PD-09 (v1.2): tarifas de otros servicios.
-- Impresiones B/N $500, color $700 · Fotocopias B/N $500, color $700 · Escáner $800
INSERT IGNORE INTO migraciones (codigo, descripcion) VALUES ('v1.2-PD-09-precios', 'Tarifas de fotocopias, impresiones y escáner (PD-09)');
SET @aplicar = ROW_COUNT();
UPDATE servicios SET precio_unitario = CASE nombre
    WHEN 'Fotocopia B/N' THEN 500 WHEN 'Fotocopia color' THEN 700
    WHEN 'Impresión B/N' THEN 500 WHEN 'Impresión color' THEN 700
    WHEN 'Escáner' THEN 800 END
  WHERE @aplicar = 1 AND tipo = 'Papelería' AND nombre IN ('Fotocopia B/N', 'Fotocopia color', 'Impresión B/N', 'Impresión color', 'Escáner');

-- PD-10 (v1.2, apartado 2.2): el cajero registra venta de servicios, otros
-- servicios, ventas de productos y arqueos de caja. El inventario (entradas,
-- salidas y ajustes) queda para el administrador; el cajero lo consulta.
INSERT IGNORE INTO migraciones (codigo, descripcion) VALUES ('v1.2-PD-10-cajero-inventario', 'Cajero: inventario solo consulta (PD-10 / 2.2)');
SET @aplicar = ROW_COUNT();
UPDATE rol_permisos SET ver = 1, crear = 0, editar = 0 WHERE @aplicar = 1 AND rol_id = 2 AND modulo_codigo = 'inventario';
