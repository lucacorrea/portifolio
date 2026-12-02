-- Selecione o banco exclusivo CGM antes de executar.
SHOW TABLES;
SELECT id, username, email, name, role, active, must_change_password FROM users;
SELECT module, COUNT(*) AS total FROM records GROUP BY module;
