# Homologação GoBurn | 12/12/2026

Na raiz do Core, use `node --test core/*.test.mjs` com Node 22 ou posterior. Resultado local em Node 24.24.0 de 17 testes aprovados, incluindo quatro cenários do comando abaixo com HTTP simulado.

Para uma consulta pública única, use `EXPECTED_DEPLOY_COMMIT=f560175f5f54356f30c0ad41a821585152aa1063 node core/verify.mjs`. Atualize o valor quando mudar a referência de ftp-homologacao-auditoria. Saída 0 indica as duas respostas HEAD 2xx e o recibo correspondente, 1 indica revisão e 2 indica configuração inválida. O executor local retornou 1 por tempo esgotado. Sem agendamento, publicação ou teste de autenticação.

## Ambiente descartável

O nome goburn_test substitui goburn_homologacao do roteiro original neste executor porque tests/member_credentials.php exige o primeiro. O servidor usa socket privado e TCP desativado. A conta administrativa temporária inicializa apenas a base descartável. A aplicação usa uma conta restrita a essa base.

Prepare um clone com o objeto de frontend 910d9cfcd287923d89a32f08eb6fc213175f196b disponível localmente, sem configurações reais. Em Linux descartável sem interfaces externas, como usuário comum, com Bash, Python 3.9+, Git, tar, curl, PHP 8.3+, PDO MySQL e MySQL 8 cliente e servidor, execute `bash qa/isolated.sh`. Não execute na hospedagem. O script extrai o código fixado em diretório temporário, executa lint e testes, inicia a instância privada, aplica sete migrações e exige 16 confirmações do verificador PHP antes das suítes funcionais. A saída encerra a instância e remove o diretório temporário.

Sem PHP ou MySQL, use `python3 qa/schema.py /caminho/do/frontend` para comparar apenas declarações SQL e o contrato PHP. A análise é específica para estas migrações. Não valida tipos, execução SQL ou comportamento do banco. Resultado estático de 8 tabelas, 45 colunas exigidas e 8 chaves primárias. Três alterações de controle foram rejeitadas (coluna ausente, chave reordenada e declaração incompatível). A sintaxe Bash foi validada. A execução integrada parou por ausência de php, mysql e mysqld. Não há aceite de banco ou de login.

## Revisão HTTP
O runner inclui os três modelos de configuração versionados no git archive (não inclui arquivos reais de configuração) e chama tests/http.sh ao final da suíte PHP. O teste usa servidor loopback, fixture de senha e flag HTTPS simulada; não testa TLS nem recuperação SMTP real. A execução completa continua pendente de ambiente descartável com PHP/MySQL. Veja docs/REGRESSAO-HTTP.md na branch de frontend.

## Meta
O runner inclui tests/meta_setup.php, sem chamadas externas, com configuração temporária e respostas simuladas. A suíte ainda aguarda execução; não confirma acesso à API real.

## Pacote com integração Meta

A revisão 910d9cfcd287923d89a32f08eb6fc213175f196b inclui a configuração privada da Meta. O executor usa o teste com transporte simulado, monta o pacote em diretório temporário e compara cada arquivo com a referência revisada em qa/package.sha256. Esse arquivo registra apenas os conteúdos previstos, sem dados de configuração privada. O teste não requer conta ou token. A construção local não publica nada.

Para verificar um pacote já construído, execute `python3 qa/package_check.py caminho/do/goburn-ftp.zip`. A referência é independente do manifesto dentro do ZIP. Ao mudar o frontend, revise a lista e as diferenças de conteúdo antes de atualizar a referência no Core. Uma divergência interrompe o teste. O ZIP contém diretórios privados e scripts administrativos e nunca deve ser extraído integralmente na raiz pública.

Execute `bash qa/package.sh` na raiz do clone com o commit de frontend disponível para montar e verificar o pacote sem PHP, MySQL ou acesso à rede. Os sete testes incluem um pacote válido e seis alterações deliberadas. O ZIP temporário é descartado ao final.

## Rodada MAXIMUM 05
Referência atual 910d9cfcd287923d89a32f08eb6fc213175f196b. PHP 8.4.24 local: 9 verificações do configurador e 9 da paginação aprovadas, com mail e curl_exec desabilitados. Os quatro blobs PHP usados foram conferidos pelo SHA Git. O runner agora inclui a regressão de paginação. A referência do ZIP foi atualizada apenas para o arquivo meta_archive.php, pelo SHA-256 do conteúdo testado. O pacote integral ainda não foi reconstruído e validado nesta rodada. MySQL e extensão cURL não disponíveis nesta sessão.

## Homologação em contêiner descartável

Em um clone Linux com o objeto de frontend indicado por qa/isolated.sh disponível, execute `bash qa/container.sh --prepare-only` para conferir o arquivo Git, as entradas da suíte, o contrato de banco e o pacote. Requer Git, Bash, tar e Python 3.9+. A preparação não executa PHP.

Para o teste integrado em host Linux com Docker local, rode `bash qa/container.sh`. A imagem é construída a partir do Dockerfile por entrada padrão, sem enviar o repositório na construção. Essa etapa requer acesso à imagem Ubuntu e aos pacotes oficiais. A execução subsequente usa somente loopback, sem privilégios adicionais, com os arquivos de teste montados em leitura e MySQL temporário em memória. O contêiner é removido ao sair. A imagem de dependências pode permanecer em cache. Nenhum disparo automático de CI.

O código 2 na ausência de Docker ou dependências indica bloqueio. Só a conclusão de todas as etapas com código zero e a mensagem final de sucesso constitui aceite local. O teste não comprova TLS externo, acesso real à Meta ou entrega de e-mails.

## Verificações de formulário

A preparação exige os 13 arquivos de teste, incluindo lastlink_offline.php. Com Node 22+ disponível no host, qa/container.sh também executa seis cenários com DOM simulado sobre os scripts do arquivo Git. Sem Node, essa etapa aparece como SKIP e fica pendente. O resultado do contêiner não substitui os testes do navegador.

## QA FIRST — homologação local consolidada
Frontend fixado: 6a39df0d5bcb3d3211a6b6f373fa7e35bbcaa6c9. 76 verificações locais aprovadas nesta sessão em PHP 8.4.24: 21 regressões de Lastlink/recibo reexecutadas, cinco de criativos, 23 de configuração/backup/rotação Lastlink, 15 de credenciais e 12 de modelos SMTP. Os blobs PHP consultados e as três novas suítes foram verificados pelo SHA Git. Os testes não executam SQL, transporte SMTP, pagamento ou consulta externa. O runner inclui as novas suítes antes da instância MySQL. Sem Docker/MySQL no executor desta sessão.
