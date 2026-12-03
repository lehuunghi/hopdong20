export async function readJson(response){
 const text=await response.text();let value;
 try{value=JSON.parse(text);}catch{throw Error(response.status===404?'Không tìm thấy chức năng trên máy chủ (404). Kiểm tra đã tải đủ file PHP và đúng Document Root.':response.status===413?'Tệp vượt giới hạn tải lên của hosting.':'Máy chủ trả dữ liệu không đúng định dạng JSON (HTTP '+response.status+'). Kiểm tra phiên đăng nhập, cấu hình PHP và error log.');}
 if(!response.ok)throw Error(typeof value?.error==='string'?value.error:'Yêu cầu thất bại (HTTP '+response.status+').');
 return value;
}
