# CGM360 — V1.0 RC1
Controladoria Geral do Município de Coari — implementação inicial em PHP/MySQL sobre o protótipo V0.4.

## Instalação (Hostinger / Apache)
1. Crie um banco MySQL/MariaDB **exclusivo** para a CGM e um usuário com acesso a ele. Não utilize o banco Obras360.
2. Importe `database/01_CREATE_TABLE.sql` e depois `database/02_INSERT_INICIAIS.sql` no phpMyAdmin. Não há CREATE DATABASE e não há dados fictícios de processos. `03_VERIFICAR_TABELAS.sql` é somente consulta.
3. Envie o conteúdo da pasta do projeto para `public_html/cgm/` (ou a pasta desejada). Inclua os arquivos ocultos `.htaccess`.
4. Edite `config/conexao.local.php` e preencha DB_NAME, DB_USER, DB_PASS. O host padrão é localhost, porta 3306. Se o painel indicar outro host, ajuste DB_HOST. Alternativamente, mantenha o arquivo de conexão fora de public_html em `cgm360-private/conexao.php`, que tem prioridade. Nunca reutilize senhas ou dados de conexão do Obras360.
5. Use PHP 8.2+ (preferencialmente 8.4) com PDO MySQL, Argon2id, fileinfo, session, JSON, OpenSSL e Phar. Mantenha HTTPS. Para teste estritamente local por HTTP, configure APP_FORCE_HTTPS=0. `storage/uploads/` deve ser gravável pelo usuário do PHP, não use chmod 777. Ajuste upload_max_filesize, post_max_size e max_file_uploads conforme o limite de 10 MB por arquivo e 10 arquivos.
6. Abra `https://SEU-DOMINIO/cgm/`. A raiz redireciona a `public/acesso.php`; também é possível acessar `/cgm/public/`. Recomendado: document root diretamente em `public/` quando o provedor permitir. Verifique que app/, config/, database/, storage/, docs/ e tools/ devolvam 403/404 pela web, e que PRIMEIRO_ACESSO.txt não seja acessível. Não publique se a proteção .htaccess não estiver ativa.
7. Consulte `PRIMEIRO_ACESSO.txt` para as credenciais temporárias únicas. Troque a senha no primeiro acesso e apague o arquivo de credenciais da hospedagem (guarde-o somente em local privado até o primeiro acesso). A conta inicial é suporte. Não há seleção de perfil no login, pois o perfil vem do banco. O suporte cadastra as secretarias reais e os demais usuários em suas próprias telas.
8. Execute `php tools/verificar.php` pelo terminal, caso disponível. Em seguida, siga `docs/HOMOLOGACAO.md` antes de utilizar dados oficiais.

## Organização
- `public/`: entrada, autenticação, interface JS original, API e download autorizado.
- `app/`: conexão, sessão, autorização, regras de módulos, auditoria.
- `config/`: modelo de conexão e catálogo de módulos.
- `database/`: instalação e conferência.
- `storage/uploads/`: anexos privados; `storage/backups/`: backups privados.
- `tools/`: diagnósticos e backup CLI.

## Escopo implementado
O CSS é idêntico ao protótipo V0.4. Foram preservados menus, estrutura de login, listagens, formulários, modais, indicadores e os quatro ambientes. Foram alterados somente textos de demonstração e controles necessários para autenticação, segurança e persistência. A arquitetura reaproveita a lógica do Obras360: login por usuário/e-mail, hash Argon2id, bloqueio de tentativas, CSRF, sessão PHP, PDO e registros por módulo com payload JSON. O suporte tem administração técnica e consulta auditada aos demais painéis, sem poder praticar atos institucionais em nome do usuário. Gestão é consulta; secretarias acessam somente a própria unidade. A CGM opera os módulos autorizados. A tabela de perfis apresenta os quatro perfis efetivos; permissões detalhadas por cargo ainda não são configuráveis.

Cadastros persistentes, edição, anexos com download protegido, tramitação com justificativa, versionamento de registros, checklist básico, busca, filtros, paginação, CSV, impressão e prévia de minutas, dashboards, agenda, logs, preferências, ativação de módulos não essenciais e monitoramento de conexão são implementados. A geração PDF usa a impressão do navegador, como no protótipo. O SQL inicial contém apenas suporte e Controladoria Geral; secretarias e usuários são cadastrados pelo suporte.

## Limites / homologação
Esta é uma versão candidata à implantação (RC1), não uma certificação de funcionamento integral. O ambiente de desenvolvimento não dispõe de PDO MySQL nem servidor MySQL/MariaDB. A execução das operações persistentes e concorrentes, backup, restore e compatibilidade com a hospedagem precisam ser testadas com banco real. O código implementa rotinas genéricas para os módulos do protótipo, não todos os processos jurídicos e administrativos específicos. Fluxos processuais e modelos são catálogos; a tramitação usa regras básicas por módulo. Checklist usa itens iniciais fixos. Assinatura digital certificada, integrações externas (TCE-AM, contabilidade, SIGO, Obras360, SO, Ficha Servidor), recuperação de senha por e-mail, MFA, configuração de permissões granulares e relatórios especializados não estão homologados/implementados. Nenhum dado deve ser tratado como oficial antes da validação da CGM. O ambiente teste/produção é configurado por instalação e banco separados, não por botão de troca de banco.

## Backup
Em janela de manutenção, suspenda escritas no sistema e execute `php tools/backup.php`. A ferramenta gera arquivo tar.gz privado com SQL e anexos e registra a execução em Backups. Configure cópia externa protegida e retenção adequada; teste restauração em banco isolado. O SQL de restauração contém DROP TABLE: **nunca** importe sobre produção sem procedimento de recuperação autorizado. Não foi executado nesta máquina por ausência de MySQL. Não há agendamento automático embutido; configure cron do servidor apenas após validar o procedimento.
