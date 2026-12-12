# Aceitação e pendências GoBurn — MVP congelado
Status: implementações disponíveis no GitHub, não equivalem à publicação na hospedagem.
## Testes sem credenciais ou alteração de banco
- CLI self-test.php: datas, filtros, variações, criativos, importação, eventos Lastlink e modelo SMTP.
- CLI schema-check.php: verifica colunas e chaves primárias das oito tabelas.
- Deploy: simulação, backup, publicação, verificação HTTP, restauração não destrutiva e retenção.
## Testes dependentes de ambiente
1. Instalar controlador local, simular e publicar; validar cron e restauração.
2. Confirmar certificado HTTPS e redirecionamento, cookies Secure e POST protegido.
3. Configurar SMTP e e-mail administrador; teste SMTP isolado para Gmail/Outlook; solicitar código real de recuperação, testar expiração, erro, reenvio, cadastro de senha, login, logout, bloqueio e troca de senha temporária.
4. Criar análise real com URL verificável, rascunho, publicação pública e exclusiva; testar favoritos, histórico e CSV com duas fontes distintas. Nada de números fictícios em produção.
5. Configurar produto e webhook Lastlink; renovar chave exposta, confirmar UUID real, verificar recibo de teste com chave atual e que evento de teste não concede acesso; compra controlada, acesso e encerramento.
6. Aprovar preço, condições, jurídico e suporte. Manter sales_enabled=false até aceite.
## Editorial
Para cada oferta: título, fonte HTTPS, data de consulta, anunciante/ID quando disponível, mercado, idioma, nicho, tipo de produto e estrutura de venda. Separar observação documentada de hipótese editorial; jamais usar contagem de anúncios como prova de faturamento. Criativo somente quando houver direito de reprodução.
## Economia
Actions exclusivamente manual na branch de desenvolvimento; deploy via Git/SSH da hospedagem. Sem novos serviços pagos.

## Critérios adicionais de engenharia
- Comparar recibo de /deploy-status.php com o SHA esperado da branch de publicação; registrar apenas correspondência, sem tratar como aceite funcional.
- Confirmar o conector Meta em mercado elegível com autorização e dados reais antes de sincronização. Não interpretar prévia de links como importação persistente; BR/US seguem curadoria autorizada.
- Testar migrações 001–007, regressão de credenciais e de eventos de acesso em ambiente descartável. GitHub Actions só sob acionamento manual e orçamento autorizado.
- tests/http.sh contém fluxo legado de login por código e HTTP sem TLS; não usar como critério de aceite da versão por senha até revisão em ambiente de testes. Validar HTTP autenticado em HTTPS isolado, sem dados ou contas de produção.
