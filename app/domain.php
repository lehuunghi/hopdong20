<?php
declare(strict_types=1);
function strval_checked(mixed $v,int $max=200,bool $required=true):string {
    if(!is_string($v)||mb_strlen($v)>$max||($required&&trim($v)===''))throw new RuntimeException('Thông tin thiếu hoặc quá dài.',400);return trim($v);
}
function money(mixed $v,bool $positive=false):int {
    if(!is_int($v)||$v<($positive?1:0)||$v>100000000000000)throw new RuntimeException('Số tiền phải là số nguyên VNĐ hợp lệ.',400);return $v;
}
function date_checked(mixed $v,bool $required=false):?string {
    if(($v===''||$v===null)&&!$required)return null;
    if(!is_string($v)||!preg_match('/^\d{4}-\d{2}-\d{2}$/D',$v))throw new RuntimeException('Ngày không hợp lệ.',400);
    [$y,$m,$d]=array_map('intval',explode('-',$v));
    if($y<1000||!checkdate($m,$d,$y))throw new RuntimeException('Ngày không hợp lệ.',400);return $v;
}
function validate_record(string $type,array $b):array {
    $note=strval_checked($b['note']??'',4000,false);
    if($type==='customers'){
        if(!in_array($b['kind']??'',['company','person'],true))throw new RuntimeException('Loại khách hàng không hợp lệ.',400);
        $email=strval_checked($b['email']??'',200,false);if($email!==''&&!filter_var($email,FILTER_VALIDATE_EMAIL))throw new RuntimeException('Email khách hàng không hợp lệ.',400);
        return ['code'=>strval_checked($b['code']??null,80),'name'=>strval_checked($b['name']??null),'kind'=>$b['kind'],'tax_code'=>strval_checked($b['tax_code']??'',80,false),'contact_name'=>strval_checked($b['contact_name']??'',200,false),'phone'=>strval_checked($b['phone']??'',80,false),'email'=>$email,'address'=>strval_checked($b['address']??'',2000,false),'note'=>$note];
    }
    if($type==='milestones'){
        $at=$b['event_at']??'';
        if(!is_string($at)||!preg_match('/^(\d{4}-\d{2}-\d{2})[T ](\d{2}):(\d{2})(?::(\d{2}))?$/D',$at,$m))throw new RuntimeException('Chọn ngày và giờ hợp lệ cho cột mốc.',400);
        date_checked($m[1],true);
        if((int)$m[2]>23||(int)$m[3]>59||(int)($m[4]??'0')>59)throw new RuntimeException('Giờ không hợp lệ.',400);
        if(!in_array($b['status']??'',['planned','done','cancelled'],true))throw new RuntimeException('Trạng thái cột mốc không hợp lệ.',400);
        return ['contract_id'=>strval_checked($b['contract_id']??null,32),'title'=>strval_checked($b['title']??null),'event_at'=>$m[1].' '.$m[2].':'.$m[3].':'.($m[4]??'00'),'status'=>$b['status'],'note'=>$note];
    }
    if($type==='bank_accounts') {
        $opening=$b['opening_balance']??null;
        if(!is_int($opening)||abs($opening)>100000000000000)throw new RuntimeException('Số dư đầu kỳ phải là số nguyên VNĐ trong giới hạn.',400);
        $d=date_checked($b['opening_date']??null,true);
        if($d>date('Y-m-d'))throw new RuntimeException('Ngày đầu kỳ không được ở tương lai.',400);
        return ['name'=>strval_checked($b['name']??null),'bank_name'=>strval_checked($b['bank_name']??null),'account_number'=>strval_checked($b['account_number']??null,80),'holder'=>strval_checked($b['holder']??null),'opening_balance'=>$opening,'opening_date'=>$d,'note'=>$note];
    }
    if($type==='bank_transactions') {
        if(!in_array($b['direction']??'',['in','out','transfer'],true))throw new RuntimeException('Loại giao dịch ngân hàng không hợp lệ.',400);
        $d=date_checked($b['transaction_date']??null,true);
        if($d>date('Y-m-d'))throw new RuntimeException('Chỉ ghi giao dịch đã phát sinh, không nhập ngày tương lai.',400);
        $time=$b['transaction_time']??null;
        if($time==='')$time=null;
        if($time!==null&&(!is_string($time)||!preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9](?::[0-5][0-9])?$/D',$time)))throw new RuntimeException('Giờ giao dịch không hợp lệ.',400);
        $allocations=$b['allocations']??[];
        if(!is_array($allocations)||count($allocations)>50)throw new RuntimeException('Phân bổ không hợp lệ.',400);
        $total=0;$seen=[];
        foreach($allocations as &$a){
            if(!is_array($a)||!in_array($a['purpose']??'',['settlement','expense'],true))throw new RuntimeException('Loại phân bổ không hợp lệ.',400);
            $a=['contract_id'=>strval_checked($a['contract_id']??null,32),'amount'=>money($a['amount']??null,true),'purpose'=>$a['purpose']];
            $key=$a['contract_id'].'/'.$a['purpose'];if(isset($seen[$key]))throw new RuntimeException('Không lặp hợp đồng và loại phân bổ.',400);$seen[$key]=true;$total+=$a['amount'];
        }unset($a);
        if($total>money($b['amount']??null,true))throw new RuntimeException('Tổng phân bổ không được vượt số tiền giao dịch.',400);
        if($allocations&&(($b['direction']==='transfer')||!empty($b['payment_id'])||!empty($b['contract_id'])))throw new RuntimeException('Khi phân bổ nhiều hợp đồng, bỏ liên kết hợp đồng/thanh toán cũ. Chuyển nội bộ không phân bổ.',400);
        $target=empty($b['counter_account_id'])?null:strval_checked($b['counter_account_id'],32);
        $payment=empty($b['payment_id'])?null:strval_checked($b['payment_id'],32);
        $contract=empty($b['contract_id'])?null:strval_checked($b['contract_id'],32);
        $account=strval_checked($b['account_id']??null,32);
        if($b['direction']==='transfer'&&(!$target||$target===$account||$payment||$contract))throw new RuntimeException('Chuyển nội bộ cần hai tài khoản khác nhau và không gắn hợp đồng hoặc thanh toán hóa đơn.',400);
        if($b['direction']!=='transfer'&&$target)throw new RuntimeException('Chỉ chuyển nội bộ mới chọn tài khoản nhận.',400);
        return ['account_id'=>$account,'counter_account_id'=>$target,'direction'=>$b['direction'],'amount'=>money($b['amount']??null,true),'transaction_date'=>$d,'category'=>strval_checked($b['category']??null,100),'counterparty'=>strval_checked($b['counterparty']??'',200,false),'reference'=>strval_checked($b['reference']??'',200,false),'note'=>$note,'payment_id'=>$payment,'contract_id'=>$contract,'transaction_time'=>$time,'allocations_json'=>json_encode($allocations,JSON_UNESCAPED_UNICODE|JSON_THROW_ON_ERROR)];
    }
    if($type==='contracts') {
        if(!in_array($b['direction']??'',['receivable','payable'],true)||!in_array($b['status']??'',['draft','active','completed','terminated'],true))throw new RuntimeException('Loại hoặc trạng thái không hợp lệ.',400);
        $r=['customer_id'=>empty($b['customer_id'])?null:strval_checked($b['customer_id'],32),'code'=>strval_checked($b['code']??null,80),'title'=>strval_checked($b['title']??null),'partner'=>strval_checked($b['partner']??null),'direction'=>$b['direction'],'amount'=>money($b['amount']??null),'signed_date'=>date_checked($b['signed_date']??null,true),'end_date'=>date_checked($b['end_date']??null),'planned_date'=>date_checked($b['planned_date']??null),'completed_date'=>date_checked($b['completed_date']??null),'status'=>$b['status'],'note'=>$note];
        if($r['end_date']&&$r['end_date']<$r['signed_date'])throw new RuntimeException('Ngày kết thúc phải từ ngày ký trở đi.',400);
        return $r;
    }
    if($type==='invoices') {
        $r=['code'=>strval_checked($b['code']??null,80),'contract_id'=>strval_checked($b['contract_id']??null,32),'amount'=>money($b['amount']??null),'issued_date'=>date_checked($b['issued_date']??null,true),'due_date'=>date_checked($b['due_date']??null,true),'note'=>$note];
        if($r['due_date']<$r['issued_date'])throw new RuntimeException('Hạn thanh toán phải từ ngày hóa đơn trở đi.',400);return $r;
    }
    if($type==='payments')return ['invoice_id'=>strval_checked($b['invoice_id']??null,32),'amount'=>money($b['amount']??null,true),'paid_date'=>date_checked($b['paid_date']??null,true),'reference'=>strval_checked($b['reference']??'',200,false),'note'=>$note];
    throw new RuntimeException('Loại hồ sơ không hợp lệ.',400);
}
function check_payment_match(array $transaction,array $payment,string $contractDirection):void {
    $direction=$contractDirection==='receivable'?'in':'out';
    if($transaction['direction']!==$direction||(int)$transaction['amount']!==(int)$payment['amount']||$transaction['transaction_date']!==$payment['paid_date'])throw new RuntimeException('Giao dịch và thanh toán hóa đơn phải trùng số tiền, ngày và chiều thu/chi. Sửa hoặc bỏ liên kết giao dịch trước.',400);
}
