# GoBurn V2 — homologação com Motion Engine
Origem: bed52b20b1512d0ac860b6eebcac5f999a586d29

Pacote candidato, não publicar em produção antes dos testes PHP/MySQL e de navegador. Motion Engine usa CSS/Canvas/SVG, sem nova migração nem CDN. Para instalação existente com 001–003, fazer backup e aplicar somente 004–006 em homologação. Preservar /home/goburn1/private/config/database.php, service.php e public_html/_location.php. Manter sales_enabled=false. A pasta goburn-private/ corresponde à pasta privada existente. Não publicar SQL, documentação ou arquivos privados na raiz web.
