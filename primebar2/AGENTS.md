# Diretrizes PrimeGest / Prime Bar

- Versão V1.15: vendas antecipadas nos caixas Bar e Boate, estoque compartilhado, comprovante térmico e retirada; módulos opcionais de mesas e cardápio por QR Code.
- Manter o esquema `pb_*` existente. Não criar migrations desnecessárias, não apagar dados nem redefinir usuários. Qualquer futura alteração de banco exige SQL não destrutivo e documentação.
- A única fonte de conexão é `conexao.php` na raiz do projeto, carregada com caminho absoluto. Não duplicar credenciais nem exigir `.env` nesta fase. Não publicar esse arquivo em repositório; enviar manualmente ao instalar. Não incluir credenciais no ZIP de entrega; fornecer somente conexao.php.example e orientar a preservar o arquivo privado existente.
- Suporte tem acesso a tudo que o proprietário vê e opera. Restringir outros perfis aos módulos e caixas autorizados no backend. Preservar hash Argon2id das senhas. CPF não exige Sodium, chave nem validação de verificadores; manter leitura de índices antigos quando a chave já existe.
- Manter transações, validação de valores no backend, proteção CSRF, idempotência, serialização pelo registro `pb_guard` e auditoria. Nenhuma baixa dupla de estoque na retirada.
- Listagem antes de cadastro; ações via linha/modal; design limpo, responsivo, menu claro. Consultas AJAX de dois segundos, preservar formulário/carrinho e evitar recarga total durante operação.
- Recursos opcionais ocultos quando desativados, inclusive acesso por URL. Preservar links antigos via redirecionamento.
- Impressões de retirada são não fiscais. Não declarar NFC-e, pagamento automático, impressão silenciosa, offline ou produção homologada sem implementação e teste real.
- Testar localmente cada mudança e relatar limitações. Proteger código e dados internos da exposição HTTP; nunca distribuir chaves privadas ou fixtures como conexão de produção.

- Minha conta deve abrir em modal acessível, com perfil, senha, CPF e atalho de usuários conforme permissões. Encerrar sessão também fica no rodapé separado do menu lateral, sempre via POST com CSRF.

- Relatórios devem compartilhar o modelo do servidor entre tela, PDF e XLSX, aplicar permissões e filtros no backend, sinalizar limites de registros e preservar valores numéricos. Manter cabeçalho Prime Bar / PrimeGest, bordas, cores da identidade, filtros e cabeçalho congelado no Excel. Não modificar SQL por ajustes visuais. Tela de relatórios deve usar categorias separadas, indicadores principais, uma tabela de detalhe por vez e apenas Baixar PDF / Exportar Excel (sem impressão gerencial direta).

- Usar máscara progressiva de CPF nos campos exclusivos e no login misto, preservar e-mails e enviar somente dígitos quando for CPF. Aceitar qualquer sequência de 11 dígitos, inclusive repetidos, mantendo índice único. Armazenar CPF novo sem pontuação em texto puro na coluna existente; não expor CPF nos relatórios nem APIs de listagem. Não alterar banco por máscaras visuais.

- Caixas Bar e Boate: produtos em duas colunas, painéis de mesma altura com rolagem interna independente, total e pagamento sempre fora da lista rolável. Todas as tabelas da interface devem ter pesquisa e paginação local (10, 20, 50, 100), mantendo busca e página durante polling e preservando as ações de linha. Exportações não são limitadas pela paginação visual.

- Cancelamento de venda disponível para suporte, proprietário e operadores do próprio caixa; validar vínculo no backend, turno aberto, ausência de retirada, saldo em dinheiro, motivo e estorno transacional com auditoria. Reembolso manual. Centralizar comprovante somente na modal, preservar alinhamento à esquerda na impressão térmica.

- V1.15: manter PDV dedicado a vendas; separar gestão do turno e histórico em áreas próprias para cada caixa. Preservar carrinho e estado das buscas ao alternar áreas. Mostrar status compacto do turno e direcionar à abertura quando fechado. Histórico recente até 100 por caixa, com pesquisa, paginação, comprovantes e cancelamento autorizado. Usar atalhos de pagamento e filtro de categoria, mantendo duas colunas e rolagem independente.

- V1.16: retirada com pesquisa parcial no banco e seleção explícita de comprovante; preservar autorização de entrega, validação de retirada e proteção contra respostas antigas. Ícones locais nas quatro formas de pagamento dos dois PDVs. Sem alteração de esquema.

- V1.17: F11 e botão de tela cheia apenas nos PDVs; restaurar navegação ao sair, preservar carrinho e modais. Operador CAIXA pode consultar, pesquisar e registrar retiradas somente de seu caixa; suporte, administrador e ENTREGA podem operar ambos. Validar escopo no backend também na contagem de pendências.

- V1.18: botão Limpar na retirada reinicia somente a consulta visual, cancela sugestões e invalida respostas antigas. Preservar a confirmação de operações pendentes e devolver o foco ao campo.

- V1.19: pesquisa e consulta direta de retirada devem filtrar no servidor por venda PAGA e existência de item com qty > delivered, mantendo o escopo do caixa e o histórico intactos.

- V1.23: impressão exclusivamente via navegador (window.print), sem conector, Python ou PowerShell no caixa. Não prometer enumeração, seleção persistida pelo site ou impressão silenciosa de dispositivos locais. Preferência de bobina por navegador. Preservar comprovantes, reimpressão e validações da venda. Atalhos F2/F4/F6/F7/F8/Enter/F11 nos dois PDVs, sem interferir com leitura de código de barras, modais ou confirmação do pagamento.

- V1.24: leitor em modo teclado HID com sufixo Enter. F2/foco na pesquisa do PDV para leitura exata de barcode, adicionando uma unidade por leitura com estoque, caixa aberto e conexão válidos, sem confirmar venda. Preservar zeros à esquerda, pesquisa manual e atalhos. Comprovantes pagos incluem Code 128-B vetorial com token existente; leitura na retirada consulta o backend e mantém escopo e pendência, sem entregar automaticamente. Nenhuma alteração de esquema nem dependência local. Homologar leitor e impressão físicos.

- V1.25: Code 128-C com token reversível de 20 dígitos, preservar códigos antigos e validação no servidor. Enter com busca vazia finaliza mediante confirmação; busca preenchida continua leitura. PDV fechado sem produtos nem pagamento, com abertura ou recuperação idempotente de venda anterior. Não alterar SQL.

- V1.26: Code 128-C em largura física de 42,29 mm, 25 mm de altura e margens de 12 módulos. Enter após consulta concluída e conferência registra todos os itens pendentes; não acionar durante leitura/consulta ou repetição de tecla. Manter retirada parcial e idempotência. Sem alteração SQL.

- V1.27: PWA instalável com manifesto e ícones locais, escopo relativo, botão de instalação no login/Minha conta e instruções Safari. Preservar operação online, não armazenar HTML autenticado, APIs, credenciais ou dados comerciais no service worker e não implementar fila offline. Não recarregar automaticamente durante operações. Sem migração SQL.

- V1.29: duas vias separadas do mesmo comprovante, Cliente e Caixa, com um Enter por chamada de window.print e foco explícito na próxima ação. Não duplicar venda ou estoque. Comprovante compacto sem reduzir dimensões ópticas do Code 128-C. Nunca afirmar impressão física confirmada pelo navegador. Sem alteração SQL.

- V1.30 substitui a restrição offline da V1.27 por contingência local explícita: catálogo mínimo temporário, pedidos não pagos e revisão online pelo mesmo operador, sem cache de sessão, APIs ou dados pessoais; sem comprovante/retirada offline. Validar turno original e chave idempotente. Toda mensagem de erro deve trazer referência; registrar ocorrências servidor sem credenciais. Bloquear abertura de ambos os caixas sem pelo menos um produto ativo no backend transacional e na UI. Sem migração SQL. Não declarar operação financeira offline integral.

### V1.31 — modo local portátil
- Não exigir XAMPP ou Docker. Usar PHP FastCGI, MariaDB e Caddy portáteis, com dados privados fora da pasta do código e HTTPS na LAN.
- Banco local é autoridade única quando em operação local; não habilitar escrita simultânea em hospedagem, não mesclar dumps ou prometer sincronização inexistente.
- Confirmar vendas e retiradas apenas com transação no banco autoritativo; conservar idempotência, bloqueio de caixa sem produto ativo e referências dos erros.
- Dinheiro pode ser registrado sem WAN; PIX/cartão requerem confirmação externa (PB-PG-001). PWA de contingência não emite comprovantes definitivos se a LAN cair.
- Não distribuir credenciais fixas no modo local; gerar no primeiro início; proteger dados, certificados e backups. Não modificar banco existente em nova inicialização. Preservar conexão da hospedagem.

### V1.32 — operação local contínua e réplica
- Uma única autoridade gravável (local); jamais promover automaticamente a réplica hospedada ou aceitar vendas/retiradas remotas concorrentes. Bloqueio de escrita no PHP inclusive cardápio, com referência PB-SYNC-004.
- Sincronizar somente snapshots transacionais validados, com TLS, segredo privado, hash de base, revisão monotônica, confirmação idempotente, estado persistido e bloqueio de divergência. Não alterar esquema nem perder dados; limite explícito de tamanho; `pb_login_limits` independente. Proteger informações pessoais, hashes e backups.
- Início automático após preparação e login Windows, sem XAMPP/Docker. Informar sempre que LAN e PC devem permanecer ligados, autorização externa de PIX/cartão e que homologação real de Windows/MariaDB/Hostinger ainda é necessária. Manual principal: local/HIBRIDO.md.
