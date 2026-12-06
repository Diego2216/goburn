# Homologação Lastlink GoBurn
Referências oficiais consultadas:
- https://support.lastlink.com/pt-BR/articles/7238888-como-configurar-o-webhook-na-lastlink
- https://support.lastlink.com/pt-BR/articles/12587805-documentacao-de-webhook-da-lastlink

1. Criar produto e oferta recorrente. Definir preço, periodicidade e condições aprovadas.
2. Configurar o ID do produto e o checkout reais em private/config/service.php. Gerar chave aleatória de pelo menos 32 caracteres no servidor. Nunca publicar a chave no GitHub ou em captura de tela.
3. Integrações > Lastlink - Webhook: configurar URL HTTPS de lastlink.php com parâmetro key privado. Selecionar Product_Access_Started e Product_Access_Ended. Os eventos de compra/renovação/cancelamento não substituem os eventos de direito de acesso.
4. URL pós-compra sugerida: https://goburn.com.br/pos-compra.php (orientação, não confirma pagamento nem autentica).
5. Validar evento de teste: deve ser aceito sem liberar acesso. Validar uma compra controlada, liberação real, emissão de senha, entrega, acesso e término. Conferir ordem e duplicidade. A revogação depende do evento de encerramento do direito de acesso, não necessariamente da data do cancelamento da recorrência.
6. Caso SMTP falhe, consultar Gestão > Assinantes e gerar nova senha para entrega privada. Não reemitir automaticamente em renovação.
7. A rotina tests/member_credentials.php usa somente o banco isolado goburn_test. Não executar na produção. GitHub Actions segue manual.
8. Revogar a conta local de homologação e revisar indicadores antes de abrir vendas. Manter sales_enabled=false até autorização.

## Configurador privado
O script configure-lastlink.php automatiza a gravacao dos tres dados comerciais e a chave privada, com backup e vendas desabilitadas. Use --status para conferir sem expor valores, --configure para preencher e --webhook-url apenas no terminal privado. O formato UUID e o checkout oficial /p/ sao os formatos previstos; se a conta fornecer um formato diferente, validar antes de aceitar.
O script homologacao-acesso.php permite conferir e revogar exclusivamente o registro local identificado por homologacao-goburn-local. Nao executa pagamentos.

## Rotacao e confirmacao de transporte
A pagina administrativa integracoes.php permite renovar a chave, invalidando a URL anterior. Copie a URL nova somente para a Lastlink. Um teste autenticado registra somente o tipo de evento, horario UTC e hash da chave, em arquivo privado. O teste nao altera o banco nem confirma pagamento. A Lastlink usa dados ficticios no botao Testar; confirme o ID real pela integracao Astron Members, sem ativa-la. Se o token nativo da Lastlink estiver exposto, regenere-o na plataforma se disponivel. A chave GoBurn e independente.
