import test from 'node:test';import assert from 'node:assert/strict';
import {movement,accountBalance,ledger} from '../public/assets/bank.js';
import {projectFinancials,projectEvents} from '../public/assets/project.js';
const accounts=[{id:'a',opening_balance:120,opening_date:'2026-01-01'},{id:'b',opening_balance:30,opening_date:'2026-01-01'}];
const transactions=[{id:'1',account_id:'a',direction:'in',amount:50,transaction_date:'2026-01-02'},{id:'2',account_id:'a',direction:'out',amount:12,transaction_date:'2026-01-03'},{id:'3',account_id:'a',counter_account_id:'b',direction:'transfer',amount:20,transaction_date:'2026-01-04'}];
test('Bank balances reconcile and internal transfer does not inflate funds',()=>{
 assert.equal(accountBalance(accounts[0],transactions),138);assert.equal(accountBalance(accounts[1],transactions),50);
 assert.equal(accounts.reduce((s,a)=>s+accountBalance(a,transactions),0),188);
 assert.equal(movement(transactions[2]),0);assert.equal(movement(transactions[2],'a'),-20);assert.equal(movement(transactions[2],'b'),20);
});
test('Filtered ledger retains earlier balances; input order does not matter',()=>{
 const rows=ledger(accounts,[transactions[2],transactions[0],transactions[1]],'a');
 assert.deepEqual(rows.map(t=>t.running),[170,158,138]);
 assert.equal(rows.filter(t=>t.transaction_date>='2026-01-04')[0].running,138);
 assert.deepEqual(ledger(accounts,transactions).map(t=>t.running),[200,188,188]);
});
test('Opening balance of a later account is not included before its opening date',()=>{
 assert.equal(ledger([...accounts,{id:'c',opening_balance:999,opening_date:'2026-02-01'}],transactions)[0].running,200);
});
test('Project includes invoice payment once and also standalone advance',()=>{
 const c={id:'project',amount:125,direction:'receivable'},data={invoices:[{id:'i',contract_id:c.id,amount:125}],payments:[{id:'p',invoice_id:'i',amount:50}],bank_transactions:[{id:'t',contract_id:c.id,direction:'in',amount:50,payment_id:'p'},{id:'advance',contract_id:c.id,direction:'in',amount:10,payment_id:null}],files:[],bank_files:[],milestones:[]};
 const before=projectFinancials(c,data);assert.equal(before.paid,60);assert.equal(before.remaining,65);assert.equal(before.invoiced,125);
 data.payments.push({id:'p2',invoice_id:'i',amount:10});data.bank_transactions[1].payment_id='p2';assert.equal(projectFinancials(c,data).paid,60);
 data.bank_transactions.push({contract_id:'another',direction:'in',amount:999});assert.equal(projectFinancials(c,data).paid,60);
});
test('Timeline keeps local time, date-only values, and excludes other projects',()=>{
 const c={id:'project',code:'HD01',amount:100,direction:'receivable',signed_date:'2026-11-01'},data={invoices:[],payments:[],bank_transactions:[],files:[],bank_files:[],milestones:[{id:'m',contract_id:'project',title:'Giao máy',event_at:'2026-11-25 09:30:00',status:'done',note:'Đã giao'},{id:'other',contract_id:'other',title:'Khác',event_at:'2026-01-01 10:00:00',status:'done'}]};
 const rows=projectEvents(c,data);assert.equal(rows.length,2);assert.equal(rows[0].at,'2026-11-01');assert.equal(rows[1].at,'2026-11-25 09:30:00');assert.ok(rows[1].manual);
});
test('One bank receipt is allocated across projects; expenses do not settle debt',()=>{
 const a={id:'a',amount:100,direction:'receivable'},b={id:'b',amount:60,direction:'receivable'};
 const data={invoices:[],payments:[],files:[],bank_files:[],bank_transactions:[{id:'receipt',direction:'in',amount:80,allocations_json:JSON.stringify([{contract_id:'a',purpose:'settlement',amount:50},{contract_id:'b',purpose:'settlement',amount:30}])},{id:'cost',direction:'out',amount:20,allocations_json:JSON.stringify([{contract_id:'a',purpose:'expense',amount:20}])}]};
 assert.equal(projectFinancials(a,data).paid,50);assert.equal(projectFinancials(a,data).remaining,50);assert.equal(projectFinancials(a,data).expenses,20);assert.equal(projectFinancials(b,data).paid,30);
});
