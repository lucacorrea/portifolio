# SECOM — Homologação do protótipo V1.9
Prefeitura Municipal de Coari · Secretaria Municipal de Comunicação

## Resultado técnico preliminar
- 128/128 verificações aprovadas em V8, com DOM, FormData e armazenamento simulados; 82 verificações de geração de HTML por combinação conta/tela, não screenshots nem testes visuais.
- Consulta integrada: duas origens e filtro de materiais de demanda aprovados; sintaxe de workflow.js, app.js, account.js, pwa.js e sw.js e leitura do manifesto aprovadas.
- Fluxo testado: solicitação → equipe mínima → lote misto 15/16s → entregas → consolidação pelo líder → complementação autorizada → nova captação → versão → devolução com nota temporal → nova versão → aprovação → planejamento multicanal → reagendamento → publicação → guarda local → finalização.
- Reproduzir com Node.js: na raiz do repositório, `node comunicacao/tests/homologacao.js`. Teste independente do banco; usa dados fictícios. A inicialização e geração de telas da produção executam o código atual, sem navegador real. Não mede desempenho, acessibilidade ou armazenamento binário.

## Ambiente para teste da Secretaria
Hospedar a pasta completa em HTTPS (preferencialmente ambiente de homologação, não produção); para desenvolvimento local, localhost. Usar somente dados e arquivos fictícios. Conferir a versão V1.9 na central. Registrar aparelho, navegador/versão, resolução, data, responsável, evidência e resultado de cada cenário. Em caso de cache antigo, atualizar a página; se necessário, remover os dados do ambiente de teste **apenas depois de preservar os registros fictícios relevantes**.

| ID | Cenário | Resultado esperado | Situação |
|---|---|---|---|
| H01 | Desktop 1440px, tablet 768px, mobile 320/360/390/430px | Sem rolagem horizontal da página; ações acessíveis; menu correto | Pendente visual |
| H02 | Android Chrome e iPhone Safari | Navegação, modais, áreas de toque, foco, rolagem e player | Pendente |
| H03 | Recarregar página, filtro, rascunho e sair | Recupera contexto da mesma aba; logout não restaura perfil | Pendente navegador |
| H04 | Recepção: com/sem ofício, complemento | Protocolo preservado; obrigatório válido; sem duplicação | Pendente usuário |
| H05 | Admin: 3 e 4 integrantes, indisponibilidade, alertas | Três bloqueados; quatro válidos; alertas confirmáveis | Pendente usuário |
| H06 | Câmera/galeria: MP4/MOV, 15/16s, arquivos ilegíveis | Aceita válidos; inválidos mantidos; prévias locais quando suportadas | Pendente aparelhos |
| H07 | Influencers e líder | Entrega individual e consolidação; outras equipes indisponíveis | Pendente usuário |
| H08 | Editor: seleção, complemento, nova versão | Histórico preservado; Admin decide; nova captação exige clipe novo | Pendente usuário |
| H09 | Secretário: player, nota temporal, devolução/aprovação | Versão correta; confirmação explícita; histórico | Pendente usuário |
| H10 | Social: dia/semana/mês, canal, legenda, reagendamento | Versão aprovada apenas; registro manual; data futura de postagem bloqueada | Pendente usuário |
| H11 | Compartilhar vídeo local em Android/iOS | Abre compartilhamento quando suportado; não registra publicação sozinho | Pendente aparelhos |
| H12 | Notificações e leitura por conta | Pendências corretas e marcação individual | Pendente navegador |
| H13 | Acervo geral/demandas | Consulta e filtro; ações na origem, sem duplicar registros | Pendente navegador |
| H14 | Retenção e guarda | Cópia temporária protegida; finalizar somente com guarda local simulada | Pendente usuário |
| H15 | PWA instalação HTTPS, online/offline e atualização | Manifesto válido, cache de interface, ausência de cache de mídia, aviso offline | Pendente aparelhos |
| H16 | Volume 100/500/1000 demandas fictícias | Medir tempo de lista, filtro, mudança de página, LCP, INP e CLS; registrar cenário | Pendente benchmark |
| H17 | Acessibilidade | Teclado, leitores de tela, contraste, alvos de toque, zoom | Pendente |
| H18 | Sessões/abas e perda de conexão | Nenhuma promessa de sincronização real ou retomada binária | Pendente |

## Critérios de aprovação
Metas propostas: acesso à tarefa principal em até 2 interações, localização de demanda em até 3, área de toque dos controles principais de 44px, nenhuma rolagem horizontal da página mobile, LCP até 2,5s em condições de teste definidas. Registrar falhas e repetir cenário depois da correção. Não marcar como aprovada sem evidência.

## Limitações / bloqueios
Este é um protótipo HTML/CSS/JS. Não possui autenticação real, banco compartilhado, armazenamento de mídia, notificações externas, publicação automática ou upload retomável. PWA não garante instalação em todos os aparelhos; ícone SVG depende do suporte do navegador. Cache estático não deve ser levado automaticamente à versão PHP sem revisão de segurança. A integração do acervo é de consulta, não unificação de armazenamento. A aprovação institucional e homologação real são necessárias antes da implantação funcional.

## Registro de aceite
Responsável técnico: ____________________
Representante da Comunicação: ____________________
Data: ____________________
Resultado: ( ) aprovado  ( ) aprovado com ressalvas  ( ) reprovado
Observações e evidências: ____________________
