# Implantação SECOM na Hostinger por Git + Cron

Somente `comunicacao/funcional` da branch main será publicada. O checkout esparso já está em `~/domains/secom.lucascorrea.pro/.secom-source`. A versão PHP nova deve estar na pasta funcional com `public/` (não public_html no GitHub), `app/`, `config/`, `database/`, `scripts/`, `tests/` e `.env.example`. Não versionar .env, config/local.php, bancos, mídias ou credenciais. O repositório é público.

O script interrompe a publicação enquanto a nova versão não estiver disponível, se o .env local não existir ou se a árvore SQL mudar sem aprovação manual. Não publica a base antiga. Configurar .env somente na hospedagem, fora de public_html, com acesso ao banco exclusivo SECOM. Rotacionar qualquer senha compartilhada anteriormente.

## Instalação pelo terminal web

```bash
cd ~/domains/secom.lucascorrea.pro
git -C .secom-source pull --ff-only origin main
cp .secom-source/comunicacao/deploy-hostinger.sh deploy-secom.sh
chmod 700 deploy-secom.sh
bash -n deploy-secom.sh
```

Após publicar a versão nova no GitHub, configurar .env e fazer backup do banco exclusivo SECOM, em ambiente de teste:

```bash
bash deploy-secom.sh --migrate
php scripts/check.php
```

Criar o usuário inicial conforme README funcional; testar HTTPS, login, banco e perfis antes de ativar o Cron. PHP CLI deve ser 8.2+ e possuir pdo_mysql; o servidor deve ter git, rsync e flock. O comando de migração executa o script migrate.php da versão nova, exclusivamente por solicitação manual. Não automatizar mudanças de schema sem revisão e backup SQL.

## Cron personalizado

A cada cinco minutos, se o plano permitir, executar:

```bash
/bin/bash /home/u784961086/domains/secom.lucascorrea.pro/deploy-secom.sh >> /home/u784961086/domains/secom.lucascorrea.pro/.secom-deploy/cron.log 2>&1
```

Expressão: */5 * * * *. Se não houver suporte ao intervalo, usar o intervalo disponível. O script guarda a revisão da árvore funcional, evita reaplicar código quando outro sistema muda, valida sintaxe PHP, usa bloqueio de concorrência e mantém backups privados do código. Não apaga arquivos existentes que sumiram do Git; remover obsoletos somente após revisar. Não sincroniza dados do MySQL nem storage. Não é implantação atômica: usar janela de manutenção para alterações grandes. Monitorar log, espaço dos backups e testes; renovar o script local manualmente se este arquivo mudar. Para mudanças SQL futuras, desativar o Cron, revisar SQL, fazer backup, executar --migrate e revalidar. Não considerar homologado até os testes reais.
