<?php
declare(strict_types=1);

function validMemberPassword(string $password): bool {
    return strlen($password)>=12 && strlen($password)<=72 && !str_contains($password,"\0");
}
function newTemporaryPassword(): string {
    return bin2hex(random_bytes(12));
}
function credentialVersion(string $hash): string {
    return hash('sha256',$hash);
}
function issueMemberPassword(string $email): ?string {
    if (memberRole($email)!=='member') return null;
    $password=newTemporaryPassword();
    $hash=password_hash($password,PASSWORD_DEFAULT);
    query("INSERT INTO member_credentials(email,password_hash,must_change,temporary_until,attempts,locked_until,updated_at) VALUES (?,?,1,UTC_TIMESTAMP()+INTERVAL 48 HOUR,0,NULL,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE password_hash=VALUES(password_hash),must_change=1,temporary_until=VALUES(temporary_until),attempts=0,locked_until=NULL,updated_at=UTC_TIMESTAMP()",[$email,$hash]);
    return $password;
}
function authenticateMember(string $email,string $password): ?array {
    if (!validMemberPassword($password) || !filter_var($email,FILTER_VALIDATE_EMAIL) || strlen($email)>254) return null;
    $db=database();
    $db->beginTransaction();
    try {
        $row=query("SELECT password_hash,must_change,attempts,(locked_until>UTC_TIMESTAMP()) AS locked,(locked_until IS NOT NULL AND locked_until<=UTC_TIMESTAMP()) AS lock_expired,(temporary_until IS NOT NULL AND temporary_until<=UTC_TIMESTAMP()) AS expired FROM member_credentials WHERE email=? FOR UPDATE",[$email])->fetch(PDO::FETCH_ASSOC);
        if (!$row) {
            $db->commit();
            password_verify($password,password_hash('dummy-not-an-account',PASSWORD_DEFAULT));
            return null;
        }
        if ($row['locked'] || $row['expired'] || memberRole($email)===null) {
            $db->commit(); return null;
        }
        if (!password_verify($password,$row['password_hash'])) {
            $attempts=($row['lock_expired']?0:(int)$row['attempts'])+1;
            query("UPDATE member_credentials SET attempts=?,locked_until=IF(? >= 5,UTC_TIMESTAMP()+INTERVAL 15 MINUTE,NULL) WHERE email=?",[$attempts,$attempts,$email]);
            $db->commit(); return null;
        }
        query('UPDATE member_credentials SET attempts=0,locked_until=NULL WHERE email=?',[$email]);
        $db->commit();
        return ['version'=>credentialVersion($row['password_hash']),'must_change'=>(bool)$row['must_change']];
    } catch(Throwable $e) { if($db->inTransaction())$db->rollBack(); throw $e; }
}
function changeInitialPassword(string $email,string $version,string $password): ?string {
    if (!validMemberPassword($password) || memberRole($email)===null) return null;
    $db=database(); $db->beginTransaction();
    try {
        $row=query('SELECT password_hash FROM member_credentials WHERE email=? AND must_change=1 AND temporary_until>UTC_TIMESTAMP() FOR UPDATE',[$email])->fetchColumn();
        if (!$row || !hash_equals(credentialVersion($row),$version) || password_verify($password,$row)) { $db->commit(); return null; }
        $hash=password_hash($password,PASSWORD_DEFAULT);
        query('UPDATE member_credentials SET password_hash=?,must_change=0,temporary_until=NULL,attempts=0,locked_until=NULL,updated_at=UTC_TIMESTAMP() WHERE email=?',[$hash,$email]);
        $db->commit();return credentialVersion($hash);
    } catch(Throwable $e) { if($db->inTransaction())$db->rollBack(); throw $e; }
}
function memberSessionValid(string $email,string $version): bool {
    if ($version==='' || memberRole($email)===null) return false;
    $hash=query('SELECT password_hash FROM member_credentials WHERE email=? AND must_change=0',[$email])->fetchColumn();
    return is_string($hash) && hash_equals(credentialVersion($hash),$version);
}
function startMemberSession(string $email,string $version): never {
    session_regenerate_id(true);
    $role=memberRole($email);
    if (!$role) { $_SESSION=[]; go('login.php'); }
    $_SESSION=['email'=>$email,'role'=>$role,'credential_version'=>$version,'last_seen'=>time(),'csrf'=>bin2hex(random_bytes(32))];
    go($role==='admin'?'gestao.php':'painel.php');
}

/** Only the first valid access grant may issue an automatic credential. */
function issueFirstMemberPassword(string $email): ?string {
    if (memberRole($email)!=='member') return null;
    $password=newTemporaryPassword();
    $hash=password_hash($password,PASSWORD_DEFAULT);
    $written=query("INSERT INTO member_credentials(email,password_hash,must_change,temporary_until,attempts,locked_until,updated_at) VALUES (?,?,1,UTC_TIMESTAMP()+INTERVAL 48 HOUR,0,NULL,UTC_TIMESTAMP()) ON DUPLICATE KEY UPDATE email=VALUES(email)",[$email,$hash])->rowCount();
    return $written===1 ? $password : null;
}
function currentCredentialVersion(string $email): string {
    $hash=query('SELECT password_hash FROM member_credentials WHERE email=?',[$email])->fetchColumn();
    return is_string($hash)?credentialVersion($hash):'';
}
/** The caller must hold a recently verified, one-time recovery session. */
function recoverAccountPassword(string $email,string $expected,string $password): ?string {
    if (!validMemberPassword($password) || memberRole($email)===null) return null;
    $db=database();$db->beginTransaction();
    try {
        $old=query('SELECT password_hash FROM member_credentials WHERE email=? FOR UPDATE',[$email])->fetchColumn();
        $version=is_string($old)?credentialVersion($old):'';
        if (!hash_equals($expected,$version) || (is_string($old)&&password_verify($password,$old))) { $db->commit();return null; }
        $hash=password_hash($password,PASSWORD_DEFAULT);
        if ($old===false) {
            query('INSERT INTO member_credentials(email,password_hash,must_change,temporary_until,attempts,locked_until,updated_at) VALUES (?,?,0,NULL,0,NULL,UTC_TIMESTAMP())',[$email,$hash]);
        } else {
            query('UPDATE member_credentials SET password_hash=?,must_change=0,temporary_until=NULL,attempts=0,locked_until=NULL,updated_at=UTC_TIMESTAMP() WHERE email=?',[$hash,$email]);
        }
        query('DELETE FROM login_codes WHERE email=?',[$email]);
        $db->commit();return credentialVersion($hash);
    } catch(Throwable $e) { if($db->inTransaction())$db->rollBack();throw $e; }
}
