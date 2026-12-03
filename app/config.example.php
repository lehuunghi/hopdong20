<?php
declare(strict_types=1);
return [
    'app_url' => 'https://hopdong.20.com.vn',
    'db' => ['host' => 'localhost', 'port' => 3306, 'name' => 'uzbgjul_tn20hopdong', 'user' => 'uzbgjul_tn20hopdong', 'password' => 'CHANGE_ME'],
    // Tự tạo chuỗi ngẫu nhiên ít nhất 32 ký tự; xóa token sau khi cài xong.
    'setup_token' => 'CHANGE_ME',
    'r2' => [
        'account_id' => 'CHANGE_ME',
        'bucket' => 'tn20-files',
        'access_key_id' => 'CHANGE_ME',
        'secret_access_key' => 'CHANGE_ME',
    ],
    'max_storage_bytes' => 8000000000,
];
