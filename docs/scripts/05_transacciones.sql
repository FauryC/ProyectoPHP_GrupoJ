-- ============================================================
-- 05_transacciones.sql
-- Persona 5: Pasarela de Pagos + Histórico de Transacciones.
-- ============================================================

CREATE TABLE `transacciones` (
    `trxcod` INT NOT NULL AUTO_INCREMENT,
    `usercod` BIGINT(10) NOT NULL,
    `trxfecha` DATETIME NOT NULL,
    `trxtotal` DECIMAL(12,2) NOT NULL,
    `trxestado` VARCHAR(20) NOT NULL,        -- PENDIENTE | COMPLETADA | FALLIDA
    `trxpaypalorderid` VARCHAR(64) NOT NULL,
    `trxmetodopago` VARCHAR(20) NOT NULL DEFAULT 'PAYPAL',
    PRIMARY KEY (`trxcod`),
    KEY `trx_usuario_idx` (`usercod`),
    CONSTRAINT `trx_user_key` FOREIGN KEY (`usercod`) REFERENCES `usuario` (`usercod`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

CREATE TABLE `transaccion_detalle` (
    `dettrxcod` INT NOT NULL AUTO_INCREMENT,
    `trxcod` INT NOT NULL,
    `productId` INT NOT NULL,
    `detctd` INT NOT NULL,
    `detprc` DECIMAL(10,2) NOT NULL,
    `detsub` DECIMAL(12,2) NOT NULL,
    PRIMARY KEY (`dettrxcod`),
    KEY `det_trx_idx` (`trxcod`),
    CONSTRAINT `det_trx_key` FOREIGN KEY (`trxcod`) REFERENCES `transacciones` (`trxcod`),
    CONSTRAINT `det_prd_key` FOREIGN KEY (`productId`) REFERENCES `products` (`productId`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- Permisos: histórico de compras, solo para usuarios logueados
-- (cualquier rol de negocio: ADMIN y CLIENTE).
INSERT INTO `funciones` (`fncod`, `fndsc`, `fnest`, `fntyp`) VALUES
    ('Controllers\\Historial\\Transacciones', 'Histórico de compras del usuario', 'ACT', 'CTR'),
    ('Menu_Historial', 'Menú: Mis Compras', 'ACT', 'MNU');

INSERT INTO `funciones_roles` (`rolescod`, `fncod`, `fnrolest`) VALUES
    ('CLIENTE', 'Controllers\\Historial\\Transacciones', 'ACT'),
    ('CLIENTE', 'Menu_Historial', 'ACT'),
    ('ADMIN', 'Controllers\\Historial\\Transacciones', 'ACT'),
    ('ADMIN', 'Menu_Historial', 'ACT');
