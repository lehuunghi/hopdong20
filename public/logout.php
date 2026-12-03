<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/bootstrap.php';security_headers();
try{session_boot();if($_SERVER['REQUEST_METHOD']!=='POST')throw new RuntimeException('Đăng xuất cần thao tác POST.',400);csrf();$_SESSION=[];setcookie(session_name(),'', ['expires'=>time()-3600,'path'=>'/','secure'=>true,'httponly'=>true,'samesite'=>'Strict']);session_destroy();respond(['ok'=>true]);}catch(Throwable $e){safe_error($e);}
