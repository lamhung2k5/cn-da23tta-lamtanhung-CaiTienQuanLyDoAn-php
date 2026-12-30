import {spawn,execFileSync} from 'node:child_process';import assert from 'node:assert/strict';import fs from 'node:fs';
const args=['compose','exec','-T','-e','LOCAL_DB_HOST=qldt-follow-unlimited-test','-e','LOCAL_DB_NAME=qldt_follow_test','-e','LOCAL_DB_USER=root','-e','LOCAL_DB_PASS=','web','php'];
const start=String(Date.now()/1000+3);const jobs=Array.from({length:10},(_,i)=>[1,i+7]);
async function run(jobs){return Promise.all(jobs.map(j=>new Promise((resolve,reject)=>{const p=spawn('docker',[...args,'tests/followed/race-worker.php',...j.map(String),start]);let s='';p.stdout.on('data',b=>s+=b);p.on('close',code=>{try{assert.equal(code,0);const result=JSON.parse(s);assert.equal(result.success,true,s);resolve(result);}catch(e){reject(e)}})})));}
await run(jobs);await run(Array.from({length:8},()=>[2,16]));
const sql=q=>execFileSync('docker',['exec','qldt-follow-unlimited-test','mariadb','-uroot','--batch','--skip-column-names','qldt_follow_test','-e',q],{encoding:'utf8'}).trim();
assert.equal(sql('SELECT COUNT(*) FROM de_tai_quan_tam WHERE sinh_vien_id=1'),'10');assert.equal(sql('SELECT COUNT(*) FROM de_tai_quan_tam WHERE sinh_vien_id=2'),'1');assert.equal(sql("SELECT COUNT(*) FROM cai_dat WHERE key_name='gioi_han_de_tai_quan_tam'"),'0');
fs.writeFileSync('WebsiteQuanLyDoAn/tests/saved-mvc/concurrency-results.json',JSON.stringify({passed:true,concurrentDistinctSaves:10,concurrentDuplicateRequests:8,duplicateRows:1,obsoleteSettingAbsent:true},null,2));console.log('Unlimited and duplicate concurrency checks passed');
