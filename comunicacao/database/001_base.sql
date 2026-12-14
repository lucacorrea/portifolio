-- SECOM D01. Execute em banco NOVO e dedicado, previamente selecionado.
-- MySQL 8.0+ / InnoDB, sem DROP e sem usuário ou senha padrão.
CREATE TABLE IF NOT EXISTS perfis (
 code VARCHAR(24) PRIMARY KEY,
 label VARCHAR(80) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
INSERT INTO perfis(code,label) VALUES
 ('recepcao','Recepção'),('admin','Admin'),('influencer','Influencer'),
 ('editor_video','Editor de vídeo'),('secretario','Secretário'),
 ('social_media','Social Media'),('diretor','Diretor'),('suporte','Suporte técnico')
 ON DUPLICATE KEY UPDATE label=VALUES(label);
CREATE TABLE IF NOT EXISTS usuarios (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 name VARCHAR(150) NOT NULL,
 email VARCHAR(254) NOT NULL UNIQUE,
 password_hash VARCHAR(255) NOT NULL,
 role_code VARCHAR(24) NOT NULL,
 active TINYINT(1) NOT NULL DEFAULT 1,
 must_change_password TINYINT(1) NOT NULL DEFAULT 1,
 auth_version BIGINT UNSIGNED NOT NULL DEFAULT 1,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 last_login_at DATETIME NULL,
 CONSTRAINT fk_users_role FOREIGN KEY (role_code) REFERENCES perfis(code),
 INDEX idx_users_role_active(role_code,active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS limites_login (
 bucket CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 attempts INT UNSIGNED NOT NULL DEFAULT 0,
 window_until DATETIME NOT NULL,
 INDEX idx_login_limits_expiry(window_until)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS eventos_auditoria (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 actor_id BIGINT UNSIGNED NULL,
 target_user_id BIGINT UNSIGNED NULL,
 action VARCHAR(60) NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 CONSTRAINT fk_audit_actor FOREIGN KEY(actor_id) REFERENCES usuarios(id),
 CONSTRAINT fk_audit_target FOREIGN KEY(target_user_id) REFERENCES usuarios(id),
 INDEX idx_audit_created(created_at,id),
 INDEX idx_audit_actor(actor_id,created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
