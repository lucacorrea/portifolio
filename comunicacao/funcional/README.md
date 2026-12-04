# SECOM funcional — D01 (base de desenvolvimento)
Prefeitura Municipal de Coari · Secretaria Municipal de Comunicação

Esta pasta é independente do protótipo V1.9. Não substitui a homologação M09 e não está autorizada para operação institucional. O início técnico foi solicitado; a aprovação formal da Secretaria ainda não está registrada.

## Instalação em ambiente de teste
1. PHP 8.2+ com PDO e extensão pdo_mysql, MySQL 8.0+, InnoDB e HTTPS. Criar um banco **novo e exclusivo** para SECOM e um usuário MySQL com permissões mínimas. Não executar a migração em bancos de outros sistemas.
2. Importar `database/001_base.sql` no banco selecionado, usando uma conta de migração autorizada a criar tabelas. A conta da aplicação precisa SELECT/INSERT/UPDATE/DELETE nas tabelas necessárias, sem privilégios administrativos do servidor.
3. Configurar variáveis de ambiente DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASSWORD e APP_ENV=production. Alternativa para hospedagem compartilhada: copiar config/local.example.php para config/local.php **somente no servidor**, com valores reais. Não publicar credenciais no GitHub.
4. Configurar document root **exclusivamente** para `funcional/public/`, preferencialmente em subdomínio de homologação. As pastas app, config, database, scripts e tests devem ficar fora do acesso HTTP. Arquivos .htaccess são defesa adicional em Apache, não substituem o document root. Não hospedar toda a pasta funcional sob document root público. Não confiar em X-Forwarded-Proto enviado pelo cliente; ajustar HTTPS no servidor/proxy confiável.
5. Criar o primeiro suporte por CLI (sem senha padrão, sem instalador público). A partir da pasta funcional, em Bash:
```bash
read -rsp 'Senha temporária (12–72 bytes): ' SECOM_TEMP
echo
printf '%s\n' "$SECOM_TEMP" | php scripts/create-support.php 'Suporte SECOM' 'email-do-suporte@exemplo.com'
unset SECOM_TEMP
```
Substituir o e-mail ilustrativo pelo real. Se a hospedagem não disponibilizar terminal, solicitar provisionamento seguro ao administrador; não criar endpoint público de bootstrap. Após login, alterar senha temporária antes de abrir o painel e cadastrar contas operacionais.
6. Para teste exclusivamente local em loopback: APP_ENV=local php -S 127.0.0.1:8000 -t public. Exige MySQL configurado mesmo localmente.

## D01
Login por e-mail e senha com hash PASSWORD_DEFAULT, CSRF, cookies HttpOnly, SameSite=Lax, Secure em HTTPS, renovação do identificador e validade de 30 minutos de inatividade/8 horas absolutas. Limite inicial de 8 tentativas por combinação IP/e-mail e 100 por IP em 15 minutos (valores provisórios a calibrar em rede compartilhada). Sessões revogadas por versão de autenticação ao alterar senha, desativar ou redefinir conta. Suporte gerencia contas operacionais, sem conceder perfil técnico pelo painel; criação de suporte restrita à CLI. Auditoria de login bem-sucedido, logout quando banco disponível, cadastro, alteração de senha e estado de contas. Não registrar senhas. Remover periodicamente buckets de login vencidos via rotina de manutenção do banco; rotina ainda não automatizada.
Cada conta tem um perfil ativo na D01; múltiplos perfis autorizados e recuperação de conta de suporte são evoluções sujeitas à decisão do responsável. Chaves canônicas editor_video e social_media conforme AGENTS; futuro mapeamento dos aliases do protótipo. Datas SQL em UTC e apresentação America/Manaus (configurável). Interface inicial segue a paleta SECOM e é responsiva, mas não constitui a migração completa das telas aprovadas. Não contém dados fictícios de produção.
## Testes e estado
PHP 8.4 CLI: 15/15 verificações unitárias em app/security.php e tests/security.php, com identidade de blob conferida no GitHub. Sintaxe desses dois arquivos aprovada; UI JS analisado. Conferência estática da migração e guardas de autorização. O ambiente local não possui nenhum driver PDO; a execução de queries, autenticação completa, concorrência, layout real e implantação HTTPS permanecem pendentes. Não declarar sistema pronto.
Executar na hospedagem de teste:
```bash
find app config public scripts tests -name '*.php' -print0 | xargs -0 -n1 php -l
php tests/security.php
```
Cenários D01: importar schema; criar suporte CLI; credencial incorreta e bloqueio; credencial válida; troca obrigatória; criação de conta operacional; negar acesso por URL e POST a usuários/auditoria; desativar e invalidar outra sessão; redefinir senha e invalidar sessão; CSRF inválido; encerramento com cancelamento/confirmação; conferir auditoria e mobile. Testar todas as contas e dois navegadores em paralelo; não usar dados reais.
## Próximas etapas propostas
D02: demandas, protocolo, triagem, planejamento, equipe, prazos e histórico em transações.
D03: armazenamento real local/nuvem, uploads retomáveis, ffprobe e captação.
D04: edição, versão, complementação, análise e aprovação transacionais.
D05: Social Media, agenda, notificações, acervo, retenção e rotinas.
D06: testes integrados, backups, segurança, desempenho, mobile/PWA revisado e homologação funcional.
Não importar automaticamente o localStorage do protótipo, nem migrar service worker para páginas autenticadas. Reutilizar padrões visuais sem permitir troca livre de perfil. Aprovação institucional continua pendente.
