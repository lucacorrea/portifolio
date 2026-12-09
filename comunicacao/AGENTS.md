# AGENTS.md — SECOM

**Prefeitura Municipal de Coari | Secretaria Municipal de Comunicação**  
**Revisão de planejamento:** 03/12/2026 — proposta de fluxo V1.5  
**Base existente:** protótipo V1.4, HTML/CSS/JavaScript. Este documento orienta a próxima evolução; não atesta funcionalidades já implementadas.

## 1. Objetivo e autoridade das regras

O SECOM deve organizar a produção audiovisual institucional de ponta a ponta: receber pedidos, planejar equipes, captar vídeos, editar, aprovar, publicar e preservar os materiais. Armazenamento em nuvem e servidor local são serviços transversais ao fluxo, não o objetivo exclusivo do produto.

- Adaptar o sistema à rotina de cada setor, reduzindo digitação repetida, mensagens paralelas, retrabalho e espera desnecessária.
- Uma demanda possui um identificador e um histórico único; as áreas de trabalho exibem perspectivas do mesmo processo, sem recadastrar a demanda a cada etapa.
- Os requisitos explícitos do solicitante são obrigatórios. As propostas descritas como pendentes ou sugeridas exigem validação com a Secretaria antes de virar política definitiva.
- Não alterar regras de negócio, perfis, cadeia de aprovação, limites de mídia ou retenção silenciosamente. Documentar mudanças e consultar o desenvolvedor responsável.
- Nesta fase, desenvolver apenas o protótipo navegável; não implantar PHP, autenticação real ou armazenamento real sem autorização para a próxima fase.

## 2. Perfis e escopo de acesso

| Perfil | Escopo padrão | Responsabilidades | Restrições |
|---|---|---|---|
| Recepção (`recepcao`) | Pedidos registrados e fila de atendimento autorizada | Registrar solicitação com ou sem ofício; complementar dados; acompanhar andamento | Não aprovar vídeo, montar equipe ou publicar |
| Admin (`admin`) | Demandas da Secretaria | Triar, planejar, atribuir equipe, distribuir prazos, acompanhar e tratar exceções | Não aprovar em nome do secretário; não conceder acesso técnico |
| Influencer (`influencer`) | Demandas das equipes às quais pertence | Consultar briefing, roteiro e agenda; enviar e organizar clipes; concluir sua entrega | Não acessar demandas de outras equipes sem autorização; não aprovar/publicar |
| Editor de vídeo (`editor_video`) | Demandas atribuídas à edição | Consultar e baixar clipes da equipe, editar, enviar versão completa, responder correções | Não aprovar a própria versão; não publicar como Social Media |
| Secretário (`secretario`) | Fila institucional de análise e histórico autorizado | Reproduzir versão vigente, aprovar ou solicitar correção | Não alterar arquivo enviado; não aprovar versões substituídas |
| Social Media (`social_media`) | Materiais finais aprovados e calendário de publicação | Baixar versão aprovada, preparar legenda, organizar agenda e registrar publicações | Não publicar versão pendente/devolvida; não editar a versão aprovada |
| Diretor (`diretor`) | Visão gerencial das demandas da Secretaria | Acompanhar prazos, gargalos, equipes, relatórios e prioridades | Sem aprovação adicional obrigatória; sem acesso técnico automático |
| Suporte (`suporte`) | Ambiente técnico independente | Administrar contas, perfis, permissões, integrações, rotinas, infraestrutura e auditoria | Acesso técnico não implica acesso irrestrito aos materiais; acesso excepcional deve ser autorizado e auditado |

A separação Secretário/Diretor é uma proposta para conciliar os cargos informados com a exigência de aprovação pelo secretário. Confirmar se são pessoas/perfis distintos. Uma conta poderá possuir mais de um perfil autorizado (proposta), com contexto ativo claro. Não usar contas compartilhadas. Em produção, aplicar autorização por perfil, ação, demanda, vínculo de equipe e estado do fluxo no backend; ocultar menus não é segurança. Suporte cadastra perfis e permissões inicialmente; delegação ao admin para contas operacionais é decisão pendente. Não permitir autoelevação de privilégios.

## 3. Fluxo obrigatório e máquina de estados

```text
Recepção: pedido com ou sem ofício
    -> RECEBIDA -> EM_PLANEJAMENTO
Admin: organiza equipe de 4 ou mais integrantes e distribui a demanda
    -> EM_CAPTACAO
Influencer(s): enviam vários clipes de até 15 segundos cada
    -> MATERIAL_ENTREGUE (conclusão explícita da captação)
Editor: recebe materiais, edita e envia um vídeo completo
    -> EM_EDICAO -> AGUARDANDO_APROVACAO
Secretário: analisa a versão submetida
    -> CORRECAO_SOLICITADA -> EM_EDICAO -> AGUARDANDO_APROVACAO (repetir)
    OU -> APROVADA
Social Media: recebe versão aprovada automaticamente
    -> AGENDADA (opcional) -> PUBLICADA
    -> FINALIZADA (registro e guarda conforme política institucional)
```

| Transição | Ator | Condição e efeito |
|---|---|---|
| Registrar -> RECEBIDA | Recepção | Dados essenciais válidos; ofício opcional; protocolo automático |
| RECEBIDA -> EM_PLANEJAMENTO | Admin | Triagem e registro do responsável |
| EM_PLANEJAMENTO -> EM_CAPTACAO | Admin | Pelo menos 4 pessoas distintas na equipe; briefing, responsáveis e prazos definidos; ao menos um editor responsável como proposta |
| EM_CAPTACAO -> MATERIAL_ENTREGUE | Influencer(s) / responsável pela captação | Pelo menos um clipe válido e entregas esperadas concluídas; responsável consolida o envio; editor notificado |
| MATERIAL_ENTREGUE -> EM_EDICAO | Editor | Aceite da tarefa; materiais disponíveis |
| EM_EDICAO -> AGUARDANDO_APROVACAO | Editor responsável | Uma versão completa válida, com upload concluído; fila do secretário atualizada |
| AGUARDANDO_APROVACAO -> CORRECAO_SOLICITADA | Secretário | Observação de correção obrigatória, vinculada à versão analisada |
| CORRECAO_SOLICITADA -> EM_EDICAO | Editor | Correções recebidas; nova versão será enviada |
| AGUARDANDO_APROVACAO -> APROVADA | Secretário | Aprovação da versão vigente com autor, data e identificador; entrega automática ao Social Media |
| APROVADA -> AGENDADA | Social Media | Data, canal e planejamento registrados; agendamento interno não significa publicação automática externa |
| APROVADA/AGENDADA -> PUBLICADA | Social Media | Publicação efetivamente realizada e registrada por canal |
| PUBLICADA -> FINALIZADA | Regra do sistema / responsável autorizado | Entregas previstas concluídas, histórico e guarda do material final confirmados |

- Permitir rascunhos antes do protocolo. Após envio, não pular etapas nem editar status diretamente. Cada transição deve ser ação explícita, validada e auditada.
- Proposta: situação excepcional CANCELADA, com motivo e histórico, por admin autorizado; se necessário, suspensão/retomada mantendo o estado anterior. Não excluir demanda para corrigir fluxo.
- Permitir devolução à captação quando faltarem imagens, pelo editor via solicitação ao admin; manter briefing, vídeos e histórico. Não criar atalho para ignorar a aprovação.
- A edição pode começar a consultar materiais enquanto chegam, mas a submissão para aprovação exige entrega consolidada. Evitar bloqueios desnecessários na leitura.
- Prazos e prioridades são metadados, não estados. Atraso não muda a etapa nem cancela automaticamente uma demanda.
- Uma pessoa pode estar em várias equipes. Não contar a mesma pessoa duas vezes para o mínimo de quatro.
- Proteger ações concorrentes: uma versão vigente por demanda, transições transacionais, rejeitar submissões desatualizadas e repetir tarefas automáticas de modo idempotente.

## 4. Entrada de pedidos e planejamento

- Campos mínimos propostos: protocolo automático, tema/título, órgão solicitante, solicitante, descrição do pedido, origem, data de recebimento, indicador de ofício (sim/não).
- Quando houver ofício, registrar número/referência e anexo quando disponível. Permitir pendência de anexo com sinalização, sem perder o pedido. Sem ofício, registrar a origem do pedido; não impor justificativa burocrática adicional.
- Campos complementares: data desejada, local, contato estritamente necessário, finalidade, formato/destino, observações, prioridade e anexos.
- Admin define briefing, roteiro, data de gravação, prazo de entrega à edição, prazo de análise e publicação desejada. Não prometer aprovação automática por prazo.
- Equipe mínima de 4 integrantes (regra solicitada), podendo ser maior. Composição por função configurável; confirmar se os quatro incluem o editor ou se são quatro na captação. Não fixar 3 influencers + 1 editor como composição obrigatória. Identificar responsável pela captação e editor principal; funções e suplências são propostas.
- Mostrar agenda, conflitos, quantidade de atividades ativas e prazos por profissional. Sugerir distribuição equilibrada, sem atribuir automaticamente sem decisão do admin.
- Mudanças de equipe/prazo após início devem notificar envolvidos e manter histórico. Não remover acesso necessário a material já atribuído sem transferência de responsabilidade.

## 5. Captação e experiência mobile

- A tela inicial do influencer deve mostrar 'Minhas demandas', briefing, local/data, prazo e tarefas pendentes. A gravação e o envio devem funcionar bem em celular.
- Permitir múltiplos clipes, anexos em lote e reordenação/descrição por clipe. Cada clipe deve ter duração máxima de 15 segundos (inclusive). Não limitar a quantidade total arbitrariamente; definir quotas após levantamento.
- Exibir duração, tamanho, autor, ordem, progresso, erro e situação de envio. No protótipo, simular e, se houver arquivo selecionado, ler metadados locais quando possível, sem enviar conteúdo real.
- Em PHP, validar duração com ferramenta confiável no servidor (ex.: ffprobe), tipo real, integridade e limites; não confiar só na extensão ou no JavaScript. Arquivos fora do limite devem ser rejeitados com orientação de recorte, sem perder os demais válidos.
- Upload retomável, fila individual, reenvio de falhas, prevenção de duplicatas e confirmação de recebimento. Não cortar ou recomprimir automaticamente o original sem autorização.
- Cada integrante confirma sua entrega; o responsável pela captação consolida a equipe e o envio ao editor. Pendente validar se todos os integrantes da captação precisam confirmar ou se basta o responsável.

## 6. Edição, análise e controle de versões

- Editor vê somente demandas atribuídas, briefing, todos os clipes autorizados e pedidos de correção. Disponibilizar prévia, seleção múltipla, download individual e em lote, conforme capacidade de infraestrutura.
- Um único vídeo completo por submissão/versão. O limite de 15 segundos aplica-se apenas aos clipes de captação, não ao vídeo editado final.
- Versões sequenciais V01, V02, V03 etc. Não substituir nem apagar a trilha de versões. Preservar metadados e decisão de cada versão; arquivos binários anteriores seguem política de guarda definida, sem presumir retenção infinita.
- Apenas uma versão vigente aguarda análise. Em correção, editor envia nova versão e a anterior permanece identificada como devolvida/substituída.
- Secretário deve ter fila simples, player, identificação da demanda/versão, briefing e ações Aprovar ou Solicitar correção. Correção exige texto; comentários por minuto/segundo são sugestão prioritária.
- Aprovar exatamente a versão analisada. Não permitir substituir o arquivo aprovado por outro sem reabertura e nova aprovação formal.
- Aprovação cria item de publicação automaticamente, uma única vez por versão aprovada, sem recadastro. Correção devolve ao editor e notifica. Não há limite arbitrário de revisões.
- Se surgir necessidade de alterar material já aprovado, proposta: admin solicita reabertura ao secretário; bloquear novas publicações da versão invalidada, avisar Social Media e preservar registros já publicados. Validar procedimento com Secretaria.

## 7. Social Media e calendário semanal

- Fila de entrada: somente versões aprovadas e vigentes, com download autorizado. Versões em edição/devolvidas não são publicáveis.
- Visão da semana: sugestão de segunda a domingo, com fuso operacional America/Manaus (validar com equipe); persistir instantes em UTC e converter na interface.
- Filtrar por semana de aprovação, semana planejada de publicação, secretaria solicitante, tema e situação. Mostrar backlog de aprovados sem data ou não publicados, inclusive de semanas anteriores. Não esconder pendências na virada da semana.
- Registrar legenda, canal/perfil institucional, data/hora planejada, responsável e link/data real da publicação. Uma versão aprovada pode ter diversas publicações em canais distintos, sem duplicar o arquivo.
- Status por publicação: a planejar, agendada, publicada, cancelada. A demanda só finaliza após as entregas previstas serem concluídas ou formalmente dispensadas.
- Agendamento interno e registro manual na primeira fase. Integração com APIs de redes sociais é evolução futura, sujeita a autorização e disponibilidade de cada plataforma.
- Se não houver cópia disponível, sinalizar imediatamente e orientar recuperação; nunca trocar por versão não aprovada.

## 8. Armazenamento em nuvem, local e híbrido

Preservar a finalidade original do projeto: nuvem temporária de até cinco dias, armazenamento local e possibilidade de alternar entre modalidades sem recriar demanda ou perder vínculos.

- Nuvem: prazo de 120 horas a partir da conclusão de cada upload temporário. Exibir expiração, destinatário, recebimento e localização da cópia.
- Local: acervo e área de trabalho, sem aplicar automaticamente prazo de cinco dias do transporte em nuvem. Política de retenção institucional a definir.
- Híbrido: nuvem como ponte para receber/distribuir; cópia local verificada como destino de trabalho ou preservação.
- Alternar destino significa copiar/transferir com verificação; não é apagar a origem antes de garantir o destino. Manter localização por arquivo, não apenas por demanda.
- Para materiais sujeitos a guarda, originais necessários à edição e versões necessárias à análise/publicação, confirmar cópia íntegra e acessível em destino autorizado antes da eliminação da cópia temporária. Em produção, validar política com responsáveis pelo acervo.
- Download iniciado, link acessado ou percentual 100% exibido não equivalem a recebimento confiável. Registrar confirmação explícita do destinatário ou transferência local verificada. Hash e tamanho devem ser conferidos na transferência gerenciada.
- Proposta de padrão: excluir a cópia temporária quando o responsável confirmar recebimento íntegro conforme política ou quando completar cinco dias, desde que a guarda exigida esteja garantida. Antecipar cópia local dos materiais necessários; alertar responsáveis com antecedência (sugestão: 48h, 24h e 6h).
- Se chegar ao prazo sem destino íntegro para material que não pode ser perdido, bloquear acesso temporário normal, sinalizar exceção de preservação ao admin/suporte, tentar transferência e registrar tratamento. Não apagar silenciosamente a única cópia indispensável. Validar com a Secretaria como compatibilizar essa exceção com a exigência de cinco dias.
- Se o servidor local estiver indisponível, exibir estado e fila de transferências; retomar quando retornar. Não indicar sucesso fictício em produção.
- Cópias de transporte de clipes, arquivo editado em revisão, versão aprovada e ofício possuem políticas próprias conforme classificação. O vídeo aprovado deve permanecer recuperável para a publicação semanal e para a guarda institucional definida.
- Excluir uma localização não exclui a demanda, seus eventos ou outra localização. Remover acesso expirado, confirmar exclusão no provedor, repetir falhas, registrar auditoria. Configurar regras de versionamento, réplicas e backups coerentes com retenção; não prometer eliminação física instantânea.
- Agente local autenticado com conexão de saída, sem expor pastas diretamente à internet; backups independentes e testes de restauração. RAID não substitui backup.

## 9. Interface e eficiência operacional

- Preservar a identidade V1.4: azul-marinho escuro, fundo cinza-azulado claro, cards brancos, destaques azuis e estados semânticos. Não retornar ao tema roxo/preto nem alterar identidade sem pedido.
- Login único, redirecionamento ao painel do perfil; suporte em área separada com menu lateral próprio. Protótipo deve permitir escolher/trocar perfil demonstrativo, claramente identificado como simulação.
- Listagem primeiro; formulário de cadastro em tela/modal separada. Clicar na linha para modal de ações contextuais, com acesso a página de detalhes quando necessário (player, briefing, histórico longo).
- Cada painel deve priorizar 'O que preciso fazer agora?', prazos, próximas ações e tarefas atribuídas. Não reproduzir o mesmo menu inteiro para todos.
- Criar detalhe único da demanda com cabeçalho, protocolo, etapa, equipe, briefing, arquivos, versões, comentários e histórico, exibidos conforme perfil e estado.
- Atribuição/entrega muda automaticamente a fila do próximo setor. Notificar destinatário apenas em eventos relevantes: nova tarefa, mudança de prazo, material entregue, correção, aprovação, risco de expiração.
- Busca por protocolo/tema/secretaria, filtros de etapa/prazo/responsável, lista e calendário, ordenação por prioridade e prazo. Preservar filtros ao voltar.
- Evitar formulários duplicados, exigir somente dados essenciais, preenchimento automático e salvar rascunho de pedidos/briefing. Confirmar ações críticas, não cada clique.
- Mensagens simples, estados vazios úteis, carregamento, erro com recuperação, acessibilidade, contraste, navegação por teclado e layout responsivo.
- Priorizar celulares na captação; edição em desktop; análise simples em celular/desktop; calendário e fila no Social Media; gestão consolidada no Admin/Diretor.
- Medir tempos por etapa, quantidade de demandas ativas, atrasos, revisões, disponibilidade de armazenamento e pendências. Usar métricas para melhorar gargalos, não para ranking punitivo de funcionários.

## 10. Menus propostos por perfil (prototipagem)

| Perfil | Menu principal |
|---|---|
| Recepção | Visão geral, Solicitações, Nova solicitação (ação), Acompanhar demandas, Notificações, Meu perfil |
| Admin | Visão geral, Demandas recebidas, Planejamento, Equipes, Agenda, Produções, Acervo autorizado, Relatórios, Notificações, Meu perfil |
| Influencer | Minhas demandas, Agenda de gravações, Meus materiais, Envio de clipes (ação na demanda), Notificações, Meu perfil |
| Editor | Minhas edições, Materiais recebidos, Correções, Versões enviadas, Notificações, Meu perfil |
| Secretário | Aguardando análise, Aprovados, Devolvidos, Histórico de análises, Notificações, Meu perfil |
| Social Media | Vídeos aprovados, Calendário semanal, Publicações, Pendências, Notificações, Meu perfil |
| Diretor | Visão geral, Demandas, Equipes, Agenda, Indicadores, Relatórios, Notificações, Meu perfil |
| Suporte | Painel técnico, Usuários, Perfis e permissões, Servidores, Monitoramento, Retenção, Rotinas, Transferências, Backups, Auditoria, Configurações, Meu perfil |

Os 29 módulos existentes da V1.4 são referência de recursos, não menus obrigatórios para todos. Reaproveitar componentes e preservar armazenamento, histórico e área de suporte; reorganizar navegação por perfil. Não eliminar recursos úteis sem mapear seu novo acesso.

## 11. Arquitetura futura (somente após aprovação do protótipo)

- PHP modular, MySQL/MariaDB, migrations versionadas, variáveis de ambiente, segredos fora do repositório e documentação de instalação.
- Separar controllers, serviços de domínio, regras de transição, persistência, autorização, views, jobs e adaptadores de armazenamento. Centralizar transições em serviço, nunca espalhar mudanças diretas de status em telas.
- Entidades sugeridas: usuarios, perfis, permissoes, usuarios_perfis, demandas, oficios/anexos, equipes, equipe_integrantes, atribuicoes, agenda, arquivos, arquivos_localizacoes, clipes, versoes_video, analises, comentarios_temporais, publicacoes, eventos_demanda, notificacoes, servidores, transferencias, regras_retencao, exclusoes, backups e auditoria.
- Arquivos binários fora do banco e do diretório público; metadados, vínculo de demanda, autor, hash SHA-256, duração, estado, localização e prazo no banco. Chaves únicas e relacionamentos evitam duplicação de versões e publicações indevidas.
- Autenticação, sessões seguras, CSRF, consultas parametrizadas, autorização por recurso, links temporários, validação de uploads, malware, quotas, logs e TLS. Atividades técnicas de acesso a conteúdo devem ser registradas.
- Workers e filas para upload/transferência, verificação, expiração, notificações e backups; retentativas e idempotência. Operações longas não bloqueiam a interface.
- Não armazenar dados reais no protótipo nem apresentar localStorage ou seleção de perfis como proteção efetiva.

## 12. Ordem de desenvolvimento e critérios de aceite

| Etapa | Entrega | Critério de aceite |
|---|---|---|
| P01 | Perfis e navegação | Cada perfil possui painel e menu próprios; troca demonstrativa de perfil; suporte separado |
| P02 | Solicitação e planejamento | Pedido com/sem ofício; protocolo; equipe de 4+ pessoas únicas; briefing e prazos; fila do influencer |
| P03 | Captação | Múltiplos clipes; limite 15s; acompanhamento das entregas; passagem ao editor |
| P04 | Edição e aprovação | Uma versão por envio; devolução com comentário; novas versões; aprovação da versão vigente |
| P05 | Social Media e Diretor | Apenas aprovados no calendário/pendências; registro de postagem; indicadores coerentes |
| P06 | Armazenamento transversal | Nuvem/local/híbrido, expiração simulada, recebimento e proteção de cópia necessária |
| P07 | Homologação do protótipo | Teste com representantes dos setores; revisão de usabilidade; registrar decisões |
| D01+ | Implementação PHP | Somente após aprovação; login real, banco, RBAC e máquina de estados antes de operações reais |

Cenário obrigatório de teste integrado: Recepção cria demanda sem ofício -> admin tenta equipe de 3 (bloqueio), adiciona quarto integrante -> influencers enviam clipes válidos de 15s e tentam um de 16s (rejeição) -> concluem entregas -> editor envia V01 -> secretário devolve com observação -> editor envia V02 -> secretário aprova V02 -> Social Media vê apenas V02, agenda/registra publicação -> Diretor acompanha histórico -> transferência preserva cópia local antes da exclusão da nuvem. Repetir cenário com ofício, sem duplicar protocolo. Testar também mudança de semana, servidor indisponível, usuário de outra equipe, clique repetido e tentativa de aprovação de versão antiga.

## 13. Decisões pendentes de validação com a Secretaria

1. Secretário e Diretor são cargos com permissões separadas? O Diretor pode substituir o Secretário formalmente em ausências?
2. Os quatro integrantes mínimos incluem editor, ou são quatro integrantes exclusivamente de captação? Há funções mínimas por equipe?
3. Quem confirma o término da captação: cada influencer, líder da equipe ou admin? Quem pode solicitar gravações adicionais?
4. A Recepção registra somente pedidos externos ou também pautas espontâneas da Comunicação? Quem pode cancelar/reabrir uma demanda?
5. Quais prazos, prioridades, notificações, canais de publicação e regras de aprovação de legenda são necessários?
6. Como lidar com urgências e ausência de aprovador sem contornar autorização? Existe substituto formal?
7. Volume diário de clipes/vídeos, formatos aceitos, tamanho máximo do vídeo editado, velocidade de conexão e capacidade do servidor local.
8. Regras de guarda dos ofícios, clipes, versões devolvidas, vídeos aprovados; confirmação de recebimento e exceção de preservação ao vencer cinco dias.
9. Delegação de cadastro de usuários ao admin e necessidade de operação local sem internet.

## 14. Manutenção deste documento

Atualizar AGENTS.md e README.md quando decisões forem validadas e implementadas. Identificar claramente o que é requisito confirmado, proposta, simulação e funcionalidade homologada. Não declarar teste realizado sem executar. Manter lista de mudanças, critérios de aceite e documentação técnica. Não iniciar PHP nesta revisão de planejamento.

## 15. Registro de entrega — protótipo V1.5

- Implementado em front-end demonstrativo: seleção de perfil, escopo de equipe, solicitações, planejamento, captação, edição, revisão, publicação, indicadores, acervo vinculado, retenção e suporte. A entrada principal é `index.html`.
- Preservados os módulos gerais da V1.4 (`acervo-geral.html`, `pages/`). A matriz técnica foi adequada aos oito perfis. Contas e disponibilidade técnica são lidas ao reabrir a produção quando o localStorage é compartilhado pelo navegador; acervos geral e por demanda ainda são separados.
- Decisões de protótipo: mínimo de quatro inclui editor; líder consolida após todas as entregas da captação; Secretário separado do Diretor; aprovação única da versão vigente; calendário usa hora local do navegador; manutenção da única cópia protegida em exceção. Validar antes da implementação PHP.
- Validação de clipe por duração informada ou metadados locais; vídeo real não é armazenado. O player usa prévia local na sessão ou vídeo ilustrativo. Download gera manifesto demonstrativo. Upload retomável, verificação de integridade, autenticação, autorização de servidor, integração real e rotinas de fundo ainda não implementados. Não confundir protótipo com sistema de produção.
- Teste de ponta a ponta em Chromium com conteúdo inline (ambiente bloqueou localhost): fluxo sem ofício, bloqueio equipe de três, limite 15s, restrição por equipe, devolução V01, aprovação V02, calendário, publicação e finalização, indicadores; viewport 390px. Verificar navegação e persistência em hospedagem estática na homologação P07. As sugestões adicionais do documento são backlog e não constituem funcionalidades homologadas.

## 16. Registro de entrega — V1.6 (04/12/2026)
- Nome visível do sistema: **SECOM — Gestão da Comunicação**. Não usar sufixo 360 na identidade visual.
- Identidade azul-marinho da referência: #0F172A, #1E293B, #F4F7FB, branco e detalhes azuis. Preservar cores de status.
- Modal compartilhada de troca de ambiente no perfil superior e no menu lateral; ambiente atual identificado. Troca livre apenas em demonstração; produção exige autenticação, RBAC e auditoria.
- Encerramento de sessão sempre com confirmação, inclusive no menu de conta. Cancelar não altera registros. Na versão PHP, invalidar a sessão no servidor.
- Alteração de senha demonstrativa sem armazenamento de credenciais; em PHP exigir autenticação e armazenamento seguro de hash.
- Preservar fluxo, páginas, permissões simuladas e dados anteriores. Manter documentação de limitações atualizada.
- Validação V1.6: Chromium inline, troca entre perfis de produção, cancelamento/confirmação de saída, senha fictícia, mobile e renderização das 29 páginas legadas. Navegação real entre documentos e persistência permanecem pendentes de conferência na hospedagem; não foi repetido o teste audiovisual ponta a ponta nesta revisão.

## 17. Plano de melhorias — M01 a M09
Preservar identidade SECOM, etapas obrigatórias, perfis, equipes mínimas e limite de 15 segundos. Manter o protótipo HTML/CSS/JS até homologação.
- M01: Mobile First — navegação inferior por perfil/ambiente, cartões mobile nas listas de demandas e arquivos, controles de toque maiores, formulários em coluna, modais adaptadas, perfil em lista de ações e agenda mobile. Manter tabela e menu lateral no desktop.
- M02: preservar sessão demonstrativa, página, filtros e rascunhos; página de detalhes e ações rápidas.
- M03: recepção rápida, planejamento, quadro por etapa e disponibilidade de equipes.
- M04: captação mobile, câmera/galeria, fila de clipes e validação individual, checklist.
- M05: edição e aprovação, comentários por trecho, versões e pedidos de material complementar.
- M06: publicação, agenda, legendas, reagendamento e pendências.
- M07: notificações direcionadas, acervo integrado e retenção.
- M08: PWA, modularização, cache seguro e otimização.
- M09: homologação em celulares e desktop; somente depois iniciar PHP.
Critérios M01: testar 320/360/390/430/768/1440px, sem overflow da página, ações principais com área de toque de 44px, acesso aos menus sem perda de funções, modais com rolagem e confirmação de saída, fluxo de produção preservado. Não declarar testes executados sem evidência. Outras tabelas administrativas permanecem com rolagem contida e deverão receber revisão específica.

## 18. Registro M02 — navegação e produtividade
- Contexto demonstrativo por aba (sessionStorage): usuário ativo, página autorizada, semana selecionada, demanda aberta e retomada dos formulários compatíveis. Revalidar usuário e permissões ao restaurar. Encerrar sessão limpa o contexto; não é autenticação.
- Filtros por conta/página na produção; filtros de arquivos por ambiente/página no acervo geral. Limpar filtros explicitamente. Não compartilhar preferências entre perfis operacionais.
- Rascunhos de solicitação, planejamento, envio de versão (somente campos textuais) e agendamento, separados por conta, tipo e demanda. Restaurar ao reabrir/recarregar na mesma aba, descartar explicitamente ou limpar após persistência bem-sucedida. Invalidar se a demanda mudou. Não armazenar senhas, decisões de aprovação nem binários. Avisar sobre nova seleção de arquivos.
- Atalhos conforme estado e perfil nas listas, usando as mesmas validações das ações existentes. Histórico recolhível na modal de demanda. Preservar mínimo de quatro pessoas, clipes de até 15s, análise do Secretário e publicação da versão aprovada.
- A página dedicada de detalhes e rascunhos de outros formulários continuam no backlog; a modal de ações atual permanece. Sessão de demonstração e rascunhos não sincronizam entre dispositivos e podem desaparecer ao fechar a aba. Testes reais de navegador e fluxo completo permanecem necessários.

## 19. Registro M03 — Recepção e Admin
- Cadastro rápido preserva tema, órgão, solicitante, descrição, origem e ofício como base. Prazo e local são complementares. Sugestões de órgãos (amostras demonstrativas e nomes já registrados) e solicitantes anteriores da própria Recepção, com digitação livre. Não tratar a lista como cadastro oficial municipal; catálogo institucional será homologado depois.
- A Recepção pode complementar referência e anexo fictício de ofício das suas demandas não encerradas e sem anexo já registrado. Manter protocolo, etapa e histórico. Não substituir silenciosamente anexos existentes. Copiar protocolo com alternativa manual se a área de transferência estiver indisponível.
- Quadro de produção disponível ao Admin e Diretor, agrupado em Entrada, Captação, Edição, Análise, Publicação e Encerradas. Filtros e clique na demanda; não mover cartões nem mudar estados fora das ações validadas.
- Equipes: priorizar integrantes atuais, depois menor quantidade de demandas ativas (excluindo a demanda editada). Contador de integrantes e alertas atualizados com a seleção e data de gravação. Validar quatro pessoas distintas e ativas, funções, briefing e sequência de prazos.
- Admin registra/remove períodos de indisponibilidade de captação e edição, sem coletar motivos pessoais. Avisos consideram o dia da gravação e outras captações abertas nesse dia para influencers. São alertas indicativos, não prova de sobreposição horária. Confirmar exceção explicitamente e registrar no histórico da demanda. Não impedir trabalho legítimo nem atribuir equipes automaticamente. Controle de horários exatos e agenda de edição por intervalo ficam para evolução.
- Atrasos por etapa: gravação, edição (inclui correção), análise ou prazo de entrega desejada/final, conforme estado vigente. Não alterar estado por atraso; sem data, sem atraso calculado. Demandas publicadas, finalizadas ou canceladas não recebem atraso de produção. Indicadores não são ranking de pessoas.
- Manter identidade visual SECOM, cartões mobile, rascunhos M02, fluxo e regras anteriores. Prototipagem local, sem integração real ou dados pessoais reais. Homologação visual e fluxo completo pendentes.

## 20. Registro M04 — Central de captação mobile
- Influencer acessa a Central de captação apenas em demanda atribuída, em captação, antes de concluir sua entrega. Câmera traseira solicitada por input de vídeo com capture=environment; galeria aceita múltiplos arquivos. Comportamento depende do aparelho/navegador, sem garantia de abertura de câmera em desktop.
- Fila separada por conta e demanda em memória da página. Ler metadados localmente, validar duração real >0 e <=15s para arquivo selecionado; nunca permitir alterar duração de arquivo real. Miniatura local best effort, player local quando disponível. Dados fictícios podem ser adicionados/editados para demonstração. Reordenação e remoção individuais. Seleções repetidas na fila são identificadas por nome/tamanho/data de modificação, não por hash.
- Registrar somente itens válidos. Inválidos permanecem na fila para correção (fictícios) ou remoção e nova seleção (arquivos reais). Uma falha de persistência mantém a fila e desfaz a inclusão dos metadados. Não bloquear o lote inteiro devido a um clipe inválido. Progresso representa validação local, não transferência de rede. Não há upload real, retomada de binários, processamento em segundo plano ou armazenamento offline.
- Arquivos/miniaturas/URLs são temporários na memória; recarregar exige nova seleção. Encerrar sessão libera prévias e fila. Metadados registrados usam localStorage existente. Não armazenar binários em localStorage. Para produção: upload retomável, validação ffprobe, integridade, armazenamento autorizado, tratamento de codecs e testes reais.
- Admin pode definir checklist opcional de cenas (uma por linha); marcações individuais dos influencers são persistidas como metadados. Mudança de planejamento conserva marcações de cenas ainda existentes e integrantes mantidos. Checklist é orientação, não nova exigência de conclusão. Exibir quantidade de clipes e cenas marcadas, entregas pendentes e líder. Não confundir cenas marcadas com comprovação de gravação.
- Influencer pode reordenar os próprios clipes já registrados enquanto captação estiver aberta e sua entrega não concluída, sem mover registros de outras pessoas. Para concluir, requer pelo menos um clipe disponível e resolver a fila local (registrar válidos e remover inválidos). Liderança mantém consolidação após todas as entregas individuais. Preservar validações e estados anteriores.
- Foco mobile, sem alterar identidade SECOM. Testar câmera/galeria, MP4/MOV e codecs em Android/iOS, duração 15/16s, lote misto, isolamento, mudança de perfil, remoção, reordenação, checklist, conclusão e encaminhamento. Validações lógicas não substituem homologação em aparelhos.

## 21. Registro M05 — Edição e aprovação
- Editor consulta os clipes por demanda e integrante, com descrição, situação, miniaturas e prévias locais quando disponíveis. Seleção individual/em lote de materiais disponíveis. O manifesto JSON é demonstrativo, não download de binários. Recebimento em lote exige confirmação e conserva proteção/retencão existente; não equivale a verificação real de transferência.
- Solicitação de gravação complementar: Editor responsável, nas etapas material entregue, edição ou correção, indica integrantes de captação ativos e motivo. Somente uma solicitação aberta por demanda. Enquanto pendente de decisão do Admin, impedir iniciar/submeter versão. Admin autoriza ou recusa (motivo obrigatório na recusa); autorização retorna à captação, preserva protocolo, clipes e versões e reabre entregas dos integrantes selecionados. Cada selecionado precisa registrar ao menos um novo clipe disponível. Após consolidação pelo líder, retomar edição. Não permitir remover integrantes alvo durante solicitação em aberto. Não reabrir versão já em análise/aprovada. Essa subetapa é proposta operacional a homologar com a Secretaria.
- Secretário analisa exclusivamente versão vigente em análise. Player local com controles nativos e playsinline; se arquivo indisponível na sessão, demonstração claramente identificada. Comentários por minuto:segundo (mm:ss), uso da posição atual somente com arquivo local, validação do trecho contra duração quando conhecida. Observação geral opcional na aprovação; devolução exige ao menos uma observação geral ou comentário por trecho. Botões distintos e confirmação explícita; não aprovar ao pressionar Enter sem decisão. Registrar versão, autor da decisão, horário, notas e histórico. Rejeitar análise de versão antiga e impedir Social Media de consultar versão não aprovada.
- Checklist de correções associado à última versão devolvida, marcado pelo Editor responsável, com aviso e confirmação caso envie nova versão com itens não marcados. Não é aprovação automática nem comprovação de correção. Nova versão guarda referência e marcações no envio; preservar histórico anterior. Comparação de versões lado a lado no desktop e vertical no mobile, com metadados e players apenas quando arquivos locais disponíveis. Não disponibilizar versões antigas ao Social Media.
- Não alterar regra de clipes de 15 segundos, equipe mínima, retenção nem cadeia de aprovação. As gravações complementares mantêm o mesmo protocolo. Dados e mídias permanecem demonstrativos; sem upload real, download ZIP de vídeos ou autenticação. Testar em dispositivos reais, inclusive player, precisão de tempos, comentários e transições concorrentes antes da fase PHP.

## 22. Registro M06 — Central de publicação
- Social Media consulta somente versão aprovada. Central com aprovados sem data, publicações atrasadas, alertas de armazenamento, calendário diário/semanal/mensal e filtro por canal. Períodos calculados no horário local do navegador. Reagendamento altera registro pendente; manter protocolo, versão e histórico. Validar canal, data e legenda; não duplicar canal/horário para mesma versão. Registro de postagem manual exige link HTTP/HTTPS e data efetiva não futura. Não postar automaticamente.
- Copiar legenda com alternativa manual; compartilhamento de arquivo apenas quando o vídeo selecionado nesta sessão estiver disponível e Web Share API suportar arquivos. Não presumir que o compartilhamento publicou a postagem. Finalização exige todas as publicações da versão aprovada registradas e cópia local preservada.
## 23. Registro M07 — Notificações e consulta integrada
- Notificações derivadas das pendências operacionais e vencimentos por conta/perfil: planejamento, captação, consolidação, edição, complementação, análise, publicação, guarda. Leitura individual persistida localmente, filtros e marcação em lote. Não enviar push, WhatsApp ou e-mail. A lista de pendências muda quando a atividade deixa de existir; histórico permanece na demanda.
- Consulta integrada no acervo geral reúne metadados das duas origens no mesmo navegador, sem replicar arquivos nem sobrescrever registros. Pesquisa por nome, protocolo, pasta, origem e localização; abrir o registro no módulo de origem. Não oferecer os materiais operacionais no painel técnico. Registros de produção e gerais permanecem canônicos em suas respectivas chaves; unificação física, permissões reais e sincronização multiusuário serão da fase PHP.
- Preservar regra de até cinco dias e guarda protegida; não excluir a única cópia protegida de produção. Acervo geral mantém regra própria de material temporário, sem inferir guarda institucional. Não tratar metadados como comprovação de cópia real.
## 24. Registro M08 — PWA e otimização
- Manifesto e ícone SVG, service worker limitado à pasta do SECOM, cache versionado da estrutura estática e navegação network-first, fallback offline; avisos de conexão e botão de instalação quando o navegador emitir beforeinstallprompt. HTTPS ou localhost. Instalação iOS depende do navegador. Não cachear vídeos, APIs, POST, arquivos externos ou dados pessoais; não prometer retomada de uploads.
- Listagens de demandas renderizam 25 por vez e consulta integrada 50 por vez; filtros reiniciam a paginação de demandas. Calcular contagem de notificações uma vez por renderização. Não declarar melhoria de latência medida sem benchmark. A arquitetura JS atual ainda precisa de modularização mais profunda na próxima fase; demais listagens e grandes calendários exigem teste de volume.
## 25. Registro M09 — Homologação técnica preliminar
- Teste automatizado em V8 com DOM e armazenamento simulados: 128 verificações aprovadas, incluindo geração de HTML de 82 combinações conta/tela, fluxo de negócio completo com devolução e complemento, leitura por conta, calendário, publicação, expiração, guarda e finalização. Verificação adicional da consulta integrada, sintaxe de cinco scripts e manifesto. Comando reproduzível: node comunicacao/tests/homologacao.js.
- O roteiro de homologação manual está em HOMOLOGACAO.md. A M09 fica **parcialmente homologada** até testes de interface e mídia nos aparelhos reais, instalação HTTPS, cache offline, atualização, acessibilidade e desempenho. Não confundir renderização HTML simulada com teste visual ou autorização real. Não iniciar produção institucional ou PHP automaticamente.
- Versão de referência V1.9: atualização visual e operacional M01–M08; M09 técnica preliminar. Usar dados fictícios e preservar todos os fluxos. Aprovação da Secretaria é requisito antes de avançar à implementação funcional.

## 26. D01 — Fundação funcional independente
Autorizado iniciar preparação técnica da fase PHP; sem aceite institucional registrado. Preservar V1.9 e M09 pendente, não substituir nem implantar o protótipo. A pasta funcional/ é separada; document root exclusivo public/ e subdomínio de teste recomendado. PHP 8.2+ e MySQL 8.0+; migração 001_base.sql em banco novo, com credenciais fora do Git e do acesso HTTP. Sem senha padrão. Primeiro suporte provisionado via CLI; somente suporte pode gerenciar contas operacionais. Uma função por conta na D01, sem troca livre de ambiente; múltiplos perfis autorizados ficam pendentes. Chaves editor_video/social_media conforme seção 2. Sessões, CSRF, hash de senha, troca inicial, revogação, limites de login provisórios e auditoria. Configuração de fuso padrão America/Manaus, instantes UTC. Não cachear páginas autenticadas. Não migrar dados fictícios.
Validação: 15 verificações unitárias PHP aprovadas (arquivos de teste e segurança conferidos pelo SHA do Git); PDO MySQL, execução SQL, login integrado e layout real não testados neste ambiente. Demais módulos não migrados. Consultar funcional/README.md para instalação e próximos passos; D02 somente após validação de D01 e decisões pendentes, sem presumir homologação.

## 27. D02 — Recepção, demandas e planejamento funcional
O desenvolvedor autorizou a etapa D02. Manter protótipo V1.9 e homologação institucional pendente; versão funcional em pasta separada. Migração 002_demands.sql após 001_base.sql, quatro novas tabelas demands, demand_team, demand_events, team_unavailability. Sem DROP ou dados fictícios. Protocolo DEM-ANO-ID com ID global do banco, ano no fuso operacional, chave de formulário idempotente por criador e transação. Recepção registra e complementa referência, inclusive sem ofício; binários pendentes da D03.
Admin inicia planejamento e distribui ao menos quatro pessoas distintas, incluindo líder influencer e editor responsável, com usuários ativos, briefing, cenas opcionais, prioridade e datas ordenadas. Carga ativa e indisponibilidades por dia; alertas confirmáveis no servidor com histórico. Acesso filtrado por criador/equipe/editor responsável; Diretor somente consulta; Suporte separado; Secretário e Social Media não têm acesso prematuro. Transições transacionais com lock, revisão e trilha histórica; cancelamento com motivo e redistribuição bloqueada após início da captação até evolução segura na D03/D04.
Listagem primeiro, detalhe em modal, responsividade e paginação de 25. Recuperação de campos após erro de validação por sessão, não rascunho automático integral. Kanban completo, catálogo oficial, agenda horária, mídia e notificações reais pendentes. Não declarar paridade visual com protótipo sem homologação.
Validação: 35/35 verificações unitárias em PHP 8.4, lint de demand_rules.php e tests/demands.php e sintaxe JS; blobs conferidos. Sem driver PDO MySQL, não executar/afirmar integração SQL, concorrência real ou teste visual. Validar hospedagem antes de prosseguir com D03. Detalhes em funcional/README.md.

## 28. Tela de login institucional
A pedido do desenvolvedor, separar a apresentação do login real em app/login_view.php e a rota pública em public/login.php. Manter controlador index.php único, autenticação real D01, CSRF, troca inicial e revogação de sessões. Sem sessão válida, GET do painel encaminha ao login; login autenticado e POST bem-sucedido retornam ao painel; encerramento retorna ao login. Preservar perfis de banco, sem login de demonstração ou cadastro público na versão PHP. A interface mantém identidade SECOM, responsividade, e-mail/senha e opção acessível de visualização de senha. Protótipo HTML permanece separado e explicitamente identificado como demonstração. Não expor a pasta funcional inteira: document root exclusivo public/. Sem nova migração. Testar fluxo com banco e HTTPS na homologação; não presumir implantação.
