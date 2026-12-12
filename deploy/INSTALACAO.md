# GoBurn — instalação Locaweb (FTP)
 
## 1. Preparar
- Faça backup do site e do banco existentes. Não sobrescreva os outros domínios.
- No painel Locaweb, confirme o diretório raiz específico de goburn.com.br, PHP 8.3 ou superior (ambiente anterior: 8.5), PDO MySQL, Fileinfo, cURL com SMTPS, HTTPS e o acesso FTP seguro disponível.
- Use um banco dedicado à GoBurn. Não use o banco de outro sistema.
 
## 2. Transferir somente os arquivos corretos
O pacote contém site/, goburn-private/, sql/ e documentação.
- Envie o conteúdo de site/ (incluindo .htaccess e .user.ini) para a raiz EXATA do domínio indicada no painel; não crie uma pasta site dentro dela.
- Envie goburn-private/ para fora de TODAS as raízes públicas, por exemplo /home/LOGIN_FTP/goburn-private. Não coloque esta pasta dentro de public_html, nem em outro domínio público.
- Copie location.example.php para a raiz do domínio com o nome _location.php e ajuste o caminho absoluto. O arquivo apenas aponta para a pasta privada; não contém senhas.
- Não envie sql/, este manual, preflight.php, arquivos Git, testes ou arquivos ZIP para a raiz web.
- Se o FTP não permite gravar fora de public_html, interrompa a instalação e solicite um diretório privado acessível ao PHP. Não improvise com credenciais públicas.
 
## 3. Banco
- Importe 001_initial.sql, 002_access.sql, 003_analysis_page.sql, 004_intelligence.sql, 005_creatives.sql, 006_observation_sources.sql e 007_member_credentials.sql nessa ordem via phpMyAdmin em um banco novo. Em banco já existente, faça backup e aplique somente migrações ainda não executadas. Não execute scripts duas vezes.
- Na pasta privada config/, copie database.example.php para database.php. Preencha DSN (host MySQL do painel, nome do banco, charset utf8mb4), usuário e senha.
- A conta da aplicação deve ter somente permissões de leitura e escrita necessárias; use uma conta separada para migrações se disponível.
 
## 4. Serviço e Lastlink
- Copie service.example.php para service.php na pasta privada. Preencha admin_email, lastlink_product, webhook_key, checkout_url e plan_label. Gere webhook_key com 32 bytes aleatórios (ex.: php -r 'echo bin2hex(random_bytes(32));').
- Preserve sales_enabled como false durante toda a homologação. Nenhuma venda deve ser iniciada pelo site antes dos testes.
- Na Lastlink, configure o produto de assinatura e webhook HTTPS https://goburn.com.br/lastlink.php?key=SEGREDO para Product_Access_Started e Product_Access_Ended. Proteja a URL como credencial, não divulgue e restrinja logs.
- Configure o endereço https://goburn.com.br/login.php nas instruções pós-compra. O WhatsApp segue manual.
 
## 5. Homologação obrigatória
- Se houver SSH, execute php preflight.php /home/LOGIN_FTP/goburn-private a partir de uma pasta privada (nunca publique o preflight).
- Confirme HTTPS, abertura no celular, imagem do raio e animação; confirme que /_location.php e arquivos ocultos não revelam conteúdo; se .htaccess causar HTTP 500, verifique as diretivas permitidas com a Locaweb, não remova a proteção indiscriminadamente.
- Confirme que app/, config/, sql/ e goburn-private/ não podem ser acessados pela web em nenhum domínio da hospedagem.
- Confirme entrega do código de recuperação, criação de senha e login por senha no e-mail autorizado do editor; publique uma amostra e uma análise exclusiva; confira anonimato, rascunhos e acesso do assinante.
- Envie eventos de teste da Lastlink, depois valide uma assinatura controlada, acesso e encerramento real. Eventos de teste não concedem acesso.
- Valide checkout e condições comerciais, suporte e documentos legais antes de habilitar sales_enabled=true. Confirme que o botão de compra aponta para a oferta real.
- Em caso de falha: mantenha sales_enabled=false, preserve backup, registre erro sem dados pessoais ou segredos e corrija antes de lançar.
 
## 6. Gerar novamente o pacote
No checkout do repositório: python3 deploy/build_ftp.py. O resultado é dist/goburn-ftp.zip. A lista é explícita e não inclui configurações locais com segredos.

## Atualização da central de inteligência
Em uma instalação que já recebeu 001–003, faça backup, importe somente 004_intelligence.sql em homologação e teste antes de substituir os PHP e CSS. Nunca repita as migrações antigas. Favoritos são privados por e-mail autenticado, classificações são editoriais e o radar compara contagens manuais do mesmo mercado. Nenhum dado é inventado.

## Prévia de criativos
Após 004, aplique 005_creatives.sql antes de atualizar os novos PHP. O servidor precisa de Fileinfo e aceitar uploads de 512 KB. As imagens ficam no banco e são servidas por um endpoint autenticado; rascunhos ficam restritos ao editor. Nunca publique imagens sem direitos de reprodução. Faça backup do banco considerando o volume de imagens. Não reimporte migrações já aplicadas.

## Importação autorizada
Aplique 006_observation_sources.sql após 005. Importação CSV exclusiva do administrador, até 500 linhas/256 KB. Cabeçalho: page_id,market,observed_at,active_ads,source_label,source_url. Datas UTC no formato YYYY-MM-DD HH:MM:SS. A validação não grava; a importação é transacional, com rejeição de conflitos. Registros antigos recebem o rótulo Consulta manual. Não há coleta automática externa.

## Homologação de séries
Teste observações da mesma página e mercado com duas fontes diferentes. Confirme que radar e gráfico não cruzam os métodos e que registros manuais não sobrescrevem importações no mesmo instante.

## SMTP Locaweb e publicação por Git
- O PHP usa SMTP autenticado pela caixa serviceads@goburn.com.br em email-ssl.com.br:465, com TLS validado. Não usa mail(). A senha fica somente em config/smtp.php, fora da raiz web, e não deve ser enviada ao GitHub. Use configure-smtp.php por CLI com a senha digitada sem eco. Valide entrega externa e acesso HTTPS antes da operação real.
- O controlador local deploy-locaweb.sh baixa a branch de homologação, valida sintaxe e cria backup antes de copiar somente site/ e goburn-private/app/. Não altera configs reais nem executa SQL. Ative o agendamento local somente após uma simulação e publicação bem-sucedidas. GitHub Actions fica sob acionamento manual para preservar minutos.
- A validação HTTP/OTP real permanece obrigatória; o teste automatizado de modelo SMTP não envia mensagens.

## Operacao do deploy local
- Atualize o checkout e reinstale o controlador local ao mudar deploy-locaweb.sh. Execute --check antes de --apply. O script verifica sintaxe, testes puros e colunas e chaves primárias das oito tabelas, sem gravar no banco. A validação HTTP da Home não substitui o teste de login e assinatura.
- --apply realiza backup, copia apenas site e app e verifica a Home. Se falhar, pausa o deploy e tenta restaurar arquivos anteriores (novos arquivos não são apagados). --rollback NOME_BACKUP restaura arquivos anteriores e pausa a automação. Revise os arquivos novos antes de retomar com --apply. Conserva cinco backups bem-sucedidos, preserva os com falhas. --auto limita o log a aproximadamente 256 KB mais um arquivo rotacionado.
- Agendamento local sugerido: a cada cinco minutos, bash ~/goburn-publicar.sh --auto. Não substitua tarefas já existentes no crontab. Não ative antes de validar --apply.
- Configure SMTP com configure-smtp.php usando senha digitada sem eco no terminal, nunca no GitHub. smtp-test.php permite testar entrega sem criar código válido no banco. HTTPS continua obrigatório para autenticação.

## Configuração Lastlink (painel autenticado ou CLI privada)
- /usr/bin/php8.5 ~/goburn-deploy/configure-lastlink.php ~/private --status
- /usr/bin/php8.5 ~/goburn-deploy/configure-lastlink.php ~/private --configure
  Informe ID UUID real do produto, URL HTTPS oficial lastlink.com/p/... e descricao comercial aprovada. Preserva os demais campos e a chave existente; cria backup privado, grava atomicamente e nao habilita vendas.
- /usr/bin/php8.5 ~/goburn-deploy/configure-lastlink.php ~/private --webhook-url
  Copie a URL somente para o painel Lastlink. Nao cole a saida em chats.
- /usr/bin/php8.5 ~/goburn-deploy/homologacao-acesso.php ~/private --status
  Depois de testar login, use --revoke para revogar exclusivamente o registro local de homologacao (sem excluir registros nem alterar pagamento). Teste o bloqueio da sessao ja aberta.
- SMTP registra apenas tempo total de transporte em ms e codigo de retorno, sem destinatarios, senhas ou codigos. Compare o tempo de aceitacao com o horario de recebimento no Gmail.

## Acesso por senha e migração 007
- Aplique 007_member_credentials.sql em uma instalação que ainda não tenha essa migração, após backup e aprovação; não reaplique em produção já atualizada.
- Login diário em login.php; cadastro inicial e recuperação em admin-login.php. Consulte docs/ACESSO-SENHA.md. SMTP não é necessário para login diário; é necessário para recuperação e envio automático de credenciais.
- Preferir Gestão > Integrações (integracoes.php) para salvar UUID, checkout e plano e renovar a chave privada. Alterar a URL na Lastlink imediatamente após a renovação. Não compartilhar URL/token. O recibo do evento de teste não comprova pagamento.
- /deploy-status.php retorna somente recibo opaco de publicação, conforme docs/RECIBO-DEPLOY.md. Não relaxar permissões de diretórios privados.
- O preflight não deve ser publicado e não confirma entrega real de e-mail. O schema-check valida oito tabelas e oito chaves primárias. Suites de testes com banco descartável não devem rodar contra o banco de produção.
- A prévia de referências Meta em importar.php não persiste lote; conector Meta comercial em app/meta_archive.php não está autorizado para sincronização automática BR/US. Configuração privada e critérios em docs/FONTES-DE-ANUNCIOS.md.
