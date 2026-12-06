# Validação parcial — 05/12/2026
PHP CLI 8.4.24. Arquivos copiados do commit 173d0461b012dacc033b0606ba9206f104df0a25 e conferidos via git hash-object:
- app/creatives.php cfe6de9132574df366ba9404497e0dbc18f12389
- tests/creatives.php a7fd78acdefebbad7435c93f43bae151555fe9f1
- app/import_observations.php f98f25abd2056572d98b1833aa246736be36751b
- tests/import_observations.php 41fabb5996091a1a50cad0942c789731f3d36df8
Resultado: php -l nos quatro arquivos sem erros; php tests/creatives.php e php tests/import_observations.php concluídos com código 0.
Escopo: formatos de imagem, tamanho, fonte HTTPS e parsing CSV. Não testa persistência, login, SQL, HTTP, concorrência, Locaweb ou pagamento. Ambiente local sem drivers PDO e servidor MySQL. Separação de séries ainda requer testes MySQL.
