# CGM360 — V1.0 RC2.10

Controladoria Geral do Município de Coari. Aplicação PHP + MySQL, com layout do protótipo V0.4 preservado, exceto pelos ajustes pontuais de espaçamento das ações da conta.

## Antes de instalar

Requisitos: PHP 8.2+ (recomendado 8.4), PDO MySQL, Argon2id, fileinfo, sessões PHP, MySQL 8 ou MariaDB 10.6+, HTTPS e armazenamento privado gravável. Use um banco exclusivo, separado da produção. Não utilize os dados opcionais de teste em produção.

### Substituir o protótipo ou atualizar RC1

1. Faça backup dos arquivos, da configuração, do banco e de `storage/uploads`. Se o RC1 já contém registros, não apague o banco.
2. Extraia a pasta `CGM360` do ZIP. Envie **o conteúdo** dela para `public_html/cgm/`, não uma pasta CGM360 adicional. Não deixe os antigos arquivos de protótipo sendo servidos na raiz. Os `index.html` e `ABRIR-CGM360.html` incluídos são somente redirecionadores, e `assets/` na raiz contém bloqueios/arquivos inertes. Os arquivos reais ficam em `public/assets/`.
3. A conexão agora lê exclusivamente `config/conexao.php`, já preenchido com os dados solicitados para a CGM. Não utiliza `.env`, `conexao.local.php` nem uma configuração externa. `DB_HOST` e `DB_PORT` são opcionais (padrão localhost e 3306). Se o painel da hospedagem indicar outro servidor MySQL, informe-o nesse arquivo. Mantenha HTTPS e o ambiente teste até homologar. Preserve os anexos existentes. Não compartilhe este ZIP nem publique `config/conexao.php` no GitHub; altere a senha do banco após os testes.
4. Garanta permissão de gravação de `storage/sessions/` e `storage/uploads/` para o processo PHP; não use chmod 777. Diretórios app, config, database, docs, storage e tools devem ser inacessíveis via HTTP. Preferir apontar o document root diretamente para `public/`; se usar subdiretório cgm, o Apache deve honrar os .htaccess. Verifique que URLs de arquivos privados retornam 403/404.
5. No phpMyAdmin selecione o banco CGM. Importe **`database/INSTALACAO_COMPLETA.sql`** (para instalação nova ou atualização RC1). Alternativamente, execute os arquivos 01, 02 e 03, nessa ordem, sem executar o consolidado adicionalmente. O script 02 adiciona tabelas de formulários e migra os registros JSON antigos, sem apagar seus valores originais. Faça a migração sem usuários escrevendo no sistema. Se houver erro, pare e analise o diagnóstico antes de liberar.
6. Opcional: execute `04_INSERT_FICTICIOS_OPCIONAL.sql` **somente no banco de testes**. Contém 110 registros identificados como TESTE e três contas fictícias, todos inseridos no banco. Não são incluídos logs ou backups falsos. As contas `teste.cgm@exemplo.invalid`, `teste.secretaria@exemplo.invalid`, `teste.gestao@exemplo.invalid` usam a senha inicial `Teste#CGM2026!` e exigem alteração no primeiro login. Não importe este arquivo no banco oficial.
7. Execute `05_VERIFICAR_TABELAS.sql` para conferir as tabelas e registros. Se houver acesso ao terminal: `php tools/verificar.php`. Em ambiente de testes, `php tools/testar_persistencia.php` executa teste transacional dos campos dos módulos e usuários, revertendo as gravações no final.
8. Acesse `https://SEU_DOMINIO/cgm/public/`. A raiz `/cgm/` também direciona para o PHP. Use Ctrl+F5 uma vez para atualizar o cache antigo. Se a tela exibir senha demo123, seleção de perfil ou "ambiente demonstrativo", ainda está sendo servido o protótipo; revise a raiz, o cache e a publicação.
9. Em instalação nova, o usuário inicial `suporte` / `suporte@cgm.local` e sua senha temporária estão em `PRIMEIRO_ACESSO.txt`. O sistema exige a troca inicial de senha. Se já existia usuário suporte, sua senha não será substituída. Guarde as credenciais em local seguro e remova esse TXT da hospedagem após o uso.

## Autenticação e sessão

Não há entrada livre ou login demonstrativo. O formulário envia para `actions-login.php`, que consulta `users`, verifica a senha por Argon2id, estado da conta, CSRF e limites de tentativas. O perfil vem do banco; não pode ser escolhido no login. O suporte tem acesso integral em teste e produção, independentemente do ambiente visual selecionado, com autoria real e auditoria. Contas institucionais mantêm suas restrições; o perfil Gestão municipal permanece somente consulta para essas contas. Após atualizar a versão, é necessário fazer login uma vez, pois a sessão RC2 usa o cookie próprio `cgm360_sid_v2`. A sessão permanece nas atualizações da página; o histórico interno da aba preserva o módulo/registro atual sem parâmetros na URL. O limite de inatividade é 30 minutos e o absoluto, 12 horas. O logout destrói a sessão. Erros de banco mostram erro 503 e não apagam a sessão. O navegador não armazena registros em localStorage/sessionStorage.

## Banco de dados

43 tabelas no esquema de instalação. `records` é o registro central de identificadores, versão, vínculos dos anexos e auditoria. Novos registros usam `{}` no campo legado payload; **campos de formulário são lidos e gravados nas 30 tabelas `cgm_<modulo>`**, com colunas explícitas, datas, números e valores decimais. Usuários e observações em `users`, perfis em `cgm_profiles`, auditoria em `audit_logs`, movimentações em `record_history`, itens e respostas em `checklist_items` e `checklist_responses`, preferências em colunas de `user_preferences`, configurações em `settings`. O JSON antigo é preservado para evidência histórica e compatibilidade com migração; versões antigas continuam em `record_versions`. Anexos têm metadados no banco e arquivos privados em `storage/uploads`. Os parâmetros de interface JS não contêm dados de exemplo.

## Limites e homologação

Os módulos mantêm os formulários e operações do protótipo; isso não significa implementação de todas as regras institucionais futuras. Assinatura digital certificada, integração com sistemas externos, MFA, recuperação por e-mail e fluxos/permissões dinâmicos completos continuam pendentes. Perfis fixos no backend. Não utilizar em produção antes dos testes reais de banco, autenticação, permissões, carga e homologação da CGM.

Testes realizados nesta entrega: sintaxe PHP/JS, CSS idêntico, cobertura estática dos campos, hash do usuário inicial, HTTP de acesso sem sessão, CSRF, ausência de acesso livre, cookie, logout e manutenção de sessão simulada diante de erro de banco; 68 acessos de interface com estado injetado, sem erro JS. O ambiente local não possui pdo_mysql nem servidor MySQL/MariaDB e não permite instalar os pacotes; não foi possível executar o SQL ou testar login válido e persistência real. Consulte `docs/HOMOLOGACAO.md`.

## RC2.1 — Correção DB-CONFIGURACAO

Fonte única: `config/conexao.php`; `app/conexao.php` é o conector PDO utilizado por `db()` em todos os módulos. A configuração foi validada localmente sem exibir a senha. Não há alteração de layout ou esquema SQL nesta revisão. O erro DB-CONFIGURACAO indica configuração ausente ou inválida; DB-CREDENCIAIS indica recusa pelo MySQL; DB-CONEXAO indica indisponibilidade do host; DB-DRIVER indica ausência de pdo_mysql. A conexão real na hospedagem ainda precisa ser testada. Para diagnosticar, execute `php tools/verificar.php` em terminal privado. Nunca exponha os arquivos de configuração por HTTP.

## RC2.2 — Ajuste visual

Botões Alterar senha e Encerrar sessão com largura uniforme e intervalo de 10 px na modal. Na tela de alteração de senha, a saída está em uma seção separada por margem e divisor. Cache dos arquivos estáticos atualizado. Não houve alteração no banco, conexão ou autenticação.

## RC2.3 — Retorno ao painel

A tela de alteração voluntária da senha possui a opção Voltar ao painel, sem enviar o formulário nem encerrar a sessão. Quando a troca inicial é obrigatória, o servidor não disponibiliza o botão e continua bloqueando o acesso ao painel até a atualização da senha. Não há alteração no SQL ou na configuração do banco.

## RC2.4 — Navegação com URL limpa

O painel mantém o endereço `/cgm/public/` em todos os módulos, listagens, cadastros, edições e detalhes. O histórico da aba preserva somente os identificadores de navegação ao recarregar, vinculados à sessão e ao ambiente. As permissões e a existência do registro são revalidadas com o estado recebido do servidor. Links antigos com `?page=...` são interpretados e limpos após autenticação. Não há armazenamento de dados dos formulários no navegador nem mudança de SQL. Login, troca de senha e endpoints PHP continuam separados.

Validação RC2.4: `node tools/testar_url_limpa.cjs` verificou 64 rotas, restauração da navegação, formulários, detalhes, remoção de registro, mudança de sessão e links legados com History API simulada. Sintaxe PHP/JS e regras de acesso aprovadas; CSS, SQL e configuração de conexão preservados. O navegador local bloqueou a navegação HTTP do teste, portanto a recarga em navegador real com login MySQL deve ser confirmada na hospedagem.

## RC2.5 — Restabelecimento dos formulários

A causa da ausência de cadastros para o suporte era a troca de ambiente somente leitura. Em `APP_ENV=teste`, o suporte pode exercer as operações do perfil CGM ou da secretaria selecionada, sempre com autoria real nos logs e restrições do perfil. Em produção, o acesso técnico a outros ambientes permanece somente leitura; contas institucionais mantêm suas permissões próprias. Gestão municipal, logs, perfis fixos e backups continuam consultas (backup real pela CLI). A matriz de capacidades agora vem do PHP e diferencia salvar, tramitar e conferir. Todos os 30 formulários de cadastro previstos (29 tabelas de módulos + usuários) continuam na estrutura original; cadastro e edição enviam à API com CSRF e validação no servidor. Dados são lidos do MySQL, não de seeds JavaScript. Nenhuma mudança de SQL ou CSS. A URL limpa RC2.4 foi preservada.

**Testes locais:** `php tools/testar_formularios.php` e `node tools/testar_formularios.cjs` conferem capacidades do servidor, campos de formulário, tabelas e envio simulado à API. `node tools/testar_url_limpa.cjs` verifica a navegação. O teste real de gravação depende do MySQL; execute `php tools/testar_persistencia.php` em banco de teste separado. Não declare homologação integral sem testar as operações na hospedagem.

## RC2.6 — Acesso integral do suporte

Substitui a política RC2.5: o papel autenticado `suporte` mantém privilégios administrativos em todos os quatro ambientes, em teste e produção. Todos os módulos ficam disponíveis no menu lateral e na busca global, sem troca obrigatória de ambiente. Os 30 formulários existentes, tramitação, checklists, consultas, relatórios e gestão técnica estão disponíveis ao suporte. A seleção de secretaria preenche a unidade padrão, sem limitar as consultas do suporte; filtros permitem selecionar uma unidade. Módulos desativados para usuários institucionais permanecem acessíveis ao suporte. O perfil de cada conta comum, o isolamento entre secretarias, a validação de campos, o CSRF e a autoria real continuam no servidor. Logs, perfis fixos e registros de backup não recebem formulários artificiais; backups continuam pela CLI, e documentos oficiais mantêm a regra de retificação. Não há alteração de SQL, credenciais ou CSS. Testar persistência e login com MySQL na hospedagem; não há driver local.

## RC2.7 — Excel e impressão institucional

Substitui a exportação CSV por arquivos Excel `.xlsx` Office Open XML gerados pelo PHP, com o motor de planilhas do Obras360 V6 adaptado à identidade azul da CGM360. Três abas (Registros, Indicadores e Dados completos), tabelas centralizadas, bordas completas, filtros, cabeçalhos institucionais e valores monetários numéricos. As listagens e a central de relatórios enviam os filtros via POST para `public/relatorios.php`; o servidor verifica sessão, CSRF, permissões e isolamento por secretaria, relê os registros do MySQL e registra a emissão em auditoria. A impressão abre em nova aba, com botão Imprimir / salvar PDF, cabeçalho próprio, A4 retrato ou paisagem, repetição de cabeçalhos e fichas individuais. O relatório inclui todos os registros selecionados, não apenas a página atual; a aba Dados completos inclui observações, anexos (nomes), histórico e checklist quando aplicável. Textos que excedam o limite de célula do Excel recebem indicação de truncamento para consulta no sistema. Totais são somas das colunas filtradas, não consolidações contábeis. A lista de logs conserva o limite de 500 registros da interface. Sem alterações na estrutura SQL, na configuração de conexão ou no CSS principal.

Testes: `php tools/testar_relatorios.php` gera arquivos de QA sintéticos fora da aplicação para os 33 módulos de listagem. A inspeção dos 34 XLSX (incluindo seleção vazia) confirmou ZIP/XML válidos, três abas, filtros, valores monetários numéricos e conteúdo do usuário como texto, sem fórmulas executáveis. Impressão de lista e ficha verificada no Chromium com HTML injetado, incluindo ocultação dos controles e acionamento simulado do diálogo. HTTP sem sessão retorna 401. Testes de formulários e URL limpa preservados. A emissão autenticada com MySQL real e a impressão física/abertura no Excel instalado precisam de homologação na hospedagem. Não é necessário executar novo SQL ao atualizar RC2.6 para RC2.7.

## RC2.8 — Fundo branco na impressão
O fundo azul-claro da prévia é exclusivo da mídia de tela. Na impressão, a raiz do documento, o corpo e a folha têm fundo branco explícito, inclusive quando a impressão de gráficos de fundo está ativa. A regra também protege a impressão direta do painel. Cabeçalhos, tabelas, bordas e identidade institucional foram preservados. Sem alteração de banco de dados ou da exportação Excel.

## RC2.9 — Créditos institucionais
Rodapés do painel, acesso, alteração de senha e relatórios/fichas: Direitos reservados à Prefeitura Municipal de Coari (esquerda) e Desenvolvido por Junior Praia, Lucas Correa e Luiz Frota (direita), empilhados em telas estreitas. Nenhuma alteração no banco.

## RC2.10 — Modo apresentação

O menu lateral do suporte inclui **Modo apresentação**, que abre `public/apresentacao.php`. O PHP exige sessão válida e perfil autenticado `suporte`, inclusive quando o suporte estiver em outro ambiente visual. A página possui dez capítulos, navegação por teclado e tela cheia, com atalhos para os módulos reais em outra aba (os links antigos são limpos pelo painel). O roteiro de estudo está em `docs/ROTEIRO_APRESENTACAO.pdf` e deve ser aberto a partir do ZIP local; a pasta docs permanece protegida. Nenhum SQL novo. O conteúdo institucional não contém dados reais. Usar somente banco de testes para demonstração; a homologação técnica e institucional permanece pendente.
