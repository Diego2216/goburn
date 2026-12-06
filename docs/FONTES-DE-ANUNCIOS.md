# Fontes de anúncios — decisão de arquitetura (05/12/2026)
## Fontes oficiais
- Meta Ad Library: https://www.facebook.com/ads/library/ — consulta pública de anúncios atualmente em circulação. API: https://business-auth.facebook.com/ads/library/api — cobertura de anúncios comerciais do Reino Unido e União Europeia no último ano; não equivale à cobertura comercial global da interface. A Meta exige permissão para coleta automatizada: https://about.fb.com/news/2021/04/how-we-combat-scraping/
- Google: https://adstransparency.google.com/ — consulta; API de transparência para anúncios servidos no EEE, conforme https://support.google.com/adspolicy/answer/13733850.
- TikTok: https://developers.tiktok.com/products/commercial-content-api — solicitação e aprovação de acesso; biblioteca com cobertura regional, conforme https://support.tiktok.com/en/account-and-privacy/personalized-ads-and-data/commercial-content-library.
## Decisão
Não há fonte automática comercial global aprovada para GoBurn. Não comprar serviço nem usar credenciais, proxies, endpoints internos ou scraping sem autorização. MVP inicia com curadoria editorial e contagens manuais, mais CSV de fonte autorizada (006). Não misturar contagens de métodos diferentes sem validação. Registrar fonte, mercado, hora UTC, metodologia e cobertura. Comparação de contagens não implica faturamento.
## Aceitação futura de fornecedor
Confirmar autorização de coleta e redistribuição comercial, mercados BR/US, definição de anúncio ativo, completude/paginação, latência, custo por mil consultas, retenção, limites, direitos de criativos, amostra auditável e contrato. Só então criar adaptador automatizado.

## Séries comparáveis
O radar compara registros da mesma página, mercado, rótulo e URL da fonte. O gráfico seleciona a série da consulta mais recente do período. O operador ainda deve garantir metodologia e cobertura equivalentes.

## Meta Ads Library — revisão 06/12/2026
Referências oficiais consultadas: https://www.facebook.com/ads/library/api/ e https://developers.facebook.com/docs/graph-api/reference/ads_archive/ (referência exibindo v27.0). A API comercial abrange UE e Reino Unido; não habilita coleta comercial BR/US. Para BR/US manter curadoria manual e CSV autorizado. A autorização exige confirmação de identidade/localização, conta de desenvolvedor e aplicativo autorizado. A versão Graph é configurável e deve ser confirmada no aplicativo. O conector consulta apenas anúncios ativos de uma página e país elegível, com paginação limitada, deduplicação e classificação de falhas. Não registra payload, URL de snapshot, token ou mensagens brutas da Meta. Contagem parcial nunca deve virar observação completa; mesmo a contagem completa representa somente o resultado da consulta oficial, não a totalidade de campanhas ou vendas. Acesso real, permissões de uso comercial e retenção ainda precisam de homologação. Não executar sincronização automática antes disso.
Configuração privada: criar meta.php em HOME/private/config, com permissão 0600, retornando array com chaves token e version. Usar a versão autorizada no aplicativo (exemplo v27.0). Nunca incluir esse arquivo no Git. O conector não altera service.php, Lastlink ou banco. Não há chamada automática nesta etapa.

## Referências manuais — 06/12/2026
Em Importar observações, cole links oficiais da biblioteca (até 200). A validação local extrai id ou view_all_page_id, normaliza e deduplica links; não faz requisições nem grava contagens. Abra Nova análise para revisar e salvar manualmente. O ID do anúncio não é o ID da página. Não inferir mercado, idioma ou nicho do link; classificar após revisão. O lote é uma prévia, não uma importação persistente.
