-- Instalação nova: somente banco exclusivo SECOM sem tabelas antigas.
-- Se já houver tabelas em inglês, use scripts/migrate.php após backup.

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

-- D02. Aplicar após 001_base.sql no banco exclusivo SECOM.
CREATE TABLE IF NOT EXISTS demandas (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 protocol VARCHAR(40) UNIQUE NULL,
 request_key CHAR(32) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 creator_id BIGINT UNSIGNED NOT NULL,
 title VARCHAR(180) NOT NULL,
 org VARCHAR(180) NOT NULL,
 requester VARCHAR(150) NOT NULL,
 description TEXT NOT NULL,
 origin VARCHAR(40) NOT NULL,
 has_office TINYINT(1) NOT NULL DEFAULT 0,
 office_ref VARCHAR(120) NULL,
 desired_date DATE NULL,
 place VARCHAR(200) NULL,
 state ENUM('received','planning','capture','delivered','editing','review','revision','approved','scheduled','published','finished','cancelled') NOT NULL DEFAULT 'received',
 planner_id BIGINT UNSIGNED NULL,
 lead_id BIGINT UNSIGNED NULL,
 editor_id BIGINT UNSIGNED NULL,
 brief TEXT NULL,
 scenes TEXT NULL,
 priority ENUM('Normal','Urgente') NOT NULL DEFAULT 'Normal',
 shoot DATE NULL,
 edit_due DATE NULL,
 review_due DATE NULL,
 deadline DATE NULL,
 revision BIGINT UNSIGNED NOT NULL DEFAULT 1,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY uq_demand_request(creator_id,request_key),
 INDEX idx_demand_state(state,id),
 INDEX idx_demand_creator(creator_id,id),
 INDEX idx_demand_shoot(state,shoot),
 INDEX idx_demand_editor(editor_id,state),
 FOREIGN KEY(creator_id) REFERENCES usuarios(id),
 FOREIGN KEY(planner_id) REFERENCES usuarios(id),
 FOREIGN KEY(lead_id) REFERENCES usuarios(id),
 FOREIGN KEY(editor_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS equipes_demanda (
 demand_id BIGINT UNSIGNED NOT NULL,
 user_id BIGINT UNSIGNED NOT NULL,
 assigned_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 completed_at DATETIME NULL,
 PRIMARY KEY(demand_id,user_id),
 INDEX idx_team_user(user_id,demand_id),
 FOREIGN KEY(demand_id) REFERENCES demandas(id),
 FOREIGN KEY(user_id) REFERENCES usuarios(id)
) ENGINE=InnoDB;
CREATE TABLE IF NOT EXISTS historico_demanda (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 demand_id BIGINT UNSIGNED NOT NULL,
 actor_id BIGINT UNSIGNED NOT NULL,
 action VARCHAR(40) NOT NULL,
 from_state VARCHAR(24) NULL,
 to_state VARCHAR(24) NOT NULL,
 details JSON NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 INDEX idx_demand_events(demand_id,id),
 FOREIGN KEY(demand_id) REFERENCES demandas(id),
 FOREIGN KEY(actor_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS indisponibilidades_equipe (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 user_id BIGINT UNSIGNED NOT NULL,
 start_date DATE NOT NULL,
 end_date DATE NOT NULL,
 created_by BIGINT UNSIGNED NOT NULL,
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 removed_at DATETIME NULL,
 removed_by BIGINT UNSIGNED NULL,
 INDEX idx_unavailability(user_id,start_date,end_date,removed_at),
 FOREIGN KEY(user_id) REFERENCES usuarios(id),
 FOREIGN KEY(created_by) REFERENCES usuarios(id),
 FOREIGN KEY(removed_by) REFERENCES usuarios(id),
 CHECK (end_date>=start_date)
) ENGINE=InnoDB;

-- Aplicar após 001 e 002. Sem migração destrutiva.
CREATE TABLE IF NOT EXISTS midias_demanda (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 demand_id BIGINT UNSIGNED NOT NULL, actor_id BIGINT UNSIGNED NOT NULL,
 kind ENUM('clip','version','office') NOT NULL,
 original_name VARCHAR(255) NOT NULL, storage_key CHAR(64) NOT NULL UNIQUE,
 mime VARCHAR(100) NOT NULL, bytes BIGINT UNSIGNED NOT NULL, duration DECIMAL(12,3) NULL,
 note TEXT NULL, status ENUM('available','pending','returned','approved','expired') NOT NULL DEFAULT 'available',
 expires_at DATETIME NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(demand_id) REFERENCES demandas(id), FOREIGN KEY(actor_id) REFERENCES usuarios(id),
 INDEX idx_media_demand(demand_id,kind,id), INDEX idx_media_expiry(expires_at,status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
CREATE TABLE IF NOT EXISTS analises_midia (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, media_id BIGINT UNSIGNED NOT NULL,
 actor_id BIGINT UNSIGNED NOT NULL, decision ENUM('approve','return') NOT NULL,
 note TEXT NOT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
 FOREIGN KEY(media_id) REFERENCES midias_demanda(id), FOREIGN KEY(actor_id) REFERENCES usuarios(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS publicacoes_demanda (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, demand_id BIGINT UNSIGNED NOT NULL,
 media_id BIGINT UNSIGNED NOT NULL, actor_id BIGINT UNSIGNED NOT NULL,
 channel VARCHAR(80) NOT NULL, scheduled_at DATETIME NOT NULL, caption TEXT NOT NULL,
 url VARCHAR(2048) NULL, published_at DATETIME NULL,
 FOREIGN KEY(demand_id) REFERENCES demandas(id), FOREIGN KEY(media_id) REFERENCES midias_demanda(id), FOREIGN KEY(actor_id) REFERENCES usuarios(id),
 INDEX idx_pub_demand(demand_id,scheduled_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
CREATE TABLE IF NOT EXISTS complementacoes_demanda (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,demand_id BIGINT UNSIGNED NOT NULL,actor_id BIGINT UNSIGNED NOT NULL,
 reason TEXT NOT NULL,answer TEXT NULL,status ENUM('pending','capture','completed','rejected') NOT NULL DEFAULT 'pending',
 created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(demand_id) REFERENCES demandas(id),FOREIGN KEY(actor_id) REFERENCES usuarios(id),INDEX(demand_id,status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
