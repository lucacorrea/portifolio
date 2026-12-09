# SECOM funcional — D02 (base de desenvolvimento)
Prefeitura Municipal de Coari · Secretaria Municipal de Comunicação

Esta pasta é independente do protótipo V1.9. Não substitui a homologação M09 e não está autorizada para operação institucional. O início técnico foi solicitado; a aprovação formal da Secretaria ainda não está registrada.

## Instalação em ambiente de teste
1. PHP 8.2+ com PDO e extensão pdo_mysql, MySQL 8.0+, InnoDB e HTTPS. Criar um banco **novo e exclusivo** para SECOM e um usuário MySQL com permissões mínimas. Não executar a migração em bancos de outros sistemas.
2. Importar `database/001_base.sql` e depois `database/002_demands.sql` no banco selecionado, usando uma conta de migração autorizada a criar tabelas. A conta da aplicação precisa SELECT/INSERT/UPDATE/DELETE nas tabelas necessárias, sem privilégios administrativos do servidor.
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

## D02 — Recepção, demandas e planejamento
Aplicar 002_demands.sql após 001_base.sql. Em banco já preparado na D01, basta a nova migração. Não há DROP, dados fictícios nem migração automática do protótipo.
- Recepção registra pedidos com/sem ofício, origem e informações complementares; protocolo DEM-ANO-ID atribuído em transação (ID crescente global, ano no fuso operacional), chave idempotente por conta/formulário evita duplicar a mesma submissão. Complementação de referência de ofício mantém protocolo e histórico. Upload do anexo será D03.
- Admin inicia planejamento e distribui equipe com quatro ou mais pessoas distintas, incluindo líder de captação e editor responsável, briefing, cenas opcionais, prioridade, local e sequência de prazos. Validação de usuários ativos no servidor. Carga ativa por profissional, indisponibilidades sem motivo pessoal e alertas de conflito por dia; confirmação registrada no histórico. Não atribuir equipe automaticamente.
- Recepção consulta somente solicitações próprias; Admin e Diretor consultam todas, Diretor sem mutações; Influencer consulta equipe atribuída, Editor somente demanda em que é responsável. Secretário e Social Media aguardam módulos de aprovação/publicação. Suporte não ganha acesso operacional.
- Transições por ações explícitas, com transações, bloqueio de registros e revisão otimista para formulários desatualizados. Cancelamento com motivo somente antes da captação. Redistribuição após início da captação fica bloqueada até implementação de transferências e entregas seguras na D03/D04. Histórico de eventos separado de auditoria de contas.
- Listagens paginadas de 25 por vez, filtros, atraso conforme prazo da etapa, detalhe em modal, layout mobile em cartões/coluna. Formulários de pedido e planejamento rejeitados por validação reaparecem com campos recuperados na sessão (não recupera revisão desatualizada). Ainda não é rascunho automático durante digitação. Kanban completo, catálogo oficial de órgãos, agenda detalhada e notificações reais ficam pendentes; não importar dados do navegador.
### Validação D02
PHP 8.4 CLI: sintaxe de app/demand_rules.php e tests/demands.php aprovada; 35/35 verificações unitárias executadas, arquivos idênticos aos blobs publicados (ce862b0006dcb5566f2fb03be398c6054ecd50dd e ac7ba0bc0892836f39c3a843cd2c68136891de68). Sintaxe JS verificada. Não foi executado MySQL nem teste integrado/visual, pois o ambiente não tem pdo_mysql. Não considerar homologado.
Reproduzir: `php tests/demands.php` e `php tests/security.php`. Executar lint de todos os PHP conforme D01.
Na hospedagem de teste: criar contas fictícias (recepção, admin, 3 influencers, editor, diretor, suporte); registrar dois pedidos, reenviar mesma chave, completar ofício, negar acesso cruzado, triar, tentar 3 e 4 integrantes, verificar prazo e conflito, confirmar distribuição, recarregar, consultar histórico, abrir com cada perfil e testar dois administradores concorrentes. Verificar persistência no MySQL, rollback, duplicidade, bloqueio de revisão antiga, acesso por URL/POST e interface 320–1440px. Não usar informações reais até aprovação institucional.

## Tela de login institucional
A entrada padrão do ambiente funcional é index.php; visitantes sem sessão válida são encaminhados a login.php. A tela dedicada usa a identidade azul-marinho, adapta-se a telas menores, oferece e-mail e senha, opção de exibir/ocultar senha e orientação para primeiro acesso ou redefinição pelo Suporte. Não há seletor de perfil, cadastro público, senha de demonstração ou recuperação automática. O POST usa o controlador único, CSRF, hash e validações D01. Login válido retorna ao painel do perfil cadastrado; primeiro acesso exige troca da senha temporária; logout retorna ao login. Login com sessão válida encaminha ao painel. As mudanças não requerem alteração SQL além das migrações D01/D02 existentes.
**Atenção à implantação:** abrir comunicacao/index.html ou GitHub Pages não executa PHP e mostra apenas o protótipo demonstrativo. No ambiente PHP, manter o document root exclusivo em funcional/public/ (login.php e index.php são acessíveis no mesmo nível). Não colocar app, config, database, scripts ou tests sob a raiz HTTP.
Testar em HTTPS: raiz sem sessão -> login; login direto -> formulário; credencial incorreta -> mensagem sem autenticação; credencial válida -> painel correto; senha inicial -> troca obrigatória; logout -> login; URL protegida sem sessão -> login; POST sem CSRF -> 403; acesso de suporte não mistura menus operacionais. Testar 320px, 390px e desktop. A interface não exige JavaScript para enviar credenciais; somente a alternância de visibilidade da senha depende dele. Validação integrada MySQL ainda pendente.
