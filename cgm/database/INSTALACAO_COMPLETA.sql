-- CGM360: executar no banco exclusivo da CGM. Não apaga dados.
SET NAMES utf8mb4;
CREATE TABLE IF NOT EXISTS users (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    username VARCHAR(190) NOT NULL,
    email VARCHAR(190) NOT NULL,
    name VARCHAR(150) NOT NULL,
    role ENUM('suporte','cgm','secretaria','gestao') NOT NULL DEFAULT 'secretaria',
    org VARCHAR(190) NOT NULL DEFAULT '',
    notes LONGTEXT NULL,
    password_hash VARCHAR(255) NOT NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    must_change_password TINYINT(1) NOT NULL DEFAULT 1,
    failed_attempts INT UNSIGNED NOT NULL DEFAULT 0,
    locked_until DATETIME NULL,
    password_changed_at DATETIME NULL,
    last_login_at DATETIME NULL,
    created_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id), UNIQUE KEY uq_users_username (username), UNIQUE KEY uq_users_email (email), KEY idx_users_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS login_limits (
    key_hash CHAR(64) NOT NULL PRIMARY KEY,
    attempts INT UNSIGNED NOT NULL DEFAULT 0,
    window_start DATETIME NOT NULL,
    blocked_until DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sequences (
    module VARCHAR(40) NOT NULL PRIMARY KEY,
    last_number BIGINT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS records (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    module VARCHAR(40) NOT NULL,
    code VARCHAR(64) NOT NULL,
    payload LONGTEXT CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
    created_by BIGINT UNSIGNED NULL,
    updated_by BIGINT UNSIGNED NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    deleted_at DATETIME NULL,
    version INT UNSIGNED NOT NULL DEFAULT 1,
    PRIMARY KEY (id), UNIQUE KEY uq_module_code (module,code), KEY idx_records_active (module,deleted_at),
    KEY idx_records_created (created_at), CONSTRAINT ck_records_json CHECK (JSON_VALID(payload)),
    CONSTRAINT fk_records_created FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    CONSTRAINT fk_records_updated FOREIGN KEY (updated_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS audit_logs (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, actor_id BIGINT UNSIGNED NULL, event VARCHAR(100) NOT NULL, module VARCHAR(40), record_code VARCHAR(64), ip_hash CHAR(64) NOT NULL, metadata LONGTEXT, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, KEY(actor_id), KEY(created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS attachments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, record_id BIGINT UNSIGNED NOT NULL, filename VARCHAR(255) NOT NULL, stored_name CHAR(64) NOT NULL UNIQUE, mime VARCHAR(100) NOT NULL, size_bytes BIGINT UNSIGNED NOT NULL, sha256 CHAR(64) NOT NULL, created_by BIGINT UNSIGNED NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(record_id) REFERENCES records(id), FOREIGN KEY(created_by) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS user_preferences (user_id BIGINT UNSIGNED PRIMARY KEY, payload LONGTEXT NOT NULL, alerts TINYINT(1) NOT NULL DEFAULT 1, compact TINYINT(1) NOT NULL DEFAULT 0, hints TINYINT(1) NOT NULL DEFAULT 1, FOREIGN KEY(user_id) REFERENCES users(id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS settings (name VARCHAR(100) PRIMARY KEY, value TEXT NOT NULL) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS record_versions (
 record_id BIGINT UNSIGNED NOT NULL, version INT UNSIGNED NOT NULL, payload LONGTEXT NOT NULL, actor_id BIGINT UNSIGNED NOT NULL, created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 PRIMARY KEY(record_id,version), FOREIGN KEY(record_id) REFERENCES records(id), FOREIGN KEY(actor_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- RC2: tabelas de formulários, também aplicável ao banco RC1. Não exclui registros.

SET NAMES utf8mb4;

SET @ddl = IF(EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='users' AND COLUMN_NAME='notes'),'SELECT 1','ALTER TABLE `users` ADD COLUMN `notes` LONGTEXT NULL');

PREPARE cgm_stmt FROM @ddl; EXECUTE cgm_stmt; DEALLOCATE PREPARE cgm_stmt;

SET @ddl = IF(EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='user_preferences' AND COLUMN_NAME='alerts'),'SELECT 1','ALTER TABLE `user_preferences` ADD COLUMN `alerts` TINYINT(1) NOT NULL DEFAULT 1');

PREPARE cgm_stmt FROM @ddl; EXECUTE cgm_stmt; DEALLOCATE PREPARE cgm_stmt;

SET @ddl = IF(EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='user_preferences' AND COLUMN_NAME='compact'),'SELECT 1','ALTER TABLE `user_preferences` ADD COLUMN `compact` TINYINT(1) NOT NULL DEFAULT 0');

PREPARE cgm_stmt FROM @ddl; EXECUTE cgm_stmt; DEALLOCATE PREPARE cgm_stmt;

SET @ddl = IF(EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='user_preferences' AND COLUMN_NAME='hints'),'SELECT 1','ALTER TABLE `user_preferences` ADD COLUMN `hints` TINYINT(1) NOT NULL DEFAULT 1');

PREPARE cgm_stmt FROM @ddl; EXECUTE cgm_stmt; DEALLOCATE PREPARE cgm_stmt;

CREATE TABLE IF NOT EXISTS `cgm_secretarias` (
  `record_id` BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  `name` VARCHAR(190) NULL,
  `person` VARCHAR(1000) NULL,
  `email` VARCHAR(190) NULL,
  `status` VARCHAR(190) NULL,
  `notes` LONGTEXT NULL,
  FOREIGN KEY (`record_id`) REFERENCES records(id) ON DELETE RESTRICT
  ,UNIQUE KEY uq_secretaria_nome (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cgm_secretarias` (`record_id`, `name`, `person`, `email`, `status`, `notes`) SELECT r.id, NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.name')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.person')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.email')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.status')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.notes')), 'null') FROM records r LEFT JOIN `cgm_secretarias` d ON d.record_id=r.id WHERE r.module='secretarias' AND d.record_id IS NULL;

CREATE TABLE IF NOT EXISTS `cgm_processos` (
  `record_id` BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  `subject` VARCHAR(1000) NULL,
  `org` VARCHAR(190) NULL,
  `type` VARCHAR(190) NULL,
  `due` DATE NULL,
  `status` VARCHAR(190) NULL,
  `notes` LONGTEXT NULL,
  FOREIGN KEY (`record_id`) REFERENCES records(id) ON DELETE RESTRICT,
  KEY idx_org (`org`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cgm_processos` (`record_id`, `subject`, `org`, `type`, `due`, `status`, `notes`) SELECT r.id, NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.subject')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.org')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.type')), 'null'), NULLIF(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.due')), 'null'), ''), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.status')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.notes')), 'null') FROM records r LEFT JOIN `cgm_processos` d ON d.record_id=r.id WHERE r.module='processos' AND d.record_id IS NULL;

CREATE TABLE IF NOT EXISTS `cgm_controle` (
  `record_id` BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  `subject` VARCHAR(1000) NULL,
  `org` VARCHAR(190) NULL,
  `model` VARCHAR(1000) NULL,
  `person` VARCHAR(1000) NULL,
  `status` VARCHAR(190) NULL,
  `notes` LONGTEXT NULL,
  FOREIGN KEY (`record_id`) REFERENCES records(id) ON DELETE RESTRICT,
  KEY idx_org (`org`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cgm_controle` (`record_id`, `subject`, `org`, `model`, `person`, `status`, `notes`) SELECT r.id, NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.subject')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.org')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.model')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.person')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.status')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.notes')), 'null') FROM records r LEFT JOIN `cgm_controle` d ON d.record_id=r.id WHERE r.module='controle' AND d.record_id IS NULL;

CREATE TABLE IF NOT EXISTS `cgm_checklists` (
  `record_id` BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  `name` VARCHAR(1000) NULL,
  `version` VARCHAR(1000) NULL,
  `items` BIGINT UNSIGNED NULL,
  `date` DATE NULL,
  `status` VARCHAR(190) NULL,
  `notes` LONGTEXT NULL,
  FOREIGN KEY (`record_id`) REFERENCES records(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cgm_checklists` (`record_id`, `name`, `version`, `items`, `date`, `status`, `notes`) SELECT r.id, NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.name')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.version')), 'null'), NULLIF(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.items')), 'null'), ''), NULLIF(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.date')), 'null'), ''), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.status')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.notes')), 'null') FROM records r LEFT JOIN `cgm_checklists` d ON d.record_id=r.id WHERE r.module='checklists' AND d.record_id IS NULL;

CREATE TABLE IF NOT EXISTS `cgm_pareceres` (
  `record_id` BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  `subject` VARCHAR(1000) NULL,
  `org` VARCHAR(190) NULL,
  `person` VARCHAR(1000) NULL,
  `date` DATE NULL,
  `status` VARCHAR(190) NULL,
  `notes` LONGTEXT NULL,
  FOREIGN KEY (`record_id`) REFERENCES records(id) ON DELETE RESTRICT,
  KEY idx_org (`org`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cgm_pareceres` (`record_id`, `subject`, `org`, `person`, `date`, `status`, `notes`) SELECT r.id, NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.subject')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.org')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.person')), 'null'), NULLIF(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.date')), 'null'), ''), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.status')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.notes')), 'null') FROM records r LEFT JOIN `cgm_pareceres` d ON d.record_id=r.id WHERE r.module='pareceres' AND d.record_id IS NULL;

CREATE TABLE IF NOT EXISTS `cgm_auditorias` (
  `record_id` BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  `subject` VARCHAR(1000) NULL,
  `org` VARCHAR(190) NULL,
  `person` VARCHAR(1000) NULL,
  `due` DATE NULL,
  `status` VARCHAR(190) NULL,
  `notes` LONGTEXT NULL,
  FOREIGN KEY (`record_id`) REFERENCES records(id) ON DELETE RESTRICT,
  KEY idx_org (`org`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cgm_auditorias` (`record_id`, `subject`, `org`, `person`, `due`, `status`, `notes`) SELECT r.id, NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.subject')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.org')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.person')), 'null'), NULLIF(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.due')), 'null'), ''), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.status')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.notes')), 'null') FROM records r LEFT JOIN `cgm_auditorias` d ON d.record_id=r.id WHERE r.module='auditorias' AND d.record_id IS NULL;

CREATE TABLE IF NOT EXISTS `cgm_plano` (
  `record_id` BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  `subject` VARCHAR(1000) NULL,
  `org` VARCHAR(190) NULL,
  `priority` VARCHAR(190) NULL,
  `due` DATE NULL,
  `status` VARCHAR(190) NULL,
  `notes` LONGTEXT NULL,
  FOREIGN KEY (`record_id`) REFERENCES records(id) ON DELETE RESTRICT,
  KEY idx_org (`org`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cgm_plano` (`record_id`, `subject`, `org`, `priority`, `due`, `status`, `notes`) SELECT r.id, NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.subject')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.org')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.priority')), 'null'), NULLIF(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.due')), 'null'), ''), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.status')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.notes')), 'null') FROM records r LEFT JOIN `cgm_plano` d ON d.record_id=r.id WHERE r.module='plano' AND d.record_id IS NULL;

CREATE TABLE IF NOT EXISTS `cgm_achados` (
  `record_id` BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  `subject` VARCHAR(1000) NULL,
  `org` VARCHAR(190) NULL,
  `priority` VARCHAR(190) NULL,
  `audit` VARCHAR(1000) NULL,
  `status` VARCHAR(190) NULL,
  `notes` LONGTEXT NULL,
  `ach0` LONGTEXT NULL,
  `ach1` LONGTEXT NULL,
  `ach2` LONGTEXT NULL,
  `ach3` LONGTEXT NULL,
  FOREIGN KEY (`record_id`) REFERENCES records(id) ON DELETE RESTRICT,
  KEY idx_org (`org`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cgm_achados` (`record_id`, `subject`, `org`, `priority`, `audit`, `status`, `notes`, `ach0`, `ach1`, `ach2`, `ach3`) SELECT r.id, NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.subject')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.org')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.priority')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.audit')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.status')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.notes')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.ach0')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.ach1')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.ach2')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.ach3')), 'null') FROM records r LEFT JOIN `cgm_achados` d ON d.record_id=r.id WHERE r.module='achados' AND d.record_id IS NULL;

CREATE TABLE IF NOT EXISTS `cgm_fiscalizacoes` (
  `record_id` BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  `subject` VARCHAR(1000) NULL,
  `org` VARCHAR(190) NULL,
  `location` VARCHAR(1000) NULL,
  `date` DATE NULL,
  `status` VARCHAR(190) NULL,
  `notes` LONGTEXT NULL,
  FOREIGN KEY (`record_id`) REFERENCES records(id) ON DELETE RESTRICT,
  KEY idx_org (`org`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cgm_fiscalizacoes` (`record_id`, `subject`, `org`, `location`, `date`, `status`, `notes`) SELECT r.id, NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.subject')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.org')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.location')), 'null'), NULLIF(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.date')), 'null'), ''), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.status')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.notes')), 'null') FROM records r LEFT JOIN `cgm_fiscalizacoes` d ON d.record_id=r.id WHERE r.module='fiscalizacoes' AND d.record_id IS NULL;

CREATE TABLE IF NOT EXISTS `cgm_licitacoes` (
  `record_id` BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  `subject` VARCHAR(1000) NULL,
  `org` VARCHAR(190) NULL,
  `type` VARCHAR(190) NULL,
  `value` DECIMAL(15,2) NULL,
  `status` VARCHAR(190) NULL,
  `notes` LONGTEXT NULL,
  FOREIGN KEY (`record_id`) REFERENCES records(id) ON DELETE RESTRICT,
  KEY idx_org (`org`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cgm_licitacoes` (`record_id`, `subject`, `org`, `type`, `value`, `status`, `notes`) SELECT r.id, NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.subject')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.org')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.type')), 'null'), NULLIF(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.value')), 'null'), ''), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.status')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.notes')), 'null') FROM records r LEFT JOIN `cgm_licitacoes` d ON d.record_id=r.id WHERE r.module='licitacoes' AND d.record_id IS NULL;

CREATE TABLE IF NOT EXISTS `cgm_contratos` (
  `record_id` BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  `subject` VARCHAR(1000) NULL,
  `org` VARCHAR(190) NULL,
  `supplier` VARCHAR(1000) NULL,
  `value` DECIMAL(15,2) NULL,
  `due` DATE NULL,
  `status` VARCHAR(190) NULL,
  `notes` LONGTEXT NULL,
  FOREIGN KEY (`record_id`) REFERENCES records(id) ON DELETE RESTRICT,
  KEY idx_org (`org`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cgm_contratos` (`record_id`, `subject`, `org`, `supplier`, `value`, `due`, `status`, `notes`) SELECT r.id, NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.subject')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.org')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.supplier')), 'null'), NULLIF(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.value')), 'null'), ''), NULLIF(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.due')), 'null'), ''), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.status')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.notes')), 'null') FROM records r LEFT JOIN `cgm_contratos` d ON d.record_id=r.id WHERE r.module='contratos' AND d.record_id IS NULL;

CREATE TABLE IF NOT EXISTS `cgm_aditivos` (
  `record_id` BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  `contract` VARCHAR(1000) NULL,
  `subject` VARCHAR(1000) NULL,
  `org` VARCHAR(190) NULL,
  `value` DECIMAL(15,2) NULL,
  `date` DATE NULL,
  `status` VARCHAR(190) NULL,
  `notes` LONGTEXT NULL,
  FOREIGN KEY (`record_id`) REFERENCES records(id) ON DELETE RESTRICT,
  KEY idx_org (`org`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cgm_aditivos` (`record_id`, `contract`, `subject`, `org`, `value`, `date`, `status`, `notes`) SELECT r.id, NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.contract')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.subject')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.org')), 'null'), NULLIF(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.value')), 'null'), ''), NULLIF(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.date')), 'null'), ''), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.status')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.notes')), 'null') FROM records r LEFT JOIN `cgm_aditivos` d ON d.record_id=r.id WHERE r.module='aditivos' AND d.record_id IS NULL;

CREATE TABLE IF NOT EXISTS `cgm_fornecedores` (
  `record_id` BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  `name` VARCHAR(1000) NULL,
  `type` VARCHAR(190) NULL,
  `email` VARCHAR(190) NULL,
  `status` VARCHAR(190) NULL,
  `notes` LONGTEXT NULL,
  FOREIGN KEY (`record_id`) REFERENCES records(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cgm_fornecedores` (`record_id`, `name`, `type`, `email`, `status`, `notes`) SELECT r.id, NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.name')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.type')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.email')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.status')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.notes')), 'null') FROM records r LEFT JOIN `cgm_fornecedores` d ON d.record_id=r.id WHERE r.module='fornecedores' AND d.record_id IS NULL;

CREATE TABLE IF NOT EXISTS `cgm_despesas` (
  `record_id` BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  `subject` VARCHAR(1000) NULL,
  `org` VARCHAR(190) NULL,
  `supplier` VARCHAR(1000) NULL,
  `type` VARCHAR(190) NULL,
  `value` DECIMAL(15,2) NULL,
  `date` DATE NULL,
  `status` VARCHAR(190) NULL,
  `notes` LONGTEXT NULL,
  FOREIGN KEY (`record_id`) REFERENCES records(id) ON DELETE RESTRICT,
  KEY idx_org (`org`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cgm_despesas` (`record_id`, `subject`, `org`, `supplier`, `type`, `value`, `date`, `status`, `notes`) SELECT r.id, NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.subject')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.org')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.supplier')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.type')), 'null'), NULLIF(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.value')), 'null'), ''), NULLIF(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.date')), 'null'), ''), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.status')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.notes')), 'null') FROM records r LEFT JOIN `cgm_despesas` d ON d.record_id=r.id WHERE r.module='despesas' AND d.record_id IS NULL;

CREATE TABLE IF NOT EXISTS `cgm_orcamento` (
  `record_id` BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  `org` VARCHAR(190) NULL,
  `budget` DECIMAL(15,2) NULL,
  `committed` DECIMAL(15,2) NULL,
  `settled` DECIMAL(15,2) NULL,
  `paid` DECIMAL(15,2) NULL,
  `status` VARCHAR(190) NULL,
  `notes` LONGTEXT NULL,
  FOREIGN KEY (`record_id`) REFERENCES records(id) ON DELETE RESTRICT,
  KEY idx_org (`org`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cgm_orcamento` (`record_id`, `org`, `budget`, `committed`, `settled`, `paid`, `status`, `notes`) SELECT r.id, NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.org')), 'null'), NULLIF(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.budget')), 'null'), ''), NULLIF(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.committed')), 'null'), ''), NULLIF(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.settled')), 'null'), ''), NULLIF(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.paid')), 'null'), ''), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.status')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.notes')), 'null') FROM records r LEFT JOIN `cgm_orcamento` d ON d.record_id=r.id WHERE r.module='orcamento' AND d.record_id IS NULL;

CREATE TABLE IF NOT EXISTS `cgm_pessoal` (
  `record_id` BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  `subject` VARCHAR(1000) NULL,
  `org` VARCHAR(190) NULL,
  `type` VARCHAR(190) NULL,
  `date` DATE NULL,
  `status` VARCHAR(190) NULL,
  `notes` LONGTEXT NULL,
  FOREIGN KEY (`record_id`) REFERENCES records(id) ON DELETE RESTRICT,
  KEY idx_org (`org`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cgm_pessoal` (`record_id`, `subject`, `org`, `type`, `date`, `status`, `notes`) SELECT r.id, NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.subject')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.org')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.type')), 'null'), NULLIF(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.date')), 'null'), ''), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.status')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.notes')), 'null') FROM records r LEFT JOIN `cgm_pessoal` d ON d.record_id=r.id WHERE r.module='pessoal' AND d.record_id IS NULL;

CREATE TABLE IF NOT EXISTS `cgm_patrimonio` (
  `record_id` BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  `subject` VARCHAR(1000) NULL,
  `org` VARCHAR(190) NULL,
  `items` BIGINT UNSIGNED NULL,
  `date` DATE NULL,
  `status` VARCHAR(190) NULL,
  `notes` LONGTEXT NULL,
  FOREIGN KEY (`record_id`) REFERENCES records(id) ON DELETE RESTRICT,
  KEY idx_org (`org`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cgm_patrimonio` (`record_id`, `subject`, `org`, `items`, `date`, `status`, `notes`) SELECT r.id, NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.subject')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.org')), 'null'), NULLIF(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.items')), 'null'), ''), NULLIF(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.date')), 'null'), ''), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.status')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.notes')), 'null') FROM records r LEFT JOIN `cgm_patrimonio` d ON d.record_id=r.id WHERE r.module='patrimonio' AND d.record_id IS NULL;

CREATE TABLE IF NOT EXISTS `cgm_notificacoes` (
  `record_id` BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  `subject` VARCHAR(1000) NULL,
  `org` VARCHAR(190) NULL,
  `type` VARCHAR(190) NULL,
  `due` DATE NULL,
  `status` VARCHAR(190) NULL,
  `notes` LONGTEXT NULL,
  FOREIGN KEY (`record_id`) REFERENCES records(id) ON DELETE RESTRICT,
  KEY idx_org (`org`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cgm_notificacoes` (`record_id`, `subject`, `org`, `type`, `due`, `status`, `notes`) SELECT r.id, NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.subject')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.org')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.type')), 'null'), NULLIF(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.due')), 'null'), ''), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.status')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.notes')), 'null') FROM records r LEFT JOIN `cgm_notificacoes` d ON d.record_id=r.id WHERE r.module='notificacoes' AND d.record_id IS NULL;

CREATE TABLE IF NOT EXISTS `cgm_recomendacoes` (
  `record_id` BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  `subject` VARCHAR(1000) NULL,
  `org` VARCHAR(190) NULL,
  `person` VARCHAR(1000) NULL,
  `due` DATE NULL,
  `status` VARCHAR(190) NULL,
  `notes` LONGTEXT NULL,
  FOREIGN KEY (`record_id`) REFERENCES records(id) ON DELETE RESTRICT,
  KEY idx_org (`org`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cgm_recomendacoes` (`record_id`, `subject`, `org`, `person`, `due`, `status`, `notes`) SELECT r.id, NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.subject')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.org')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.person')), 'null'), NULLIF(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.due')), 'null'), ''), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.status')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.notes')), 'null') FROM records r LEFT JOIN `cgm_recomendacoes` d ON d.record_id=r.id WHERE r.module='recomendacoes' AND d.record_id IS NULL;

CREATE TABLE IF NOT EXISTS `cgm_planosacao` (
  `record_id` BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  `subject` VARCHAR(1000) NULL,
  `org` VARCHAR(190) NULL,
  `person` VARCHAR(1000) NULL,
  `due` DATE NULL,
  `status` VARCHAR(190) NULL,
  `notes` LONGTEXT NULL,
  FOREIGN KEY (`record_id`) REFERENCES records(id) ON DELETE RESTRICT,
  KEY idx_org (`org`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cgm_planosacao` (`record_id`, `subject`, `org`, `person`, `due`, `status`, `notes`) SELECT r.id, NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.subject')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.org')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.person')), 'null'), NULLIF(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.due')), 'null'), ''), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.status')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.notes')), 'null') FROM records r LEFT JOIN `cgm_planosacao` d ON d.record_id=r.id WHERE r.module='planosacao' AND d.record_id IS NULL;

CREATE TABLE IF NOT EXISTS `cgm_riscos` (
  `record_id` BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  `subject` VARCHAR(1000) NULL,
  `org` VARCHAR(190) NULL,
  `prob` BIGINT UNSIGNED NULL,
  `impact` BIGINT UNSIGNED NULL,
  `treatment` VARCHAR(1000) NULL,
  `status` VARCHAR(190) NULL,
  `notes` LONGTEXT NULL,
  FOREIGN KEY (`record_id`) REFERENCES records(id) ON DELETE RESTRICT,
  KEY idx_org (`org`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cgm_riscos` (`record_id`, `subject`, `org`, `prob`, `impact`, `treatment`, `status`, `notes`) SELECT r.id, NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.subject')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.org')), 'null'), NULLIF(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.prob')), 'null'), ''), NULLIF(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.impact')), 'null'), ''), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.treatment')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.status')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.notes')), 'null') FROM records r LEFT JOIN `cgm_riscos` d ON d.record_id=r.id WHERE r.module='riscos' AND d.record_id IS NULL;

CREATE TABLE IF NOT EXISTS `cgm_tce` (
  `record_id` BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  `subject` VARCHAR(1000) NULL,
  `org` VARCHAR(190) NULL,
  `external` VARCHAR(1000) NULL,
  `due` DATE NULL,
  `status` VARCHAR(190) NULL,
  `notes` LONGTEXT NULL,
  FOREIGN KEY (`record_id`) REFERENCES records(id) ON DELETE RESTRICT,
  KEY idx_org (`org`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cgm_tce` (`record_id`, `subject`, `org`, `external`, `due`, `status`, `notes`) SELECT r.id, NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.subject')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.org')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.external')), 'null'), NULLIF(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.due')), 'null'), ''), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.status')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.notes')), 'null') FROM records r LEFT JOIN `cgm_tce` d ON d.record_id=r.id WHERE r.module='tce' AND d.record_id IS NULL;

CREATE TABLE IF NOT EXISTS `cgm_prestacao` (
  `record_id` BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  `subject` VARCHAR(1000) NULL,
  `org` VARCHAR(190) NULL,
  `period` VARCHAR(1000) NULL,
  `due` DATE NULL,
  `status` VARCHAR(190) NULL,
  `notes` LONGTEXT NULL,
  FOREIGN KEY (`record_id`) REFERENCES records(id) ON DELETE RESTRICT,
  KEY idx_org (`org`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cgm_prestacao` (`record_id`, `subject`, `org`, `period`, `due`, `status`, `notes`) SELECT r.id, NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.subject')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.org')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.period')), 'null'), NULLIF(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.due')), 'null'), ''), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.status')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.notes')), 'null') FROM records r LEFT JOIN `cgm_prestacao` d ON d.record_id=r.id WHERE r.module='prestacao' AND d.record_id IS NULL;

CREATE TABLE IF NOT EXISTS `cgm_ouvidoria` (
  `record_id` BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  `subject` VARCHAR(1000) NULL,
  `org` VARCHAR(190) NULL,
  `type` VARCHAR(190) NULL,
  `due` DATE NULL,
  `status` VARCHAR(190) NULL,
  `notes` LONGTEXT NULL,
  FOREIGN KEY (`record_id`) REFERENCES records(id) ON DELETE RESTRICT,
  KEY idx_org (`org`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cgm_ouvidoria` (`record_id`, `subject`, `org`, `type`, `due`, `status`, `notes`) SELECT r.id, NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.subject')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.org')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.type')), 'null'), NULLIF(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.due')), 'null'), ''), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.status')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.notes')), 'null') FROM records r LEFT JOIN `cgm_ouvidoria` d ON d.record_id=r.id WHERE r.module='ouvidoria' AND d.record_id IS NULL;

CREATE TABLE IF NOT EXISTS `cgm_documentos` (
  `record_id` BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  `subject` VARCHAR(1000) NULL,
  `org` VARCHAR(190) NULL,
  `type` VARCHAR(190) NULL,
  `date` DATE NULL,
  `status` VARCHAR(190) NULL,
  `notes` LONGTEXT NULL,
  FOREIGN KEY (`record_id`) REFERENCES records(id) ON DELETE RESTRICT,
  KEY idx_org (`org`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cgm_documentos` (`record_id`, `subject`, `org`, `type`, `date`, `status`, `notes`) SELECT r.id, NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.subject')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.org')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.type')), 'null'), NULLIF(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.date')), 'null'), ''), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.status')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.notes')), 'null') FROM records r LEFT JOIN `cgm_documentos` d ON d.record_id=r.id WHERE r.module='documentos' AND d.record_id IS NULL;

CREATE TABLE IF NOT EXISTS `cgm_modelos` (
  `record_id` BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  `name` VARCHAR(1000) NULL,
  `type` VARCHAR(190) NULL,
  `version` VARCHAR(1000) NULL,
  `status` VARCHAR(190) NULL,
  `notes` LONGTEXT NULL,
  FOREIGN KEY (`record_id`) REFERENCES records(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cgm_modelos` (`record_id`, `name`, `type`, `version`, `status`, `notes`) SELECT r.id, NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.name')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.type')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.version')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.status')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.notes')), 'null') FROM records r LEFT JOIN `cgm_modelos` d ON d.record_id=r.id WHERE r.module='modelos' AND d.record_id IS NULL;

CREATE TABLE IF NOT EXISTS `cgm_departamentos` (
  `record_id` BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  `name` VARCHAR(1000) NULL,
  `org` VARCHAR(190) NULL,
  `person` VARCHAR(1000) NULL,
  `status` VARCHAR(190) NULL,
  `notes` LONGTEXT NULL,
  FOREIGN KEY (`record_id`) REFERENCES records(id) ON DELETE RESTRICT,
  KEY idx_org (`org`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cgm_departamentos` (`record_id`, `name`, `org`, `person`, `status`, `notes`) SELECT r.id, NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.name')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.org')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.person')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.status')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.notes')), 'null') FROM records r LEFT JOIN `cgm_departamentos` d ON d.record_id=r.id WHERE r.module='departamentos' AND d.record_id IS NULL;

CREATE TABLE IF NOT EXISTS `cgm_fluxos` (
  `record_id` BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  `name` VARCHAR(1000) NULL,
  `version` VARCHAR(1000) NULL,
  `items` BIGINT UNSIGNED NULL,
  `status` VARCHAR(190) NULL,
  `notes` LONGTEXT NULL,
  FOREIGN KEY (`record_id`) REFERENCES records(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cgm_fluxos` (`record_id`, `name`, `version`, `items`, `status`, `notes`) SELECT r.id, NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.name')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.version')), 'null'), NULLIF(NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.items')), 'null'), ''), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.status')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.notes')), 'null') FROM records r LEFT JOIN `cgm_fluxos` d ON d.record_id=r.id WHERE r.module='fluxos' AND d.record_id IS NULL;

CREATE TABLE IF NOT EXISTS `cgm_backups` (
  `record_id` BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  `name` VARCHAR(1000) NULL,
  `size` VARCHAR(1000) NULL,
  `date` VARCHAR(1000) NULL,
  `status` VARCHAR(190) NULL,
  `notes` LONGTEXT NULL,
  FOREIGN KEY (`record_id`) REFERENCES records(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cgm_backups` (`record_id`, `name`, `size`, `date`, `status`, `notes`) SELECT r.id, NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.name')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.size')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.date')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.status')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.notes')), 'null') FROM records r LEFT JOIN `cgm_backups` d ON d.record_id=r.id WHERE r.module='backups' AND d.record_id IS NULL;

CREATE TABLE IF NOT EXISTS `cgm_integracoes` (
  `record_id` BIGINT UNSIGNED NOT NULL PRIMARY KEY,
  `name` VARCHAR(1000) NULL,
  `scope` VARCHAR(1000) NULL,
  `type` VARCHAR(190) NULL,
  `status` VARCHAR(190) NULL,
  `notes` LONGTEXT NULL,
  FOREIGN KEY (`record_id`) REFERENCES records(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `cgm_integracoes` (`record_id`, `name`, `scope`, `type`, `status`, `notes`) SELECT r.id, NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.name')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.scope')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.type')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.status')), 'null'), NULLIF(JSON_UNQUOTE(JSON_EXTRACT(r.payload, '$.notes')), 'null') FROM records r LEFT JOIN `cgm_integracoes` d ON d.record_id=r.id WHERE r.module='integracoes' AND d.record_id IS NULL;

CREATE TABLE IF NOT EXISTS record_history (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, record_id BIGINT UNSIGNED NOT NULL, actor_id BIGINT UNSIGNED NULL, action TEXT NOT NULL, actor_name VARCHAR(150) NOT NULL, occurred_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(record_id) REFERENCES records(id), FOREIGN KEY(actor_id) REFERENCES users(id) ON DELETE SET NULL, KEY(record_id,id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS checklist_items (
 id INT UNSIGNED PRIMARY KEY, label VARCHAR(500) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS checklist_responses (
 record_id BIGINT UNSIGNED NOT NULL, item_id INT UNSIGNED NOT NULL, answer ENUM('','Conforme','Pendente','Não aplicável') NOT NULL DEFAULT '', actor_id BIGINT UNSIGNED NOT NULL, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 PRIMARY KEY(record_id,item_id), FOREIGN KEY(record_id) REFERENCES records(id), FOREIGN KEY(item_id) REFERENCES checklist_items(id), FOREIGN KEY(actor_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS cgm_profiles (
 role_key VARCHAR(20) PRIMARY KEY, name VARCHAR(150) NOT NULL, scope VARCHAR(190) NOT NULL, description TEXT NOT NULL, status VARCHAR(30) NOT NULL DEFAULT 'Ativo'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO checklist_items(id,label) VALUES(0,'Documento de formalização da demanda');

INSERT IGNORE INTO checklist_items(id,label) VALUES(1,'Termo de referência ou documento equivalente');

INSERT IGNORE INTO checklist_items(id,label) VALUES(2,'Pesquisa de preços');

INSERT IGNORE INTO checklist_items(id,label) VALUES(3,'Justificativa da contratação');

INSERT IGNORE INTO checklist_items(id,label) VALUES(4,'Disponibilidade orçamentária');

INSERT IGNORE INTO checklist_items(id,label) VALUES(5,'Autorização da autoridade competente');

INSERT IGNORE INTO checklist_items(id,label) VALUES(6,'Documentação do fornecedor');

INSERT IGNORE INTO checklist_items(id,label) VALUES(7,'Parecer jurídico, quando exigível');

INSERT IGNORE INTO checklist_items(id,label) VALUES(8,'Instrumento contratual, quando aplicável');

INSERT IGNORE INTO checklist_items(id,label) VALUES(9,'Comprovantes de publicidade exigidos');

INSERT IGNORE INTO cgm_profiles(role_key,name,scope,description) VALUES('cgm','Controladoria','Controladoria Geral','Análise e controle interno');

INSERT IGNORE INTO cgm_profiles(role_key,name,scope,description) VALUES('secretaria','Secretaria','Secretaria vinculada','Processos e respostas');

INSERT IGNORE INTO cgm_profiles(role_key,name,scope,description) VALUES('gestao','Gestão municipal','Gabinete • Visão gerencial','Indicadores consolidados');

INSERT IGNORE INTO cgm_profiles(role_key,name,scope,description) VALUES('suporte','Suporte técnico','Administração técnica','Configurações e manutenção');

UPDATE user_preferences SET alerts=COALESCE(JSON_UNQUOTE(JSON_EXTRACT(payload,'$.alerts'))='true',1), compact=COALESCE(JSON_UNQUOTE(JSON_EXTRACT(payload,'$.compact'))='true',0), hints=COALESCE(JSON_UNQUOTE(JSON_EXTRACT(payload,'$.hints'))='true',1) WHERE JSON_VALID(payload) AND NOT EXISTS(SELECT 1 FROM settings WHERE name='rc2_preferences_migrated');

INSERT IGNORE INTO settings(name,value) VALUES('rc2_preferences_migrated','1');

-- Primeiro acesso: senha temporária em PRIMEIRO_ACESSO.txt (fora do public).
SET NAMES utf8mb4;
INSERT INTO users(username,email,name,role,org,password_hash,active,must_change_password) SELECT 'suporte','suporte@cgm.local','Suporte CGM','suporte','Controladoria Geral','$argon2id$v=19$m=65536,t=4,p=1$Vk1uVFg5UHM4dVdiakdETQ$Sf/EkNjNENouZAyEBAFPjISN6MhsTYrNCDJ35vj0f8o',1,1 WHERE NOT EXISTS (SELECT 1 FROM users WHERE role='suporte');
INSERT IGNORE INTO records(module,code,payload) SELECT 'secretarias','SEC-001','{}' WHERE NOT EXISTS (SELECT 1 FROM cgm_secretarias WHERE name='Controladoria Geral');
INSERT IGNORE INTO cgm_secretarias(record_id,name,person,email,status,notes) SELECT id,'Controladoria Geral','','','Ativo','' FROM records WHERE module='secretarias' AND code='SEC-001' AND NOT EXISTS (SELECT 1 FROM cgm_secretarias WHERE name='Controladoria Geral');
INSERT INTO sequences(module,last_number) VALUES('secretarias',1) ON DUPLICATE KEY UPDATE last_number=GREATEST(last_number,1);
