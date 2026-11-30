-- =====================================================================
--  Multipagos C&G - Sistema de gestión operativa
--  Script 04: datos iniciales del Sprint 2 (re-ejecutable)
-- =====================================================================
SET NAMES utf8mb4;
USE multipagos_cyg;

-- Plataformas (RF-SER-TRA-03)
INSERT INTO plataformas (nombre, orden) VALUES
 ('Puntored', 10), ('Practi', 20), ('PTM', 30), ('Movii', 40), ('Tu dinero', 50)
ON DUPLICATE KEY UPDATE orden = VALUES(orden);

-- Tipos de transacción (catálogo 5.1.1, en el orden del documento)
INSERT INTO tipos_transaccion (nombre, orden) VALUES
 ('Ganancia Puntored', 10), ('Ganancia Practi', 20), ('Ganancia Ptm', 30),
 ('Retiro Nequi Ptm', 40), ('Deposito Nequi Ptm', 50), ('Retiro Nequi Puntored', 60),
 ('Deposito Nequi Puntored', 70), ('Qr Nequi Practi', 80),
 ('Servicios Publicos Ptm', 90), ('Servicios Publicos Practi', 100), ('Servicios Publicos Puntored', 110), ('Servicios Publicos Moviired', 120),
 ('Recargas Y Paquetes Ptm', 130), ('Recargas Y Paquetes Practi', 140), ('Recargas Y Paquetes Puntored', 150), ('Recargas Y Paquetes Moviired', 160),
 ('Retiro Dale', 170), ('Deposito Dale', 180), ('Retiro Movi', 190), ('Deposito Movi', 200),
 ('Bancos Ptm', 210), ('Bancos Practi', 220), ('Bancos Puntored', 230),
 ('Soat Practi', 240), ('Soat Puntored', 250),
 ('Daviplata Retiro Practi', 260), ('Daviplata Deposito Practi', 270), ('Daviplata Retiro Puntored', 280), ('Daviplata Deposito Puntored', 290),
 ('Giro Venezuela', 300), ('Apuestas Practi', 310), ('Apuestas Puntored', 320), ('Apuestas Ptm', 330), ('Otros', 340)
ON DUPLICATE KEY UPDATE orden = VALUES(orden);

ALTER TABLE plataformas AUTO_INCREMENT = 1;
ALTER TABLE tipos_transaccion AUTO_INCREMENT = 1;
