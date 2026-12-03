# COMUNICA360 — Protótipo V1.3 — identidade visual preta e branca
Prefeitura Municipal de Coari | Secretaria Municipal de Comunicação

## Identidade visual V1.3
Preto (#101010), grafite (#303030), cinza claro (#f5f5f5) e branco (#ffffff), aplicados aos dois ambientes, login, botões, modais e formulários. Cores semânticas de status e alerta preservadas. Todas as 29 telas e simulações anteriores foram mantidas.

## Como abrir
1. Extraia todo o ZIP para uma pasta.
2. Abra `index.html` no Chrome, Edge ou Firefox. Mantenha a pasta `assets` ao lado do arquivo.
3. O painel operacional aparece inicialmente. No menu lateral, clique em **Área de suporte** para entrar no ambiente técnico separado.
4. Para apresentar a tela de acesso, use **Encerrar sessão** e escolha um dos ambientes demonstrativos.

Não exige PHP, banco de dados, credenciais, internet, dependências externas ou instalação. Se a política do navegador impedir abertura de arquivos locais, publique a pasta em um servidor web estático (ou utilize `python -m http.server 8000` dentro da pasta, se tiver Python, e abra `http://localhost:8000`).

## Roteiro sugerido para apresentação
- Visão geral: indicadores, nuvem temporária e acervo local.
- Enviar arquivos: selecione um destino (nuvem, local, híbrido), pasta, categoria e responsável. Use uma amostra sem precisar escolher um arquivo real.
- Nuvem: clique na linha de um arquivo, simule o download e confirme o recebimento. A regra híbrida remove a cópia temporária; a cópia local, se existente, permanece.
- Transferências: transfira um arquivo da nuvem ao servidor local e consulte o registro.
- Meus arquivos: crie uma pasta, pesquise, filtre, alterne lista/grade e compartilhe um material.
- Suporte: navegue por servidores, usuários, retenção, transferências, backups e auditoria. Em regras de retenção, use **Demonstrar vencimento** para antecipar o prazo de uma cópia fictícia, sem aguardar cinco dias.
- Configurações: restaure a demonstração para repor os dados iniciais.

## Limitações da versão
Este projeto é exclusivamente front-end (HTML, CSS, JavaScript). As ações manipulam registros fictícios, mantidos no localStorage quando disponível. A escolha de arquivos reais lê apenas nome e tamanho; não envia, armazena ou exclui conteúdo binário. Não há login real, integração com nuvem, servidor local, banco, tarefas de fundo ou backup real. A expiração é avaliada ao abrir o protótipo ou executar a rotina demonstrativa. A segurança, integridade e permissões dependem da futura versão PHP. O protótipo não deve ser utilizado para dados institucionais reais.

## Organização
- `index.html`: entrada da aplicação.
- `assets/style.css`: estilo responsivo.
- `assets/app.js`: navegação e dados simulados.
- `AGENTS.md`: padrões e regras para orientar a futura implementação.

## Páginas disponíveis
A aplicação possui 29 entradas de página HTML na pasta `pages/`, incluindo login, 15 páginas operacionais e 13 páginas do suporte. O arquivo `index.html` é o ponto de entrada recomendado: todos os módulos são acessíveis pelo menu, com navegação por fragmento de URL e suporte a voltar/avançar. Os HTML individuais abrem diretamente cada módulo, compartilhando os mesmos CSS e JS. Em abertura por `file://`, o comportamento de localStorage entre arquivos HTML diferentes depende do navegador; use preferencialmente o index ou hospedagem estática para compartilhar o estado.

| Secretaria | Suporte |
|---|---|
| Visão geral | Painel de suporte |
| Meus arquivos | Servidores |
| Pastas e acervo | Monitoramento |
| Enviar arquivos | Usuários |
| Nuvem temporária | Perfis e permissões |
| Servidor local | Regras de retenção |
| Compartilhados | Rotinas automáticas |
| Recebimentos | Transferências |
| Transferências | Backups |
| Arquivos expirando | Auditoria |
| Histórico | Configurações |
| Notificações | Meu perfil |
| Configurações | Guia do sistema |
| Meu perfil | |
| Guia do sistema | |

## Validação
Sintaxe JavaScript validada com Node.js. Testes em Chromium: 28 itens de menu (15 operacionais e 13 técnicos), 29 HTML de entrada, navegação voltar/avançar, criação e renomeação de pasta, envio híbrido de amostra, confirmação de recebimento preservando a cópia local e navegação mobile. Nenhum erro JavaScript observado nesses testes. O ambiente de teste bloqueia a abertura direta de arquivo e URLs de teste; por isso os HTML, CSS e JS foram carregados inline em Chromium para verificar renderização e interações. Não foram testados servidores reais, persistência local entre origens ou operações em produção.

## Validação V1.2
As 29 páginas e o index foram renderizados em Chromium, por carregamento inline, sem erros JavaScript observados. A alteração é visual; as simulações da V1.1 foram preservadas.

## Validação V1.3
Renderização das 29 páginas e do index em Chromium por carregamento inline, sem erros JavaScript observados. Sintaxe JavaScript validada com Node.js. Alteração restrita à identidade visual e indicação da versão; nenhuma integração real foi adicionada.
