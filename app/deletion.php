<?php
declare(strict_types=1);
function deletion_types():array{return ['customers','contracts','invoices','payments','bank_accounts','bank_transactions','milestones','files','bank_files'];}
function deletion_preview(string $type,string $id):array{
 if(!in_array($type,deletion_types(),true))throw new RuntimeException('Loại hồ sơ không hỗ trợ xóa.',400);
 $row=sql("SELECT * FROM $type WHERE id=?",[$id])->fetch();if(!$row)throw new RuntimeException('Hồ sơ không tồn tại.',404);
 $dependencies=[];
 $relations=[
 'customers'=>[['contracts','customer_id','Hợp đồng']],
 'contracts'=>[['invoices','contract_id','Hóa đơn'],['files','contract_id','Tài liệu'],['bank_transactions','contract_id','Giao dịch ngân hàng'],['milestones','contract_id','Cột mốc']],
 'invoices'=>[['payments','invoice_id','Thanh toán'],['files','invoice_id','Tài liệu hóa đơn']],
 'payments'=>[['bank_transactions','payment_id','Giao dịch ngân hàng']],
 'bank_accounts'=>[['bank_transactions','account_id','Giao dịch nguồn'],['bank_transactions','counter_account_id','Giao dịch nhận nội bộ']],
 'bank_transactions'=>[['bank_files','transaction_id','Chứng từ ngân hàng']],
 ];
 foreach($relations[$type]??[] as [$table,$column,$label]){$n=(int)sql("SELECT COUNT(*) FROM $table WHERE $column=?",[$id])->fetchColumn();if($n)$dependencies[]=['label'=>$label,'count'=>$n];}
 if($type==='contracts'){
  $n=0;foreach(sql('SELECT allocations_json FROM bank_transactions WHERE allocations_json IS NOT NULL')->fetchAll() as $t)foreach(json_decode($t['allocations_json'],true)?:[] as $a)if($a['contract_id']===$id){$n++;break;}
  if($n)$dependencies[]=['label'=>'Giao dịch phân bổ hợp đồng','count'=>$n];
 }
 $impact='Không tự xóa các hồ sơ liên quan.';
 if($type==='bank_transactions')$impact='Xóa giao dịch sẽ tính lại số dư ngân hàng, phần phân bổ và tiền thực nhận/chi của hợp đồng. Khoản thanh toán hóa đơn cũ liên kết vẫn được giữ.';
 if($type==='payments')$impact='Xóa khoản thanh toán sẽ làm tăng số tiền còn thiếu của hóa đơn và hợp đồng.';
 if($type==='bank_accounts')$impact='Số dư đầu kỳ của tài khoản sẽ không còn trong tổng quỹ.';
 if(in_array($type,['files','bank_files'],true))$impact='Ẩn tệp khỏi hồ sơ. Nội dung R2 được giữ để khôi phục, vẫn chiếm dung lượng.';
 return ['type'=>$type,'id'=>$id,'label'=>$row['title']??$row['name']??$row['code']??$row['category']??$row['reference']??$id,'dependencies'=>$dependencies,'allowed'=>!$dependencies,'impact'=>$impact,'fingerprint'=>hash('sha256',json_encode($row,JSON_THROW_ON_ERROR))];
}

function finance_context():string{
 $context=[];foreach(['contracts','invoices','payments','bank_accounts','bank_transactions'] as $table)$context[$table]=sql("SELECT * FROM $table ORDER BY id")->fetchAll();return hash('sha256',json_encode($context,JSON_THROW_ON_ERROR));
}
