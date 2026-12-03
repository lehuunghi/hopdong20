<?php
declare(strict_types=1);
require dirname(__DIR__).'/app/bootstrap.php';
require dirname(__DIR__).'/app/domain.php';
require dirname(__DIR__).'/app/r2.php';
security_headers();
try {
    $u=user();$path=trim((string)($_GET['path']??''),'/');$method=$_SERVER['REQUEST_METHOD'];
    if(!in_array($method,['GET','POST','PUT'],true))throw new RuntimeException('Phương thức không hỗ trợ.',404);
    if($method!=='GET'){csrf();admin($u);}
    if($path==='me'&&$method==='GET')respond(['email'=>$u['email'],'role'=>$u['role'],'csrf'=>$_SESSION['csrf']]);
    if($path==='data'&&$method==='GET') {
        $all=[];db()->beginTransaction();
        try{foreach(['contracts','invoices','payments','files','bank_accounts','bank_transactions','bank_files','milestones','customers'] as $table){$all[$table]=sql("SELECT * FROM $table ORDER BY created_at DESC,id DESC")->fetchAll();foreach($all[$table] as &$row)foreach(['amount','size','opening_balance'] as $n)if(isset($row[$n]))$row[$n]=(int)$row[$n];unset($row);}db()->commit();}catch(Throwable $e){db()->rollBack();throw $e;}
        respond($all);
    }
    if($path==='audit'&&$method==='GET'){admin($u);respond(sql('SELECT * FROM audit ORDER BY created_at DESC,id DESC LIMIT 200')->fetchAll());}
    if($path==='backup'&&$method==='GET') {
        admin($u);$out=['version'=>2,'company'=>'CÔNG TY TNHH TN20','exported_at'=>date(DATE_ATOM),'note'=>'Không chứa nội dung tệp R2. Tải bucket riêng để sao lưu đầy đủ.'];
        $out['version']=4;
        db()->beginTransaction();try{foreach(['contracts','invoices','payments','files','bank_accounts','bank_transactions','bank_files','milestones','customers','audit'] as $table)$out[$table]=sql("SELECT * FROM $table")->fetchAll();db()->commit();}catch(Throwable $e){db()->rollBack();throw $e;}respond($out);
    }
    if(preg_match('~^(contracts|invoices|payments|bank_accounts|bank_transactions|milestones|customers)(?:/([a-f0-9]{32}))?$~D',$path,$match)&&in_array($method,['POST','PUT'],true)) {
        $table=$match[1];$old=$match[2]??null;
        if(($method==='PUT')!==($old!==null))throw new RuntimeException('Đường dẫn không hợp lệ.',400);
        $raw=file_get_contents('php://input',false,null,0,20001);
        if(strlen($raw)>20000)throw new RuntimeException('Dữ liệu quá lớn.',413);
        $body=json_decode($raw,true,32,JSON_THROW_ON_ERROR);if(!is_array($body))throw new RuntimeException('Dữ liệu không hợp lệ.',400);
        $b=validate_record($table,$body);$id=$old??uid();$time=now();
        transaction(function()use($table,$old,$id,$b,$time,$u){
            // Serialize writes to prevent reassignment/direction races across sessions.
            sql('SELECT id FROM app_state WHERE id=1 FOR UPDATE');
            if($old){$prev=sql("SELECT * FROM $table WHERE id=? FOR UPDATE",[$id])->fetch();if(!$prev)throw new RuntimeException('Không tìm thấy hồ sơ.',404);}
            if($table==='contracts'&&$old&&$prev['direction']!==$b['direction']&&sql('SELECT id FROM invoices WHERE contract_id=? LIMIT 1',[$id])->fetch())throw new RuntimeException('Không đổi loại thu/chi khi đã có hóa đơn.',400);
            if($table==='contracts'&&$old&&$prev['direction']!==$b['direction']&&sql('SELECT id FROM bank_transactions WHERE contract_id=? LIMIT 1',[$id])->fetch())throw new RuntimeException('Không đổi chiều thu/chi khi đã có giao dịch ngân hàng liên quan.',400);
            if($table==='bank_accounts'&&$old&&sql('SELECT id FROM bank_transactions WHERE (account_id=? OR counter_account_id=?) AND transaction_date<? LIMIT 1',[$id,$id,$b['opening_date']])->fetch())throw new RuntimeException('Ngày đầu kỳ không được sau ngày giao dịch đã có.',400);
            if($table==='bank_transactions') {
                foreach(json_decode($b['allocations_json'],true) as $allocation){
                    $project=sql('SELECT direction FROM contracts WHERE id=?',[$allocation['contract_id']])->fetch();
                    if(!$project)throw new RuntimeException('Hợp đồng phân bổ không tồn tại.',400);
                    if($allocation['purpose']==='expense'&&$b['direction']!=='out')throw new RuntimeException('Chi phí hợp đồng phải là tiền ra.',400);
                    if($allocation['purpose']==='settlement'&&$b['direction']!==($project['direction']==='receivable'?'in':'out'))throw new RuntimeException('Chiều thanh toán không khớp hợp đồng.',400);
                }
                foreach(array_filter([$b['account_id'],$b['counter_account_id']]) as $account){
                    $a=sql('SELECT opening_date FROM bank_accounts WHERE id=?',[$account])->fetch();
                    if(!$a)throw new RuntimeException('Tài khoản ngân hàng không tồn tại.',400);
                    if($b['transaction_date']<$a['opening_date'])throw new RuntimeException('Ngày giao dịch phải từ ngày đầu kỳ của cả hai tài khoản trở đi.',400);
                }
                if($b['payment_id']) {
                    $p=sql('SELECT p.*,c.direction,i.contract_id FROM payments p JOIN invoices i ON i.id=p.invoice_id JOIN contracts c ON c.id=i.contract_id WHERE p.id=?',[$b['payment_id']])->fetch();
                    if(!$p)throw new RuntimeException('Khoản thanh toán hóa đơn không tồn tại.',400);
                    check_payment_match($b,$p,$p['direction']);
                    if($b['contract_id']&&$b['contract_id']!==$p['contract_id'])throw new RuntimeException('Khoản thanh toán không thuộc hợp đồng đã chọn.',400);
                    $b['contract_id']=$p['contract_id'];
                    if(sql('SELECT id FROM bank_transactions WHERE payment_id=? AND id<>?',[$b['payment_id'],$id])->fetch())throw new RuntimeException('Khoản thanh toán này đã liên kết một giao dịch ngân hàng.',409);
                }
                if($b['contract_id']){
                    $c=sql('SELECT direction FROM contracts WHERE id=?',[$b['contract_id']])->fetch();
                    if(!$c||$b['direction']!==($c['direction']==='receivable'?'in':'out'))throw new RuntimeException('Chiều thu/chi không khớp hợp đồng đã chọn.',400);
                }
            }
            if($table==='payments'&&$old) {
                $linked=sql('SELECT * FROM bank_transactions WHERE payment_id=?',[$id])->fetch();
                if($linked){$c=sql('SELECT c.direction,c.id FROM invoices i JOIN contracts c ON c.id=i.contract_id WHERE i.id=?',[$b['invoice_id']])->fetch();if(!$c)throw new RuntimeException('Hóa đơn không tồn tại.',400);if($linked['contract_id']!==$c['id'])throw new RuntimeException('Bỏ liên kết ngân hàng trước khi đổi sang hợp đồng khác.',400);check_payment_match($linked,$b,$c['direction']);}
            }
            if($table==='invoices'&&$old) {
                if($prev['contract_id']!==$b['contract_id']&&sql('SELECT id FROM files WHERE invoice_id=? LIMIT 1',[$id])->fetch())throw new RuntimeException('Hóa đơn đã có tài liệu trong hồ sơ. Không chuyển sang hợp đồng khác.',400);
                $direction=sql('SELECT direction FROM contracts WHERE id=?',[$b['contract_id']])->fetchColumn();
                $linked=sql('SELECT t.*,p.amount AS payment_amount,p.paid_date FROM bank_transactions t JOIN payments p ON p.id=t.payment_id WHERE p.invoice_id=?',[$id])->fetchAll();
                foreach($linked as $t){if($t['contract_id']!==$b['contract_id'])throw new RuntimeException('Bỏ liên kết ngân hàng trước khi đổi hợp đồng của hóa đơn.',400);check_payment_match($t,['amount'=>$t['payment_amount'],'paid_date'=>$t['paid_date']],(string)$direction);}
            }
            if($table==='contracts'&&$old&&$prev['direction']!==$b['direction']){
                foreach(sql('SELECT allocations_json FROM bank_transactions WHERE allocations_json IS NOT NULL')->fetchAll() as $row)foreach(json_decode($row['allocations_json'],true)?:[] as $allocation)if($allocation['contract_id']===$id)throw new RuntimeException('Không đổi chiều hợp đồng đã có phân bổ ngân hàng.',400);
            }
            if($table==='contracts'&&$b['customer_id']){$customer=sql('SELECT name FROM customers WHERE id=?',[$b['customer_id']])->fetch();if(!$customer)throw new RuntimeException('Khách hàng không tồn tại.',400);$b['partner']=$customer['name'];}
            $keys=array_keys($b);$values=array_values($b);
            if($old)sql("UPDATE $table SET ".implode(',',array_map(fn($k)=>"$k=?",$keys)).',updated_at=? WHERE id=?',[...$values,$time,$id]);
            else sql("INSERT INTO $table (id,".implode(',',$keys).',created_at,updated_at) VALUES ('.implode(',',array_fill(0,count($keys)+3,'?')).')',[$id,...$values,$time,$time]);
            audit($u,$old?'update':'create',$table,$id,['before'=>$old?$prev:null,'after'=>$b]);
        });respond(['id'=>$id],$old?200:201);
    }
    if(in_array($path,['files','bank-files'],true)&&$method==='POST') {
        $fileTable=$path==='bank-files'?'bank_files':'files';$ownerColumn=$path==='bank-files'?'transaction_id':'contract_id';
        $f=$_FILES['file']??null;$owner=(string)($_POST[$ownerColumn]??'');
        $category=(string)($_POST['category']??'other');$invoice=empty($_POST['invoice_id'])?null:(string)$_POST['invoice_id'];
        if(!in_array($category,['contract','handover','liquidation','vat','payment','other'],true))throw new RuntimeException('Nhóm tài liệu không hợp lệ.',400);
        if(!$f||$f['error']!==UPLOAD_ERR_OK||!is_uploaded_file($f['tmp_name']))throw new RuntimeException('Không tải được tệp. Kiểm tra giới hạn upload PHP.',400);
        $size=filesize($f['tmp_name']);if(!$size||$size>10000000)throw new RuntimeException('Tệp phải nhỏ hơn hoặc bằng 10 MB.',413);
        $mime=(new finfo(FILEINFO_MIME_TYPE))->file($f['tmp_name']);
        if(!in_array($mime,['application/pdf','image/jpeg','image/png','image/webp'],true))throw new RuntimeException('Chỉ nhận PDF, JPG, PNG hoặc WebP.',400);
        $id=uid();$name=mb_substr(basename(str_replace('\\','/',$f['name'])),0,200);
        transaction(function()use($id,$owner,$name,$size,$mime,$fileTable,$ownerColumn,$category,$invoice){
            $state=sql('SELECT storage_used FROM app_state WHERE id=1 FOR UPDATE')->fetch();
            if((int)$state['storage_used']+$size>(int)config()['max_storage_bytes'])throw new RuntimeException('Đã đạt giới hạn lưu trữ của ứng dụng.',413);
            sql("INSERT INTO $fileTable (id,$ownerColumn,name,size,mime,state,created_at) VALUES(?,?,?,?,?,'pending',?)",[$id,$owner,$name,$size,$mime,now()]);
            if($fileTable==='files'){
                if($invoice&&!sql('SELECT id FROM invoices WHERE id=? AND contract_id=?',[$invoice,$owner])->fetch())throw new RuntimeException('Hóa đơn không thuộc hợp đồng này.',400);
                sql('UPDATE files SET category=?,invoice_id=? WHERE id=?',[$category,$invoice,$id]);
            }
            sql('UPDATE app_state SET storage_used=storage_used+? WHERE id=1',[$size]);
        });
        try {
            r2_request('PUT',$id,file_get_contents($f['tmp_name']));
            transaction(function()use($id,$u,$name,$size,$fileTable){sql("UPDATE $fileTable SET state='ready' WHERE id=?",[$id]);audit($u,'upload',$fileTable,$id,['name'=>$name,'size'=>$size]);});
        } catch(Throwable $e) {
            // Keep reservation if R2 cleanup fails: never free quota while an orphan may remain.
            try{r2_request('DELETE',$id);transaction(function()use($id,$size,$fileTable){sql('SELECT id FROM app_state WHERE id=1 FOR UPDATE');sql("DELETE FROM $fileTable WHERE id=?",[$id]);sql('UPDATE app_state SET storage_used=storage_used-? WHERE id=1',[$size]);});}catch(Throwable $cleanup){error_log('TN20 upload pending requires reconciliation: '.$id);}
            throw $e;
        }
        respond(['id'=>$id],201);
    }
    if(preg_match('~^(files|bank-files)/([a-f0-9]{32})$~D',$path,$m)&&$method==='GET') {
        $fileTable=$m[1]==='bank-files'?'bank_files':'files';
        $f=sql("SELECT * FROM $fileTable WHERE id=? AND state='ready'",[$m[2]])->fetch();if(!$f)throw new RuntimeException('Không tìm thấy tệp.',404);
        session_write_close();
        r2_request('GET',$f['id'],'',function($stream)use($f){header('Content-Type: '.$f['mime']);header('Content-Disposition: attachment; filename="document"; filename*=UTF-8\'\''.rawurlencode($f['name']));fpassthru($stream);});exit;
    }
    throw new RuntimeException('Không tìm thấy chức năng.',404);
}catch(JsonException $e){respond(['error'=>'JSON không hợp lệ.'],400);}catch(Throwable $e){safe_error($e);}
