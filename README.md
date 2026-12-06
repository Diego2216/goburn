# GoBurn

Curadoria de anúncios. A página pública mostra a última amostra publicada. O catálogo autenticado inclui análises públicas e reservadas. O editor pode criar, editar, publicar e devolver uma análise a rascunho.

## Instalação

1. Use PHP 8.3 com PDO MySQL, HTTPS e somente `public/` como raiz web. Preserve os demais diretórios fora da área pública.
2. Aplique `database/001_initial.sql` em um banco novo. Aplique `database/002_access.sql` e `database/003_analysis_page.sql` nessa ordem. Para atualizar uma instalação já inicializada, aplique apenas as migrações ainda pendentes. Faça backup antes.
3. Copie `config/database.example.php` para `config/database.php`. O usuário da aplicação precisa ler e editar análises, autorizações e códigos de acesso. A migração pode ser executada por outro usuário.
4. Copie `config/service.example.php` para `config/service.php`. Informe o e-mail do editor em `admin_email` e o remetente autorizado pela hospedagem em `mail_from`. Confirme entrega real do PHP mail() com esse remetente.
5. Abra `/login.php`, solicite o código pelo e-mail do editor e entre em **Administrar análises**. Cada código vale dez minutos e permite cinco tentativas. O mesmo fluxo serve para primeiro acesso e recuperação do assinante.
6. Na Lastlink crie o produto e configure preço e periodicidade. Informe em `checkout_url` o checkout HTTPS da Lastlink e em `plan_label` a condição comercial real. Sem ambos, a página informa que as inscrições estão em preparação.

## Sincronizar o direito de acesso

Configure `lastlink_product` com o identificador do produto e `webhook_key` com um segredo aleatório (por exemplo, gere com `php -r 'echo bin2hex(random_bytes(32));'`). Mantenha o arquivo de configuração privado.

Cadastre na Lastlink a URL HTTPS `/lastlink.php?key=SEGREDO` do seu domínio para os eventos `Product_Access_Started` e `Product_Access_Ended`. A URL completa é uma credencial: restrinja o acesso aos logs da hospedagem e omita a query dos logs quando possível. Os eventos de teste são reconhecidos sem criar assinantes. Cada alteração considera o produto, o tipo de acesso por assinatura e a data efetiva para tolerar duplicatas e entregas fora de ordem. Cancelar a renovação preserva o acesso até a Lastlink comunicar seu encerramento.

Inclua a URL de login nas instruções pós-compra e na mensagem privada do WhatsApp. O envio dessas mensagens pelo WhatsApp é manual. O assinante informa o e-mail registrado na Lastlink e recebe um código nessa caixa postal. Um editor tem acesso pelo e-mail definido no serviço.

## Validação

O fluxo de verificação em GitHub Actions usa banco descartável, migrações, testes de eventos repetidos e fora de ordem, login por código e publicação de conteúdo público e reservado. Para homologar a instalação, confira no celular a compra, o recebimento de e-mail, a abertura do catálogo e a remoção de acesso em um fim de assinatura. Valide também a entrega dos dois eventos pela conta do produto.

A tabela de observações da primeira migração conserva contagens por página, mercado e instante. No administrativo, associe a análise ao ID numérico da página e abra **Registrar contagem**. O assinante consulta o histórico pelo catálogo, com filtro por mercado. A equipe coleta as contagens e envia as mensagens ao grupo manualmente.

## Pacote FTP Locaweb

Consulte [deploy/INSTALACAO.md](deploy/INSTALACAO.md). Gere o pacote com `python3 deploy/build_ftp.py`. Em hospedagem compartilhada a raiz pública e a pasta privada são separadas via `public/_location.php` (modelo em `deploy/location.example.php`). O checkout fica desativado por padrão; configure `sales_enabled` como `true` somente após homologação. O preflight é somente CLI e não deve ser publicado.

## Inteligência de anúncios
A migração 004_intelligence.sql adiciona cadastro de anunciantes, classificação editorial e favoritos privados. Aplique após 003; em instalações existentes, faça backup e importe somente a migração pendente. O radar classifica aumentos entre observações do mesmo mercado, não vendas. Consulte deploy/INSTALACAO.md.

O administrativo inclui `gestao.php`: indicadores operacionais, consulta paginada de assinantes ativos e inativos e atalhos para a curadoria. Não há receita fictícia nem alteração manual do direito de acesso.

A migração 005_creatives.sql habilita uma prévia autorizada por análise, com fonte e registro de licença. Imagens são armazenadas privadamente no banco (máximo 512 KB) e não há coleta nem cópia automática de criativos externos.

Importação de observações autorizadas: `importar.php`, migração 006; consulte docs/FONTES-DE-ANUNCIOS.md. Não há integração automática externa aprovada.

GoBurn Motion Engine: CSS/Canvas/SVG locais, modos Lite, Performance e Ultra, conexão interativa de pontos e animações progressivas. Veja docs/MOTION-ENGINE.md.
