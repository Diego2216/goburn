# Recibo de publicação — FAST TRACK ZERO COST

GET https://goburn.com.br/deploy-status.php retorna apenas scope, state e recibo opaco (24 caracteres hexadecimais de SHA-256 do commit de publicação). Não expõe commit bruto, logs, banco, nomes de arquivos, dados pessoais ou credenciais. O estado recorded indica o último registro de sucesso do controlador, não comprova a saúde do sistema nem exclui alterações manuais. Durante uma publicação o recibo anterior pode continuar disponível; use o recibo esperado do novo commit após a conclusão. Se o estado estiver indisponível, pausado ou inválido, retorna unverified. Não relaxar permissões 0700 para obter o recibo: investigar o usuário PHP e utilizar um marcador público sanitizado escrito pelo controlador se necessário. A estrutura atual da Locaweb mantém public_html, private e goburn-deploy-state no mesmo diretório pai. Nenhum comando remoto ou alteração de banco é oferecido. Não fazer polling intensivo.

Teste local: php tests/deploy_receipt.php. O endpoint será publicado pelo controlador existente sem reinstalação. A integração com o Core Render e a verificação HTTP em produção continuam pendentes até confirmação do deploy e acesso ao serviço.

Nota Core: integração e regressão local aprovadas no checkpoint 04; confirmação remota pendente.
