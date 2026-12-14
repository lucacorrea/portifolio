# SECOM: implantação automática após push

O workflow `.github/workflows/secom-hostinger.yml` executa apenas quando a branch main recebe mudanças em comunicacao ou no próprio workflow, ou por execução manual na main. O script da hospedagem continua responsável por conferir o repositório, proteger o .env e storage, validar sintaxe, controlar concorrência e bloquear mudanças SQL até migração manual. Não use a integração Git nativa para copiar todo portifolio ao public_html.

## Preparação única

No terminal integrado da Hostinger, confirmar que estamos em `~/domains/secom.lucascorrea.pro`, atualizar o checkout e instalar a versão revisada do script:

```bash
cd ~/domains/secom.lucascorrea.pro
git -C .secom-source pull --ff-only origin main
cp .secom-source/comunicacao/deploy-hostinger.sh deploy-secom.sh
chmod 700 deploy-secom.sh
bash -n deploy-secom.sh
```

Configurar o .env privado, fazer backup do banco exclusivo e executar a primeira migração manual conforme DEPLOY_HOSTINGER.md. Validar PHP, MySQL, HTTPS e login antes de ativar o workflow. Não ativar o Cron de sincronização simultaneamente; a manutenção de mídias é uma tarefa separada.

Criar chave dedicada no terminal web (não substituir chaves existentes). Confirmar que o arquivo não existe; se existir, não sobrescrever:

```bash
mkdir -p ~/.ssh
chmod 700 ~/.ssh
ssh-keygen -t ed25519 -N '' -C secom-github-actions -f ~/.ssh/secom_actions_ed25519
```

Autorizar apenas o comando de sincronização (sem shell interativo ou encaminhamento). Preservar entradas existentes:

```bash
touch ~/.ssh/authorized_keys
chmod 600 ~/.ssh/authorized_keys
printf 'restrict,command="/bin/bash /home/u784961086/domains/secom.lucascorrea.pro/deploy-secom.sh" %s\n' "$(cat ~/.ssh/secom_actions_ed25519.pub)" >> ~/.ssh/authorized_keys
```

O servidor precisa respeitar as opções OpenSSH da entrada. Caso o hPanel não permita manter essa restrição, não adicionar chave irrestrita; usar Cron ou outro método autorizado. Não compartilhar a chave privada. O usuário SSH é compartilhado entre sites: a restrição limita esta chave ao script, mas quem pode alterar o código implantado ainda tem poder de execução no ambiente PHP; restringir acesso de escrita ao repositório.

No GitHub, Settings > Secrets and variables > Actions, criar os repository secrets:
- SECOM_DEPLOY_SSH_KEY: conteúdo integral da chave privada gerada (obter apenas no terminal privado e colar diretamente no GitHub; nunca em chat, print ou arquivo versionado).
- SECOM_SSH_HOST_FINGERPRINT: impressão digital SHA256 do host ED25519 copiada da página Acesso SSH da Hostinger. Não usar a impressão da chave recém-gerada.

Em Actions > SECOM - Deploy Hostinger > Run workflow, escolher main. Verificar execução e logs. Se a chave restrita e a implantação funcionarem, apagar somente a cópia privada temporária gerada na hospedagem, mantendo a pública autorizada; revogar a chave removendo apenas a entrada com comentário secom-github-actions se necessário.

Mudanças SQL exigem backup e execução manual de deploy-secom.sh --migrate antes de retomar. Atualizações do próprio deploy-secom.sh exigem revisão e cópia manual para o caminho local. Não sincroniza dados nem credenciais. Um push em outro sistema não dispara o workflow. A execução pode aguardar disponibilidade de runner. O HTTP 500 e homologação só podem ser dados como resolvidos após teste na hospedagem.
