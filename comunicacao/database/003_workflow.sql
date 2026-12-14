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
