# Diretrizes de desenvolvimento — COMUNICA360

## Fase atual
Protótipo HTML/CSS/JS. Não transformar ações simuladas em operações de produção sem implementar backend, segurança e homologação. Preservar a identidade visual aprovada pela Secretaria.

## Padrões do sistema
- Login único e encaminhamento por perfil. Área de suporte separada, com menu lateral próprio.
- Listagem primeiro; cadastro em formulário/modal separado. Ações de arquivo e usuário ao clicar na linha.
- Interface responsiva, mensagens claras, filtros e navegação consistente.
- Não assumir que acesso técnico equivale a acesso irrestrito ao conteúdo institucional. Definir permissões e auditoria.

## Próxima fase (PHP)
- Backend modular PHP e MySQL/MariaDB, configuração por variáveis de ambiente, migrations, testes, documentação e segredos fora do repositório.
- Arquivos binários fora do banco; persistir metadados, permissões, localizações, hash, prazos e histórico.
- Armazenamento em nuvem temporário, local e híbrido. Prazo padrão máximo de cinco dias, sujeito à política de guarda institucional aprovada.
- Download não implica confirmação de recebimento. Validar integridade, registrar autorização e confirmar cópia íntegra antes de excluir cópias de materiais que exigem preservação. Não apagar o único exemplar de documento sujeito a guarda obrigatória.
- Exclusão da nuvem não elimina a cópia local. Bloquear acesso expirado e acompanhar a efetiva remoção, com retentativas e auditoria.
- Implementar upload em partes, retomada, verificação de malware, hash SHA-256, autenticação, autorização por recurso e filas idempotentes.
- Agente local com conexão autenticada, sem exposição pública direta de pastas. Backups independentes, testes de restauração e monitoramento.
- Antes da produção, validar volume de dados, conectividade, retenção, regras de recebimento, perfis, hardware e política de segurança com a Secretaria.

## Mapa de telas aprovado para prototipagem (V1.1)
- Manter os 15 módulos operacionais e 13 técnicos, além do acesso demonstrativo, descritos no README.
- Preservar páginas de listagem, formulários de cadastro separados e modais de ações por linha.
- O HTML é apenas protótipo; as rotas, a autenticação e os controles efetivos de acesso deverão ser implementados no PHP.
- As regras de retenção e a confirmação de recebimento devem preservar o acervo institucional; a matriz demonstrativa de permissões não é um controle de segurança real.

## Identidade visual V1.2
- Preservar a paleta própria da Comunicação: ameixa (#281735), violeta (#7735b9) e lavanda (#f1e7fc). Não reaproveitar a identidade cromática do Obras360. Manter cores semânticas de sucesso, alerta e erro.
