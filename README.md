# GoBurn

Curadoria de anúncios em português. A página pública exibe a última amostra editorial publicada. Rascunhos, conteúdo reservado e registros com publicação futura ficam fora dessa consulta.

## Executar

Use PHP 8.3 com PDO MySQL. Na raiz do projeto, execute `php -S localhost:8080 -t public`. Sem configuração de banco, a página abre em estado de pré-lançamento.

## Configurar na hospedagem

1. Mantenha a estrutura de pastas e configure somente `public/` como raiz pública. Mantenha os arquivos de configuração fora da pasta acessível pela web.
2. Em um banco MySQL próprio da GoBurn, aplique `database/001_initial.sql` uma vez.
3. Copie `config/database.example.php` para `config/database.php` e preencha os dados da hospedagem. Para a página pública, use um usuário com leitura na tabela de análises.
4. Para publicar a primeira amostra, cadastre uma linha em `analyses` com título, texto editorial, link HTTPS da fonte, `visibility = 'public'` e data UTC em `published_at`. Confira no celular. Um erro no banco configurado devolve HTTP 503.
5. Mantenha as observações de volume em `observations`. Compare datas usando o mesmo identificador de página e filtro de mercado.

## Escopo desta base

Inclui página inicial, leitura de amostra pública e estrutura de dados para curadoria e histórico. Área administrativa, autenticação de assinantes, checkout e integração Lastlink são etapas posteriores. A página inicial não coleta dados de pagamento.
