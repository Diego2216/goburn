# GoBurn — inteligência de anúncios

SaaS PHP/MySQL com curadoria editorial, amostra pública, catálogo autenticado, radar de contagens observadas, favoritos, prévias autorizadas e gestão de assinantes. Contagem de anúncios não indica vendas, faturamento ou ROAS de terceiros.

## Instalação e operação
- PHP 8.3+ conforme preflight, PDO MySQL, Fileinfo, cURL com SMTPS e HTTPS. Hospedagem homologada anteriormente: PHP 8.5. Use apenas public/ como raiz web. Para o pacote Locaweb, leia [deploy/INSTALACAO.md](deploy/INSTALACAO.md).
- Em banco descartável novo, aplique as sete migrações 001–007 em ordem. Em instalação existente, aplique apenas migrações pendentes após backup e aprovação. Não reaplique SQL durante o deploy.
- Copie config/database.example.php e config/service.example.php para os respectivos arquivos reais dentro da raiz privada, nunca no Git nem em public/. Configure admin_email. Configure SMTP pela rotina CLI configure-smtp.php, sem eco de senha. O sistema utiliza SMTP autenticado, não PHP mail().
- Login diário em /login.php por e-mail e senha. Primeiro cadastro administrativo e recuperação em /admin-login.php, com código enviado ao endereço autorizado; código válido por dez minutos, máximo cinco tentativas. Defina senha de 12 a 72 bytes. Assinante recebe senha temporária quando emitida, válida por 48 horas e com troca obrigatória. Veja [docs/ACESSO-SENHA.md](docs/ACESSO-SENHA.md).
- Administração: /gestao.php; curadoria: /admin.php; catálogo: /painel.php; integração Lastlink: /integracoes.php.
- Configure Lastlink pelo painel administrativo autenticado ou CLI privada. Renove chave se exposta, copie a URL apenas à Lastlink, confirme UUID real do produto (não o ID da oferta), teste início/fim de acesso. Testes não liberam assinatura. A página /pos-compra.php é orientação, não confirmação de pagamento. WhatsApp manual. Veja [docs/HOMOLOGACAO-LASTLINK.md](docs/HOMOLOGACAO-LASTLINK.md).
- Mantenha sales_enabled=false durante a homologação. Não habilite venda sem aceite comercial.

## Dados e fontes
- Cadastro de anunciantes, classificação editorial e favoritos: migração 004.
- Prévia de criativos autorizados (máximo 512 KB): migração 005.
- Importação de observações CSV autorizadas e séries por fonte: migração 006.
- Autenticação por senha: migração 007.
- /importar.php permite prévia e deduplicação de até 200 referências oficiais da Meta e encaminhamento à revisão manual, sem persistir automaticamente o lote.
- app/meta_archive.php contém conector somente leitura com cobertura comercial elegível UE/Reino Unido, limites, paginação e deduplicação. config/meta.php deve ficar privado; token e versão configuráveis. A integração real e o uso comercial aguardam homologação. Brasil/EUA: curadoria manual ou CSV de fonte autorizada, não coleta automática não autorizada. Veja [docs/FONTES-DE-ANUNCIOS.md](docs/FONTES-DE-ANUNCIOS.md).

## Testes e publicação
- GitHub Actions é exclusivamente manual. Priorize php deploy/self-test.php, lint, testes isolados e python3 deploy/build_ftp.py. Não execute suites com escrita ou fixtures em produção.
- php deploy/schema-check.php RAIZ_PRIVADA verifica oito tabelas e oito chaves primárias sem alterações.
- Deploy por Git e cron local: branch ftp-homologacao-auditoria, com backup, lint, testes, verificação da Home e pausa/rollback em falha. Não copia segredos nem executa migrações.
- /deploy-status.php expõe apenas recibo opaco do último sucesso registrado; não confirma saúde do banco, autenticação ou integridade integral do código. Veja [docs/RECIBO-DEPLOY.md](docs/RECIBO-DEPLOY.md).
- Aceite obrigatório em [docs/ACEITACAO-MVP.md](docs/ACEITACAO-MVP.md). Código em Git não equivale à publicação ou homologação real.

## Engenharia
Desenvolvimento: feature/auditoria-frontend. Publicação: ftp-homologacao-auditoria. Core de engenharia: engineering/goburn-core (isolado, sem dados reais de clientes). Sem novos custos, serviços pagos ou disparo desnecessário de CI. Motion Engine: CSS/Canvas/SVG locais; modos Lite, Performance e Ultra, conforme [docs/MOTION-ENGINE.md](docs/MOTION-ENGINE.md).
