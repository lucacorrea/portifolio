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
