# Acesso de assinantes por senha
- Antes de publicar, aplique manualmente sql/007_member_credentials.sql no banco bdgoburn, com backup. O deploy automatico verifica a nova tabela e bloqueia a copia enquanto faltar. Nao execute novamente as migracoes anteriores.
- Login de assinante: /login.php, e-mail da compra e senha. Gestao: /admin-login.php, OTP exclusivo do administrador. Nenhuma mensagem SMTP e enviada no login de clientes.
- Gestao > Assinantes: para uma assinatura ativa, gerar ou redefinir senha. A credencial temporaria e exibida uma unica vez, expira em 48 horas e deve ser enviada individualmente por WhatsApp, apos validar identidade. O assinante escolhe nova senha na primeira entrada. Nao salve a senha em texto puro.
- Lastlink continua sendo fonte da permissao; cancelar o acesso bloqueia a sessao. Redefinir senha invalida sessoes de cliente. Cinco erros por conta geram bloqueio de 15 minutos.
- Testes reais: criar assinatura de homologacao controlada, gerar senha, entrar, trocar senha, verificar acesso, redefinir, testar senha antiga e revogacao. Nao criar assinantes ficticios em producao.
