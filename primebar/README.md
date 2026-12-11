# PrimeGest — Prime Bar V1.7 (venda antecipada e módulos opcionais)

Venda paga no caixa Bar ou Boate, comprovante térmico único, retirada de bebidas e estoque compartilhado. Mesas e cardápio online por QR Code são opcionais e iniciam desativados. Não há PWA, delivery ou comanda pós-paga.

## Instalação
1. Crie um banco MySQL 8.0+ ou MariaDB 10.6+ (InnoDB), com usuário próprio e senha. Use PHP 8.2+ com PDO, pdo_mysql, sodium (ou Argon2id nativo para autenticação; sodium é necessário para CPF). Use HTTPS em produção.
2. Selecione o banco no phpMyAdmin e importe `database/primebar.sql` (também distribuído separadamente). O SQL cria tabelas com prefixo `pb_`, sem apagar as tabelas do protótipo anterior. Não migra dados antigos automaticamente. Para começar limpo, prefira banco separado. Não reimporte como forma de restauração.
3. O `conexao.php` já está preenchido com o banco, usuário, senha e porta informados para o Prime Bar. O host foi definido como `localhost`; se o painel indicar outro host, altere-o. Não envie este arquivo com credenciais ao GitHub. O PHP usa PDO com consultas parametrizadas.
4. Envie a estrutura completa e configure o document root do domínio para `public/`. Se não puder, Apache 2.4 com AllowOverride ativo permite acessar a pasta raiz e o index redireciona para `public/index.php`; as regras .htaccess bloqueiam diretórios internos. Em Nginx ou outro servidor, configure explicitamente document root em `public/`, nunca exponha os arquivos internos. O serviço PHP precisa ter acesso de leitura ao conexao.php.
5. Acesse o domínio. Login inicial: `suporte@primegest.local`, senha inicial entregue separadamente na conversa. A troca de senha é obrigatória. Não use credenciais iniciais em ambiente exposto sem trocar imediatamente.
6. Cadastre usuários: um Caixa vinculado ao Bar, outro à Boate, um Entrega para o balcão de retirada, e, se necessário, Estoque e Admin. Suporte e Admin acessam ambos os caixas e todos os módulos administrativos; somente Suporte administra contas de suporte. O operador do caixa acessa apenas seu caixa.
7. Cadastre produtos, preços e custos; registre entradas no estoque. Abra cada caixa com o fundo inicial, selecione bebidas e forma de pagamento. Dinheiro calcula troco; PIX/cartão são confirmações manuais, não integração bancária.
8. Nas preferências de cada dispositivo, escolha bobina 58 ou 80 mm e configure a mesma largura no driver. A confirmação da venda abre o diálogo de impressão por padrão; escolha a impressora térmica USB ou de rede instalada no sistema operacional. Desative cabeçalhos/rodapés, ajuste margens/escala e teste a bobina. A venda permanece registrada mesmo se o papel faltar; reimprima pelo histórico, mantendo o mesmo código. O sistema não executa ESC/POS direto nem impressão silenciosa nesta versão. Para isso seria necessário homologar um agente local ou configuração de quiosque. O comprovante é **sem valor fiscal**; não emite NFC-e.
9. No balcão de entrega, consulte o código de 16 caracteres impresso, confirme as quantidades retiradas (parciais ou totais). O estoque já foi baixado na venda. O servidor impede retirada repetida, venda sem saldo e duplicação do mesmo identificador de venda. Se houver falha de rede na confirmação, preserve o navegador e use Recuperar/reenviar a mesma venda; não cobre novamente. Não limpe o armazenamento local até reconciliar a venda.
10. Relatórios: filtre datas e caixa; estoque é compartilhado, a posição de estoque é sempre a atual. O relatório de estoque mostra entradas, saídas vendidas, perdas, ajustes e estornos no período; histórico, vendas por caixa e fechamento. Imprima em A4 paisagem ou salve em PDF pelo navegador. As listagens detalhadas têm limite de 1.000 registros por grupo, indicado na tela; totais agregados abrangem todo o período.

## Arquitetura
- PHP/PDO/MySQL, dados permanentes, sem dependências Composer, sem dados fictícios de vendas.
- Atualização automática por Fetch/AJAX a cada 2 segundos, sem recarregar a página. Latência depende da conexão e da hospedagem; abas em segundo plano podem ser limitadas pelo navegador. A revisão do banco muda a cada operação. A tela de pedido mantém seu carrinho enquanto os saldos são atualizados.
- Estoque único para os dois caixas; baixa no pagamento, estorno em cancelamento autorizado antes de qualquer retirada. Não há transferência entre estoques na V1.0. Cada caixa tem seu turno, fundo inicial, sangria, suprimento, total por forma de pagamento e fechamento por dinheiro contado. Cancelamentos exigem caixa de origem aberto, motivo e devolução manual do pagamento; não há reembolso bancário automático nem estorno parcial.
- Transações InnoDB e bloqueio de uma linha de controle serializam escritas, apropriado para dois caixas. Não alegamos desempenho validado com carga elevada. Identificador de requisição único por venda; entregas usam identificador por operação e item. Preços e custos da venda são gravados no momento do pagamento.
- Senhas com Argon2id (64 MiB, 3 iterações, 1 thread), salt automático, rehash de hashes antigos após login; CPF opcional protegido por libsodium secretbox e índice HMAC-SHA256 com chaves derivadas distintas. Sessão, CSRF, papéis no backend, limite de tentativas e auditoria de alterações. Recomenda-se backups periódicos pelo painel da hospedagem. Não há backup automático próprio, restauração, sincronização offline, integração fiscal ou de pagamento nesta V1.
- Fuso de operação: America/Manaus (UTC-4), adequado a Coari/AM; pode ser alterado em `public/index.php` e em `public/menu.php`, junto à configuração de timezone MySQL em `conexao.php`. Todos os terminais devem usar o mesmo servidor.

## Testes
`php tests/unit.php` testa validação e regras puras. `PRIMEGEST_TEST=1 PRIMEGEST_INITIAL_PASSWORD="senha inicial do banco de testes" php tests/integration.php` usa o banco configurado; exige banco de teste dedicado e vazio (apenas seed de suporte e estações); não execute em produção. Veja `docs/HOMOLOGACAO.md` para testar duas estações e a impressora real. O teste de integração foi incluído, mas não executado neste ambiente, pois não há pdo_mysql nem servidor MySQL. Sintaxe PHP e JS e integridade do pacote verificadas.

## Atualização V1.0 operacional → V1.1
Faça backup e interrompa operações durante a atualização. Se já usa o SQL operacional com tabelas pb_, importe apenas `database/migration_mesas.sql` no banco existente. Preserve as credenciais e senhas existentes. Instale o novo código e confirme a configuração do banco em conexao.php. Se já cadastrou CPF, consulte a migração da chave da V1.2 abaixo. Banco novo: use o SQL completo, não a migration isolada.

## Mesas e cardápio online
1. Entre como proprietário (ADMIN) ou SUPORTE. Em Preferências → Recursos do estabelecimento, ative Pedidos por mesa. Se quiser o cardápio público, ative também Cardápio online. Cada módulo nasce desligado.
2. Em Mesas e pedidos, cadastre mesas e associe cada uma ao caixa Bar ou Boate. Clique na mesa para criar um pedido interno. Quando o cardápio estiver ativo, o proprietário/suporte também pode gerar/imprimir QR Code local e renovar o link.
3. O cliente abre o link pelo celular, vê produtos ativos com estoque, seleciona itens e envia pedido. Precisa pagar no caixa; não há cobrança online. Pedido pendente não reserva estoque. O operador do caixa associado vê pedidos, confirma pagamento ou recusa. O servidor revalida preço e estoque no pagamento; emite comprovante com mesa e pedido. A retirada continua como antes.
4. Atualização por AJAX em aproximadamente 2 segundos. O cardápio consulta preços e disponibilidade automaticamente. QR Code utiliza a URL do domínio acessado; ela deve ser HTTPS e alcançável pelos celulares. Não use localhost em QR Codes destinados a clientes. QR Code é gerado no próprio navegador sem enviar links a terceiros.
5. Desativar cardápio bloqueia os links no servidor imediatamente; desativar mesas requer resolver pedidos pendentes. Renovar o link invalida o QR anterior. Um link pode ser compartilhado, por isso pedidos não pagos não dão direito a retirada. Há limite de frequência e quantidade de pedidos pendentes por mesa.

## Credenciais e proteção dos dados
Usuário inicial: suporte@primegest.local, senha inicial informada na entrega (somente banco novo). CPF real não foi fornecido; cadastre o seu em menu de perfil → Cadastrar meu CPF, após trocar a senha. No cadastro de usuários, CPF é opcional, validado e armazenado cifrado; o e-mail continua obrigatório. Não há CPF fictício pré-cadastrado.
A chave de 256 bits é gerada automaticamente na primeira operação de CPF, no arquivo privado `storage/identity.key.php` (a pasta `storage/` precisa ser gravável pelo PHP). Não é preciso configurar uma chave no conexao.php. Preserve esse arquivo em todas as atualizações e faça backup separado do banco. Não o publique nem o compartilhe. O CPF continua cifrado e as senhas continuam com Argon2id. Configure HTTPS e mantenha a raiz pública em `public/`.

## V1.2 — Atualização e diagnóstico
- Não há mudança de esquema para quem já instalou V1.1. Não reimporte SQL nem apague dados. Se estiver na V1.0, use a migration de mesas; para banco vazio, use `database/primebar.sql`.
- Se não cadastrou CPFs, a geração da chave é automática. Se já cadastrou CPFs na V1.1 e ainda não possui `storage/identity.key.php`, faça backup, interrompa operações, execute `php bin/migrate-cpf-key.php` pelo terminal da hospedagem e informe a chave antiga quando solicitado (entrada padrão). A ferramenta valida os registros, gera uma nova chave e atualiza a criptografia em transação. Não copie a chave antiga para o código. Até a migração, entre por e-mail; não recadastre CPFs. Se houver falha, mantenha backup da nova chave e repita em manutenção. A ferramenta de migração ainda não foi testada em MySQL neste ambiente.
- DB-01: driver pdo_mysql ausente; DB-02: credenciais ou permissões; DB-03: banco inexistente; DB-04: host/porta indisponíveis; DB-05: SQL incompleto/desatualizado; DB-06: outra falha SQL; PG-01: falha interna. Detalhes técnicos ficam no log do PHP.
- O ZIP é privado e contém credenciais reais fornecidas para a hospedagem. Não envie ao GitHub; altere a senha do banco após a instalação e atualize conexao.php. Não sobrescreva `storage/` existente.
- Navegação agrupada, ícones, página ativa, menu móvel com fundo e botão fechar, atalhos inferiores, carrinho acessível e login com mostrar/ocultar senha. Atualizações AJAX e permissões existentes preservadas.
- Testes unitários de chave: execute `php tests/key.php`; os testes unitários gerais geram uma chave se ela não existir, então rode apenas em uma cópia de desenvolvimento. Não use o teste de integração com o banco real: configure banco descartável em conexao.php de uma cópia separada.


## Correção V1.3 — PG-01 no login
Substitua o código completo, preserve `storage/identity.key.php` se existir e mantenha o banco. Não há mudança de schema em relação à V1.2. Faça backup antes da atualização. O conexao.php mantém a configuração anterior. A sessão usa um cookie próprio do PrimeGest, limitado à pasta pública, para não compartilhar sessão com outros sistemas; entre novamente após atualizar.
- O login agora usa Argon2id nativo quando disponível ou Libsodium com o mesmo algoritmo e custo. A verificação é compatível com os hashes Argon2id já armazenados; não há troca de senhas ou redução de segurança. Se ambos estiverem indisponíveis, AUTH-01 orienta habilitar a extensão.
- PG-01 indica uma exceção não classificada, não necessariamente erro de conexão. A mensagem agora informa a etapa e uma referência; procure `PrimeGest [referência]` no log PHP da hospedagem. O registro contém classe e localização do erro, sem credenciais, dados pessoais ou consultas.
- A causa exata da falha na hospedagem não foi confirmada sem acesso ao log. Se persistir, informe a nova mensagem e o trecho do log correspondente (sem senhas).
- Testes locais: `php tests/unit.php`, `php tests/key.php`, `php tests/auth_compat.php`. O teste de integração MySQL continua pendente na hospedagem.

## V1.4 — Correção de acesso HTTP 403
- Atualização somente de arquivos; não importe SQL novamente. Preserve o conexao.php vigente caso tenha alterado credenciais e `storage/identity.key.php` (se existir).
- Extraia o ZIP diretamente em `public_html/primebar/`, sem criar outra pasta intermediária. Envie também os arquivos ocultos `.htaccess` (raiz e public). Diretórios 755, arquivos comuns 644; arquivos privados podem ter permissões mais restritas desde que o PHP consiga lê-los. Não use 777.
- `DirectoryIndex index.php` nas duas pastas garante a entrada mesmo se o servidor priorizar index.html. A raiz redireciona explicitamente para public/index.php; login e logout também redirecionam ao arquivo explícito. As proteções dos diretórios internos permanecem.
- Acesse `/primebar/`, `/primebar/public/` ou diretamente `/primebar/public/index.php`. Se houver 403 também no arquivo direto, confira se o arquivo existe, proprietário/permissões, regras herdadas do public_html e logs de acesso/erro da hospedagem. Não remova as proteções dos diretórios privados. A causa exata do 403 da hospedagem depende desses logs.
- A atualização não modifica regras comerciais, AJAX, senhas ou esquema SQL.

## V1.5 — revisão do acesso e conexão

- Substitua todos os arquivos, inclusive `app/database.php`, `public/index.php`, `public/menu.php` e `conexao.php`. Se tiver mudado os dados do banco, transfira apenas os valores para o novo arquivo. Preserve `storage/identity.key.php`. A atualização não altera as tabelas; não reimporte SQL se a V1.1 ou posterior já estiver instalada.
- A conexão continua via PDO em `conexao.php`, agora com retorno explícito e validação do arquivo. Foram removidas opções opcionais do construtor; o fallback para TCP local só ocorre quando o socket local falha. Falhas de conexão recebem HTTP 503 e diagnóstico sem credenciais. DB-07 = arquivo ausente/ilegível, DB-08 = configuração/retorno inválido, DB-09 = falha na execução do arquivo. DB-01 a DB-06 mantêm os diagnósticos anteriores. Guarde a referência exibida e localize a linha `PrimeGest [referência]` no log PHP da hospedagem. Se a versão antiga continuar aparecendo, confira a extração e reinicie o PHP/limpe o OPcache pelo painel se disponível.
- Diagnóstico somente leitura via terminal: `php bin/diagnostico.php`. A execução não mostra credenciais nem modifica registros. Se a conexão falhar, use o código exibido para verificar PHP, host, usuário, senha ou importação do SQL.
- Testes: `php tests/connection.php`, `php tests/auth_compat.php`, `php tests/key.php`, `php tests/unit.php` (somente cópia de desenvolvimento). `python3 tests/http_smoke.py` testa o fluxo HTTP com um PDO simulado em uma cópia descartável, sem acesso ao banco real. `tests/integration.php` continua reservado a um banco real descartável.
- Nesta revisão, 53 verificações isoladas passaram (18 conexão, 11 autenticação, 4 chave, 20 regras), além de 5 verificações HTTP com conexão simulada, incluindo senha incorreta, login inicial, sessão e bloqueio de API antes da troca da senha. O ambiente não possui pdo_mysql nem servidor MySQL e não conseguiu acessar o repositório de pacotes; a causa exata da falha na hospedagem não foi confirmada. A homologação de vendas, estoque, impressão e concorrência em MySQL permanece necessária.

## V1.6 — instalação na subpasta primebar

- Extraia o ZIP **diretamente dentro de `public_html/primebar/`**. A raiz do ZIP contém `conexao.php`, `index.php`, `app/`, `public/` e as demais pastas, sem uma segunda pasta envolvente. Confirme pelo gerenciador de arquivos da hospedagem, não somente pelo Windows.
- O caminho da conexão agora é absoluto, calculado com `dirname(__DIR__)` dentro de `app/database.php`. O PHP tenta carregar o arquivo diretamente, sem depender de `is_file` ou `is_readable` antes da inclusão. O caminho não depende da URL, do diretório de trabalho nem de `DOCUMENT_ROOT`.
- DB-07: arquivo não pôde ser aberto; DB-10: open_basedir; DB-11: acesso negado; DB-08: arquivo não retornou PDO; DB-09: falha interna no arquivo.
- Pastas 755, arquivos 644; `storage/` gravável pelo PHP, sem tornar públicas as chaves. Preserve `storage/identity.key.php` se existir. Não use 777.
- O `conexao.php` permanece na raiz privada do projeto, protegido pelo `.htaccess`. Não mover para `public/`.
- Acesse `/primebar/` ou `/primebar/public/index.php`. A tela deverá indicar V1.6.
- Diagnóstico por SSH, dentro da pasta primebar: `php bin/diagnostico.php`. Somente leitura, não imprime credenciais.
- Nenhuma alteração SQL em relação à V1.5. Não reimporte o SQL se o banco já estiver atualizado.
- Os testes de conexão real e de funcionamento na Hostinger continuam dependentes do ambiente de hospedagem.

## V1.7 — conexão direta e simplificada (instrução vigente)
- `conexao.php` é autônomo: cria `$pdo` diretamente com `new PDO` usando host, banco, usuário, senha e porta, sem depender de `app/database.php`, funções auxiliares ou chaves manuais.
- `public/index.php`, `public/menu.php` e os utilitários CLI carregam diretamente esse arquivo via `require __DIR__.'/../conexao.php'`. O código dos módulos recebe o mesmo PDO.
- Removida a verificação de todas as tabelas a cada abertura de página: não há pré-validação de instalação no fluxo web. A verificação completa é opcional, via `php bin/diagnostico.php`. Os erros reais continuam tratados sem expor credenciais.
- Preserve o banco existente e `storage/identity.key.php` se houver CPF cadastrado. Não há alteração no SQL. Extraia dentro de `primebar`, sem uma pasta intermediária. Acesse `/primebar/`.
- Requisitos inevitáveis: PHP 8.2+, pdo_mysql, banco importado, credenciais e host corretos e permissões de leitura/conexão. Argon2id nativo ou sodium para autenticar, sodium para CPF.
- Os testes com PDO simulado não validam a conexão com o servidor MySQL da hospedagem.
