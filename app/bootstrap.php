<?php
declare(strict_types=1);
ini_set('display_errors', '0');
date_default_timezone_set('Asia/Ho_Chi_Minh');
function config(): array {
    static $config;
    if ($config === null) {
        $file = __DIR__.'/config.php';
        if (!is_file($file)) throw new RuntimeException('Chưa có app/config.php. Xem hướng dẫn cài đặt.', 503);
        $config = require $file;
        $origin = parse_url($config['app_url'] ?? '');
        if (($origin['scheme'] ?? '') !== 'https' || empty($origin['host']) || !empty($origin['path'])) throw new RuntimeException('app_url phải là HTTPS, không có đường dẫn hoặc dấu / cuối.', 503);
    }
    return $config;
}
function db(): PDO {
    static $pdo;
    if (!$pdo) {
        $d=config()['db'];
        $pdo=new PDO("mysql:host={$d['host']};port={$d['port']};dbname={$d['name']};charset=utf8mb4",$d['user'],$d['password'],[
            PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES=>false, PDO::ATTR_STRINGIFY_FETCHES=>false,
        ]);
    }
    return $pdo;
}
function sql(string $query,array $values=[]): PDOStatement {$s=db()->prepare($query);$s->execute($values);return $s;}
function uid(): string {return bin2hex(random_bytes(16));}
function now(): string {return date('Y-m-d H:i:s');}
function session_boot(): void {
    if(session_status()===PHP_SESSION_ACTIVE)return;
    ini_set('session.use_strict_mode','1');ini_set('session.use_only_cookies','1');
    session_name('tn20_session');session_set_cookie_params(['lifetime'=>0,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Strict']);session_start();
    if(isset($_SESSION['last'])&&(time()-$_SESSION['last']>1800 || time()-($_SESSION['started']??0)>28800)) {$_SESSION=[];session_regenerate_id(true);}
    $_SESSION['started']??=time();$_SESSION['last']=time();$_SESSION['csrf']??=bin2hex(random_bytes(32));
}
function user(): array {
    session_boot();
    $u=isset($_SESSION['uid'])?sql('SELECT id,email,role FROM users WHERE id=?',[$_SESSION['uid']])->fetch():false;
    if(!$u)throw new RuntimeException('Vui lòng đăng nhập.',401);
    return $u;
}
function csrf(): void {
    session_boot();$token=$_SERVER['HTTP_X_CSRF_TOKEN']??($_POST['csrf']??'');
    if(!is_string($token)||!hash_equals($_SESSION['csrf'],$token))throw new RuntimeException('Phiên thao tác hết hạn. Vui lòng tải lại trang.',403);
    if(isset($_SERVER['HTTP_ORIGIN'])&&rtrim($_SERVER['HTTP_ORIGIN'],'/')!==config()['app_url'])throw new RuntimeException('Nguồn yêu cầu không hợp lệ.',403);
}
function admin(array $u):void {if($u['role']!=='admin')throw new RuntimeException('Chỉ quản trị viên được chỉnh sửa.',403);}
function security_headers():void {
    header('Cache-Control: no-store');header('X-Content-Type-Options: nosniff');header('X-Frame-Options: DENY');header('Referrer-Policy: same-origin');
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; connect-src 'self'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
}
function respond(mixed $body,int $status=200):never {http_response_code($status);header('Content-Type: application/json; charset=utf-8');echo json_encode($body,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR);exit;}
function audit(array $u,string $action,string $entity,string $id,array $detail):void {
    sql('INSERT INTO audit VALUES(?,?,?,?,?,?,?)',[uid(),$u['email'],$action,$entity,$id,json_encode($detail,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR),now()]);
}
function transaction(callable $fn):mixed {db()->beginTransaction();try{$r=$fn();db()->commit();return $r;}catch(Throwable $e){if(db()->inTransaction())db()->rollBack();throw $e;}}
function safe_error(Throwable $e):never {
    $status=$e instanceof RuntimeException && in_array($e->getCode(),[400,401,403,404,409,413,429,503],true)?$e->getCode():500;
    if($e instanceof PDOException && ($e->errorInfo[0]??'')==='23000')respond(['error'=>'Mã bị trùng hoặc hồ sơ liên kết không hợp lệ.'],409);
    if($status===500)error_log('TN20: '.get_class($e).' '.$e->getMessage());
    respond(['error'=>$status===500?'Không xử lý được. Hãy kiểm tra cấu hình máy chủ hoặc thử lại.':$e->getMessage()],$status);
}
