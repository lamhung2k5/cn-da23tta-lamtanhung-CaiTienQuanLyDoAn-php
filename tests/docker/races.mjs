import assert from 'node:assert/strict';
import {execFileSync,spawn} from 'node:child_process';
import fs from 'node:fs';
const dbContainer='qldt-restore-validation-20261130-test-db-1';
const output=[];
function check(ok,label){assert.ok(ok,label);output.push({Check:label,Passed:true});console.log('PASS: '+label);}
function php(service,...args){return execFileSync('docker',['exec',`qldt-restore-${service}`,'php',...args],{encoding:'utf8'}).trim();}
function sql(db,query){assert.ok(['qldt_security_test','qldt_modes_test','qldt_follow_test'].includes(db));return execFileSync('docker',['exec','-i',dbContainer,'mariadb','-uroot','--batch','--skip-column-names',db],{input:query,encoding:'utf8'}).trim();}
async function workers(service,script,jobs){const start=String(Date.now()/1000+4);return Promise.all(jobs.map(args=>new Promise((resolve,reject)=>{const p=spawn('docker',['exec',`qldt-restore-${service}`,'php',script,...args.map(String),start]);let text='',err='';p.stdout.on('data',b=>text+=b);p.stderr.on('data',b=>err+=b);const timer=setTimeout(()=>{p.kill();reject(Error('Worker timeout'));},45000);p.on('close',code=>{clearTimeout(timer);if(code!==0)return reject(Error(err||text));try{resolve(JSON.parse(text));}catch(e){reject(Error(text+' '+err));}});})));}
// Restored manual/direct workflow: pending limit, competing approvals, withdrawal.
function resetModes(){php('modes','tests/registration_modes/fixture.php');sql('qldt_modes_test',"UPDATE cai_dat SET value='manual' WHERE key_name='dang_ky_csn_co_che'");}
resetModes();let r=await workers('modes','tests/registration_modes/race-worker.php',[['register',1,1],['register',1,5]]);
check(r.filter(x=>x.success).length===1,'Concurrent requests across lecturers allow one pending request');
check(sql('qldt_modes_test',"SELECT COUNT(*) FROM dang_ky_de_tai WHERE sinh_vien_id=1 AND trang_thai='cho_duyet'")==='1','Pending limit persists after concurrent requests');
resetModes();php('modes','tests/registration_modes/race-worker.php','register','1','1','0');php('modes','tests/registration_modes/race-worker.php','register','2','1','0');
let first=sql('qldt_modes_test','SELECT id FROM dang_ky_de_tai WHERE sinh_vien_id=1'),second=sql('qldt_modes_test','SELECT id FROM dang_ky_de_tai WHERE sinh_vien_id=2');
r=await workers('modes','tests/registration_modes/race-worker.php',[['approve',3,first],['approve',3,second]]);
check(r.filter(x=>x.success&&x.changed).length===1,'Concurrent approvals award exactly one student');
check(sql('qldt_modes_test',"SELECT COUNT(*) FROM dang_ky_de_tai WHERE trang_thai='da_duyet'")==='1'&&sql('qldt_modes_test',"SELECT COUNT(*) FROM dang_ky_de_tai WHERE trang_thai='tu_choi'")==='1','Concurrent approval resolves competing request');
resetModes();php('modes','tests/registration_modes/race-worker.php','register','1','1','0');first=sql('qldt_modes_test','SELECT id FROM dang_ky_de_tai WHERE sinh_vien_id=1');
r=await workers('modes','tests/registration_modes/race-worker.php',[['approve',3,first],['withdraw',1,first]]);
check(r.filter(x=>x.success).length===1,'Approval racing withdrawal has exactly one winner');
check(sql('qldt_modes_test',"SELECT COUNT(*) FROM de_tai dt WHERE dt.so_luong_da_dang_ky<>(SELECT COUNT(*) FROM dang_ky_de_tai dk WHERE dk.de_tai_id=dt.id AND dk.trang_thai='da_duyet')")==='0'&&sql('qldt_modes_test',"SELECT COUNT(*) FROM dang_ky_de_tai WHERE trang_thai='cho_duyet'")==='0','Counters remain correct after approval or withdrawal race');
fs.writeFileSync('storage/baseline/docker-mode-race-results.json',JSON.stringify(output.splice(0),null,2));
// Existing security race fixture, preserving the original three independent limits.
const fixture=JSON.parse(php('security','tests/security/race-setup.php'));
r=await workers('security','tests/security/race-worker.php',fixture.jobs.map(j=>[j.user,j.profile,j.topic]));
for(const group of ['slot','lecturer','student'])check(r.filter((x,i)=>fixture.jobs[i].group===group&&x.success).length===1,`Concurrent registration preserves ${group} limit`);
check(sql('qldt_security_test',"SELECT COUNT(*) FROM de_tai dt WHERE dt.so_luong_da_dang_ky<>(SELECT COUNT(*) FROM dang_ky_de_tai dk WHERE dk.de_tai_id=dt.id AND dk.trang_thai='da_duyet')")==='0','All counters match approved registrations');
fs.writeFileSync('storage/baseline/security-race-results.json',JSON.stringify(output.splice(0),null,2));
// Existing followed-topic concurrency limits.
sql('qldt_follow_test',"DELETE FROM de_tai_quan_tam WHERE sinh_vien_id=1; DELETE FROM dang_ky_de_tai WHERE sinh_vien_id IN (1,2); UPDATE de_tai dt SET so_luong_da_dang_ky=(SELECT COUNT(*) FROM dang_ky_de_tai dk WHERE dk.de_tai_id=dt.id AND dk.trang_thai='da_duyet'); UPDATE cai_dat SET value='3' WHERE key_name='gioi_han_de_tai_quan_tam';");
await workers('followed','tests/followed/race-worker.php',Array.from({length:10},(_,i)=>[1,i+7]));
check(sql('qldt_follow_test','SELECT COUNT(*) FROM de_tai_quan_tam WHERE sinh_vien_id=1')==='3','Ten simultaneous saves respect limit of three');
await workers('followed','tests/followed/race-worker.php',Array.from({length:8},()=>[2,16]));
check(sql('qldt_follow_test','SELECT COUNT(*) FROM de_tai_quan_tam WHERE sinh_vien_id=2 AND de_tai_id=16')==='1','Eight simultaneous duplicate saves create one row');
fs.writeFileSync('storage/baseline/followed-race-results.json',JSON.stringify(output,null,2));
console.log('12 Docker concurrency assertions passed.');
