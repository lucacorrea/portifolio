# Diretrizes PrimeGest / Prime Bar

- Versão V1.15: vendas antecipadas nos caixas Bar e Boate, estoque compartilhado, comprovante térmico e retirada; módulos opcionais de mesas e cardápio por QR Code.
- Manter o esquema `pb_*` existente. Não criar migrations desnecessárias, não apagar dados nem redefinir usuários. Qualquer futura alteração de banco exige SQL não destrutivo e documentação.
- A única fonte de conexão é `conexao.php` na raiz do projeto, carregada com caminho absoluto. Não duplicar credenciais nem exigir `.env` nesta fase. Não publicar esse arquivo em repositório; enviar manualmente ao instalar. Conferir sua presença no ZIP de entrega.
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

## V1.20 — Impressão local
- Manter o modo navegador como padrão e opção explícita de reimpressão. Não enviar automaticamente duas vezes quando a confirmação do driver falhar.
- Conector executado no Windows, apenas loopback, origem exata e chave gerada localmente; não publicar chave, abrir porta na rede ou permitir execução arbitrária de comandos. Preferências da fila e bobina no navegador, sem mudanças de banco.
- Homologar driver, bobina, corte, permissões de rede local e saída física no computador de cada caixa. Testes simulados não comprovam a impressão física.

## V1.21 — descoberta de impressoras

- Listar automaticamente as filas instaladas no Windows na tela de Configurações. Selecionar e sincronizar sem chave manual; exigir autorização local na primeira conexão. A descoberta não devolve chave, a impressão exige chave e origem autorizada. Não salvar configurações de impressão no banco compartilhado. Preservar modo navegador e não executar impressão alternativa automaticamente em caso de falha.

## V1.22 — adicionar impressora

- Adicionar impressora abre uma lista clicável das filas reconhecidas pelo Windows. Classificar pela porta, sem afirmar Wi-Fi versus Ethernet ou disponibilidade física quando o Windows não fornece essa informação.
- Para instalar um dispositivo novo, permitir somente a abertura do assistente fixo do Windows pelo conector local, sem parâmetros arbitrários ou instalação silenciosa. Revalidar a lista de filas após a instalação e manter a autorização de impressão.
- Manter o conector restrito ao loopback e origem autorizada, as preferências locais, e a alternativa pelo navegador. Homologar USB, Wi-Fi e o driver em Windows real. Nenhuma alteração no SQL.
