export const money = (v,positive=false) => {
 if (!Number.isSafeInteger(v) || v < (positive?1:0) || v > 100000000000000) throw new Error('Số tiền phải là số nguyên VNĐ hợp lệ (tối đa 100 nghìn tỷ).');
 return v;
};
export function date(v,required=false) {
 if (!v && !required) return null;
 if (typeof v!=='string' || !/^\d{4}-\d{2}-\d{2}$/.test(v) || !Number.isFinite(Date.parse(v)) || new Date(v).toISOString().slice(0,10)!==v) throw new Error('Ngày không hợp lệ.');
 return v;
}
export function text(v,max=200,required=true) {
 if(typeof v!=='string' || v.length>max || (required&&!v.trim())) throw new Error('Thông tin thiếu hoặc quá dài.');
 return v.trim();
}
export function validate(table,b) {
 if(table==='contracts') {
  if(!['receivable','payable'].includes(b.direction)||!['draft','active','completed','terminated'].includes(b.status)) throw new Error('Loại hoặc trạng thái không hợp lệ.');
  const r={code:text(b.code,80),title:text(b.title),partner:text(b.partner),direction:b.direction,amount:money(b.amount),signed_date:date(b.signed_date,true),end_date:date(b.end_date),planned_date:date(b.planned_date),completed_date:date(b.completed_date),status:b.status,note:text(b.note||'',4000,false)};
  if(r.end_date&&r.end_date<r.signed_date) throw new Error('Ngày kết thúc phải từ ngày ký trở đi.');
  return r;
 }
 if(table==='invoices') return {code:text(b.code,80),contract_id:text(b.contract_id,80),amount:money(b.amount),issued_date:date(b.issued_date,true),due_date:date(b.due_date,true),note:text(b.note||'',4000,false)};
 if(table==='payments') return {invoice_id:text(b.invoice_id,80),amount:money(b.amount,true),paid_date:date(b.paid_date,true),reference:text(b.reference||'',200,false),note:text(b.note||'',4000,false)};
 throw new Error('Không hỗ trợ loại dữ liệu.');
}
export function balance(invoice,payments) {return invoice.amount-payments.filter(p=>p.invoice_id===invoice.id).reduce((s,p)=>s+p.amount,0);}
