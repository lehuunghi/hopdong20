<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/bootstrap.php';require dirname(__DIR__).'/app/deletion.php';security_headers();
try{
 $u=user();admin($u);
 if($_SERVER['REQUEST_METHOD']==='GET')respond(deletion_preview((string)($_GET['type']??''),(string)($_GET['id']??'')));
 if($_SERVER['REQUEST_METHOD']!=='POST')throw new RuntimeException('Phương thức không hợp lệ.',400);csrf();
 $raw=file_get_contents('php://input',false,null,0,5000);$b=json_decode($raw,true,16,JSON_THROW_ON_ERROR);
 if(($b['action']??'')==='restore'){
  transaction(function()use($b,$u){sql('SELECT id FROM app_state WHERE id=1 FOR UPDATE');$trash=sql('SELECT * FROM trash WHERE id=? FOR UPDATE',[$b['id']??''])->fetch();if(!$trash||$trash['restored_at'])throw new RuntimeException('Bản ghi không thể khôi phục.',400);$type=$trash['entity'];if(!in_array($type,deletion_types(),true))throw new RuntimeException('Loại không hợp lệ.',400);if(in_array($type,['contracts','invoices','payments','bank_accounts','bank_transactions'],true)&&(!$trash['context_hash']||!hash_equals($trash['context_hash'],finance_context())))throw new RuntimeException('Dữ liệu tài chính đã thay đổi kể từ lúc xóa. Cần đối soát kỹ thuật trước khi khôi phục, không tự khôi phục.',409);$row=json_decode($trash['payload'],true,32,JSON_THROW_ON_ERROR);$keys=array_keys($row);foreach($keys as $key)if(!preg_match('/^[a-z_]+$/D',$key))throw new RuntimeException('Cấu trúc không hợp lệ.',400);sql("INSERT INTO $type (`".implode('`,`',$keys).'`) VALUES ('.implode(',',array_fill(0,count($keys),'?')).')',array_values($row));sql('UPDATE trash SET restored_at=? WHERE id=?',[now(),$trash['id']]);audit($u,'restore',$type,$row['id'],[]);});respond(['ok'=>true]);
 }
 if(($b['confirm']??'')!=='XÓA')throw new RuntimeException('Cần nhập XÓA để xác nhận.',400);
 transaction(function()use($b,$u){
  sql('SELECT id FROM app_state WHERE id=1 FOR UPDATE');$type=(string)($b['type']??'');$id=(string)($b['id']??'');$preview=deletion_preview($type,$id);
  if(!$preview['allowed'])throw new RuntimeException('Hồ sơ vẫn có liên kết. Xử lý liên kết trước khi xóa.',409);
  if(!hash_equals($preview['fingerprint'],(string)($b['fingerprint']??'')))throw new RuntimeException('Hồ sơ đã thay đổi. Hãy xem lại trước khi xóa.',409);
  $row=sql("SELECT * FROM $type WHERE id=? FOR UPDATE",[$id])->fetch();
  if(isset($row['state'])&&$row['state']==='pending')throw new RuntimeException('Tệp đang tải hoặc cần đối soát. Chưa thể xóa.',409);
  sql('INSERT INTO trash(id,entity,entity_id,payload,deleted_by,deleted_at) VALUES(?,?,?,?,?,?)',[uid(),$type,$id,json_encode($row,JSON_THROW_ON_ERROR),$u['email'],now()]);
  sql("DELETE FROM $type WHERE id=?",[$id]);sql('UPDATE trash SET context_hash=? WHERE entity=? AND entity_id=? AND restored_at IS NULL',[finance_context(),$type,$id]);audit($u,'trash',$type,$id,['impact'=>$preview['impact']]);
 });respond(['ok'=>true]);
}catch(Throwable $e){safe_error($e);}
