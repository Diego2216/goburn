# GoBurn — pacote candidato à homologação V2
Origem: 9b0835f38c82ee5be02e7bb2a758218c91985f61

Não publicar diretamente em produção. Testes MySQL/HTTP pendentes. Em cópia de homologação, fazer backup e aplicar somente migrações 004, 005, 006 se 001–003 já estiverem instaladas. Preservar /home/goburn1/private/config/database.php, service.php e public_html/_location.php. Manter sales_enabled=false. A pasta goburn-private/ do pacote corresponde à pasta privada já configurada; não crie outra nem a exponha na web. Nunca enviar sql/ ou documentação à raiz web.
