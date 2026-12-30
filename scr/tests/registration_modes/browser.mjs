import fs from 'node:fs';
import assert from 'node:assert/strict';
const targets=await (await fetch('http://127.0.0.1:9226/json/list')).json();
const socket=new WebSocket(targets.find(t=>t.type==='page').webSocketDebuggerUrl);
await new Promise(resolve=>socket.addEventListener('open',resolve,{once:true}));
let sequence=0, checks=0; const pending=new Map(), errors=[];
socket.addEventListener('message',event=>{
  const data=JSON.parse(event.data);
  if(data.id){const p=pending.get(data.id);pending.delete(data.id);data.error?p.reject(data.error):p.resolve(data.result);}
  if(data.method==='Page.javascriptDialogOpening')send('Page.handleJavaScriptDialog',{accept:true});
  if(data.method==='Runtime.exceptionThrown')errors.push(data.params.exceptionDetails.exception?.description || data.params.exceptionDetails.text);
});
function send(method,params={}) {return new Promise((resolve,reject)=>{const id=++sequence;pending.set(id,{resolve,reject});socket.send(JSON.stringify({id,method,params}));});}
const delay=ms=>new Promise(resolve=>setTimeout(resolve,ms));
async function evaluate(expression){const r=await send('Runtime.evaluate',{expression,returnByValue:true}); if(r.exceptionDetails)throw Error(r.exceptionDetails.text);return r.result.value;}
async function waitFor(expression){for(let i=0;i<150;i++){await delay(100);if(await evaluate(expression))return;}throw Error('Timed out: '+expression);}
async function navigate(path){await send('Page.navigate',{url:'http://127.0.0.1:8093/WebsiteQuanLyDeTai/'+path});await delay(150);await waitFor('document.readyState === "complete"');}
function check(condition,label){assert.ok(condition,label);checks++;console.log('PASS: '+label);}
async function screenshot(name){const r=await send('Page.captureScreenshot',{format:'png',captureBeyondViewport:false});fs.writeFileSync('storage/baseline/registration-modes-'+name+'.png',Buffer.from(r.data,'base64'));}

async function login(email) {
  await send('Network.clearBrowserCookies');await navigate('auth/login.php');
  await evaluate(`document.querySelector('[name=email]').value=${JSON.stringify(email)};document.querySelector('[name=password]').value='BaselineDemo!2026';document.querySelector('form').requestSubmit()`);
  await waitFor('location.pathname.endsWith("/dashboard.php") && document.readyState === "complete"');
}
try {
  await send('Runtime.enable');await send('Page.enable');await send('Network.enable');
  await send('Emulation.setDeviceMetricsOverride',{width:1440,height:1000,deviceScaleFactor:1,mobile:false});
  await login('sv1@example.test');await navigate('sinh_vien/de_tai_quan_tam.php');
  check(await evaluate('document.querySelector("[data-saved-topic]").textContent.includes("Đang chờ Giảng viên duyệt")'),'Saved card displays pending status');
  await screenshot('saved-pending');
  await navigate('sinh_vien/danh_sach_de_tai.php');
  check(await evaluate('document.querySelectorAll("button[data-registered-follow-disabled]").length === 0'),'Pending student may still follow other topics');
  check(await evaluate('document.querySelectorAll("[data-register-topic]").length === 0'),'Pending student cannot send another request in same type');
  await send('Emulation.setDeviceMetricsOverride',{width:390,height:844,deviceScaleFactor:1,mobile:true});
  await navigate('sinh_vien/de_tai_cua_toi.php');
  check(await evaluate('Array.from(document.forms).some(f=>f.getAttribute("action")==="rut_yeu_cau.php" && f.querySelector("[name=csrf_token]"))'),'Pending card has withdrawal form with CSRF');
  await screenshot('pending-mobile');
  await evaluate(`document.querySelector('form[action="rut_yeu_cau.php"] button').click()`);
  await delay(300);await waitFor('document.readyState === "complete" && !document.body.textContent.includes("CHỜ DUYỆT")');
  check(await evaluate('document.body.textContent.includes("Đã rút yêu cầu")'),'Withdrawal works through UI');
  await navigate('sinh_vien/danh_sach_de_tai.php');
  check(await evaluate('document.querySelector("[data-register-topic]").textContent.includes("Gửi yêu cầu")'),'Available manual topic uses request wording');
  await evaluate(`document.querySelector('[data-register-topic="1"]').click()`);
  await waitFor('location.pathname.endsWith("/de_tai_cua_toi.php") && document.readyState === "complete"');
  check(await evaluate('document.body.textContent.includes("CHỜ DUYỆT")'),'Resubmission returns to pending state');
  await send('Emulation.setDeviceMetricsOverride',{width:1440,height:1000,deviceScaleFactor:1,mobile:false});
  await login('gv1@example.test');await navigate('giang_vien/duyet_sinh_vien.php?xem=1&loai=co_so_nganh');
  check(await evaluate('document.querySelectorAll("tbody tr").length >= 2'),'Lecturer sees competing requests');
  await screenshot('lecturer-review');
  await evaluate(`Array.from(document.querySelectorAll('tbody tr')).find(r=>r.textContent.includes('DEMO_SV01')).querySelector('button[onclick^="duyetSinhVien"]').click()`);
  await delay(300);await waitFor('document.readyState === "complete" && !document.querySelector("button[onclick^=duyetSinhVien]")');
  await login('sv1@example.test');await navigate('sinh_vien/de_tai_cua_toi.php');
  check(await evaluate('document.body.textContent.includes("Đề tài đã được xác nhận cho bạn") && !Array.from(document.forms).some(f=>f.getAttribute("action")==="rut_yeu_cau.php")'),'Winner confirmed without withdrawal button');
  await login('sv2@example.test');await navigate('sinh_vien/de_tai_quan_tam.php');
  check(await evaluate('document.body.textContent.includes("Đã có sinh viên đăng ký")'),'Losing student saved card updates to occupied');
  await login('ld1@example.test');await navigate('lanh_dao/cai_dat_thong_so.php');
  await evaluate('document.querySelector("#tab-dang-ky").click()');
  await waitFor('document.querySelector("#content-dang-ky").classList.contains("active")');
  check(await evaluate('document.querySelector("#dang_ky_csn_co_che").value === "manual" && document.querySelector("#dang_ky_cn_co_che").value === "direct" && document.querySelector("#confirm-registration-mode").required'),'Leadership form has independent modes and required confirmation');
  await delay(400);
  check(await evaluate('document.querySelector("#registration-mode-form").getBoundingClientRect().height > 100'),'Policy form actually visible after tab transition');
  await evaluate('document.querySelector("#registration-mode-form").scrollIntoView({block:"center"})');await screenshot('policy-settings');
  if(errors.length)console.log(errors.join('\n'));
  check(errors.length===0,'No JavaScript runtime exceptions');
  console.log(`${checks} browser checks passed.`);
} finally {socket.close();}
