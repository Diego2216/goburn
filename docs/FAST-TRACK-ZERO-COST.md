# FAST TRACK — ZERO COST | GoBurn Core

## Fase 1 — diagnóstico externo isolado
- [x] Implementar serviço sem dependências de terceiros (Node.js nativo, somente no Render).
- [x] Health do Core, verificação HTTP HEAD fixa da Home/login e cache de 60 s, sem redirecionamentos.
- [x] Testes unitários e de rotas; execução obrigatória no build Render.
- [ ] Homologar deploy e endpoints no Render.
- [ ] Confirmar versão instalada e resultado do deploy Locaweb (relato autenticado e sanitizado).
- [ ] Centralizar backlog, testes de regressão PHP e critérios de aceite.
- [ ] Preparar homologação PHP/MySQL isolada sem dados reais.
- [ ] Cloudflare: configurar apenas após autorização de conta, verificar franquia gratuita; não alterar DNS nesta fase.
- [ ] Migrações controladas, backups e restauração testada com autorização para produção.
- [ ] Ciclos de desenvolvimento e alertas com checkpoints.

Restrições: plano Free; sem banco novo, cartão, serviços pagos, keep-alive artificial, acesso remoto arbitrário, segredo, PII, dados de clientes, pagamento, DNS ou mudanças na produção. O Core verifica HTTP público e compara recibo opaco com EXPECTED_DEPLOY_COMMIT (opcional, SHA de 40 caracteres); não comprova integridade do código nem do banco. Render pode dormir e compartilha franquias com outros serviços. Não persistir dados no disco efêmero. Nenhuma tarefa em background contínuo é habilitada por este código. 

Build: node --test core/*.test.mjs. Start: node core/server.mjs. Rotas GET /, /healthz, /api/status. O endpoint de status é público e só expõe resultados de HTTP públicos; futuras informações internas requerem autenticação. Não adicionar parâmetros de URL arbitrários.

## Checkpoint 03 — 11/12/2026
Integração do validador ao monitor sob demanda, cache compartilhado, estado review quando recibo não corresponde ou não está verificado. Nenhum hash esperado ou recibo bruto na resposta pública. Suíte unificada preparada; execução local ainda não comprovada neste checkpoint. Render e produção não alterados. Próximo: executar regressão completa e confirmar recibo externo; preparar homologação isolada. A consulta HTTP desta rodada falhou na resolução DNS local.

## Checkpoint 04
Regressão local completa: 13/13, blobs conferidos. Consulte docs/checkpoints/2026-12-11-04.md e docs/HOMOLOGACAO-CORE.md. Integração do recibo implementada e testada com fixtures; publicação real continua não verificada.

## Checkpoint 05
Roteiros preparados: docs/HOMOLOGACAO-PHP-MYSQL.md e docs/CLOUDFLARE-ZERO-COST.md. Execução e provisionamento pendentes. Consulte docs/checkpoints/2026-12-11-05.md.
