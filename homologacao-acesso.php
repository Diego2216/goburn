<?php
declare(strict_types=1);
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
$root=realpath($argv[1]??'');
if(!$root||!is_file($root.'/app/common.php')){fwrite(STDERR,"Diretorio privado invalido.\n");exit(1);}
require $root.'/app/common.php';
restore_exception_handler();
$id='homologacao-goburn-local';
$mode=$argv[2]??'--status';
if(!in_array($mode,['--status','--revoke'],true))exit("Use --status ou --revoke.\n");
$row=query('SELECT email,active FROM entitlements WHERE subscription_id=?',[$id])->fetch(PDO::FETCH_ASSOC);
if(!$row){echo "Registro local de homologacao ausente.\n";exit;}
if($mode==='--revoke'){
    if((settings()['sales_enabled']??false)===true){fwrite(STDERR,"Vendas habilitadas; revogacao interrompida.\n");exit(1);}
    query("UPDATE entitlements SET active=0,effective_at=? WHERE subscription_id=? AND email=? AND active=1",[gmdate('Y-m-d H:i:s').'.0000000',$id,$row['email']]);
}
$active=(int)query('SELECT active FROM entitlements WHERE subscription_id=?',[$id])->fetchColumn();
echo 'Registro local de teste: '.($active?'ATIVO':'REVOGADO').PHP_EOL;
echo 'Permissao efetiva: '.(memberRole($row['email'])?'ATIVA (verificar outros acessos)':'BLOQUEADA').PHP_EOL;
echo "Nenhum pagamento, credencial ou assinatura real foi excluido.\n";
