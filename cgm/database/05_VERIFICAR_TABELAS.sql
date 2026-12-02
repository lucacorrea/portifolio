SHOW TABLES;
SELECT id,username,email,name,role,active,must_change_password FROM users;
SELECT 'secretarias' AS modulo, COUNT(*) AS total FROM cgm_secretarias
UNION ALL
SELECT 'processos' AS modulo, COUNT(*) AS total FROM cgm_processos
UNION ALL
SELECT 'controle' AS modulo, COUNT(*) AS total FROM cgm_controle
UNION ALL
SELECT 'checklists' AS modulo, COUNT(*) AS total FROM cgm_checklists
UNION ALL
SELECT 'pareceres' AS modulo, COUNT(*) AS total FROM cgm_pareceres
UNION ALL
SELECT 'auditorias' AS modulo, COUNT(*) AS total FROM cgm_auditorias
UNION ALL
SELECT 'plano' AS modulo, COUNT(*) AS total FROM cgm_plano
UNION ALL
SELECT 'achados' AS modulo, COUNT(*) AS total FROM cgm_achados
UNION ALL
SELECT 'fiscalizacoes' AS modulo, COUNT(*) AS total FROM cgm_fiscalizacoes
UNION ALL
SELECT 'licitacoes' AS modulo, COUNT(*) AS total FROM cgm_licitacoes
UNION ALL
SELECT 'contratos' AS modulo, COUNT(*) AS total FROM cgm_contratos
UNION ALL
SELECT 'aditivos' AS modulo, COUNT(*) AS total FROM cgm_aditivos
UNION ALL
SELECT 'fornecedores' AS modulo, COUNT(*) AS total FROM cgm_fornecedores
UNION ALL
SELECT 'despesas' AS modulo, COUNT(*) AS total FROM cgm_despesas
UNION ALL
SELECT 'orcamento' AS modulo, COUNT(*) AS total FROM cgm_orcamento
UNION ALL
SELECT 'pessoal' AS modulo, COUNT(*) AS total FROM cgm_pessoal
UNION ALL
SELECT 'patrimonio' AS modulo, COUNT(*) AS total FROM cgm_patrimonio
UNION ALL
SELECT 'notificacoes' AS modulo, COUNT(*) AS total FROM cgm_notificacoes
UNION ALL
SELECT 'recomendacoes' AS modulo, COUNT(*) AS total FROM cgm_recomendacoes
UNION ALL
SELECT 'planosacao' AS modulo, COUNT(*) AS total FROM cgm_planosacao
UNION ALL
SELECT 'riscos' AS modulo, COUNT(*) AS total FROM cgm_riscos
UNION ALL
SELECT 'tce' AS modulo, COUNT(*) AS total FROM cgm_tce
UNION ALL
SELECT 'prestacao' AS modulo, COUNT(*) AS total FROM cgm_prestacao
UNION ALL
SELECT 'ouvidoria' AS modulo, COUNT(*) AS total FROM cgm_ouvidoria
UNION ALL
SELECT 'documentos' AS modulo, COUNT(*) AS total FROM cgm_documentos
UNION ALL
SELECT 'modelos' AS modulo, COUNT(*) AS total FROM cgm_modelos
UNION ALL
SELECT 'departamentos' AS modulo, COUNT(*) AS total FROM cgm_departamentos
UNION ALL
SELECT 'fluxos' AS modulo, COUNT(*) AS total FROM cgm_fluxos
UNION ALL
SELECT 'backups' AS modulo, COUNT(*) AS total FROM cgm_backups
UNION ALL
SELECT 'integracoes' AS modulo, COUNT(*) AS total FROM cgm_integracoes;
