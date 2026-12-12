# Homologação isolada do Core

1. Checkout da branch engineering/goburn-core em ambiente descartável, Node >=22, sem credenciais de produção. Executar node --test core/*.test.mjs; exigir zero falhas. Nenhuma dependência npm necessária.
2. Os testes usam respostas simuladas e servidor loopback. Não representam disponibilidade real. Verificar GET /healthz, GET /api/status, POST rejeitado, URL arbitrária rejeitada, cache de 60 s, recibo divergente em review e ausência de hash bruto.
3. Somente quando houver vaga legítima e orçamento zero confirmado, criar web service Free no Render com build node --test core/*.test.mjs, start node core/server.mjs, health /healthz. Sem banco, disco, cartão, keep-alive ou cron pago. Confirmar deploy live e verificar endpoints sob demanda.
4. Configurar EXPECTED_DEPLOY_COMMIT com SHA da branch FTP efetivamente esperada; não confundir com SHA Core. Comparar recibo da Locaweb conforme docs/RECIBO-DEPLOY.md. Resultado recorded/receipt_matches não prova integridade dos arquivos, banco ou cobrança.
5. PHP/MySQL: usar cópia descartável, credenciais fictícias, dados sintéticos, sem SMTP/Lastlink/Meta reais. Não executar migrações em produção. Homologação PHP ainda pendente.
6. Cloudflare: apenas documentação até autorização; nenhum DNS, Worker ou agendamento ativado. Confirmar limites e custos antes de qualquer provisionamento. Não usar para manter Render acordado.
