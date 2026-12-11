# Diretrizes PrimeGest / Prime Bar
- V1 venda antecipada, dois caixas, retirada e estoque; V1.1 inclui mesas e cardápio QR opcionais, desligados por padrão, sem comanda pós-paga. V2 usa Consumer como referência.
- PHP organizado, PDO MySQL, conexão pelo conexao.php por decisão do responsável. Credenciais nunca versionadas. Raiz pública public/.
- Dados reais, sem mocks nas páginas. Operações críticas transacionais, autorização no servidor, auditoria e idempotência. Não apagar vendas, estoque ou retiradas: estornos rastreáveis.
- Listagem primeiro; cadastro/edição/ações em modais acionados por clique na linha. Layout grafite/dourado/branco, responsivo. Suporte com acesso completo, perfis operacionais restritos.
- Atualizar via AJAX sem recarregar, preservar carrinho e filtros. Estoque único e dois caixas independentes. Baixa na compra, retirada não baixa de novo. Nunca imprimir como documento fiscal.
- Sempre fornecer SQL para mudanças, preferencialmente migrations não destrutivas, e atualizar README e testes. Validar banco, concorrência e impressora real antes de declarar produção.

- Suporte é desenvolvedor e tem acesso a todos os módulos e configurações do proprietário; somente suporte gerencia outros suportes.
- Hash Argon2id, CPF cifrado com sodium e índice HMAC; nunca armazenar senhas em texto puro ou publicar chave/credenciais.
- Pedido de mesa pendente não baixa nem reserva estoque; baixa somente na venda paga, com revalidação transacional.

- V1.2: chave CPF aleatória criada automaticamente em storage/identity.key.php, sem chave manual em conexao.php. Preservar storage e backup da chave; migração de CPF antigo via CLI em manutenção. Não publicar ZIP com senha real. Navegação responsiva agrupada, atalhos móveis e diagnóstico de conexão sem revelar credenciais.

- V1.3: autenticação Argon2id compatível com backend nativo ou Libsodium, sem downgrade; diagnóstico de exceção com etapa e referência no log; sessão isolada por cookie próprio. Sem alteração SQL.

- V1.4: DirectoryIndex explícito na raiz e public; redirecionamentos para index.php; manter diretórios internos protegidos, preservar SQL e chave privada.

- V1.5: conexão validada com retorno PDO explícito, diagnóstico DB-07 a DB-09, classificação de códigos do construtor PDO, verificação da instalação antes de renderizar a área autenticada e CLI somente leitura. Testes HTTP simulados não substituem homologação MySQL. Sem alteração SQL; preservar credenciais e chave de CPF.

- V1.6: instalação em subpasta primebar; resolver conexao.php por dirname(__DIR__), tentar inclusão diretamente, distinguir arquivo inacessível, open_basedir e permissão. Nunca procurar credenciais em diretórios externos ou aceitar caminhos da requisição. Preservar conexão PDO, esquema e chave CPF.

- V1.7: conexao.php autônomo, único new PDO, inclusão direta pelo caminho __DIR__ das entradas web e CLI. Sem preflight do esquema nas páginas. Diagnóstico completo apenas opcional no CLI; manter proteção de credenciais, hash e permissões. Sem alteração SQL.
