# Diretrizes PrimeGest / Prime Bar

- Versão V1.10: vendas antecipadas nos caixas Bar e Boate, estoque compartilhado, comprovante térmico e retirada; módulos opcionais de mesas e cardápio por QR Code.
- Manter o esquema `pb_*` existente. Não criar migrations desnecessárias, não apagar dados nem redefinir usuários. Qualquer futura alteração de banco exige SQL não destrutivo e documentação.
- A única fonte de conexão é `conexao.php` na raiz do projeto, carregada com caminho absoluto. Não duplicar credenciais nem exigir `.env` nesta fase. Não publicar esse arquivo em repositório; enviar manualmente ao instalar. Conferir sua presença no ZIP de entrega.
- Suporte tem acesso a tudo que o proprietário vê e opera. Restringir outros perfis aos módulos e caixas autorizados no backend. Preservar hash Argon2id, proteção CPF com sodium e a chave já existente.
- Manter transações, validação de valores no backend, proteção CSRF, idempotência, serialização pelo registro `pb_guard` e auditoria. Nenhuma baixa dupla de estoque na retirada.
- Listagem antes de cadastro; ações via linha/modal; design limpo, responsivo, menu claro. Consultas AJAX de dois segundos, preservar formulário/carrinho e evitar recarga total durante operação.
- Recursos opcionais ocultos quando desativados, inclusive acesso por URL. Preservar links antigos via redirecionamento.
- Impressões de retirada são não fiscais. Não declarar NFC-e, pagamento automático, impressão silenciosa, offline ou produção homologada sem implementação e teste real.
- Testar localmente cada mudança e relatar limitações. Proteger código e dados internos da exposição HTTP; nunca distribuir chaves privadas ou fixtures como conexão de produção.

- Minha conta deve abrir em modal acessível, com perfil, senha, CPF e atalho de usuários conforme permissões. Encerrar sessão também fica no rodapé separado do menu lateral, sempre via POST com CSRF.

- Relatórios devem compartilhar o modelo do servidor entre tela, PDF e XLSX, aplicar permissões e filtros no backend, sinalizar limites de registros e preservar valores numéricos. Manter cabeçalho Prime Bar / PrimeGest, bordas, cores da identidade, filtros e cabeçalho congelado no Excel. Não modificar SQL por ajustes visuais.

- Usar máscara progressiva de CPF nos campos exclusivos e no login misto, preservar e-mails e enviar somente dígitos quando for CPF. A validação dos dígitos verificadores e a criptografia no backend permanecem obrigatórias. Não alterar banco por máscaras visuais.
