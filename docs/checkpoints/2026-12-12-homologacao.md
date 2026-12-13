# Homologação técnica iniciada em 12/12/2026

Frontend 32e800662bf18e0fc731f70b5a926ca13dd03348. Base Core a9ee8b1eb9a2c75b144c81fba6ca029b5c43d863. Branch FTP consultada em f560175f5f54356f30c0ad41a821585152aa1063. Nenhuma publicação.

| Verificação | Evidência local |
| --- | --- |
| node --test core/*.test.mjs | 17 aprovados no Node 24.24.0 |
| python3 qa/schema.py | 7 migrações, 8 tabelas, 45 colunas e 8 chaves primárias conferidas estaticamente |
| Reconstrução do pacote e qa/package_check.py | 61 arquivos e manifesto conferidos |
| qa/test_package.py | 7 aprovados |
| bash qa/isolated.sh | Saída 2 antes do banco por ausência de php, mysql e mysqld |
| bash qa/container.sh --prepare-only | Preparação aprovada em repositório temporário reconstruído com os arquivos da aplicação e os 12 arquivos de teste. SHA local substituído somente na cópia de teste. A remoção deliberada de http_fixture.php em outra cópia impediu a preparação |
| bash qa/container.sh | Saída 2 por ausência de Docker. Imagem não construída |

Sem aceite funcional. Próxima execução em Linux descartável com Docker ou PHP 8.3+, PDO MySQL e MySQL 8. Ainda faltam migrações reais na instância temporária, autenticação, perfis, criação e deduplicação de rascunhos, catálogo e revogação. O teste de comercialização permanece separado e depende de dados autorizados, revisão da credencial Lastlink e autorização específica. Nenhuma transação, credencial ou dado de cliente usado.
