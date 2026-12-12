# GoBurn — MAXIMUM EXECUTION | ZERO COST
Ativado em 12/12/2026. Diretriz de execução, não um modo de plataforma nem promessa de execução ilimitada.

## Protocolo por rodada
1. Consultar as três referências remotas e os checkpoints. Não repetir trabalho aceito.
2. Priorizar tarefa P0 viável com maior impacto no MVP; ao bloquear, registrar causa e trabalhar nas independentes.
3. Separar implementação, teste local, homologação remota e aceite comercial. Não marcar como validado o que só está no Git.
4. Executar testes disponíveis, registrar comando, código de saída e evidência; não inventar logs.
5. Publicar mudanças pequenas na branch apropriada, com verificação de SHA e atualização não forçada. Sem alterações destrutivas na produção.
6. Atualizar backlog e checkpoint. Se não houver próxima ação segura, encerrar a rodada com intervenção necessária.

## Backlog operacional
| ID | Prioridade | Estado | Aceite |
|---|---|---|---|
| CORE-01 | P0 | Implementado e testado localmente | Core 0.2.0, 17 testes registrados em qa/README.md |
| CORE-02 | P0 | Recibo observado em checkpoint 06; revalidação pendente | GET público e comparação com SHA atual, sem confundir marcador com integridade |
| CORE-03 | P0 | Bloqueado por quota Render | Serviço Free legítimo, sem apagar outros projetos nem cobrança; verificar status live |
| QA-01 | P0 | Executor isolado preparado | MySQL 8 descartável, sete migrações, 16 verificações e suítes funcionais aprovadas |
| QA-02 | P0 | Pendente | Homologação PHP/MySQL em ambiente separado sem credenciais reais |
| QA-03 | P0 | Suíte atualizada no frontend 347d18f; execução pendente | Revisar tests/http.sh para autenticação por senha e HTTPS isolado; sem chamadas SMTP reais |
| DOC-01 | P1 | Atualizado no frontend a278db7; revisão documental concluída | Atualizar documentação de instalação e autenticação conforme código, sem dados sensíveis |
| META-01 | P0 | Configurador e paginação: 18 verificações locais aprovadas no frontend e4fe3a6; publicação e API real pendentes | Configuração privada e teste oficial autorizado com credenciais reais |
| DATA-01 | P0 | Prévia de referências implementada; persistência e curadoria pendentes | Dados reais autorizados, rastreáveis, sem inferir vendas |
| BILL-01 | P0 | Pendente de ação administrativa | Renovar chave, vincular UUID, homologar pagamento, acesso e cancelamento |
| CF-01 | P2 | Roteiro preparado | Cloudflare autorizado e gratuito, sem alterar DNS sem aprovação |
| LAUNCH-01 | P0 | Bloqueado por META/DATA/BILL/QA | Aceite comercial, documentos legais e suporte; não habilitar vendas automaticamente |

## Limites
ZERO COST: nenhum plano pago, quota contornada, keep-alive artificial, GitHub Actions desnecessário, exclusão de serviço existente, terminal remoto público, mudança DNS, credencial no Git ou alteração de cobrança. Não executar migrações na produção sem aprovação. Não substituir coleta autorizada por scraping. O próximo lote deve executar a regressão local disponível e revisar META-01 antes de publicar; META-01 e DATA-01 podem avançar em branch de engenharia sem credenciais e sem ligar vendas. Manter as branches de produção intactas até testes e aceite adequados.
