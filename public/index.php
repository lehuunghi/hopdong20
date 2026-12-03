<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/bootstrap.php';
security_headers();
try {user();readfile(__DIR__.'/index.html');}catch(Throwable $e){if($e->getCode()===401){header('Location: /login.php');exit;}http_response_code(503);echo 'TN20 chưa sẵn sàng. Vui lòng cấu hình app/config.php và chạy install.php theo hướng dẫn.';}
