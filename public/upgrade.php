<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/bootstrap.php';security_headers();$message='';
require dirname(__DIR__).'/app/migrate.php';
try{
    $u=user();admin($u);
    if($_SERVER['REQUEST_METHOD']==='POST'){
        csrf();migrate_bank_and_project();
        audit($u,'upgrade','schema',str_repeat('0',32),['migration'=>'002-bank']);
        $message='Đã nâng cấp hồ sơ hợp đồng, sổ ngân hàng và dòng thời gian. Bạn có thể xóa upgrade.php khỏi hosting.';
    }
}catch(Throwable $e){if($e->getCode()===401){header('Location: /login.php');exit;}error_log('TN20 upgrade: '.$e->getMessage());http_response_code(403);exit('Chỉ quản trị viên đăng nhập mới được nâng cấp. Nếu gặp lỗi, xem PHP error log và hướng dẫn.');}
?><!doctype html><html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Nâng cấp sổ ngân hàng TN20</title><link rel="stylesheet" href="/assets/auth.css"></head><body class="setup-body"><main class="auth-card setup-card"><h2>Sổ ngân hàng TN20</h2><?php if($message):?><p><?=htmlspecialchars($message,ENT_QUOTES,'UTF-8')?></p><a href="/" class="button">Về phần mềm</a><?php else:?><p>Sao lưu MySQL trước khi nâng cấp. Thao tác này chỉ tạo ba bảng mới, giữ nguyên hồ sơ đang có.</p><form method="post"><input type="hidden" name="csrf" value="<?=htmlspecialchars($_SESSION['csrf'],ENT_QUOTES,'UTF-8')?>"><button>Nâng cấp cơ sở dữ liệu</button></form><?php endif;?></main></body></html>
