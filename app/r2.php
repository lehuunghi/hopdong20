<?php
declare(strict_types=1);
// S3 Signature V4, fixed R2 endpoint, no public bucket URLs or browser credentials.
function r2_signature(string $method,string $host,string $path,string $bodyHash,string $time,string $keyId,string $secret):array {
    $day=substr($time,0,8);$scope=$day.'/auto/s3/aws4_request';
    $headers="host:$host\nx-amz-content-sha256:$bodyHash\nx-amz-date:$time\n";
    $signed='host;x-amz-content-sha256;x-amz-date';
    $canonical=$method."\n".$path."\n\n".$headers."\n".$signed."\n".$bodyHash;
    $toSign="AWS4-HMAC-SHA256\n$time\n$scope\n".hash('sha256',$canonical);
    $k=hash_hmac('sha256',$day,'AWS4'.$secret,true);
    foreach(['auto','s3','aws4_request'] as $part)$k=hash_hmac('sha256',$part,$k,true);
    $sig=hash_hmac('sha256',$toSign,$k);
    return ['Host: '.$host,'x-amz-content-sha256: '.$bodyHash,'x-amz-date: '.$time,'Authorization: AWS4-HMAC-SHA256 Credential='.$keyId.'/'.$scope.', SignedHeaders='.$signed.', Signature='.$sig];
}
function r2_request(string $method,string $id,string $body='',?callable $write=null):string {
    $c=config()['r2'];
    if(!preg_match('/^[a-f0-9]{32}$/D',$c['account_id'])||!preg_match('/^[a-z0-9][a-z0-9.-]{1,61}[a-z0-9]$/D',$c['bucket'])||$c['access_key_id']==='CHANGE_ME'||$c['secret_access_key']==='CHANGE_ME')throw new RuntimeException('Chưa cấu hình kết nối R2.',503);
    if(!preg_match('/^[a-f0-9]{32}$/D',$id))throw new RuntimeException('Mã tệp không hợp lệ.',400);
    $host=$c['account_id'].'.r2.cloudflarestorage.com';$path='/'.rawurlencode($c['bucket']).'/'.$id;
    $headers=r2_signature($method,$host,$path,hash('sha256',$body),gmdate('Ymd\THis\Z'),$c['access_key_id'],$c['secret_access_key']);
    $ch=curl_init('https://'.$host.$path);
    curl_setopt_array($ch,[CURLOPT_CUSTOMREQUEST=>$method,CURLOPT_HTTPHEADER=>$headers,CURLOPT_RETURNTRANSFER=>true,CURLOPT_CONNECTTIMEOUT=>10,CURLOPT_TIMEOUT=>90,CURLOPT_FOLLOWLOCATION=>false,CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS]);
    if($method==='PUT')curl_setopt($ch,CURLOPT_POSTFIELDS,$body);
    $temp=null;
    if($write){$temp=tmpfile();if(!$temp)throw new RuntimeException('Không tạo được tệp tạm.',503);curl_setopt($ch,CURLOPT_RETURNTRANSFER,false);curl_setopt($ch,CURLOPT_FILE,$temp);}
    $response=curl_exec($ch);$code=(int)curl_getinfo($ch,CURLINFO_RESPONSE_CODE);$error=curl_error($ch);curl_close($ch);
    if($response===false||$code<200||$code>=300){if($temp)fclose($temp);error_log('TN20 R2 status '.$code.' transport '.$error);throw new RuntimeException('Không kết nối được kho tài liệu R2. Vui lòng thử lại hoặc kiểm tra khóa.',503);}
    if($temp){rewind($temp);try{$write($temp);}finally{fclose($temp);}return '';}
    return (string)$response;
}
