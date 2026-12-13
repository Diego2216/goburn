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
| CORE-02 | P1 | Recibo FTP f560175 confirmado novamente pelo navegador, monitor em timeout | GET público e comparação com SHA atual, sem confundir marcador com integridade |
| CORE-03 | P2 | Bloqueado por quota Render | Serviço Free legítimo, sem apagar outros projetos nem cobrança; verificar status live |
| QA-01 | P0 | Executor isolado preparado | MySQL 8 descartável, sete migrações, 16 verificações e suítes funcionais aprovadas |
| QA-02 | P0 | Preparação aprovada em cópia local. Execução PHP/MySQL bloqueada por dependências, ver [registro](checkpoints/2026-12-12-homologacao.md) | Homologação PHP/MySQL em ambiente separado sem credenciais reais |
| QA-03 | P0 | Formulários simulados 6/6 em 910d9cf, HTTP autenticado pendente. [Relatório](checkpoints/2026-12-12-qa-formularios.md) | Validar sessão, perfis e gestão Meta no ambiente descartável, sem SMTP ou consultas externas |
| DOC-01 | P1 | Atualizado no frontend a278db7; revisão documental concluída | Atualizar documentação de instalação e autenticação conforme código, sem dados sensíveis |
| META-01 | P0 | Configurador e paginação: 18 verificações locais aprovadas no frontend e4fe3a6; publicação e API real pendentes | Configuração privada e teste oficial autorizado com credenciais reais |
| DATA-01 | P0 | Gravação de referências como rascunhos implementada em 32e8006. Testes PHP/MySQL e curadoria real pendentes | Dados reais autorizados, rastreáveis, sem inferir vendas |
| BILL-01 | P0 | Pendente de ação administrativa | Renovar chave, vincular UUID, homologar pagamento, acesso e cancelamento |
| CF-01 | P2 | Roteiro preparado | Cloudflare autorizado e gratuito, sem alterar DNS sem aprovação |
| LAUNCH-01 | P0 | Bloqueado por META/DATA/BILL/QA | Aceite comercial, documentos legais e suporte; não habilitar vendas automaticamente |

## Limites
ZERO COST: nenhum plano pago, quota contornada, keep-alive artificial, GitHub Actions desnecessário, exclusão de serviço existente, terminal remoto público, mudança DNS, credencial no Git ou alteração de cobrança. Não executar migrações na produção sem aprovação. Não substituir coleta autorizada por scraping. O próximo lote deve executar a regressão local disponível e revisar META-01 antes de publicar; META-01 e DATA-01 podem avançar em branch de engenharia sem credenciais e sem ligar vendas. Manter as branches de produção intactas até testes e aceite adequados.

## CRITICAL FIRST — 12/12/2026
Prioridade comercial: dados reais autorizados e curadoria revisada; segurança e homologação PHP/MySQL; Lastlink e aceitação comercial. Infraestrutura complementar (Render/Cloudflare) não bloqueia curadoria. Não liberar vendas. A revisão de frontend 32e800662bf18e0fc731f70b5a926ca13dd03348 implementa persistência de referências como rascunhos; conferir o checkpoint mais recente e homologar banco antes de uso. Não interpretar rascunhos como anúncios analisados nem fontes autorizadas.

## Prioridade do operador — homologação antes do conteúdo
Suspender criação e homologação editorial de conteúdo. Homologar exclusivamente funcionalidades existentes e dados fictícios isolados para testes. QA-01/02/03 são as prioridades imediatas, seguidas da segurança e integrações; DATA-01 fica limitado a testar a mecânica da importação, não alimentar catálogo real. Consulte docs/checkpoints/2026-12-12-homologacao-operador.md. Nenhum lançamento até aceite completo.

## QA FIRST — regressão Lastlink
Correção de datas fora do formato de 28 caracteres UTC, preservando precisão de sete casas. Frontend e3af46d4941adcfd9b46503fb6967d0304761611: 16 verificações offline e cinco do recibo aprovadas nesta sessão. Não significa aceite de pagamentos ou transações SQL. Runner e hash de referência FTP atualizados; ZIP integral precisa ser reconstruído. Produção não alterada; conteúdo continua suspenso.

## QA FIRST — etapa integrada
Preservar conteúdo suspenso. Frontend 6a39df0d5bcb3d3211a6b6f373fa7e35bbcaa6c9: suítes de configuração, credenciais e SMTP registradas e conferidas, sem alteração de código de produção. Consolidar execução integrada no executor descartável. A integração externa e a publicação continuam bloqueadas até aceite.
