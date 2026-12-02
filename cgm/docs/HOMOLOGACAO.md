# Homologação — V1.0 RC2

## Validações locais concluídas
- PHP lint e Node check.
- CSS idêntico ao V0.4 (comparação de bytes).
- Cobertura estática de todos os campos dos módulos na estrutura SQL; observações de usuário também armazenadas.
- Testes de política de senha, Argon2id e regras de isolamento; conferência do hash de senha inicial.
- HTTP real local: redirecionamento raiz para PHP, API e anexos negados sem sessão, CSRF inválido rejeitado, credenciais vazias rejeitadas, cookie de sessão, falha de banco sem apagar sessão simulada e logout.
- 68 navegações com estado de teste injetado no Chromium, quatro perfis, sem erros JavaScript. Isso não equivale a teste de banco ou de autenticação válida.

## A executar no servidor de testes
- [ ] Importar INSTALACAO_COMPLETA.sql e executar 05_VERIFICAR_TABELAS.sql; conferir que as 43 tabelas existem e preservar dados RC1.
- [ ] Confirmar que a URL /cgm/ redireciona ao PHP, sem login antigo, campos preenchidos ou seleção de perfil.
- [ ] Verificar acesso HTTP negado a config, database, storage, app, tools, docs e assets da raiz.
- [ ] Testar login correto, senha incorreta, usuário inexistente/inativo, bloqueio, alteração obrigatória de senha, logout e expiração.
- [ ] Após login, atualizar a página em cada módulo e verificar sessão e módulo preservados; abrir /cgm/ novamente.
- [ ] Executar `php tools/testar_persistencia.php` apenas no banco de testes; verificar inserção/edição de campos e rollback. Este teste foi incluído, mas não executado localmente por falta de PDO MySQL.
- [ ] Criar usuários de cada perfil, incluindo duas secretarias; conferir isolamento de consultas, mutações e anexos.
- [ ] Criar e editar registros pela interface de todos os módulos; testar observações, datas, valores, itens e histórico.
- [ ] Conferir tramitação, checklist, versionamento, concorrência, notificações, filtros, relatórios e preferências.
- [ ] Testar upload/download, limites e acesso cruzado, backup e restauração em ambiente separado.
- [ ] Homologar regras institucionais e realizar testes de segurança, desempenho e carga.

## Bloqueio desta entrega
PDO MySQL e servidor MySQL/MariaDB indisponíveis no ambiente local; tentativa de instalar pacotes falhou por DNS. Sem homologação real de SQL/login/persistência. Integrações e assinatura certificada não estão operacionais.

## RC2.1
- Validar a leitura exclusiva de config/conexao.php e ausência de exposição HTTP da configuração.
- Não há mudança no SQL. Testar a conexão e o login real na Hostinger.

## RC2.6 — Acesso integral do suporte
- `php tools/testar_formularios.php`: verifica que o perfil autenticado suporte conserva todas as capacidades nos quatro ambientes; módulos desativados não limitam o suporte, contas institucionais preservam suas restrições.
- `node tools/testar_formularios.cjs`: 30 formulários, 178 combinações de módulo/perfil, campos e envio simulado à API aprovados.
- `node tools/testar_url_limpa.cjs`: 64 rotas institucionais e 160 acessos adicionais de suporte, com History API simulada, aprovados.
- CSS, scripts SQL e configuração da conexão preservados byte a byte. Sintaxe PHP e JavaScript aprovada.
- Homologação pendente: testar autenticação e gravação real no MySQL, trocar entre os quatro ambientes com suporte, criar e editar registros e conferir a autoria nos logs. Testar contas comuns para verificar que as restrições continuam vigentes.

## RC2.10 — Apresentação institucional
- Validação local: sintaxe PHP/JS; teste da política `require_admin` nos quatro perfis; dez capítulos renderizados em Chromium desktop e mobile com HTML gerado pelo PHP e recursos locais injetados, links confrontados com o catálogo de módulos, navegação por botões/teclado e ausência de transbordamento horizontal. PDF de estudo com oito páginas renderizado e revisado.
- Na hospedagem: confirmar a opção Modo apresentação em todas as visões do suporte, negar a rota direta para contas CGM/secretaria/gestão e sem sessão, conferir tela cheia e abertura das telas em outra aba. Testes autenticados com MySQL continuam pendentes.
