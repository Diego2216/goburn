# Referência funcional — Scale Ads
Análise do ZIP fornecido pelo usuário, somente frontend. Não reutilizamos código, identidade, endpoints ou dados da plataforma.
## Primeira etapa
Central com navegação, indicadores por mercado, ofertas publicadas hoje (UTC), busca por título/análise/ID, ordenação, perfil de acesso e histórico visual de 7, 14, 30 e 90 dias. Usa o banco atual, sem migração. O total agrega uma única última contagem por página no mercado selecionado; as datas podem ser diferentes. Nenhuma contagem implica faturamento.
## Próximas etapas propostas
Favoritos persistentes, cadastro estruturado de anunciantes e classificação editorial (idioma, estrutura VSL/página/quiz, produto), criativos autorizados, destaques editoriais, ferramentas de pesquisa em fontes públicas, perfil com dados comerciais confirmados pela Lastlink e administração.
Coleta automática depende de fonte permitida, validação de cobertura e integração própria. Não acessamos o Supabase de terceiros nem clonamos criativos ou contornamos cloakers.
## Validação
Homologar em ambiente separado antes de atualizar FTP. Testar base vazia, mercado sem dados, duas observações, zero anúncios, duplicatas de análises, acesso expirado, pesquisa, paginação e mobile.
