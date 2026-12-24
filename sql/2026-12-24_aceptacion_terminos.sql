-- =====================================================================
-- Proikos - Evidencia de aceptación de términos y condiciones
-- Fecha: 2026-12-24
--
-- Uso (en el VPS), ANTES de subir el código PHP nuevo:
--   mysql -u USUARIO -p NOMBRE_BD < 2026-12-24_aceptacion_terminos.sql
--
-- - Es idempotente: si una columna ya existe la omite.
-- - No modifica los registros existentes: quedan con las columnas nuevas en NULL,
--   es decir, terms_conditions = 1 sin evidencia de cuándo ni qué se aceptó.
-- =====================================================================

DROP PROCEDURE IF EXISTS proikos_add_column;

DELIMITER $$
CREATE PROCEDURE proikos_add_column(IN p_table VARCHAR(64), IN p_column VARCHAR(64), IN p_definition VARCHAR(255))
BEGIN
    IF EXISTS (
        SELECT 1 FROM information_schema.columns
        WHERE table_schema = DATABASE() AND table_name = p_table AND column_name = p_column
    ) THEN
        SELECT CONCAT('YA EXISTE: ', p_table, '.', p_column) AS resultado;
    ELSE
        SET @ddl = CONCAT('ALTER TABLE `', p_table, '` ADD COLUMN `', p_column, '` ', p_definition);
        PREPARE stmt FROM @ddl;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
        SELECT CONCAT('CREADA: ', p_table, '.', p_column) AS resultado;
    END IF;
END$$
DELIMITER ;

-- Fecha y hora de aceptación (UTC)
CALL proikos_add_column('plugin_proikos_users', 'terms_accepted_at', 'DATETIME NULL');
-- IP desde la que se aceptó (IPv4 o IPv6)
CALL proikos_add_column('plugin_proikos_users', 'terms_accepted_ip', 'VARCHAR(45) NULL');
-- SHA-256 del PDF aceptado
CALL proikos_add_column('plugin_proikos_users', 'terms_version', 'CHAR(64) NULL');

DROP PROCEDURE IF EXISTS proikos_add_column;

-- ---------------------------------------------------------------------
-- Reversión (solo si fuera necesario; borra la evidencia guardada):
-- ALTER TABLE plugin_proikos_users DROP COLUMN terms_accepted_at,
--   DROP COLUMN terms_accepted_ip, DROP COLUMN terms_version;
-- ---------------------------------------------------------------------
