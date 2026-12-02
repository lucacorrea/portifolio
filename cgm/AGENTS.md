# CGM360 — regras de desenvolvimento
- Preservar o layout V0.4 e sua folha de estilos, sem redesenho sem autorização.
- Listagem primeiro, formulário em página própria, ações por modal.
- Suporte isolado e login unificado; autorização sempre no servidor, nunca apenas JS.
- Não reutilizar credenciais, tabelas ou informações do Obras360. SQL incremental versionado.
- Não excluir registros oficiais silenciosamente; registrar versões, justificativas e autoria.
- Não inserir dados reais em ambiente de testes. Não publicar senhas ou arquivos privados.
- Documentar mudanças, testar autorização, persistência e regressões. Não afirmar homologação sem testes reais.

## RC2
- Login exclusivamente PHP com credenciais verificadas no MySQL; nenhum atalho demonstrativo.
- Não inserir registros fictícios no JavaScript. Seeds SQL opcionais somente no ambiente de teste.
- Campos de formulários em tabelas próprias cgm_<modulo>; preservar registry, anexos e versões.
- Não apagar sessão por indisponibilidade do banco. Manter CSS V0.4.
- Atualizar scripts de instalação e migração em toda mudança de esquema. Homologar no MySQL antes de liberar produção.

## RC2.1
- A configuração única do banco fica em `config/conexao.php` (privada, fora de public e ignorada pelo Git). O conector `app/conexao.php` usa esses dados. Não utilizar arquivos de configuração antigos nem credenciais do Obras360.
- Preservar o layout e o esquema RC2; validar a conexão real na hospedagem.

## RC2.3
- Permitir retorno ao painel na alteração voluntária de senha, sem encerrar sessão ou enviar formulário. Manter a troca inicial obrigatória protegida pelo servidor.

## RC2.4
- Manter a URL do painel fixa em `/cgm/public/`, sem page/view/id. Preservar a navegação no histórico da aba, vinculada à sessão e ao ambiente; revalidar acesso e registro antes de restaurar. Não armazenar dados de formulários no histórico.

## RC2.5
- Em teste, suporte pode operar os formulários autorizados do ambiente CGM/secretaria selecionado, com auditoria do ator real. Em produção preservar somente leitura na troca de ambiente. Gestão permanece consulta.
- Capacidades de salvar, tramitar e conferir vêm do PHP; validar novamente em cada POST. Não modificar CSS ou esquema sem necessidade.
