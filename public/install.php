<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/bootstrap.php';security_headers();$error='';$done=false;
require dirname(__DIR__).'/app/migrate.php';
try {
    config();session_boot();
    try{$installed=(int)sql('SELECT installed FROM app_state WHERE id=1')->fetchColumn();}catch(PDOException $e){if(($e->errorInfo[1]??0)!==1146)throw $e;$installed=0;}
    if($installed){http_response_code(404);exit('Trình cài đặt đã khóa.');}
    if($_SERVER['REQUEST_METHOD']==='POST') {
        csrf();$expected=config()['setup_token']??'';
        if(strlen($expected)<32||$expected==='CHANGE_ME'||!hash_equals($expected,(string)($_POST['token']??'')))throw new RuntimeException('Mã cài đặt không đúng hoặc chưa được cấu hình đủ 32 ký tự.',403);
        $passwords=[];
        foreach(['admin_password','viewer1_password','viewer2_password'] as $name){$p=(string)($_POST[$name]??'');if(strlen($p)<12||strlen($p)>72)throw new RuntimeException('Mỗi mật khẩu cần từ 12 đến 72 byte.',400);$passwords[]=$p;}
        if(count(array_unique($passwords))!==3)throw new RuntimeException('Ba tài khoản cần ba mật khẩu khác nhau.',400);
        foreach(['schema.sql','upgrade-002-bank.sql'] as $migration){$schema=file_get_contents(dirname(__DIR__).'/database/'.$migration);foreach(explode(';',$schema)as $statement)if(trim($statement)!=='')db()->exec($statement);}
        migrate_bank_and_project();
        transaction(function()use($passwords){
            $state=sql('SELECT installed FROM app_state WHERE id=1 FOR UPDATE')->fetch();
            if((int)$state['installed']===1||sql('SELECT id FROM users LIMIT 1')->fetch())throw new RuntimeException('Cơ sở dữ liệu đã có tài khoản. Không cài đè.',409);
            foreach(['info@nghi.org','1@nghi.org','2@nghi.org']as $i=>$email)sql('INSERT INTO users VALUES(?,?,?,?,?)',[uid(),$email,password_hash($passwords[$i],PASSWORD_DEFAULT),$i===0?'admin':'viewer',now()]);
            sql('UPDATE app_state SET installed=1 WHERE id=1');
        });$done=true;
    }
}catch(Throwable $e){$error=$e instanceof RuntimeException&&!$e instanceof PDOException?$e->getMessage():'Không cài được. Kiểm tra MySQL, quyền CREATE TABLE và config.php.';}
function h(string $v):string{return htmlspecialchars($v,ENT_QUOTES,'UTF-8');}
?><!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Cài đặt TN20</title><link rel="stylesheet" href="/assets/auth.css"><link rel="stylesheet" href="/assets/typography.css"><link rel="stylesheet" href="/assets/chat-style.css"></head><body class="setup-body"><main class="auth-card setup-card"><span class="kicker">TN20 · KHỞI TẠO</span><h2><?=$done?'Cài đặt hoàn tất':'Thiết lập lần đầu'?></h2><?php if($done):?><p>Đã tạo một quản trị viên và hai tài khoản chỉ xem.</p><p>Xóa file install.php và xóa setup_token khỏi cấu hình trước khi nhập dữ liệu thật.</p><a class="button" href="/login.php">Đăng nhập</a><?php else:?><p>Điền mã cài đặt trong config.php và đặt mật khẩu riêng cho từng tài khoản.</p><?php if($error):?><div class="auth-error" role="alert"><?=h($error)?></div><?php endif;?><form method="post"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf']??'')?>"><label>Mã cài đặt<input name="token" type="password" required autocomplete="off"></label><label>Quản trị · info@nghi.org<input name="admin_password" type="password" minlength="12" maxlength="72" autocomplete="new-password" required></label><label>Chỉ xem · 1@nghi.org<input name="viewer1_password" type="password" minlength="12" maxlength="72" autocomplete="new-password" required></label><label>Chỉ xem · 2@nghi.org<input name="viewer2_password" type="password" minlength="12" maxlength="72" autocomplete="new-password" required></label><button>Khởi tạo phần mềm</button></form><?php endif;?></main></body></html>
