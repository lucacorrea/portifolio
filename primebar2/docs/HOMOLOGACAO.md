# Checklist de homologação — Prime Bar

- [ ] Importar SQL em banco de testes e validar PHP/PDO.
- [ ] Alterar senha inicial e cadastrar operadores Bar, Boate, Entrega e Estoque.
- [ ] Acessar em navegadores separados. Caixa Bar não vê vendas/turno da Boate e vice-versa.
- [ ] Cadastrar produto com 10 unidades de estoque e vender 3 no Bar. Boate deve mostrar 7 sem F5 em cerca de 2 segundos.
- [ ] Vender 2 na Boate. Saldo 5; cada caixa tem seu próprio faturamento.
- [ ] Tentar vender simultaneamente as últimas unidades; apenas a venda com saldo suficiente deve concluir. Nunca permitir estoque negativo.
- [ ] Imprimir em bobina real 58/80 mm (ou largura existente) com driver; testar acentos, largura, corte do driver, código legível, reimpressão e ausência de papel.
- [ ] Consultar código no balcão, retirar parcialmente e terminar retirada. Não reduzir estoque novamente. Tentar retirar novamente: bloqueado.
- [ ] Cancelar venda ainda não retirada, com caixa aberto e saldo em dinheiro suficiente: estoque retorna e total líquido é atualizado. Venda com retirada ou caixa fechado não pode ser cancelada.
- [ ] Testar dinheiro com troco, PIX, débito, crédito; conferir os valores com a maquininha. Não há integração automática.
- [ ] Simular perda da resposta após gravar a venda (interromper conexão). Recuperar a mesma operação sem nova cobrança e conferir uma única venda.
- [ ] Testar sangria, suprimento, fechamento de cada caixa, diferença do dinheiro contado e relatório.
- [ ] Testar filtros por data, Bar/Boate e todos; estoque compartilhado e posição atual devem ficar claros. Imprimir relatório A4 paisagem.
- [ ] Testar acesso indevido a URLs, permissões e troca de senha. Fazer backup do banco e teste de restauração em banco separado.
- [ ] Validar comportamento com interrupção de rede: sem conexão não há vendas novas; não entregar sem confirmação do servidor.
- [ ] Validar legislação fiscal com contador do estabelecimento; comprovante atual não é NFC-e.
- [ ] Aprovação do proprietário e treinamento dos funcionários.

- [ ] Confirmar módulos ocultos inicialmente e URL pública bloqueada.
- [ ] Ativar mesas e cardápio no proprietário e suporte; outros perfis não podem ativar.
- [ ] Cadastrar mesa Bar e mesa Boate, imprimir QR e ler em dois celulares via HTTPS.
- [ ] Enviar pedido público, verificar recebimento no caixa correto sem F5, pagar e imprimir comprovante.
- [ ] Repetir requisição e conferir que pedido e pagamento não duplicam.
- [ ] Desativar cardápio e confirmar link bloqueado; testar renovação do token.
- [ ] Cadastrar CPF real em teste autorizado, verificar login alternativo, hash Argon2id e CPF cifrado no banco.
