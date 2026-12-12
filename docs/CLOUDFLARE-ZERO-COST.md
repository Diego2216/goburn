# Cloudflare — preparação sem provisionamento

Objetivo: observação externa independente da disponibilidade HTTP pública da Locaweb, sem manter o Render acordado. Não alterar DNS, nameservers, proxy, certificados, regras de segurança ou domínio. Não criar Worker, cron, KV ou serviço pago nesta fase.

Após autorização explícita da conta e confirmação dos limites gratuitos vigentes, avaliar Worker sob demanda com destino fixo https://goburn.com.br/deploy-status.php, método GET, redirecionamentos manuais, timeout curto, limite de resposta e validação estrita do JSON. Não aceitar URL fornecida pelo cliente. Expor apenas estado agregado; não publicar hash esperado, recibo bruto, logs ou credenciais. Sem armazenamento ou polling contínuo por padrão. Se houver necessidade de cron, calcular consumo total compartilhado e confirmar custo zero antes de ativar. Não consultar Render para evitar suspensão.

Aceite futuro: conta autorizada, franquia confirmada, testes locais de respostas inválidas/timeout/redirect, teste sob demanda e nenhuma alteração DNS. Documentação somente; nenhum recurso criado.
