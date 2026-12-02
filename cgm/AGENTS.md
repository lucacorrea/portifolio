# CGM360 — regras de desenvolvimento
- Preservar o layout V0.4 e sua folha de estilos, sem redesenho sem autorização.
- Listagem primeiro, formulário em página própria, ações por modal.
- Suporte isolado e login unificado; autorização sempre no servidor, nunca apenas JS.
- Não reutilizar credenciais, tabelas ou informações do Obras360. SQL incremental versionado.
- Não excluir registros oficiais silenciosamente; registrar versões, justificativas e autoria.
- Não inserir dados reais em ambiente de testes. Não publicar senhas ou arquivos privados.
- Documentar mudanças, testar autorização, persistência e regressões. Não afirmar homologação sem testes reais.
