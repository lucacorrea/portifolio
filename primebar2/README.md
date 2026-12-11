# PrimeGest V1.34 — Prime Bar

Aplicação reconstruída na camada de entrada, autenticação HTTP, navegação e interface. Reutiliza as regras comerciais, hash de senhas, CPF simplificado e consultas compatíveis com o banco V1.1–V1.7. A V1.33 acrescenta uma tabela não destrutiva de reserva offline, criada automaticamente.

## V1.34 — mesma interface online e offline

**Atualização:** backup dos arquivos e banco; substituir os arquivos desta versão na mesma pasta HTTPS da Hostinger. Preserve `conexao.php`, `storage/` e o IndexedDB do navegador. Não limpe dados do site com vendas pendentes. Nenhum SQL novo em relação à V1.33. Se ainda faltar `pb_offline_stock`, o sistema tenta criá-la quando prepara o caixa; alternativa `database/migration_offline.sql`. Nenhum servidor local, CMD, XAMPP ou Docker.

- A atualização do service worker é solicitada no acesso online. A V1.34 usa a mesma interface de painel em `index.php`, com menu, modais e navegação originais. O antigo `offline.html` é somente um redirecionamento. O SW intercepta **apenas URLs exatas da aplicação**, nunca outros sites, APIs, POSTs ou caminhos de outros sistemas. As páginas reais são sempre buscadas pela rede primeiro; cache contém arquivos estáticos e modelos de interface sem credenciais. Não há alteração de rede, proxy ou conexão do navegador.
- Faça login online, abra os caixas e acesse cada PDV no aparelho autorizado até aparecer Offline pronto. O painel salva a última consulta autorizada no IndexedDB, por até 12 horas; dados comerciais e a listagem autorizada podem permanecer no perfil do navegador. Use somente dispositivo protegido e não compartilhado. Novo login, alteração de senha/CPF e administração de usuários exigem rede. Logout online invalida a sessão local e bloqueia outras abas; pendências são preservadas. Sem rede não é possível revogar a sessão do servidor; logout exige reconexão. Não armazenamos senha nem CSRF no modelo/snapshot local. Sessão expirada ou revogada exige login online; não há validação de revogação enquanto totalmente desconectado.
- A navegação continua em todas as áreas autorizadas: visão geral, Bar, Boate, turnos, histórico, retirada, produtos/estoque, mesas, usuários, configurações e relatórios. Ao perder a rede o status muda; o carrinho permanece. Vendas em dinheiro usam exclusivamente a reserva previamente autorizada; comprovantes têm código estável, duas vias e aviso de retirada local. Retirada integral de venda offline somente no aparelho emissor antes do envio. Uma operação online com resposta perdida não vira uma nova venda offline. Nunca receber novamente por causa de falha na resposta. Reenvios idempotentes e pendências rejeitadas para conferência. Reautenticar com operador original se sessão expirou.
- Mesas: pedidos internos não pagos podem ser guardados e enviados com a mesma chave; erros de validação ficam visíveis. Cardápio por QR mantém a interface e catálogo previamente consultado, permite guardar pedido não pago na aba, com reenvio ao reconectar (não garante persistência se fechar a aba). Preço, estoque e autorização são confirmados pelo servidor; não são comprovantes de retirada.
- Histórico/detalhes de vendas e pedidos consultados ficam em cache de leitura. Relatórios previamente consultados são exibidos como última consulta; para outros filtros há uma visão parcial dos dados locais, não um relatório completo do MySQL. Impressão da consulta local disponível, PDF/XLSX oficiais online. Indicadores locais não substituem fechamento financeiro. Cadastros e alterações de estoque, turno, usuário, mesa, configurações, cancelamentos e pagamento de pedidos exigem rede e validação no servidor. PIX/cartão não são autorizados offline. Não há garantia de retirada em dispositivo diferente desconectado.
- Ao voltar a rede, o polling, evento online e foco verificam o servidor, renovam CSRF se necessário, atualizam o estado e retomam sincronização automática. Background Sync é opcional, conforme navegador. Não desligue o aparelho nem apague IndexedDB enquanto houver operações pendentes.

**Homologação:** testes de sintaxe PHP/JS, testes simulados do SW (escopo, rede/retorno, isolamento de URLs), reserva, fila persistente/idempotência, abertura de caixa e DOM Chromium com API/armazenamento simulados (`tests/same_screen_offline.py`). A navegação Chromium para servidor/HTTPS de teste foi bloqueada por ERR_BLOCKED_BY_ADMINISTRATOR; não houve teste integrado real de Service Worker + IndexedDB + Hostinger nem homologação com impressora física. Antes de dinheiro real: subir em homologação, entrar online em cada perfil, preparar a reserva, desconectar/reconectar de fato, recarregar a mesma página, consultar todas as áreas, vender, imprimir, retirar no emissor, verificar pedidos e confirmação única no MySQL, testar outras abas e conferir o saldo. Não limpar dados com pendências. Esta versão não promete operação financeira integral em vários navegadores desconectados.

## Histórico V1.33 — arquitetura anterior (substituída)

**Atualização:** faça backup e publique os arquivos desta versão por HTTPS no mesmo endereço do sistema. Preserve `conexao.php`, o banco existente e `storage/`. Não é necessário instalar XAMPP, Docker, servidor local, PHP/MariaDB no computador, configurar chaves de sincronização ou executar CMD. Se chegou a implantar a V1.32, retire os arquivos antigos `local/`, `sync.php` e inicializadores do servidor e desative o sincronizador híbrido anterior; não utilize as duas arquiteturas em paralelo. A V1.33 é baseada na V1.30 e conserva as vendas online, retirada, estoque e comprovantes.

1. Faça login com internet no navegador de uso do caixa, abra o turno e acesse o PDV. Aguarde **Offline pronto** na barra superior. A preparação solicita armazenamento persistente quando suportado e cria `pb_offline_stock` automaticamente no MySQL, se a conta tiver permissão CREATE. Se não tiver, importe `database/migration_offline.sql` uma única vez. Não importa o SQL completo de instalação em banco existente.
2. O banco oficial é exclusivamente o MySQL da hospedagem. O IndexedDB guarda uma reserva por turno/aparelho, vendas em dinheiro e seu estado de envio. Por padrão a reserva inicial de cada produto é até 30 unidades, aproximadamente um terço do saldo livre (apenas se houver ao menos duas unidades livres); não é reposição automática ilimitada. Estoque reservado não fica disponível para vendas ou baixas online. É necessário preparar cada turno enquanto online. O aparelho original mantém a reserva; não troque de aparelho ou perfil durante o turno. A autorização local dura 12 horas, sem apagar vendas pendentes.
3. A tela offline abre automaticamente quando uma perda de rede é detectada no PDV sem operação online incerta; também pode ser aberta pelo botão Offline. Em caso de resposta perdida numa venda online, mantenha o identificador original e recupere essa operação antes de vender novamente. O Service Worker guarda apenas a interface pública offline, sem copiar páginas privadas, senha ou CPF. O carrinho é transferido somente para itens e preços compatíveis com a reserva. Reveja os itens antes de receber.
4. Receba dinheiro, registre a venda local e imprima as duas vias em chamadas separadas. O mesmo código de barras é preservado após sincronização. A retirada integral offline é permitida **somente no aparelho emissor, antes de começar o envio**. Em outro aparelho, aguarde a confirmação do servidor. PIX/cartão exigem autorização externa; não são confirmados offline. Abertura/fechamento de turno, cadastro, administração e relatórios completos continuam online. Não é offline integral entre aparelhos desconectados.
5. O envio é automático quando a internet volta, na tela online ou offline, e pode ocorrer por Background Sync nos navegadores compatíveis. O servidor valida usuário, turno, reserva, preço e chave idempotente; venda, baixa e retirada local são gravadas na mesma transação. Se a sessão expirar, entre novamente com o operador original. Se uma venda não puder ser aceita, a pendência permanece para conferência, com referência. Não receba de novo. Feche o turno online pelo mesmo aparelho somente depois de sincronizar. O fechamento libera a reserva restante. Não apague dados do navegador, não use janela privada e não remova a instalação com pendências. Caso o aparelho seja perdido, a reserva deve ser conciliada pelo suporte, sem baixa arbitrária. Exportação JSON de pendências é para conferência, não restauração automática.

**Validação desta versão:** sintaxe PHP/JS, `node tests/browser_offline_paid.js`, `php tests/browser_offline_reserve.php`, `node tests/pwa.js`, `php tests/unit.php`, `php tests/offline_rules.php`, `php tests/cash_snapshot.php` e `php tests/cancel_sale.php`. Testes de regras e IndexedDB/servidor simulados; o teste adicional `python tests/browser_offline_idb.py` foi bloqueado pela política de navegação do Chromium neste ambiente (ERR_BLOCKED_BY_ADMINISTRATOR). Não houve homologação no MySQL/Hostinger nem teste físico de impressora. Os scripts de teste históricos da V1.30 não são o roteiro de validação da nova tela offline. Antes de produção, testar dois turnos, estoque compartilhado, perda de rede e de resposta, reabertura, sincronização e retirada em aparelho distinto. Manter backup e não operar dinheiro real até homologar.

## Atualização V1.30 — referências, abertura de caixa e contingência offline

- Erros de regra e de servidor: código + identificador de ocorrência, com referência no log PHP (`PrimeGest ...`). A API retorna `reference`; erros locais de navegador têm referência determinística PB-WEB/PB-OFF, sem log no servidor quando não existe conexão. PB-BD-001 identifica a ausência de `pb_guard.id=1`; PB-CX-001 bloqueia abrir qualquer caixa sem produto ativo cadastrado (não exige saldo positivo). A validação é também no PHP, dentro da transação.
- Em HTTPS, entre online com o usuário autorizado, abra **Offline** na barra superior e habilite em aparelho privado/protegido. O catálogo mínimo (sem CPF, e-mail, custo, token de sessão ou histórico) e os IDs de turnos abertos ficam no armazenamento local por até 12 horas após atualização. O service worker guarda apenas arquivos estáticos públicos. A tela de contingência abre mesmo após recarregar sem rede, se a instalação do worker já concluiu. Encerrar sessão limpa o catálogo; pedidos permanecem associados ao operador. Não usar dispositivo compartilhado sem controle físico.
- Guarde pedidos offline no PDV já aberto ou na tela de contingência. Não são vendas pagas; não receba pagamentos nem faça retirada até o servidor confirmar. Não há abertura/fechamento de caixa, alteração de estoque, autenticação, relatórios ou comprovantes válidos sem rede. Ao retornar online, o botão Offline mostra a fila. Entre com o mesmo usuário, revise cada pedido e confirme o pagamento; o servidor revalida turno original, preço, estoque e permissão. A mesma chave de requisição protege reenvios incertos. Se houver conflito, revise com suporte; não descarte uma operação já enviada ou com pagamento recebido. Não há cobrança automática.
- Não limpe os dados do navegador enquanto houver pedidos pendentes. Utilize uma única janela de contingência por dispositivo. O armazenamento local não é backup, nem substitui um servidor local compartilhado. Para operação integral sem internet entre múltiplos caixas, use uma implantação PHP/MariaDB em rede LAN com servidor local e sincronização projetada separadamente.
- Sem alteração de esquema ou SQL novo. Preserve `conexao.php`, banco e `storage`. Teste em produção controlada com dois caixas, queda e retorno de rede, conflito de estoque, turno encerrado e resposta perdida antes de usar na operação real.

## Atualização V1.29 — duas vias separadas e compactas

- Ao concluir a venda (ou consultar o histórico), o comprovante abre com foco no botão de impressão. Primeiro Enter solicita **1ª via · Cliente**; após sair da janela de impressão, o próximo Enter solicita **2ª via · Caixa**. Cada chamada contém apenas uma via. A confirmação nativa de cada impressão continua dependendo do navegador; não é possível detectar se o papel saiu ou se o diálogo foi cancelado. Use uma cópia por impressão.
- Ambas as vias preservam o mesmo token, venda e código de barras. Reimpressão disponível sem nova venda. A altura foi reduzida por espaçamento, agrupamento dos dados e linhas de itens mais compactas, preservando largura e altura ópticas do Code 128-C da V1.26. Corte e margens finais dependem do driver da impressora. Não há migração SQL. QR e teste de impressão permanecem independentes.

## Atualização V1.27 — aplicativo instalável (PWA)

- O PrimeGest pode ser instalado pelo navegador, com ícone próprio e modo standalone. Manifesto, ícones 192/512, maskable, ícone iOS e service worker na raiz, com escopo relativo à pasta de implantação (inclusive `/primebar/`). Não requer loja, APK, conector ou SQL novo.
- Após publicar em HTTPS, abra o login ou Minha conta e clique em **Instalar aplicativo**. Chrome/Edge/Android poderão apresentar a confirmação nativa; se indisponível, use o menu do navegador. No iPhone/iPad, Safari → Compartilhar → Adicionar à Tela de Início (Abrir como App, se oferecido). A disponibilidade depende do navegador. O aplicativo usa o mesmo banco, login e permissões; pode exigir login novamente após instalar.
- O service worker não guarda páginas autenticadas, APIs, relatórios, credenciais ou operações em cache, não enviava vendas em segundo plano e não habilitava operação offline na V1.27 (substituído pela contingência V1.30). Se a entrada falhar por falta de rede, apresenta mensagem genérica para tentar novamente. O fluxo de recuperação idempotente existente permanece. Fechar e reabrir o aplicativo online permite carregar a versão publicada; não force recarga durante operações.
- Preserve `conexao.php` e `storage` privados. Envie `manifest.webmanifest`, `sw.js`, `assets/pwa.js` e `assets/pwa/` junto aos demais arquivos. Confirme HTTPS, abertura do manifesto, ícones e worker sem erro; teste a instalação real em Android e iOS e a impressão no dispositivo antes de utilizar como caixa.

- Validação local: 153 verificações HTTP/Chromium com PDO e operações simulados, 13 verificações de manifesto/worker (`node tests/pwa.js`) e 4 verificações da interface (`python tests/pwa_browser.py`, evento de instalação simulado). Instalação real via HTTPS, Android/iOS e impressora física ainda não homologados.

## Atualização V1.26 — leitura próxima e retirada pelo Enter

- Código de barras Code 128-C com largura física de 42,29 mm, altura de 25 mm, 12 módulos de silêncio em cada lado. Dimensionado para dois pontos por módulo em impressora de 203 dpi, nas bobinas 58 e 80 mm. Token e compatibilidade anteriores preservados. A distância efetiva depende da óptica, contraste, papel e escala de impressão. Imprimir em 100% e testar fisicamente.
- Na retirada, o sufixo Enter do leitor consulta a venda. Depois de conferir os itens, um novo Enter no campo da consulta registra todas as quantidades pendentes. Há uma pausa de segurança de 300 ms após a consulta, sem repetição por tecla mantida. O botão Registrar retirada mantém a seleção parcial. O servidor valida estado, permissão e quantidades; a tentativa incerta mantém a mesma chave de operação. Nenhuma alteração SQL.
- Validação V1.26: 153 verificações HTTP/Chromium, 50 decodificações digitais a 203/300 dpi, 29 verificações de consulta, 20 de cancelamento e 21 unitárias. Banco simulado; teste óptico físico e MySQL da hospedagem pendentes.

## Atualização V1.25 — leitura térmica, Enter e caixa fechado

- O Code 128-C converte o token hexadecimal de 16 caracteres em 20 dígitos decimais (BigInt, reversível), reduzindo a largura de 231 para 165 módulos com margens de silêncio. Barras de 22 mm de altura, largura máxima de 48 mm na bobina de 58 mm e 66 mm na de 80 mm. A retirada converte a leitura numérica de volta ao token existente; o código hexadecimal impresso e comprovantes anteriores continuam válidos. Não há mudança de banco. Testar impressão agora inclui código de barras demonstrativo. Use escala de 100%, bobina correta e sem cabeçalhos/rodapés do navegador. Homologar leitura física.
- Enter com pesquisa vazia inicia a confirmação da venda; com texto preenchido mantém leitura exata de produto, sem finalizar. O leitor deve usar modo HID com um único sufixo Enter. Caixa fechado: PDV exibe somente aviso e abertura de caixa, sem produtos ou pagamento. Atualiza automaticamente ao abrir/fechar. Se houver venda previamente enviada com resposta incerta, oferece apenas consulta da operação pendente com a mesma chave idempotente, não uma nova venda.

- Validação V1.25: 149 verificações HTTP/Chromium, 50 decodificações ópticas digitais Code 128-C a 203 dpi, 29 verificações de consulta, 20 de cancelamento e 21 unitárias. PDO simulado; hardware e MySQL real não homologados. O teste opcional `tests/barcode_decode.py` usa Node, CairoSVG, Pillow e ZBar apenas no ambiente de desenvolvimento, não na hospedagem.

## Atualização V1.24 — leitor de código de barras (bip)

- Utilize leitor USB ou Bluetooth no modo teclado HID, configurado para acrescentar Enter (CR) ao fim da leitura. Não é necessário conector local do PrimeGest. No cadastro de produtos, preencha Código de barras com o valor lido, sem retirar zeros à esquerda.
- No PDV Bar ou Boate, pressione F2 ou clique na pesquisa antes de ler. Cada leitura exata de um produto ativo adiciona uma unidade ao carrinho, respeitando estoque, turno aberto, conexão e operação pendente. O campo é limpo após sucesso. Leituras repetidas somam unidades; códigos desconhecidos não adicionam nem finalizam vendas. A busca por nome e os atalhos de pagamento permanecem. Não aponte o leitor para o campo de dinheiro recebido; use F2 para retornar à pesquisa.
- O comprovante de venda paga contém Code 128-B vetorial com o token de retirada, checksum e margens de silêncio; permanece legível manualmente. Na retirada, focalize o campo de consulta e leia o código impresso. O Enter consulta diretamente o token completo no servidor e não registra a entrega. Mantém o filtro de comprovantes pendentes e as permissões por caixa. O botão Limpar prepara a próxima consulta.
- Sem alteração de SQL, sem dependência adicional em produção e sem alteração no conexao.php. Foram aprovadas 139 verificações HTTP/Chromium com PDO simulado; leitor e impressora físicos ainda precisam de homologação.

## Atualização V1.23 — impressão web e atalhos do PDV

- Implantação totalmente web: PHP na Hostinger e JavaScript no navegador. Não exige conector local do PrimeGest, Python ou PowerShell. Substitui a abordagem de conexão direta das versões V1.20–V1.22; funções de descoberta/pareamento do conector foram removidas.
- Configurações → Impressão térmica: selecionar 58/80 mm (preferência deste navegador) e Testar impressão. No diálogo do navegador, escolher Destino (impressora USB ou de rede já reconhecida pelo sistema operacional) e imprimir. A lista e a lembrança do destino são controladas pelo navegador, não pelo PHP. O site não enumera impressoras nem garante impressão silenciosa, instalação de driver ou confirmação física. O comprovante é apresentado para impressão após o registro confirmado da venda; cancelar o diálogo não cancela a venda. A reimpressão pelo histórico permanece.
- Atalhos nos dois PDVs: F2 buscar produto; F4 dinheiro; F6 PIX; F7 débito; F8 crédito; Enter finalizar quando o foco estiver fora de outros controles, no botão de venda ou no valor recebido; F11 tela cheia. O Enter no campo de busca continua reservado à leitura de código de barras. Confirmação do recebimento, caixa aberto, carrinho, validação de dinheiro e idempotência permanecem. Atalhos de venda não atuam dentro de modais; o navegador pode reservar teclas de função. Os botões continuam disponíveis.
- Atualização: manter o `conexao.php` privado existente no VS Code e na Hostinger. Este pacote inclui apenas `conexao.php.example` para novas instalações. Não importar novo SQL. Se estiver atualizando a V1.20–V1.22, remover do repositório `impressora-local/`, `assets/PrimeGest_Conector_Windows.zip` e `tests/printer_bridge.py` caso ainda existam; são obsoletos. O código atual não chama o conector.

## Atualização V1.19 — somente comprovantes pendentes

A pesquisa por venda e por código, inclusive consulta direta por código completo, retorna exclusivamente vendas pagas com pelo menos um item ainda a entregar. Retiradas parciais permanecem pesquisáveis; vendas canceladas e totalmente retiradas ficam fora da consulta de retirada, sem excluir histórico. A confirmação da entrega permanece visível até limpar a consulta. Sem mudança no SQL.

## Atualização V1.18 — limpar comprovante

Na retirada de bebidas, o botão Limpar apaga o campo, as sugestões e o comprovante consultado, devolvendo o foco ao campo. Respostas de consultas anteriores são descartadas. Uma retirada com confirmação pendente deve ser resolvida antes de limpar; nenhum dado comercial é modificado pelo botão. Sem alteração de banco ou conexão.

## Atualização V1.17 — tela cheia e retirada nos caixas

No PDV Bar ou Boate, F11 alterna o modo tela cheia e oculta o menu lateral. Há também o botão Tela cheia / Sair da tela cheia. O navegador pode reservar F11: nesse caso, a interface acompanha a alteração de tamanho quando detectada; o botão usa Fullscreen API (ou expansão local se indisponível). Em modo nativo do navegador, F11 é necessário para sair do fullscreen do próprio navegador. O menu retorna ao sair do PDV, sem recarregar nem limpar o carrinho. Operadores CAIXA passam a pesquisar e registrar retiradas do próprio caixa; contagem de pendências, pesquisa, consulta por código e registro usam o mesmo escopo no PHP. Suporte, proprietário e perfil Entrega mantêm acesso aos dois caixas. Corrigido também o campo de vendas em dinheiro do resumo do turno para usar `dinheiro`, retornado pelo PHP. Não altera SQL nem conexão.

## Atualização V1.16 — pesquisa de comprovantes e ícones do PDV

Retirada de bebidas pesquisa no banco por prefixo do número da venda ou trecho do código de retirada, com sugestões após 280 ms e até 15 resultados por consulta. Use `#` para pesquisar exclusivamente por número; selecione um comprovante para consultar os itens. O código completo de 16 caracteres continua funcionando diretamente. Resultados exibem caixa, data, total e situação. A consulta é somente leitura, restrita a suporte, administrador e entrega (na V1.16; V1.17 inclui operadores com escopo do próprio caixa); o registro da retirada continua usando as validações e transações anteriores. Não há alteração no SQL. Os dois PDVs possuem ícones locais SVG para dinheiro, PIX, débito e crédito, sem dependências externas. A gestão do turno em largura completa da V1.15.3 permanece.

## Atualização V1.15 — PDV dedicado

Caixa Bar e Caixa Boate possuem três áreas separadas na navegação interna: **PDV** (apenas produtos, carrinho e pagamento), **Gestão do turno** (abertura, saldo esperado, total de vendas, suprimento, sangria e fechamento) e **Histórico de vendas** (até 100 vendas recentes por caixa, busca, paginação, comprovante e cancelamento conforme permissões). O indicador de turno do PDV encaminha para a gestão quando fechado. O carrinho, pesquisa, categoria e método de pagamento permanecem ao alternar áreas durante a sessão. As permissões e a atualização AJAX de dois segundos são preservadas. Para consultar períodos anteriores, use Relatórios. A consulta de vendas recentes do administrador agora retorna até 100 por caixa, em vez de 100 somadas. Nenhuma alteração de esquema ou configuração de conexão; preserve o `conexao.php` privado na hospedagem e a pasta `storage`. Esta entrega é de organização do PDV, não a correção integral das pendências de homologação.

## Atualização V1.12 — relatórios

Central de relatórios com abas Visão geral, Estoque, Vendas e Fechamentos, filtros de período e caixa, até quatro indicadores principais e uma tabela de detalhes por vez. O cabeçalho institucional permanece nos arquivos exportados. As seções usam o mesmo modelo gerado no PHP para a tela, download real PDF (A4 paisagem) e Excel (.xlsx OOXML). Os arquivos têm identificação, data, responsável, filtros, fonte e detalhes. No Excel: abas Indicadores, Estoque, Movimentações, Vendas, Pagamentos e Fechamentos conforme o tipo de relatório e as permissões do usuário, bordas, valores numéricos, filtros e cabeçalho congelado. Sem dependência de Composer, ZipArchive, serviços externos ou novas extensões; iconv melhora a representação de acentos no PDF. O PDF tem cabeçalho repetido e páginas numeradas. A impressão gerencial direta foi removida da tela; Baixar PDF e Exportar Excel continuam disponíveis. A impressão de comprovantes de venda permanece. Os downloads consultam novamente o servidor para obter os dados mais recentes com os filtros aplicados; alterações ocorridas depois da última atualização da tela podem aparecer no arquivo.

A consulta mantém o limite original de 1.000 registros por seção de detalhes, com aviso explícito na tela e nos arquivos quando o limite é atingido. Reduza o período para conferir todos os registros. O estoque continua compartilhado entre os caixas; os saldos são atuais, não históricos. O filtro de caixa se aplica a vendas, pagamentos e turnos. O PDF e o XLSX respeitam a mesma autorização do relatório HTTP. Nenhum SQL ou configuração de conexão foi alterado.

Teste adicional: `php tests/report_exports.php` (gera os arquivos de teste em uma pasta indicada como argumento, se desejado). O teste HTTP/Chromium utiliza PDO e APIs simulados; falta homologar a exportação com o banco real da Hostinger. Não publique a conexão no GitHub.

## Histórico — Atualização V1.9

Modal Minha conta inspirada no Obras360 e adaptada às cores do PrimeGest, com nome, e-mail, perfil, alteração de senha, CPF, atalho de usuários para suporte/administrador e saída. O rodapé do menu lateral também oferece Encerrar sessão, separado dos links operacionais. Ambos usam o logout existente via POST e CSRF. Nenhuma mudança de banco ou credenciais.

Se a implantação é via GitHub/VS Code, sincronize os arquivos versionados. Preserve o `conexao.php` instalado diretamente no hPanel, pois o `.gitignore` o mantém privado. Não publique senhas nem chaves no GitHub. Se a implantação apagar arquivos não versionados, restaure a configuração e a chave privada na hospedagem.

## Instalação na Hostinger (banco existente)

1. Faça backup dos arquivos e do banco. Se existir, guarde `storage/identity.key.php` (chave de CPFs já cadastrados). Não perca essa chave.
2. No hPanel, abra `public_html/primebar`. Envie o ZIP diretamente pelo gerenciador de arquivos e extraia **dentro dessa pasta**, sem criar uma subpasta extra. Substitua os arquivos anteriores. Evite deixar o ZIP ou backups no diretório público.
3. Confira no próprio gerenciador da Hostinger que `conexao.php` está visível ao lado de `index.php`. Se não estiver, envie esse arquivo diretamente, separado do ZIP. Use o arquivo privado existente, já configurado para o banco informado; em instalação nova, copie o modelo conexao.php.example para conexao.php e preencha as credenciais privadamente. Não use FTP/Git que ignore o arquivo privado (ele consta em `.gitignore` para impedir a publicação acidental de credenciais).
4. Preserve/restaure a chave `storage/identity.key.php` se havia CPFs registrados. Ela não é distribuída no ZIP. A chave é opcional e usada somente para reconhecer índices de CPFs antigos. Não altere credenciais se já foram atualizadas na hospedagem.
5. Acesse `https://lucascorrea.pro/primebar/`. Os links antigos `/primebar/public/index.php` e `/primebar/public/menu.php?t=...` redirecionam para as novas entradas.

**Não importe SQL novamente.** O arquivo `database/primebar.sql` é uma cópia exata do SQL anterior, mantida apenas como referência/instalação em banco vazio; `database/migration_mesas.sql` é a migração histórica, não executar em banco atualizado. O sistema não cria, altera ou exclui tabelas durante a execução. Se o banco tiver somente a versão V1.0, será necessário verificar a migração histórica antes de ativar funcionalidades V1.1; a entrega pressupõe o SQL V1.1 ou posterior já aplicado.

## Requisitos

PHP 8.2+ com PDO MySQL habilitado, Argon2id nativo ou sodium (para verificação de senhas Argon2id existentes; CPF não exige sodium), MySQL/MariaDB compatível com a estrutura atual, HTTPS. O CPF novo não precisa de arquivo de chave nem de permissão de escrita em storage. Apache/LiteSpeed deve respeitar `.htaccess` para negar acesso a arquivos internos. Não publique `conexao.php` no GitHub. A conexão usa diretamente o PDO do arquivo e não depende de `.env`, instalador ou chave manual. O fuso de horário é UTC−04:00, usado em Coari/AM.

## Acesso

Use o suporte existente e a senha atual do banco. Em instalação nova com o SQL V1.1 original, o e-mail é `suporte@primegest.local` e a senha inicial é a mesma fornecida na entrega anterior; a troca no primeiro acesso é obrigatória. Nenhuma senha existente foi redefinida. Suporte tem todas as permissões do administrador e pode cadastrar outros funcionários. CPF é opcional e não é necessário para login por e-mail.

## Módulos

- Caixas Bar e Boate: abertura e fechamento, suprimento, sangria, venda antecipada, pagamento registrado em dinheiro/PIX/cartão, troco, histórico, cancelamento autorizado antes da retirada.
- Estoque compartilhado: produtos, custo, preço, entrada, perda, ajuste, alerta de mínimo, histórico, baixa na venda e estorno no cancelamento. Retirada não baixa o estoque novamente.
- Retirada: código do comprovante, quantidades parciais ou totais; idempotência e validação no servidor.
- Relatórios: posição do estoque, movimentações, vendas, formas de pagamento e fechamento por período; impressão, PDF e Excel com layout profissional.
- Mesas/cardápio: recursos opcionais controlados pelo proprietário ou suporte, preservando as preferências já existentes em `pb_features`. QR Code local por mesa, pedidos internos/online, pagamento no caixa, recusa, rotação do link. Não cobra online.
- Atualizações AJAX a cada dois segundos, sem reload das telas comerciais. Carrinhos, busca e formulários são preservados. Alterações de perfil ou encerramento de sessão exigem nova autenticação.
- Impressão térmica: bobinas 58/80 mm via driver do sistema operacional e diálogo de impressão do navegador. Documento sem valor fiscal. Impressão silenciosa e NFC-e não fazem parte desta versão.

## Arquivos

`index.php` (login e API), `menu.php` (cardápio público opcional), `conexao.php` (única conexão), `app/bootstrap.php` (sessão e diagnósticos), `app/core.php`, `app/read.php`, `app/security.php`, `app/tables.php` (regras compatíveis com o esquema anterior), `assets/` (nova interface, AJAX, impressão e QR), `public/` (redirecionamento de URLs legadas), `storage/` (chave privada, não incluída), `database/` (SQL original), `tests/` (testes de desenvolvimento protegidos).

## Testes e limitações

- Sintaxe PHP/JS e SQL original comparado byte por byte.
- 20 verificações de domínio e 9 de compatibilidade de hash/credenciais.
- 33 verificações de HTTP/Chromium: modal de conta, atalhos, logout, proteção da API após logout, interface mobile,  arquivo ausente, driver ausente, URL legada, formulário, rejeição de senha incorreta, login PHP com PDO simulado, interface com API simulada, polling, impressão acionada, retirada, ativação de módulos, QR e layout a 390 px. Chromium não permite navegar até o servidor local neste ambiente; o HTML produzido pelo PHP foi renderizado em isolamento, com assets reais e respostas API simuladas.
- O ambiente não tem `pdo_mysql` nem MySQL/MariaDB. Não houve conexão com a hospedagem ou execução real das transações SQL. Não há dados fictícios ou conexão simulada no código de produção. O teste `tests/http_browser.py` cria o double em uma cópia temporária. `tests/integration.php` só deve ser executado em banco descartável com credenciais de teste — nunca no banco real.
- A impressão física e os testes simultâneos entre os dois caixas precisam de homologação no estabelecimento. O usuário já relatou e mostrou o acesso ao painel V1.8 na Hostinger; a V1.9 ainda não foi implantada lá.

Caso o `conexao.php` esteja ausente, o sistema informa especificamente esse problema. A presença dele no computador não garante que tenha sido enviado ao servidor. Confira no hPanel. Se houver outra falha, consulte o log PHP pela referência exibida (não publique credenciais ou chaves).

## V1.11 — Máscara automática de CPF

- Login (e-mail ou CPF), Meu CPF e cadastro/edição de usuários: formatação progressiva `000.000.000-00`. E-mails permanecem livres de máscara.
- Campos exclusivos de CPF usam teclado numérico e limitam a entrada a 11 dígitos. A pontuação é apenas visual; FormData envia os dígitos, inclusive nas modais AJAX.
- PHP normaliza e exige somente 11 dígitos, sem cálculo de dígitos verificadores. CPF novo é salvo em texto puro, na coluna histórica `cpf_encrypted`, com índice SHA-256 único; não é necessário Sodium, chave ou alteração de esquema. `12345678900` e sequências repetidas são aceitos. Não é validação de identidade oficial.
- Testes: `python tests/cpf_mask.py` (25 verificações Chromium); `python tests/http_browser.py` (45 verificações HTTP/Chromium com banco e operações simulados); `php tests/unit.php` (20) e `php tests/auth_compat.php` (9). MySQL real não testado nesta atualização.
- Atualização pelo Git: manter o `conexao.php` e a chave privada na hospedagem. O `.gitignore` não deve ser alterado para enviar credenciais.

## CPF simplificado — V1.12

O cadastro e login por CPF não exigem Sodium nem arquivo de chave. A senha continua obrigatória e protegida por hash Argon2id. CPFs novos são armazenados em texto puro (dado pessoal: restrinja acesso ao banco e aos backups). Não há validação perante a Receita Federal. Duplicidades continuam bloqueadas para evitar ambiguidade no login. Se a chave antiga existir, o sistema também consulta o índice HMAC anterior, sem Sodium. CPFs antigos não são modificados automaticamente; se a chave antiga foi perdida, entre por e-mail e recadastre os CPFs antes de usar esse identificador para login. Sem a chave antiga, não é possível detectar se um CPF antigo criptografado corresponde a um novo.

Teste: `php -d disable_functions=sodium_crypto_secretbox,sodium_crypto_secretbox_open,sodium_crypto_pwhash_str,sodium_crypto_pwhash_str_verify,sodium_crypto_pwhash_str_needs_rehash tests/cpf_simple.php` com Argon2id nativo. Banco simulado.

## V1.13 — Caixas e tabelas

- Painéis de produtos e venda atual com altura fixa igual, duas colunas de produtos e rolagem interna. Total e pagamento permanecem fora da lista de itens.
- Todas as tabelas de consulta têm pesquisa sem distinção de maiúsculas/acentos, seleção de 10/20/50/100 registros, contagem e navegação de páginas. Pesquisa e página são mantidas durante a atualização automática; a página é corrigida caso o número de resultados diminua.
- A paginação é local sobre os registros entregues pela API e não altera os filtros dos downloads PDF/XLSX. Limites já existentes de registros recentes e relatórios continuam valendo.
- Sem mudanças de SQL, credenciais ou permissões. Preserve `conexao.php` na hospedagem (arquivo ignorado pelo Git).

## V1.14 — Cancelamento pelos operadores e comprovante

- Clique na venda recente do seu caixa para abrir a modal. Suporte e proprietário podem cancelar nos dois caixas; operadores podem cancelar apenas vendas do caixa ao qual estão vinculados.
- O cancelamento exige motivo e confirmação da devolução no formulário. A devolução efetiva (dinheiro, PIX ou cartão) é feita manualmente. Não é permitida venda já cancelada, com retirada parcial ou total ou com turno de origem encerrado. Dinheiro exige saldo suficiente.
- Estorno transacional de estoque, invalidação do comprovante, histórico e auditoria continuam ativos. O resultado da operação atualiza a modal e o caixa sem recarregar.
- Comprovante centralizado na modal; impressão continua alinhada à esquerda e com largura térmica configurada (58/80 mm).
- Nenhuma alteração de SQL ou conexão; preserve o `conexao.php` da hospedagem.
