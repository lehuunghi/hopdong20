<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/bootstrap.php';security_headers();
try{
    $u=user();if($_SERVER['REQUEST_METHOD']!=='POST')throw new RuntimeException('Phương thức không hợp lệ.',400);csrf();
    $b=json_decode(file_get_contents('php://input'),true,16,JSON_THROW_ON_ERROR);
    $old=$b['current']??'';$new=$b['password']??'';
    if(!is_string($old)||!is_string($new)||strlen($new)<12||strlen($new)>72)throw new RuntimeException('Mật khẩu mới cần từ 12 đến 72 byte.',400);
    $row=sql('SELECT password_hash FROM users WHERE id=?',[$u['id']])->fetch();
    if(!password_verify($old,$row['password_hash']))throw new RuntimeException('Mật khẩu hiện tại không đúng.',403);
    transaction(function()use($u,$new){sql('UPDATE users SET password_hash=? WHERE id=?',[password_hash($new,PASSWORD_DEFAULT),$u['id']]);audit($u,'password_change','users',$u['id'],[]);});
    session_regenerate_id(true);$_SESSION['csrf']=bin2hex(random_bytes(32));respond(['ok'=>true,'csrf'=>$_SESSION['csrf']]);
}catch(Throwable $e){safe_error($e);}
