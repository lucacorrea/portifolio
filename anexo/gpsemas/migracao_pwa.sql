-- ANEXO GPS PWA — execute uma vez no banco existente, antes de publicar.
-- Reexecutável. Não altera/exclui registros existentes; IDs anteriores ficam NULL.
SET @db := DATABASE();
SET @has_col := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='rotas_gps' AND COLUMN_NAME='client_route_id');
SET @sql := IF(@has_col=0,'ALTER TABLE `rotas_gps` ADD COLUMN `client_route_id` VARCHAR(36) CHARACTER SET ascii COLLATE ascii_bin NULL DEFAULT NULL','SELECT ''client_route_id já existe'' AS mensagem');
PREPARE gps_pwa_stmt FROM @sql; EXECUTE gps_pwa_stmt; DEALLOCATE PREPARE gps_pwa_stmt;
SET @has_index := (SELECT COUNT(*) FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA=@db AND TABLE_NAME='rotas_gps' AND INDEX_NAME='uq_rotas_gps_client_route_id');
SET @sql := IF(@has_index=0,'ALTER TABLE `rotas_gps` ADD UNIQUE KEY `uq_rotas_gps_client_route_id` (`client_route_id`)','SELECT ''Índice de idempotência já existe'' AS mensagem');
PREPARE gps_pwa_stmt FROM @sql; EXECUTE gps_pwa_stmt; DEALLOCATE PREPARE gps_pwa_stmt;
