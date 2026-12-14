# SECOM — Gestão da Comunicação | Protótipo V1.9
Prefeitura Municipal de Coari · Secretaria Municipal de Comunicação

## Acesso institucional (PHP)
A tela de login real está em [funcional/public/login.php](funcional/public/login.php). Para utilizá-la, configure o document root do domínio de teste exclusivamente para `comunicacao/funcional/public/`, conforme [manual funcional](funcional/README.md). Abra a raiz desse domínio: o controlador encaminha visitantes sem sessão para `login.php`. Não publique a pasta completa do repositório sob a raiz HTTP; o HTML abaixo é um protótipo, sem credenciais reais.

## Como abrir o protótipo
1. Extraia o ZIP inteiro, mantendo as pastas.
2. Abra `index.html` em Chrome ou Edge. Escolha um perfil demonstrativo.
3. Para testar o fluxo, use **Trocar ambiente** no menu lateral ou clique no perfil no canto superior direito. Em Influencer e Editor, selecione a conta no topo.
4. Preferencialmente, hospede a pasta em um servidor estático (sem PHP) ou execute `python -m http.server 8000` e abra `http://localhost:8000`. O funcionamento de localStorage entre arquivos `file://` diferentes depende do navegador; a hospedagem estática permite compartilhar os registros entre módulos e perfis.

## O que contém
- Sete perfis de produção (Recepção, Admin, Influencer, Editor, Secretário, Social Media e Diretor), com menus e filas próprios, e ambiente técnico separado.
- Solicitações com ou sem ofício; protocolo único, briefing, prioridades, prazos, equipes com quatro ou mais integrantes distintos.
- Captação com múltiplos clipes de até 15s e conclusão individual; líder encaminha ao editor após as entregas.
- Edição com um vídeo completo por versão, revisão, devolução com comentário, nova versão, aprovação vinculada à versão vigente.
- Social Media com fila de aprovados, calendário semanal, pendências, legenda, canal, agendamento interno e registro manual da publicação.
- Diretor com indicadores, equipes e acompanhamento. Admin com acervo vinculado às demandas e simulações de transferência, recebimento, expiração e indisponibilidade.
- Páginas V1.4 de armazenamento geral e suporte preservadas em `acervo-geral.html` e `pages/`; a matriz técnica e os perfis foram atualizados. O cadastro técnico sincroniza a seleção de usuários ativos e a disponibilidade de servidores ao reabrir o fluxo, quando o navegador compartilha localStorage. Acervo geral legado e acervo vinculado às demandas são conjuntos de dados demonstrativos distintos.
- Identidade azul-marinho SECOM V1.6; listagem primeiro, formulário/modal de ações por linha, layout responsivo.

## Roteiro de demonstração integrado
1. Recepção: criar solicitação (com ou sem ofício) e anotar protocolo.
2. Admin: em Demandas recebidas, abrir a demanda, selecionar quatro ou mais integrantes, incluindo um editor e um líder de captação. Completar briefing e prazos.
3. Influencer: escolher cada conta da equipe no seletor superior. Adicionar clipe de até 15s, concluir sua entrega. Ao concluir todas as entregas, o líder encaminha à edição. Um clipe de 16s será rejeitado.
4. Editor: iniciar edição e enviar versão V01. Use nome fictício ou selecione um único arquivo local.
5. Secretário: abrir Aguardando análise, solicitar correção e informar observação. O editor inicia as correções e envia V02. Voltar ao Secretário e aprovar V02.
6. Social Media: somente a versão aprovada aparece em Vídeos aprovados; programar canal/data/legenda, registrar link da publicação e finalizar após a guarda local confirmada. Ver calendário e pendências.
7. Diretor: consultar indicadores e histórico. Admin: em Acervo de demandas, simular transferência ao local, recebimento e vencimento. Para demonstrar o prazo, abra um material e clique em Simular vencimento deste arquivo. A rotina também avalia prazos ao abrir a aplicação.
8. Suporte: abrir o perfil de suporte no acesso inicial; consultar servidores, monitoramento, usuários, matriz de permissões, retenção, rotinas, backups e auditoria. Usar o link para voltar aos perfis de produção.

## Limitações e decisões provisórias
O projeto é apenas HTML, CSS e JavaScript. Não possui PHP, banco de dados, segurança de autenticação real, upload, exclusão de arquivos binários, integração externa, rotinas de fundo ou publicação em redes sociais. As ações alteram metadados fictícios no navegador. Clipes selecionados são lidos localmente para obter a duração, quando o navegador suporta o formato; vídeos completos selecionados podem ser reproduzidos na mesma sessão por URL temporária. As demais prévias usam um vídeo ilustrativo. Download gera manifesto JSON demonstrativo, não os vídeos originais. Arquivos reais não permanecem armazenados após a sessão. A validação de duração e permissões deverá ser feita no servidor na fase PHP. Retomada real de uploads, verificação SHA-256, player de arquivos persistidos, segurança, backups e integração de armazenamento são requisitos futuros, não implementados. Notificações são histórico de eventos visível ao perfil, não mensagens push.

Nesta demonstração, Secretário e Diretor são separados; os quatro integrantes incluem editor; todos os participantes de captação devem concluir sua entrega antes de o líder encaminhar; calendário de segunda a domingo usa data/hora local do navegador; publicação é manual; cópias híbridas preservam o local; a cópia única protegida fica em exceção ao expirar. Todas essas propostas continuam sujeitas a confirmação da Secretaria. Não inserir dados reais.

## Validação
Fluxo principal executado em Chromium com HTML/CSS/JS carregados inline, pois o ambiente de teste bloqueia a navegação direta para localhost. Testes: solicitação sem ofício, mínimo de quatro pessoas, rejeição de 16s e aceitação de 15s, exclusão de acesso a demanda de outra equipe, entrega de todos os integrantes, V01 devolvida com comentário obrigatório, V02 aprovada, Social Media sem acesso à versão devolvida, agendamento, publicação, finalização e indicadores. Tela mobile em largura 390px sem overflow horizontal da página. A navegação real por arquivos separados e a integração de localStorage entre módulos precisam ser conferidas na hospedagem de teste.

## Arquivos
`index.html` — acesso e produção; `assets/workflow.js` — estado e regras simuladas; `assets/workflow.css` — estilos; `assets/icons.js` — ícones; `assets/demo.mp4` — vídeo ilustrativo; `acervo-geral.html`, `pages/`, `assets/app.js` — armazenamento geral e suporte; `AGENTS.md` — regras e requisitos do desenvolvimento futuro.

## Atualização V1.6 — 04/12/2026
- Novo nome institucional: SECOM — Gestão da Comunicação, escolhido a partir da referência enviada. Marca, títulos, login e rodapés atualizados.
- Paleta: azul-marinho #0F172A, seleção #1E293B, fundo #F4F7FB, cartões brancos, destaques #60A5FA. Status semânticos continuam coloridos.
- Clique no perfil superior direito ou em Trocar ambiente para abrir a nova modal. O ambiente atual é sinalizado; escolha outro perfil de produção, acervo geral (na área de acervo/suporte) ou suporte. A troca livre continua sendo exclusiva da demonstração; no PHP será limitada por autorização real.
- Encerrar sessão no menu lateral ou na modal exige confirmação. Cancelar mantém o painel e os registros; confirmar volta ao acesso principal.
- Alterar senha é somente uma simulação com validação de confirmação; nenhuma senha é armazenada. As chaves internas antigas de localStorage foram mantidas para preservar os registros do protótipo, quando executado na mesma origem.

### Validação da V1.6
Chromium (HTML/CSS/JS carregados inline): troca de perfil de produção, identificação do ambiente atual, cancelamento e confirmação de saída, validação da alteração fictícia de senha, modal em largura 390px e abertura das 29 páginas legadas (incluindo modais de conta nas páginas autenticadas de demonstração), sem erros JavaScript observados. A política do ambiente de testes bloqueou navegação direta por file:// e pela origem de teste, por isso a troca entre documentos de produção e suporte e o compartilhamento persistente de dados devem ser conferidos em hospedagem estática. Os testes anteriores do fluxo audiovisual não foram repetidos integralmente nesta revisão visual.

## M01 — Mobile First
Atalhos inferiores por perfil/ambiente, cartões mobile de demandas e arquivos, ações de perfil em lista, modais adaptadas, formulários em uma coluna e agenda em lista no celular. Desktop mantém as tabelas e menu lateral. Não altera regras de produção nem cria autenticação ou uploads reais. Conferir em aparelhos reais e repetir o roteiro integrado de homologação.

## M02 — Navegação e produtividade
A produção recupera o contexto demonstrativo na mesma aba ao recarregar, incluindo página, filtros por conta, semana, demanda aberta e formulários compatíveis. O acervo geral mantém filtros por ambiente e página. Rascunhos de solicitação, planejamento, dados textuais de versão e agendamento são recuperáveis na mesma aba; anexos e vídeos precisam ser selecionados de novo. Ações rápidas respeitam os fluxos já existentes e o histórico foi recolhido na modal. Não constitui autenticação real, persistência compartilhada ou recuperação de mídia. Testar na hospedagem, inclusive recarga, troca de perfil, descarte, conclusão e logout.

## M03 — Recepção e planejamento
Cadastro rápido com sugestões de órgãos e solicitantes, informações opcionais recolhíveis e complementação de ofício na demanda existente. Admin e Diretor possuem Quadro de produção por etapas, filtros e indicadores de atraso. Admin registra indisponibilidades por período; a montagem da equipe mostra contagem, carga ativa e alertas de agenda no dia da gravação. Alertas exigem confirmação para prosseguir, sem substituir as regras de negócio. A lista de órgãos é ilustrativa, não oficial; o conflito por dia é apenas indicativo, sem comparação de horários. O quadro não permite arrastar cartões para mudar estado. Testar em celular e desktop, incluindo rascunhos, quatro integrantes, perfis e histórico. Continua sendo protótipo.

## M04 — Central de captação mobile
No Influencer, abra uma demanda em captação e selecione Central de captação. A câmera e a galeria são solicitadas pelo seletor nativo; disponibilidade varia por navegador. A fila lê duração real, exibe miniaturas quando possível, permite prévia, descrição, reordenação e registro separado dos clipes válidos. Inválidos permanecem na fila. Use Adicionar clipe fictício para testar sem arquivos. A barra indica validação local, não upload. No planejamento Admin, informe cenas opcionais uma por linha; cada influencer marca suas cenas e a demanda exibe entregas por integrante. A conclusão exige ao menos um clipe disponível e fila resolvida. A fila e prévias não sobrevivem a recarga; somente metadados registrados persistem. Não há transferência real. Homologar câmera e player em celulares reais e repetir o fluxo completo.

## M05 — Central de edição e aprovação
O Editor organiza clipes por integrante, seleciona materiais, gera manifesto demonstrativo e confirma recebimento em lote. Pode solicitar gravação complementar com integrantes e motivo; Admin autoriza ou recusa. Autorização retorna à captação sem perder protocolo e versões; os integrantes selecionados registram novos clipes e o líder consolida a entrega. O Secretário possui player adaptado ao celular, comentários por trecho mm:ss, observação geral, botões separados e confirmação de aprovação ou devolução. O Editor acompanha checklist de correções da versão devolvida e pode comparar versões; as prévias reais existem somente na sessão local. Social Media recebe apenas a versão aprovada. Não há download de vídeos, upload real, armazenamento binário ou autenticação. Fluxo e interface requerem homologação em Android/iOS e desktop.

## M06 a M09 — Protótipo V1.9
- M06: central do Social Media, calendário diário/semanal/mensal, filtro por canal, legendas, compartilhamento de arquivo local quando suportado, agendamento/reagendamento e registro manual de publicação.
- M07: alertas de pendências por conta, leitura e filtros; consulta integrada do acervo geral e das demandas sem duplicar registros, com busca e abertura na origem. Não sincroniza dispositivos nem envia notificações externas.
- M08: PWA por HTTPS/localhost, manifesto, service worker com cache de interface e aviso de conexão, paginação progressiva de demandas e consulta integrada. Vídeos não são cacheados/enviados em segundo plano. O modo offline só é demonstrativo e requer carga inicial; suporte à instalação depende do navegador. Não usar dados reais.
- M09: regressão técnica preliminar, 128 verificações aprovadas em ambiente simulado (82 combinações de conta/tela), mais consulta integrada, sintaxe e manifesto. Execute `node comunicacao/tests/homologacao.js` na raiz do repositório. Consulte `HOMOLOGACAO.md` para validar a hospedagem e os aparelhos. Homologação institucional e desempenho real pendentes.
