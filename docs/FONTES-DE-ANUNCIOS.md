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
