<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/bootstrap.php';security_headers();
$error='';$ready=true;
try {
    config();session_boot();
    if(isset($_SESSION['uid'])){header('Location: /');exit;}
    if($_SERVER['REQUEST_METHOD']==='POST') {
        csrf();$email=strtolower(trim((string)($_POST['email']??'')));$password=(string)($_POST['password']??'');
        $ip=hash('sha256',$_SERVER['REMOTE_ADDR']??'unknown');
        // MySQL advisory lock keeps the per-IP attempt counter accurate during concurrent requests.
        $locked=sql('SELECT GET_LOCK(?,3) AS acquired',['tn20_'.substr($ip,0,50)])->fetch();
        if((int)$locked['acquired']!==1)throw new RuntimeException('Vui lòng thử lại sau.',429);
        try {
            sql('DELETE FROM login_attempts WHERE created_at < DATE_SUB(NOW(), INTERVAL 1 DAY)');
            $n=(int)sql('SELECT COUNT(*) FROM login_attempts WHERE ip_hash=? AND created_at>DATE_SUB(NOW(),INTERVAL 15 MINUTE)',[$ip])->fetchColumn();
            if($n>=10)throw new RuntimeException('Đã thử quá nhiều lần. Hãy đợi 15 phút.',429);
            $u=sql('SELECT * FROM users WHERE email=?',[$email])->fetch();
            $valid=$u&&strlen($password)<=72&&password_verify($password,$u['password_hash']);
            if(!$u)password_verify($password,'$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2uheWG/igi.');
            if(!$valid){sql('INSERT INTO login_attempts(ip_hash,created_at) VALUES(?,?)',[$ip,now()]);throw new RuntimeException('Email hoặc mật khẩu không đúng.',401);}
            session_regenerate_id(true);$_SESSION['uid']=$u['id'];$_SESSION['started']=time();$_SESSION['last']=time();$_SESSION['csrf']=bin2hex(random_bytes(32));
            if(password_needs_rehash($u['password_hash'],PASSWORD_DEFAULT))sql('UPDATE users SET password_hash=? WHERE id=?',[password_hash($password,PASSWORD_DEFAULT),$u['id']]);
        }finally{sql('SELECT RELEASE_LOCK(?)',['tn20_'.substr($ip,0,50)]);}
        header('Location: /');exit;
    }
}catch(Throwable $e){$error=($e instanceof RuntimeException&&!$e instanceof PDOException)?$e->getMessage():'Chưa kết nối được cơ sở dữ liệu. Hãy kiểm tra cấu hình và cài đặt.';if($e->getCode()===503)$ready=false;}
function h(string $v):string{return htmlspecialchars($v,ENT_QUOTES,'UTF-8');}
?><!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><title>Đăng nhập · TN20</title><link rel="stylesheet" href="/assets/auth.css"><link rel="stylesheet" href="/assets/typography.css"><link rel="stylesheet" href="/assets/chat-style.css"></head><body><main class="auth-shell"><section class="auth-story"><a class="brand" href="/">TN<span>20</span><i>WORKSPACE</i></a><div><span class="kicker">CÔNG TY TNHH TN20</span><h1>Mỗi hợp đồng.<br>Mọi khoản thu.<br><em>Trong tầm tay.</em></h1><p>Một không gian làm việc tập trung cho hợp đồng, hóa đơn và công nợ của doanh nghiệp.</p><div class="story-stats"><div><b>01</b><span>Nơi lưu hồ sơ</span></div><div><b>03</b><span>Tài khoản riêng</span></div><div><b>24/7</b><span>Sẵn sàng tra cứu</span></div></div></div><small>Đơn giản trong thao tác. Rõ ràng trong quản lý.</small></section><section class="auth-card"><span class="kicker">CHÀO MỪNG TRỞ LẠI</span><h2>Đăng nhập TN20</h2><p>Tiếp tục công việc của bạn.</p><?php if($error):?><div class="auth-error" role="alert"><?=h($error)?></div><?php endif;?><form method="post"><input type="hidden" name="csrf" value="<?=h($_SESSION['csrf']??'')?>"><label>Email<input type="email" name="email" autocomplete="username" placeholder="ban@nghi.org" required maxlength="190" value="<?=h((string)($_POST['email']??''))?>"></label><label>Mật khẩu<input type="password" name="password" autocomplete="current-password" required maxlength="72" placeholder="Nhập mật khẩu của bạn"></label><button type="submit" <?=!$ready?'disabled':''?>>Đăng nhập</button></form><p class="auth-note">Tài khoản được cấp bởi quản trị viên TN20.<br>Quên mật khẩu? Liên hệ quản trị viên để được hỗ trợ.</p><div class="secure-note">Kết nối riêng tư · Phân quyền theo tài khoản</div></section></main></body></html>
