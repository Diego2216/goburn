<?php
declare(strict_types=1);
function funnelTypes(): array {
    return [''=>'Não classificado','vsl'=>'VSL','quiz'=>'Quiz','sales_page'=>'Página de vendas','other'=>'Outro'];
}
function productTypes(): array {
    return [''=>'Não classificado','digital'=>'Infoproduto','physical'=>'Produto físico','subscription'=>'Assinatura','service'=>'Serviço','other'=>'Outro'];
}
function languageCodes(): array {
    return [''=>'Não classificado','pt'=>'Português','en'=>'Inglês','es'=>'Espanhol','fr'=>'Francês','de'=>'Alemão','it'=>'Italiano','other'=>'Outro'];
}
function validPageId(string $id): bool { return preg_match('/^[0-9]{1,64}$/D',$id)===1; }
function validOfferMarket(string $market): bool { return $market==='' || preg_match('/^[A-Z]{2,3}$/D',$market)===1; }
function activityDelta(?int $latest,?int $previous): ?int {
    return $latest===null || $previous===null ? null : $latest-$previous;
}
function setFavorite(string $email,int $id,bool $save): bool {
    if ($email==='' || $id<=0) return false;
    if (!$save) {
        query('DELETE FROM favorites WHERE email=? AND analysis_id=?',[$email,$id]);
        return true;
    }
    if (!query('SELECT 1 FROM analyses WHERE id=? AND published_at<=UTC_TIMESTAMP()',[$id])->fetchColumn()) return false;
    query('INSERT INTO favorites(email,analysis_id,created_at) VALUES(?,?,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE analysis_id=VALUES(analysis_id)',[$email,$id]);
    return true;
}
