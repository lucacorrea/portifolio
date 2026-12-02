# CGM360 — Protótipo navegável V0.4
**Prefeitura Municipal de Coari • Controladoria Geral do Município**

## Como abrir
1. Extraia todo o ZIP para uma pasta.
2. Abra `ABRIR-CGM360.html` com o Chrome, Edge ou Firefox. Essa versão é autônoma, inclusive sem internet.
3. Na tela inicial, escolha um dos quatro ambientes demonstrativos (não exige senha real).
4. Para mudar de ambiente, utilize **Trocar ambiente** no menu lateral. A mesma janela também oferece **Encerrar sessão**, com confirmação.

Alternativamente, abra `index.html` mantendo a pasta `assets` no mesmo local. É a versão modular, indicada para continuar o desenvolvimento.

## O que está incluído
- 41 páginas distintas de navegação, além da tela de entrada e dos formulários, detalhes, modais e prévias.
- 4 ambientes: Controladoria, Secretaria, Gestão municipal e Suporte técnico.
- 20 módulos planejados representados por telas e subpáginas.
- Navegação lateral, busca global (Ctrl+K), filtros, abas, paginação e ações por clique na linha.
- Cadastro e edição local de registros nos módulos permitidos, histórico simulado, movimentações, checklist, matriz de riscos, agenda, relatórios, CSV e impressão pelo navegador.
- Telas responsivas para desktop e celular.
- Identidade visual própria em azul-marinho e azul institucional, com barra superior escura, menu lateral claro, central de trabalho reorganizada e ícone de escudo conceitual (não é o brasão oficial).

## Limites da versão
Este é um protótipo de interface, não um sistema operacional. Não há PHP, servidor de aplicação, autenticação ou autorização reais, MySQL, integração externa, assinatura digital, transmissão de documentos, gestão oficial ou validação jurídica. Dados e números são fictícios. Os perfis e fluxos são propostas. Não insira informações reais ou sigilosas.

A aplicação tenta salvar alterações em `localStorage`, quando permitido pelo navegador. Dependendo da política do navegador para arquivos locais, a persistência entre sessões pode não funcionar; nesse caso, a navegação e as simulações continuam em memória. Os anexos registram somente nomes, sem copiar conteúdo. A opção de restaurar dados fica em Suporte > Configurações. As duas versões HTML podem ter armazenamentos locais distintos.

## Estrutura
- `ABRIR-CGM360.html`: versão autônoma pronta para abrir.
- `index.html`: entrada da versão modular.
- `assets/style.css`: estilos e responsividade.
- `assets/data.js`: catálogo de páginas, perfis, colunas e dados fictícios.
- `assets/app.js`: navegação, renderização e interações locais.
- `docs/MAPA_DE_TELAS.md`: mapa das áreas e planejamento de implementação.
- `docs/preview/`: capturas de tela da demonstração.

## Próxima fase
Após aprovação visual e validação dos requisitos pela CGM, migrar para arquitetura PHP modular com MySQL/MariaDB, rotas, controllers, serviços, views, migrations, autenticação e permissões verificadas no backend. Não reutilizar o login simulado ou o localStorage como mecanismos de segurança.

## Verificação realizada
Na V0.2, a identidade visual foi reformulada após comparação com o projeto Obras360. As 41 páginas, os quatro ambientes e as interações originais foram preservados. Sintaxe JavaScript validada com Node.js. Navegação, detalhes e modais dos quatro ambientes exercitados em Chromium, incluindo cadastro, movimentação, checklist, relatório, exportação CSV e viewport móvel de 390px. O ambiente de testes bloqueou navegação direta para `file://` e servidor local, por isso os arquivos CSS/JS foram carregados no navegador de teste por injeção local. A abertura direta em navegador do usuário e a persistência entre sessões não foram verificadas neste ambiente.

## Alterações V0.3
- Fundo externo da tela de acesso branco; painel institucional azul preservado.
- Encerrar sessão dentro da janela Trocar ambiente, em todos os perfis, mantendo o atalho original.
- Arquivos modulares com versão na URL para reduzir problemas de cache após publicação.
- V0.3: sintaxe validada com Node.js; fundo branco e encerramento de sessão testados em Chromium nos quatro perfis e em viewport móvel, nas versões autônoma e modular (conteúdo carregado diretamente no navegador de teste). Sem erros JavaScript detectados nesses testes.

## Alterações V0.4
- Fundo externo da tela de login em #EDF1F8 (RGB 237, 241, 248), conforme amostra fornecida. Painel institucional azul, formulário branco e demais funcionalidades preservados.
- Versão dos recursos atualizada para evitar cache antigo.

- Testes V0.4: cor exata confirmada em Chromium nas duas versões; encerramento de sessão nos quatro perfis e layout móvel verificados, sem erros de JavaScript nos testes.
