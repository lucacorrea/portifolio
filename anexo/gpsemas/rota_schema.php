<?php

declare(strict_types=1);

/**
 * Este arquivo não executa ALTER TABLE em toda requisição.
 * Isso evita que a gravação falhe quando o usuário do banco não possui
 * permissão de alteração de estrutura.
 */

function gpsRouteTableExists(PDO $pdo)
{
    $stmt = $pdo->prepare(
        'SELECT COUNT(*)
           FROM INFORMATION_SCHEMA.TABLES
          WHERE TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME = :table_name'
    );
    $stmt->execute(array(':table_name' => 'rotas_gps'));

    return ((int) $stmt->fetchColumn()) > 0;
}

function gpsRouteCreateTable(PDO $pdo)
{
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS `rotas_gps` (
            `id` INT(11) NOT NULL AUTO_INCREMENT,
            `cpf_responsavel` VARCHAR(20) NOT NULL,
            `nome_responsavel` VARCHAR(255) DEFAULT NULL,
            `data_hora` DATETIME NOT NULL,
            `distancia` DOUBLE NOT NULL DEFAULT 0,
            `duracao` BIGINT UNSIGNED NOT NULL DEFAULT 0,
            `rota_json` LONGTEXT NOT NULL,
            `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            `solicitacao_id` INT(11) DEFAULT NULL,
            `solicitante_id` INT(11) DEFAULT NULL,
            `solicitante_nome` VARCHAR(255) DEFAULT NULL,
            `solicitante_cpf` VARCHAR(20) DEFAULT NULL,
            `cpf_solicitante` VARCHAR(20) DEFAULT NULL,
            `nome_solicitante` VARCHAR(255) DEFAULT NULL,
            `ajuda_tipo_id` INT(11) DEFAULT NULL,
            `ajuda_tipo_nome` VARCHAR(255) DEFAULT NULL,
            `endereco_destino` VARCHAR(500) DEFAULT NULL,
            `solicitacao_status` VARCHAR(80) DEFAULT NULL,
            `endereco_solicitante` VARCHAR(255) DEFAULT NULL,
            `status_solicitacao` VARCHAR(50) DEFAULT NULL,
            PRIMARY KEY (`id`),
            KEY `idx_rotas_gps_responsavel` (`cpf_responsavel`),
            KEY `idx_rotas_gps_solicitacao` (`solicitacao_id`),
            KEY `idx_rotas_gps_solicitante` (`solicitante_id`),
            KEY `idx_rotas_gps_data_hora` (`data_hora`)
        ) ENGINE=InnoDB
          DEFAULT CHARSET=utf8mb4
          COLLATE=utf8mb4_unicode_ci"
    );
}

function gpsRouteGetColumns(PDO $pdo)
{
    if (!gpsRouteTableExists($pdo)) {
        gpsRouteCreateTable($pdo);
    }

    $stmt = $pdo->query(
        "SELECT COLUMN_NAME, EXTRA
           FROM INFORMATION_SCHEMA.COLUMNS
          WHERE TABLE_SCHEMA = DATABASE()
            AND TABLE_NAME = 'rotas_gps'
          ORDER BY ORDINAL_POSITION"
    );

    $columns = array();

    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
        $name = (string) $row['COLUMN_NAME'];
        $columns[$name] = array(
            'extra' => isset($row['EXTRA']) ? (string) $row['EXTRA'] : ''
        );
    }

    return $columns;
}

function gpsRouteIdIsAutoIncrement(array $columns)
{
    if (!isset($columns['id'])) {
        return false;
    }

    return stripos((string) $columns['id']['extra'], 'auto_increment') !== false;
}

function gpsRouteValidateRequiredColumns(array $columns)
{
    $required = array(
        'id',
        'cpf_responsavel',
        'data_hora',
        'distancia',
        'duracao',
        'rota_json'
    );

    $missing = array();

    foreach ($required as $column) {
        if (!isset($columns[$column])) {
            $missing[] = $column;
        }
    }

    if (!empty($missing)) {
        throw new RuntimeException(
            'A tabela rotas_gps não possui as colunas obrigatórias: '
            . implode(', ', $missing)
        );
    }
}

function gpsRouteInsert(PDO $pdo, array $record)
{
    $columns = gpsRouteGetColumns($pdo);
    gpsRouteValidateRequiredColumns($columns);

    $autoIncrement = gpsRouteIdIsAutoIncrement($columns);
    $manualId = null;
    $lockAcquired = false;

    try {
        if (!$autoIncrement) {
            $lockStmt = $pdo->query("SELECT GET_LOCK('gpsemas_rotas_gps_insert', 8)");
            $lockAcquired = ((int) $lockStmt->fetchColumn()) === 1;

            if (!$lockAcquired) {
                throw new RuntimeException(
                    'Não foi possível reservar um identificador para a nova rota.'
                );
            }

            $maxStmt = $pdo->query(
                'SELECT COALESCE(MAX(`id`), 0) + 1 FROM `rotas_gps`'
            );
            $manualId = (int) $maxStmt->fetchColumn();

            if ($manualId < 1) {
                $manualId = 1;
            }

            $record['id'] = $manualId;
        }

        $insertData = array();

        foreach ($record as $column => $value) {
            if (isset($columns[$column])) {
                $insertData[$column] = $value;
            }
        }

        if (empty($insertData)) {
            throw new RuntimeException('Nenhum campo válido foi preparado para gravação.');
        }

        $columnSql = array();
        $placeholderSql = array();
        $params = array();

        foreach ($insertData as $column => $value) {
            if (!preg_match('/^[a-zA-Z0-9_]+$/', $column)) {
                continue;
            }

            $columnSql[] = '`' . $column . '`';
            $placeholder = ':p_' . $column;
            $placeholderSql[] = $placeholder;
            $params[$placeholder] = $value;
        }

        $sql = 'INSERT INTO `rotas_gps` ('
            . implode(', ', $columnSql)
            . ') VALUES ('
            . implode(', ', $placeholderSql)
            . ')';

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);

        if ($manualId !== null) {
            return $manualId;
        }

        $lastId = (int) $pdo->lastInsertId();

        if ($lastId > 0) {
            return $lastId;
        }

        $fallbackStmt = $pdo->prepare(
            'SELECT `id`
               FROM `rotas_gps`
              WHERE `cpf_responsavel` = :cpf
                AND `data_hora` = :data_hora
              ORDER BY `id` DESC
              LIMIT 1'
        );
        $fallbackStmt->execute(array(
            ':cpf' => isset($record['cpf_responsavel'])
                ? (string) $record['cpf_responsavel']
                : '',
            ':data_hora' => isset($record['data_hora'])
                ? (string) $record['data_hora']
                : ''
        ));

        return (int) $fallbackStmt->fetchColumn();
    } finally {
        if ($lockAcquired) {
            try {
                $pdo->query("SELECT RELEASE_LOCK('gpsemas_rotas_gps_insert')");
            } catch (Throwable $ignored) {
                // O MySQL libera a trava ao encerrar a conexão.
            }
        }
    }
}
