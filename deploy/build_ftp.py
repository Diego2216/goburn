#!/usr/bin/env python3
"""Build a clean FTP package from this checkout; no local credentials included."""
from pathlib import Path
from zipfile import ZipFile, ZIP_DEFLATED
import hashlib
root = Path(__file__).resolve().parent.parent
out = root / "dist" / "goburn-ftp.zip"
out.parent.mkdir(exist_ok=True)
entries = {}
def add(source, destination):
    path = root / source
    if not path.is_file() or path.is_symlink():
        raise RuntimeError("Missing or unsafe file: " + source)
    entries[destination] = path.read_bytes()
for name in ["index.php","deploy-status.php","pos-compra.php","amostra.php","analise.php","login.php","admin-login.php","painel.php","admin.php","historico.php","anunciantes.php","gestao.php","integracoes.php","meta-integracao.php","criativos.php","midia.php","importar.php","lastlink.php","_bootstrap.php",".htaccess",".user.ini","assets/tokens.css","assets/site.css","assets/ui.js","assets/motion.css","assets/motion.js","assets/terrain.js","assets/goburn.webp","assets/fonts/Oxanium.ttf","assets/fonts/OFL.txt"]:
    add("public/"+name, "site/"+name)
for name in ["app/common.php","app/deploy_receipt.php","app/meta_archive.php","app/meta_setup.php","config/meta.example.php","app/integration_setup.php","app/member_auth.php","app/smtp.php","app/lastlink.php","app/intelligence.php","app/creatives.php","app/import_observations.php","config/database.example.php","config/service.example.php"]:
    add(name,"goburn-private/"+name)
for name in ["001_initial.sql","002_access.sql","003_analysis_page.sql","004_intelligence.sql","005_creatives.sql","006_observation_sources.sql","007_member_credentials.sql"]:
    add("database/"+name,"sql/"+name)
for name in ["INSTALACAO.md","location.example.php","preflight.php"]:
    add("deploy/"+name,name)
add("deploy/configure-smtp.php","configure-smtp.php")
add("deploy/locaweb-deploy.sh","deploy-locaweb.sh")
for name in ["schema-check.php","self-test.php","smtp-test.php","configure-lastlink.php","homologacao-acesso.php"]:
    add("deploy/"+name,name)
manifest = "\n".join(hashlib.sha256(data).hexdigest()+"  "+name for name,data in sorted(entries.items()))+"\n"
with ZipFile(out,"w",ZIP_DEFLATED) as z:
    for name,data in sorted(entries.items()):
        z.writestr(name,data)
    z.writestr("SHA256SUMS.txt",manifest)
with ZipFile(out) as z:
    assert z.testzip() is None
    assert set(z.namelist()) == set(entries) | {"SHA256SUMS.txt"}
print(out)
