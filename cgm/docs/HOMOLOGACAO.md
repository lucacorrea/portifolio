# Roteiro de homologação na hospedagem
## Testes já efetuados no ambiente de criação
- Sintaxe PHP de todos os arquivos; sintaxe JS com Node.
- CSS comparado byte por byte com o V0.4.
- Testes locais PHP: esquema de módulos, perfis, isolamento por unidade, Argon2id, senha fraca, entrada inválida.
- HTTP local real: acesso à tela de login, redirecionamento de index sem sessão, 401 na API/anexo sem sessão, CSRF inválido rejeitado.
- Chromium: interface carregada com estado de teste injetado, 68 acessos aos menus nos quatro perfis, formulários de processo e usuário, modal de sessão, nenhum erro JS detectado. Isso não testa persistência nem autenticação com banco. Navegação HTTP pelo Chromium local foi bloqueada pelo ambiente; requisições HTTP foram feitas separadamente.

## Testes necessários (banco real)
- [ ] Executar os dois SQL e o verificador; conferir proteção dos diretórios privados.
- [ ] Login válido, login inválido, limitação de tentativas, troca obrigatória de senha, logout e expiração.
- [ ] Criar duas secretarias e contas de cada perfil; verificar isolamento inclusive tentando usar a API manualmente.
- [ ] Criar processo como secretaria, receber e tramitar como CGM, verificar histórico e persistência após logout.
- [ ] Cadastro e edição de registros em todos os módulos; testar rejeição de valores e datas inválidos.
- [ ] Anexar PDF e imagem, baixar, testar formatos inválidos e acesso cruzado a anexos.
- [ ] Conferir checklist, mudança de situação, versionamento, conflito de edição simultânea, filtros e relatórios.
- [ ] Verificar acesso de suporte somente de consulta nos outros ambientes; gestão sem escrita.
- [ ] Testar preferências, ativação de módulos, logs de auditoria, alteração e bloqueio de usuários.
- [ ] Fazer backup, restaurar em instalação isolada, verificar hashes e anexos; validar retenção.
- [ ] Realizar testes de carga, revisão de segurança e homologação institucional de fluxos, checklists, dados e legislação.

## Situação
Não foi possível conectar a MySQL neste ambiente (PDO::getAvailableDrivers() retorna vazio); não há resultado de testes persistentes. A hospedagem deve ser validada antes de uso oficial. Assinatura digital e integrações não devem ser tratadas como funcionando.
