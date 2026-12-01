import fs from 'node:fs';
import {execFileSync} from 'node:child_process';
import assert from 'node:assert/strict';
const targets=await (await fetch('http://127.0.0.1:9227/json/list')).json();
const socket=new WebSocket(targets.find(t=>t.type==='page').webSocketDebuggerUrl);
await new Promise(resolve=>socket.addEventListener('open',resolve,{once:true}));
let sequence=0, checks=0; const pending=new Map(), errors=[];
socket.addEventListener('message',event=>{
  const data=JSON.parse(event.data);
  if(data.id){const p=pending.get(data.id);pending.delete(data.id);data.error?p.reject(data.error):p.resolve(data.result);}
  if(data.method==='Runtime.exceptionThrown')errors.push(data.params.exceptionDetails.exception?.description || data.params.exceptionDetails.text);
});
function send(method,params={}) {return new Promise((resolve,reject)=>{const id=++sequence;pending.set(id,{resolve,reject});socket.send(JSON.stringify({id,method,params}));});}
const delay=ms=>new Promise(resolve=>setTimeout(resolve,ms));
async function evaluate(expression){const r=await send('Runtime.evaluate',{expression,returnByValue:true,awaitPromise:true}); if(r.exceptionDetails)throw Error(r.exceptionDetails.text);return r.result.value;}
async function waitFor(expression){for(let i=0;i<150;i++){await delay(100);if(await evaluate(expression))return;}throw Error('Timed out: '+expression);}
async function navigate(path){await send('Page.navigate',{url:'http://127.0.0.1:8094/WebsiteQuanLyDeTai/'+path});await delay(150);await waitFor('document.readyState === "complete"');}
function check(condition,label){assert.ok(condition,label);checks++;console.log('PASS: '+label);}
async function screenshot(name){const r=await send('Page.captureScreenshot',{format:'png',captureBeyondViewport:false});fs.writeFileSync('storage/baseline/error-response-'+name+'.png',Buffer.from(r.data,'base64'));}

try {
  await send('Runtime.enable');await send('Page.enable');await send('Network.enable');
  await send('Emulation.setDeviceMetricsOverride',{width:1440,height:1000,deviceScaleFactor:1,mobile:false});
  await navigate('auth/login.php');
  await evaluate(`document.querySelector('[name=email]').value='ld1@example.test';document.querySelector('[name=password]').value='BaselineDemo!2026';document.querySelector('form').requestSubmit()`);
  await waitFor('location.pathname.endsWith("/dashboard.php") && document.readyState === "complete"');
  await navigate('lanh_dao/quan_ly_nguoi_dung.php');
  await evaluate(`const f=document.getElementById('formTaoNguoiDung');f.querySelector('[name=vai_tro]').value='lanh_dao';f.querySelector('[name=email]').value='draft-browser@example.test';f.querySelector('[name=ho_ten]').value='Draft browser';f.querySelector('[name=mat_khau]').value='ExampleOnly!2026';f.querySelector('[name=xac_nhan_mat_khau]').value='ExampleOnly!2026';f.querySelector('[name=current_password]').value='WrongPassword!';f.submit()`);
  await delay(300);await waitFor('document.readyState === "complete" && !!document.querySelector("#formTaoNguoiDung")');
  check(await evaluate('document.querySelector("#formTaoNguoiDung [name=email]").value === "draft-browser@example.test"'),'Create-account draft restored after rejection');
  check(await evaluate('document.querySelector("#content-tao-moi").classList.contains("active")'),'Create-account tab opens on validation error');
  check(await evaluate('Array.from(document.querySelectorAll("#formTaoNguoiDung input[type=password]")).every(f=>f.value === "")'),'Passwords never restored');
  await navigate('lanh_dao/cau_hinh_menu.php');
  await evaluate(`const f=Array.from(document.forms).find(f=>f.querySelector('[name=ket_qua_thi]'));f.querySelector('[name=ket_qua_thi]').value='javascript:alert(1)';f.submit()`);
  await delay(300);await waitFor('document.readyState === "complete" && document.body.textContent.includes("Cấu hình chưa được lưu")');
  check(await evaluate('document.querySelector("[name=ket_qua_thi]").value === "javascript:alert(1)"'),'Invalid menu input remains editable without executing URL');
  await navigate('lanh_dao/cai_dat_thong_so.php');
  await evaluate('document.querySelector("#tab-ke-hoach").click()');
  await waitFor('document.querySelector("#content-ke-hoach").classList.contains("active")');
  await evaluate(`document.querySelector('[name=so_ke_hoach]').value='BROWSER_SAVE';document.querySelector('[name=ngay_ke_hoach]').value='2026-11-24';document.querySelector('[name=so_ke_hoach]').dispatchEvent(new Event('input'))`);
  await waitFor('document.querySelector("#plan-save-status").textContent.includes("Đã lưu kế hoạch")');
  check(await evaluate('document.querySelector("#plan-save-status").classList.contains("text-success")'),'Autosave confirms actual success');
  await evaluate(`document.querySelector('[name=so_ke_hoach]').value='x'.repeat(256);document.querySelector('[name=so_ke_hoach]').dispatchEvent(new Event('input'))`);
  await waitFor('document.querySelector("#plan-save-status").classList.contains("text-danger")');
  check(await evaluate('!document.querySelector("#plan-save-status").textContent.includes("Đã lưu")'),'Rejected autosave cannot show success');
  await navigate('lanh_dao/cai_dat_thong_so.php');
  check(await evaluate('document.querySelector("[name=so_ke_hoach]").value === "BROWSER_SAVE"'),'Rejected autosave preserves saved value');
  await evaluate('document.querySelector("#tab-ke-hoach").click()');
  const cookies=await send('Network.getCookies',{urls:['http://127.0.0.1:8094/WebsiteQuanLyDeTai/']});
  execFileSync('docker',['exec','-w','/var/www/html/WebsiteQuanLyDeTai','qldt-restore-errors','php','tests/account_ui/expire.php',cookies.cookies.find(c=>c.name==='PHPSESSID').value]);
  await evaluate(`document.querySelector('[name=so_ke_hoach]').value='SHOULD_NOT_SAVE';document.querySelector('[name=so_ke_hoach]').dispatchEvent(new Event('input'))`);
  await waitFor('!!document.querySelector("#request-error-notice a")');
  check(await evaluate('document.querySelector("#request-error-notice").textContent.includes("Phiên đăng nhập")'),'Expired AJAX displays clear session message');
  check(await evaluate('document.querySelector("#request-error-notice a").href.endsWith("/auth/login.php")'),'Expired AJAX offers explicit login link');
  check(await evaluate('location.pathname.endsWith("/cai_dat_thong_so.php") && document.querySelector("#plan-save-status").classList.contains("text-danger")'),'No automatic navigation, replay or false save after expiry');
  check(await evaluate(`new Promise(resolve=>{const x=new XMLHttpRequest();x.open('POST','xu_ly_cai_dat.php');x.onload=()=>{try{resolve(x.status===401 && JSON.parse(x.responseText).code==='authentication_required')}catch{resolve(false)}};x.onerror=()=>resolve(false);x.send(new URLSearchParams({action:'update_ke_hoach'}));})`),'XMLHttpRequest without session also receives JSON');
  await screenshot('expired-autosave');
  if(errors.length)console.log(errors.join('\n'));
  check(errors.length===0,'No JavaScript runtime exceptions');
  console.log(`${checks} browser checks passed.`);
} finally {socket.close();}
