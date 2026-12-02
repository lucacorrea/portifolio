-- Primeiro acesso: senha temporária em PRIMEIRO_ACESSO.txt (fora do public).
SET NAMES utf8mb4;
INSERT INTO users(username,email,name,role,org,password_hash,active,must_change_password) SELECT 'suporte','suporte@cgm.local','Suporte CGM','suporte','Controladoria Geral','$argon2id$v=19$m=65536,t=4,p=1$Vk1uVFg5UHM4dVdiakdETQ$Sf/EkNjNENouZAyEBAFPjISN6MhsTYrNCDJ35vj0f8o',1,1 WHERE NOT EXISTS (SELECT 1 FROM users WHERE role='suporte');
INSERT IGNORE INTO records(module,code,payload) SELECT 'secretarias','SEC-001','{}' WHERE NOT EXISTS (SELECT 1 FROM cgm_secretarias WHERE name='Controladoria Geral');
INSERT IGNORE INTO cgm_secretarias(record_id,name,person,email,status,notes) SELECT id,'Controladoria Geral','','','Ativo','' FROM records WHERE module='secretarias' AND code='SEC-001' AND NOT EXISTS (SELECT 1 FROM cgm_secretarias WHERE name='Controladoria Geral');
INSERT INTO sequences(module,last_number) VALUES('secretarias',1) ON DUPLICATE KEY UPDATE last_number=GREATEST(last_number,1);
