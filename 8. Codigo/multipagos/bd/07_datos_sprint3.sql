-- =====================================================================
--  Multipagos C&G - Sistema de gestión operativa
--  Script 07: datos del Sprint 3 (re-ejecutable)
--  Habilita los módulos Reportes, Arqueo de caja y PYG.
--  Permisos (2.2 v1.2): Administrador todo; Cajero registra arqueos;
--  Consulta/auditoría ve reportes, arqueos y PYG sin modificar.
-- =====================================================================
SET NAMES utf8mb4;
USE multipagos_cyg;

UPDATE modulos SET construido = 1, descripcion = 'Ventas, utilidad, rotación, inventario y movimientos; exportación a Excel' WHERE codigo = 'reportes';
UPDATE modulos SET construido = 1, descripcion = 'Arqueo diario con conciliación e histórico' WHERE codigo = 'arqueo';
UPDATE modulos SET construido = 1, descripcion = 'Consolidado mensual por semanas y registro de gastos' WHERE codigo = 'pyg';
