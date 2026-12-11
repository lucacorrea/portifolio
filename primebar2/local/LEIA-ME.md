# PrimeGest — operação local sem XAMPP ou Docker

**V1.32:** para operação híbrida com réplica automática e início automático no Windows, siga primeiro [HIBRIDO.md](HIBRIDO.md). As explicações V1.31 abaixo permanecem válidas para instalação exclusivamente local e preparação dos executáveis/rede, mas não descrevem a sincronização da V1.32.

## Qual é o modo offline desta versão?

O banco de dados MariaDB fica em **um computador Windows 10/11 x64** no estabelecimento. Os caixas Bar e Boate e a retirada usam o mesmo servidor HTTPS na rede interna. Não precisam de internet, nem de acesso à Hostinger. O estoque, os turnos, os pagamentos registrados e os comprovantes permanecem no mesmo banco transacional. O aplicativo pode ser aberto no navegador ou instalado como PWA (em dispositivos que confiem no certificado local).

**Não há dois bancos ativos sincronizados:** a Hostinger e o servidor local são instalações independentes. Escolha um único banco operacional. Não efetue vendas simultaneamente na Hostinger e no local. Não há replicação automática para a nuvem. O servidor local precisa estar ligado; se o dispositivo perder a rede interna, a contingência V1.30 permite guardar pedidos, mas não confirma vendas/retiradas sem contato com o banco único. Não use dois servidores locais.

Dinheiro: registro e troco funcionam sem internet. PIX/cartão: o sistema apenas registra o pagamento já confirmado externamente; não autoriza transações bancárias. Não entregue bebidas com pagamento pendente. Comprovantes continuam sendo de retirada, sem valor fiscal.

## 1. Preparação única (com internet)

Extraia o ZIP inteiro em uma pasta do computador principal, por exemplo `C:\PrimeGest`. Não execute de dentro do ZIP. Não é necessário instalar XAMPP, Docker, Apache ou um servidor de banco global. Esta entrega contém o sistema PHP completo e o inicializador, **não contém executáveis de terceiros**. Obtenha os três pacotes oficiais atuais, para Windows x64, verificando seus hashes/assinaturas quando disponíveis:

| Pacote | Fonte oficial | Nome após baixar |
|---|---|---|
| PHP 8.4 ou 8.5, Windows x64 NTS (ZIP, não SDK), com php-cgi.exe | https://www.php.net/downloads.php?os=windows (arquivos de versões anteriores: https://downloads.php.net/~windows/releases/archives/) | `php.zip` |
| MariaDB Server 11.4 LTS ou versão LTS compatível com o banco de origem, Windows x64 ZIP (não MSI) | https://mariadb.org/download/ | `mariadb.zip` |
| Caddy 2, Windows amd64 ZIP | https://github.com/caddyserver/caddy/releases | `caddy.zip` |

Para migração de um MariaDB mais recente (por exemplo 12.3), prefira a mesma versão principal suportada pelo Windows ou valide a compatibilidade do dump antes. Para PHP, use uma versão suportada com as atualizações de segurança mais recentes. Se PHP não iniciar por falta de bibliotecas, instale o Microsoft Visual C++ Redistributable x64 oficial: https://aka.ms/vc14/vc_redist.x64.exe. Não baixe DLLs avulsas.

Coloque os três arquivos ZIP em `local\pacotes\`. O inicializador extrai os pacotes automaticamente apenas na primeira execução. As configurações, sessões, certificados, banco e backups ficam em `%LOCALAPPDATA%\PrimeGestLocal` (perfil do usuário Windows), fora do diretório publicado. Proteja esse perfil, aplique atualizações de segurança e use BitLocker ou proteção equivalente para os dados pessoais. Não compartilhe `private` nem `data`.

## 2. Banco novo ou migração do existente

**Banco novo:** clique em `INICIAR-PRIMEGEST.cmd`; quando solicitar o caminho de um backup, deixe vazio. O inicializador cria as 17 tabelas e os registros de controle, gera credenciais aleatórias para o banco e uma senha de suporte única (mostrada no terminal apenas na instalação). Anote-a em local seguro, entre como `suporte@primegest.local` e troque a senha no primeiro acesso. Não há produtos fictícios incluídos: cadastre os reais, lance estoque e abra o caixa.

**Banco atual da Hostinger:** faça backup antes de qualquer alteração. Encerre os caixas, confira pedidos, comprovantes e retiradas pendentes; suspenda todas as escritas na hospedagem (inclusive cardápio) antes de exportar. No phpMyAdmin, exporte **as 17 tabelas completas**, estrutura e dados, em SQL sem compressão, sem `CREATE DATABASE`, `DROP DATABASE` ou `USE`. Não use apenas `pb_table_orders.sql`. Guarde cópia segura e informe o caminho do dump quando solicitado no primeiro início. O importador usa um usuário limitado ao banco `primebar`, não tem permissão global e não sobrescreve um banco local já inicializado. Após importar, os mesmos usuários e senhas serão usados. Se o sistema anterior usar `storage/identity.key.php` para CPF legado, copie-o com segurança para a pasta `storage` do código local (não para uma pasta pública); não o envie a terceiros.

Não importe um dump desconhecido. Se houver falha na importação, o inicializador preserva o banco parcial e bloqueia nova inicialização automática. Consulte os logs e o suporte antes de mover a pasta de dados ou restaurar. Nunca apague dados para resolver uma falha de instalação. Após a mudança, confirme as quantidades e totais dos relatórios, os usuários e o funcionamento dos comprovantes. Mantenha a hospedagem anterior em modo não operacional para evitar divergências.

## 3. Rede local e instalação PWA

- Para somente o computador principal, deixe o campo IP vazio. O navegador abrirá `https://localhost:8443/index.php`.
- Para Bar, Boate e Retirada em dispositivos diferentes, conecte todos ao mesmo roteador privado. Execute `ipconfig` no PC principal e informe seu IPv4 privado (ex.: 192.168.1.20, apenas exemplo). Use reserva DHCP no roteador para manter o IP estável. O inicializador mostra a URL real. Para mudar o IP depois, encerre o servidor e execute `CONFIGURAR-REDE-PRIMEGEST.cmd`.
- Confirme a instalação da CA local no perfil Windows quando solicitado. O Caddy cria a CA exclusivamente nesta máquina; copie **somente o certificado público root.crt** apontado pelo inicializador para outros aparelhos autorizados, em canal confiável, verificando a impressão digital no PC principal. Nunca copie `root.key` ou outras chaves. Em iOS, instale o perfil e habilite confiança plena em Ajustes > Geral > Sobre > Ajustes de Confiança de Certificados. Em Android/Windows, use o procedimento de instalação de CA do sistema; aparelhos corporativos podem bloquear essa opção. Não ignore alertas TLS.
- Permita a porta TCP 8443 apenas na rede privada do Windows, se o firewall bloquear. Não abra as portas 33317/39071 (já restritas ao loopback). Não exponha o servidor à internet nem configure redirecionamento de portas no roteador. Desative isolamento entre clientes Wi-Fi se necessário, apenas na rede privada autorizada.
- Abra a URL mostrada no aparelho. Use a opção Instalar aplicativo no Chrome/Edge ou Adicionar à Tela de Início no Safari. Cada origem (localhost, IP local, domínio hospedado) possui sessões e PWA distintos; instale pelo endereço usado regularmente. O PWA e os recursos do sistema são locais. O certificado precisa estar confiável para instalação e operação segura.

Após a primeira preparação, use apenas `INICIAR-PRIMEGEST.cmd`. O banco e a configuração são reaproveitados. Mantenha o terminal aberto e o computador ligado, com suspensão automática desabilitada durante o expediente. Para encerrar, use Ctrl+C; não force o desligamento do banco. Não é um serviço do Windows, nem um instalador binário autossuficiente. O servidor PHP FastCGI portátil atende um fluxo por vez; homologue capacidade com os caixas reais antes de produção.

## 4. Backup e retorno para a hospedagem

Com o servidor local ligado, execute `BACKUP-PRIMEGEST.cmd`. O script usa dump transacional para tabelas InnoDB; só publica o arquivo .sql quando o processo termina com sucesso. O destino é `%LOCALAPPDATA%\PrimeGestLocal\backups`. Guarde cópia criptografada em outro dispositivo. Não altere a estrutura do banco durante backup. Teste a restauração em ambiente separado. O backup não é uma sincronização de bancos.

Para migrar de volta, encerre os caixas, interrompa todos os acessos de venda/retirada e faça um último backup. Importe em um **novo banco de hospedagem** (não misture registros) e aponte o `conexao.php` da hospedagem para ele após verificar relatórios, estoque, usuários, pedidos e comprovantes. Só reabra a hospedagem quando o local estiver fora de operação. Nenhuma mesclagem automática é oferecida. O ZIP continua compatível com a hospedagem atual por meio de `conexao.php`; não envie os pacotes executáveis ou os dados locais à hospedagem.

## 5. Homologação antes de uso real

1. Preparar uma instalação descartável e verificar login, perfil SUPORTE e registro `pb_guard`.
2. Tentar abrir os dois caixas sem produtos ativos: PB-CX-001 deve aparecer; cadastrar um produto, entrada de estoque e abrir os dois caixas.
3. Conectar os três dispositivos na rede interna e desligar somente a internet WAN, mantendo o roteador e servidor ligados. Verificar a indicação Rede local.
4. Registrar venda em dinheiro, imprimir as duas vias e conferir o código de barras. Na retirada, consultar o código e retirar parte ou tudo; tentar retirar novamente para confirmar bloqueio. Conferir estoque e relatórios em todos os dispositivos.
5. Validar venda simultânea da última unidade em dois caixas (apenas uma deve concluir); testar reenvio de venda e retirada com os mesmos identificadores.
6. Testar PIX/cartão sem confirmação externa (PB-PG-001 pelo PHP), e com confirmação externa real. Nunca registrar pagamento não autorizado.
7. Encerrar e reiniciar servidor, conferir persistência dos dados. Fazer backup e restaurar em ambiente isolado.
8. Desconectar um aparelho da LAN: deve bloquear a confirmação definitiva e permitir apenas a contingência de pedidos. Reconectar e revisar pendências sem duplicar vendas. A interrupção da internet WAN não deve causar esse bloqueio enquanto o servidor local continuar acessível.
9. Conferir que `/app/core.php`, `/conexao.php`, `/database/primebar.sql`, `/local/servidor.ps1` e `/storage/identity.key.php` retornem 404 pelo servidor local.

Testes de sintaxe PHP/JS, testes unitários e simulações existentes foram executados no ambiente de desenvolvimento. O inicializador, Caddy/MariaDB no Windows, rede, PWA em aparelhos físicos, importação real, impressoras e carga simultânea precisam ser homologados; não foram executados aqui. Não declare produção homologada antes desse roteiro.
