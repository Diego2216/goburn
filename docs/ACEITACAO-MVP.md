# Aceitação e pendências GoBurn — MVP congelado
Status: implementações disponíveis no GitHub, não equivalem à publicação na hospedagem.
## Testes sem credenciais ou alteração de banco
- CLI self-test.php: datas, filtros, variações, criativos, importação, eventos Lastlink e modelo SMTP.
- CLI schema-check.php: verifica as colunas exigidas nas sete tabelas.
- Deploy: simulação, backup, publicação, verificação HTTP, restauração não destrutiva e retenção.
## Testes dependentes de ambiente
1. Instalar controlador local, simular e publicar; validar cron e restauração.
2. Confirmar certificado HTTPS e redirecionamento, cookies Secure e POST protegido.
3. Configurar SMTP e e-mail administrador; teste SMTP isolado para Gmail/Outlook; solicitar OTP real e testar expirado, incorreto, reenvio e logout.
4. Criar análise real com URL verificável, rascunho, publicação pública e exclusiva; testar favoritos, histórico e CSV com duas fontes distintas. Nada de números fictícios em produção.
5. Configurar produto e webhook Lastlink; verificar evento de teste não concede acesso; compra controlada, acesso e encerramento.
6. Aprovar preço, condições, jurídico e suporte. Manter sales_enabled=false até aceite.
## Editorial
Para cada oferta: título, fonte HTTPS, data de consulta, anunciante/ID quando disponível, mercado, idioma, nicho, tipo de produto e estrutura de venda. Separar observação documentada de hipótese editorial; jamais usar contagem de anúncios como prova de faturamento. Criativo somente quando houver direito de reprodução.
## Economia
Actions exclusivamente manual na branch de desenvolvimento; deploy via Git/SSH da hospedagem. Sem novos serviços pagos.
