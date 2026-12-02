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
- Política RC2.5 substituída pela RC2.6 abaixo.
- Capacidades de salvar, tramitar e conferir vêm do PHP; validar novamente em cada POST. Não modificar CSS ou esquema sem necessidade.

## RC2.6 — acesso integral do desenvolvedor
- O perfil autenticado `suporte` tem acesso a todos os módulos, formulários e operações existentes, em teste e produção. A troca de ambiente altera a apresentação, não a autoridade. Não ocultar formulários nem módulos do suporte.
- Preservar isolamento de contas institucionais, autoria real nos logs, validações, CSRF e autenticação. Não criar formulários para adulterar logs, históricos e registros protegidos.
- Não reduzir os privilégios do suporte sem autorização explícita. Manter layout, URL limpa e conexão existentes.

## RC2.7 — Exportação e impressão
- Não oferecer exportação CSV como substituto do Excel. Usar XLSX real, com as três abas e a padronização de tabelas do Obras360 V6 adaptadas à CGM360.
- A emissão deve consultar o MySQL no servidor, respeitar sessão, CSRF, permissões, unidade e filtros e registrar auditoria. Não exportar senhas, hashes ou tokens.
- Preservar o CSS principal e o layout aprovado. A impressão tem folha de estilos independente e identidade CGM360; não limitar a exportação à página atual da tabela.

## RC2.8 — Fundo da impressão
- Manter o fundo da página impressa branco, inclusive com gráficos de fundo ativos. O azul-claro externo da prévia só pode ser usado em mídia de tela. Preservar as cores das tabelas e cabeçalhos e o layout em tela.

## RC2.9 — Rodapés institucionais
Preservar os créditos: Direitos reservados à Prefeitura Municipal de Coari; Desenvolvido por Junior Praia, Lucas Correa e Luiz Frota. Manter alinhamento esquerda/direita no desktop e disposição responsiva em telas estreitas.

## RC2.10 — Apresentação institucional
- Modo apresentação visível somente ao perfil autenticado suporte, com verificação de sessão e autorização no PHP. Não conceder acesso por ambiente visual ou somente por JavaScript.
- Manter roteiro e apresentação sincronizados; não prometer homologação, integrações ou assinatura certificada enquanto pendentes. Preservar layout geral, SQL e conexão.
