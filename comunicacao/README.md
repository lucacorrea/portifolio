# SECOM — versão PHP para homologação
Prefeitura Municipal de Coari · Secretaria Municipal de Comunicação

Este pacote substitui a base PHP D02 e não inclui o protótipo HTML nem dados fictícios. Contém o fluxo de recepção, planejamento, equipe, captação, edição, análise, correções, agenda, registro de publicação, histórico, atividade recente e acervo. A interface utiliza a identidade visual, CSS, listagens e modais da base PHP original. Não é reprodução integral das telas e opções do protótipo HTML V1.9.

## Instalação na Hostinger (somente SECOM)
1. Confirme que o site selecionado é `secom.lucascorrea.pro`. Faça backup dos arquivos e do banco exclusivo antes de substituir a base. O ZIP de hospedagem é organizado para extrair **na pasta do domínio**, que contém `public_html`, nunca dentro de `public_html`. O ZIP do GitHub contém a pasta `funcional` com `public/`. Preserve `.secom-source` e os outros sites; não utilize a implantação automática antiga para sobrescrever esta versão.
2. Extraia o pacote de hospedagem nessa pasta. `public_html` contém exclusivamente os arquivos web. `app`, `config`, `database`, `scripts`, `tests`, `storage` e `.env` precisam permanecer ao lado de `public_html` e fora do HTTP. Este pacote nao inclui .env real. Configure-o somente na hospedagem; troque a senha MySQL da SECOM antes de liberar o ambiente. O exemplo `.env.example` não contém senha. Utilize localhost no PHP hospedado no mesmo servidor; se não funcionar, confirme o host com a Hostinger. Nunca habilite acesso externo ao banco sem necessidade.
3. Abra o terminal do próprio Gerenciador de arquivos, na pasta do domínio. Execute:

```sh
cd ~/domains/secom.lucascorrea.pro
chmod 600 .env
chmod 700 storage
php scripts/check.php
php scripts/migrate.php
```

O script de migração permite apenas o banco `u784961086_secom`, renomeia as tabelas legadas em inglês com RENAME TABLE e aplica os três SQL em ordem, sem DROP. Faça backup e use janela de manutenção; não execute código antigo enquanto as tabelas são renomeadas. Conflitos entre nomes antigos e novos interrompem a migração. Para banco NOVO, vazio, pode importar `database/INSTALACAO.sql` no phpMyAdmin. Para banco já usado, utilize somente `scripts/migrate.php`. Não execute em banco de outro sistema. As colunas e códigos internos foram mantidos para preservar o contrato PHP.
4. Criar o primeiro suporte pelo terminal. Troque o e-mail de exemplo pelo seu e-mail. Escolha senha temporária exclusiva, de pelo menos 12 bytes. Não use a senha MySQL para entrar no painel.

```sh
read -rsp 'Senha temporária (12 a 72 bytes): ' SECOM_TEMP; echo
printf '%s\n' "$SECOM_TEMP" | php scripts/create-support.php 'Suporte SECOM' 'seu-email@exemplo.com'
unset SECOM_TEMP
```

5. Acesse `https://secom.lucascorrea.pro/`. Faça login e altere a senha inicial. No menu Usuários, o suporte cria contas reais dos perfis operacionais. Não há conta padrão. Teste com uma recepção, admin, pelo menos 3 influencers e 1 editor, secretário, social media e diretor. O suporte gerencia contas e auditoria; não ganha acesso operacional por padrão.
6. Configure PHP 8.2+ (web e CLI), PDO MySQL, HTTPS, fileinfo, `proc_open` e ffprobe executável para vídeos. `FFPROBE_PATH` deve apontar ao binário disponível na hospedagem. Sem ffprobe, uploads de vídeo são recusados, não aceitos sem verificação. Ajuste `upload_max_filesize`, `post_max_size` e limites de execução do PHP conforme a hospedagem; o limite interno padrão é 100 MiB por arquivo. Aplique o menor limite compatível com a necessidade. Não use permissões 777.
7. Configure um Cron Job na Hostinger para executar, de hora em hora, o PHP CLI com o arquivo `/home/u784961086/domains/secom.lucascorrea.pro/scripts/maintenance.php` (confirme o caminho absoluto do PHP com `command -v php`). A rotina remove clipes vencidos após cinco dias e limpa limites de login. O acesso a clipes expirados é bloqueado mesmo antes da rotina rodar. Garanta cópias de segurança antes do vencimento; configure backups restritos e política de retenção apropriada.

## Segurança e funcionamento
- Hash Argon2id (64 MiB, 3 iterações, 1 thread) quando disponível; alternativa bcrypt custo 12. Salt aleatório gerenciado pelo PHP. Rehash de contas antigas após login válido. Não é criptografia reversível de senha.
- Sessões com cookies HttpOnly/Secure/SameSite, CSRF, expiração, limitação de tentativas e revogação após mudança de senha ou conta. SQL preparado, escape de HTML, autorização de perfil e escopo de demanda no servidor.
- Arquivos reais guardados fora do diretório público sob nomes aleatórios, downloads autorizados por sessão e escopo, tipo verificado e duração de clipes <= 15 s validada no servidor. Recepção pode anexar PDF depois de criar a demanda. O editor baixa materiais e envia versões. Secretário aprova/devolve. Social Media agenda e registra o link publicado externamente; não envia diretamente às redes.
- Armazenamento implementado nesta versão é a hospedagem. Não há integração com outro servidor local/nuvem independente, sincronização híbrida, upload retomável, comentário por timestamp, confirmação individual de recebimento, prévia/comparação de vídeo no navegador, notificações push, administração de backups pelo painel, nem todos os módulos de infraestrutura do protótipo. Complementação retorna a equipe inteira de captação, não apenas os membros selecionados. Acervo e atividade recente usam registros reais e respeitam escopo. As novas funcionalidades são integradas aos modais e listagens PHP; não são equivalência completa de V1.9.
- O script de implantação já existe no GitHub em `comunicacao/deploy-hostinger.sh`. Publique a versão PHP em `comunicacao/funcional/`, prepare o `.env` na hospedagem, rode a migração manual e configure o Cron conforme `comunicacao/DEPLOY_HOSTINGER.md`. Não copie o `.env` para o Git. `git pull` sozinho não atualiza os arquivos publicados. Alterações no SQL exigem migração manual; dados e mídias não são sincronizados.

## Verificação realizada
PHP 8.4 CLI: testes de segurança, demandas, fluxo e planejamento de renomeação executados localmente; veja o relatório do pacote. JavaScript verificado com `node --check`. Servidor PHP local: `/` responde 302 e `/login.php` responde 200. Corrigida a colisão com `localtime()` nativa do PHP, que causava erro fatal antes da renderização. O ambiente de desenvolvimento não tem pdo_mysql nem servidor MySQL; nenhum teste de conexão ao banco real ou teste integrado de upload/fluxo com banco foi executado. O pacote é para homologação, não produção aprovada. A aprovação da Secretaria e testes de acesso, integridade e recuperação continuam necessários.

Executar verificações no servidor:

```sh
php tests/security.php
php tests/demands.php
php tests/workflow.php
php tests/schema.php
php scripts/check.php
```

Roteiro de homologação: testar login incorreto/correto, troca de senha inicial, perfis e acesso cruzado, solicitação com/sem PDF, planejamento com 4 profissionais, captura com clipes válidos e rejeição de vídeo >15 s, entrega por cada influencer, edição e envio da versão, devolução pelo secretário e nova versão, aprovação, agenda e registro de publicação, finalização, downloads autorizados e negados, expiração e backup. Testar mobile e desktop e conferir logs PHP. Não usar dados reais antes de homologar.

## Tabelas em português

| Legado | Atual |
|---|---|
| `roles` | `perfis` |
| `users` | `usuarios` |
| `login_limits` | `limites_login` |
| `audit_events` | `eventos_auditoria` |
| `demands` | `demandas` |
| `demand_team` | `equipes_demanda` |
| `demand_events` | `historico_demanda` |
| `team_unavailability` | `indisponibilidades_equipe` |
| `demand_media` | `midias_demanda` |
| `media_reviews` | `analises_midia` |
| `demand_publications` | `publicacoes_demanda` |
| `demand_complements` | `complementacoes_demanda` |

O SQL de instalação não deve ser usado para renomear um banco existente. O script PHP é o caminho de migração. Não há teste integrado MySQL neste ambiente.
