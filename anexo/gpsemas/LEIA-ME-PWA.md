# GPS ANEXO — atualização PWA

## Implantação (Hostinger)
1. Faça backup da pasta `public_html/anexo` e do banco existente.
2. No phpMyAdmin, selecione o mesmo banco usado pelo ANEXO e importe `migracao_pwa.sql`. O script adiciona a coluna nullable `client_route_id` e um índice único; não apaga dados. Não é necessário criar outro banco. Se já executado, pode reexecutar.
3. Extraia o ZIP em `public_html`, mesclando/substituindo os arquivos da pasta `anexo`. Não apague arquivos particulares da hospedagem, configurações ou dados de uploads que não constem no ZIP.
4. Abra `https://lucascorrea.pro/anexo/gpsemas/index.php`, entre com uma conta autorizada e atualize a página. Aguarde o primeiro carregamento com internet para instalar o service worker e seus arquivos estáticos. O navegador precisa permitir localização e armazenamento.
5. Android/Chrome: use **Instalar aplicativo** ou o menu do Chrome. iPhone/Safari: Compartilhar > Adicionar à Tela de Início. A disponibilidade do botão de instalação nativo varia com navegador e sistema.

## Operação
- Selecione a solicitação enquanto online e inicie a rota com uma posição GPS válida. A rota é registrada localmente em IndexedDB, com checkpoints de pontos e tempo. O GPS pode continuar sem conexão enquanto o navegador fornece coordenadas.
- A finalização cria uma pendência local. A fila envia o trajeto quando a rede e o servidor retornarem, mediante autenticação da mesma conta. O servidor confirma um ID; só então o dispositivo apaga a pendência. Se a sessão expirou, entre novamente com a mesma conta. O identificador único evita duplicar registros se o mesmo envio for repetido após perda da resposta.
- Uma única rota ativa ou pendente por dispositivo/perfil de navegador. Finalize e sincronize antes de iniciar outra. Isso evita perder a associação com a solicitação original. Em navegadores com Web Locks, somente uma aba de rastreio fica ativa; nos demais, use uma aba por vez.
- Se recarregar/fechar o aplicativo enquanto sem internet, a tela offline pode retomar uma rota local iniciada previamente. A retomada exige ação do usuário na tela offline. Sem internet não é possível selecionar novas solicitações ou consultar relatórios; o mapa externo também pode ficar indisponível. Não se inventam coordenadas no intervalo de suspensão.
- Mantenha o aplicativo visível e a tela ligada. Quando suportado, Wake Lock mantém a tela ativa durante o rastreio; a API pode ser recusada ou revogada pelo dispositivo. Background Sync tenta **enviar dados já coletados** em navegadores compatíveis. Nos demais, a fila reenvia ao abrir o app, voltar à tela, recuperar conexão ou tocar em Sincronizar agora. PWA não garante coleta de GPS quando minimizado, encerrado ou com tela bloqueada; para isso é necessário aplicativo nativo, permissões e serviço de localização apropriados.
- O armazenamento local contém coordenadas, identificador da solicitação e identificador da conta, não os dados pessoais completos da solicitação. Não armazena sessão/CSRF em cache nem páginas autenticadas. Use aparelho institucional protegido por senha e não limpe os dados do navegador enquanto houver rota pendente; o navegador/sistema ainda pode remover dados locais. O armazenamento persistente é solicitado, mas depende do navegador.

## Homologação recomendada
- Android e iPhone: instalação, primeira inicialização e precisão GPS.
- Iniciar rota, ativar modo avião, caminhar com GPS ativo, finalizar offline, verificar fila; restabelecer internet e confirmar uma única rota nos relatórios, ligada à solicitação correta.
- Recarregar offline durante rota, retomar, finalizar e sincronizar. Testar expiração da sessão e reentrada com mesma conta. Testar perda da resposta do servidor durante gravação.
- Conferir modo tela ligada e comportamento de suspensão real de cada aparelho.

## Validação realizada no ambiente de desenvolvimento
- Sintaxe dos 91 arquivos PHP, JavaScript do GPS e manifesto JSON.
- Teste simulado da camada de persistência/reenvio: criação, bloqueio de segunda rota, checkpoint, finalização offline, retenção após erro, bloqueio de conta diferente, envio com mesma chave após reconexão e remoção após confirmação.
- Endpoint de sessão testado em PHP com e sem sessão simulada. O endpoint de gravação rejeita usuário sem sessão antes de conectar ao banco.
- Não foi possível completar a homologação em navegador real: o Chromium do ambiente tem política de bloqueio de navegação. Também não há conexão com o MySQL da hospedagem nem GPS físico disponível. A migração e a gravação real precisam ser verificadas na hospedagem antes de produção.
