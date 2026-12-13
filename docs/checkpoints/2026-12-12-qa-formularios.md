# Homologação técnica | Formulários e pacote

Frontend 910d9cfcd287923d89a32f08eb6fc213175f196b. Core de partida dc235ee003d3f4089226f5d32a82a3817548640b. Ramo FTP f560175f5f54356f30c0ad41a821585152aa1063. Conteúdo fora do escopo.

No navegador, o recibo exibido corresponde ao SHA FTP. A página inicial, os destinos Método, Amostra e Perguntas, a abertura e o fechamento dos cinco itens da FAQ, login, recuperação e login administrativo foram verificados sem envio. O link para gestão a partir da recuperação funcionou na segunda tentativa com espera pelo endereço final. Sem prova de autenticação. O monitor Node continuou em review, com tempo esgotado nas duas verificações HEAD e recibo indisponível por esse caminho.

Testes locais com Node 24.24.0 e Python 3.12.16. Core 17/17. Pacote 7/7 com 61 arquivos e manifesto. Formulários em DOM simulado passaram de 4/6 para 6/6 após corrigir o indicador de envio ao cancelar e o rótulo após retorno rápido. As únicas mudanças no pacote a partir de e3af46d são motion.js e ui.js. Scripts JS e Bash com sintaxe verificada. Conferência estática de sete migrações, oito tabelas, 45 colunas e oito chaves primárias.

Preparação em clone temporário reconstruído com SHA local de teste, 13 arquivos de testes presentes. A remoção deliberada de lastlink_offline.php impediu corretamente a preparação. Execução integrada local e por contêiner com saída 2. PHP, cliente MySQL, mysqld e Docker ausentes. A instalação local não foi possível. Não há resultado funcional sobre o banco, perfis, importação e revogação. Não houve publicação, acionamento de CI, transações ou uso de credenciais.

Próxima validação em Linux descartável com Docker local, Node 22+, Bash, Python 3, Git e tar. No clone da branch engineering/goburn-core com o objeto do frontend disponível, executar bash qa/container.sh e revisar a saída completa antes do aceite.
