-- GPS ROTA SEMAS
-- Migração opcional e segura para transformar id em AUTO_INCREMENT.
-- O PHP desta versão também consegue inserir quando id ainda não é AUTO_INCREMENT.

SET @schema_name := DATABASE();

SET @has_primary := (
    SELECT COUNT(*)
      FROM INFORMATION_SCHEMA.STATISTICS
     WHERE TABLE_SCHEMA = @schema_name
       AND TABLE_NAME = 'rotas_gps'
       AND INDEX_NAME = 'PRIMARY'
);

SET @sql_primary := IF(
    @has_primary = 0,
    'ALTER TABLE `rotas_gps` ADD PRIMARY KEY (`id`)',
    'SELECT ''PRIMARY KEY já existe'' AS mensagem'
);

PREPARE stmt_primary FROM @sql_primary;
EXECUTE stmt_primary;
DEALLOCATE PREPARE stmt_primary;

SET @is_auto_increment := (
    SELECT COUNT(*)
      FROM INFORMATION_SCHEMA.COLUMNS
     WHERE TABLE_SCHEMA = @schema_name
       AND TABLE_NAME = 'rotas_gps'
       AND COLUMN_NAME = 'id'
       AND EXTRA LIKE '%auto_increment%'
);

SET @sql_auto := IF(
    @is_auto_increment = 0,
    'ALTER TABLE `rotas_gps` MODIFY `id` INT(11) NOT NULL AUTO_INCREMENT',
    'SELECT ''AUTO_INCREMENT já configurado'' AS mensagem'
);

PREPARE stmt_auto FROM @sql_auto;
EXECUTE stmt_auto;
DEALLOCATE PREPARE stmt_auto;
