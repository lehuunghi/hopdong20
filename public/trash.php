<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/bootstrap.php';security_headers();try{$u=user();admin($u);respond(sql('SELECT id,entity,entity_id,deleted_by,deleted_at FROM trash WHERE restored_at IS NULL ORDER BY deleted_at DESC LIMIT 200')->fetchAll());}catch(Throwable $e){safe_error($e);}
