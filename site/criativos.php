<?php
declare(strict_types=1);
require __DIR__.'/_bootstrap.php';
require GOBURN_ROOT.'/app/creatives.php';
webSession();
$role=memberRole($_SESSION['email'] ?? '');
requireAdmin();
$id=max(0,(int)($_GET['id'] ?? 0));
$a=query('SELECT id,title FROM analyses WHERE id=?',[$id])->fetch(PDO::FETCH_ASSOC);
if (!$a) { http_response_code(404); exit('Análise indisponível.'); }
$error='';
if ($_SERVER['REQUEST_METHOD']==='POST') {
    $action=$_POST['action'] ?? '';
    if ($action==='remove') {
        query('DELETE FROM creative_previews WHERE analysis_id=?',[$id]);
        go('criativos.php?id='.$id.'&saved=1');
    }
    $url=trim((string)($_POST['source_url'] ?? ''));
    $note=trim((string)($_POST['rights_note'] ?? ''));
    $upload=$_FILES['preview'] ?? [];
    $bytes='';
    if (($upload['error'] ?? -1)===UPLOAD_ERR_OK && is_string($upload['tmp_name'] ?? null) && is_uploaded_file($upload['tmp_name']) && ($upload['size'] ?? 0)<=524288) {
        $bytes=file_get_contents($upload['tmp_name'],false,null,0,524289);
    }
    $mime=is_string($bytes)?creativeMime($bytes):null;
    if ($action!=='save' || ($_POST['authorized'] ?? '')!=='yes' || !creativeSourceValid($url) || $note==='' || strlen($note)>240 || !$mime) {
        $error='Informe a fonte HTTPS, a autorização de uso e uma imagem JPEG, PNG ou WebP de até 512 KB e até 2400 px por lado (máximo 4 megapixels).';
    } else {
        $stmt=database()->prepare('INSERT INTO creative_previews(analysis_id,mime_type,image_data,source_url,rights_note,updated_at) VALUES(?,?,?,?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE mime_type=VALUES(mime_type),image_data=VALUES(image_data),source_url=VALUES(source_url),rights_note=VALUES(rights_note),updated_at=VALUES(updated_at)');
        $stmt->bindValue(1,$id,PDO::PARAM_INT);$stmt->bindValue(2,$mime);$stmt->bindValue(3,$bytes,PDO::PARAM_LOB);$stmt->bindValue(4,$url);$stmt->bindValue(5,$note);$stmt->execute();
        go('criativos.php?id='.$id.'&saved=1');
    }
}
$row=query('SELECT source_url,rights_note,updated_at FROM creative_previews WHERE analysis_id=?',[$id])->fetch(PDO::FETCH_ASSOC);
page('Prévia de criativo',true);
?>
<?php workspaceStart('curation'); ?><div class="workspace-heading"><div><p class="kicker">Criativo autorizado</p></div><a class="button btn--secondary" href="admin.php?id=<?= $id ?>">Voltar à análise</a></div>
<h2><?= h($a['title']) ?></h2>
<?php if ($error): ?><p role="alert"><?= h($error) ?></p><?php elseif(isset($_GET['saved'])): ?><p role="status">Alteração salva.</p><?php endif; ?>
<p>Envie somente uma imagem própria ou cuja reprodução tenha sido autorizada. Disponibilidade pública de um anúncio não significa autorização de reprodução.</p>
<?php if($row): ?><section><img class="creative-preview" src="midia.php?id=<?= $id ?>" alt="Prévia autorizada atual"><p><?= h($row['rights_note']) ?></p><form method="post"><?= csrf() ?><button class="btn--ghost" name="action" value="remove">Remover prévia</button></form></section><?php endif; ?>
<section class="workspace-form-card"><h3>Enviar prévia</h3><form method="post" enctype="multipart/form-data"><?= csrf() ?>
<label>Imagem JPEG, PNG ou WebP (até 512 KB)<input type="file" name="preview" accept="image/jpeg,image/png,image/webp" required></label>
<label>Fonte original HTTPS<input type="url" name="source_url" maxlength="2048" required value="<?= h($row['source_url'] ?? '') ?>"></label>
<label>Registro da autorização ou licença<input name="rights_note" maxlength="240" required value="<?= h($row['rights_note'] ?? '') ?>"></label>
<label class="creative-consent"><input type="checkbox" name="authorized" value="yes" required> Confirmo que tenho autorização para exibir esta imagem aos assinantes.</label>
<button class="btn--primary" name="action" value="save">Salvar prévia</button>
</form></section><?php workspaceEnd(); ?></main></body></html>
