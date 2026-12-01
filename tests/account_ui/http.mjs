import assert from 'node:assert/strict';
import {execFileSync} from 'node:child_process';
const base = 'http://127.0.0.1:8094/WebsiteQuanLyDeTai/';
let count = 0;
function check(value, label) { assert.ok(value, label); ++count; console.log(`PASS: ${label}`); }
function session() { return {cookie:'', token:''}; }
async function request(path, s = session(), data, csrf = true) {
  let url = new URL(path, base); let method = data ? 'POST' : 'GET';
  for (let i=0; i<8; ++i) {
    const headers = {Cookie:s.cookie,Accept:s.html?'text/html':'*/*'};
    if (data) { headers['Content-Type']='application/x-www-form-urlencoded'; if (csrf) headers['X-CSRF-Token']=s.token; }
    const r = await fetch(url, {method, headers, body:data ? new URLSearchParams(data) : undefined, redirect:'manual'});
    const cookies = r.headers.getSetCookie();
    for (const cookie of cookies) { if (cookie.startsWith('PHPSESSID=')) s.cookie=cookie.split(';')[0]; }
    if ([301,302,303].includes(r.status)) { url=new URL(r.headers.get('location'), url); method='GET'; data=undefined; continue; }
    const text=await r.text(); const token=text.match(/name="csrf-token" content="([^"]+)"/);
    if (token) s.token=token[1];
    return {status:r.status, text, url:String(url)};
  }
  throw Error('Redirect loop');
}
async function login(email) {
  const s=session(); await request('auth/login.php',s);
  const r=await request('auth/login.php',s,{email,password:'BaselineDemo!2026',csrf_token:s.token});
  assert.match(r.url,/dashboard\.php$/); return s;
}

check((await request('tests/account_ui/environment.php')).text==='qldt_account_ui_test','Isolated database');
const ld=await login('ld1@example.test');await request('lanh_dao/quan_ly_nguoi_dung.php',ld);
const form={action:'set_status',user_id:'2',status:'inactive',current_password:'WrongPassword!'};
check((await request('lanh_dao/xu_ly_tai_khoan.php',ld,form)).status===403,'Technical request retains 403 for wrong password');
ld.html=true;
let r=await request('lanh_dao/xu_ly_tai_khoan.php',ld,form);
check(r.url.endsWith('/lanh_dao/quan_ly_nguoi_dung.php') && r.status===200 && r.text.includes('Mật khẩu xác nhận của Lãnh đạo không đúng'),'HTML wrong password returns to management with visible error');
check(!r.text.includes('value="WrongPassword!"'),'Wrong password never repopulated');
check(/<option value="2" selected>/.test(r.text),'Selected target retained');
check(/<option value="set_status" selected>/.test(r.text),'Selected action retained');
check((await login('sv2@example.test')).cookie.length>0,'Rejected operation did not lock target');
r=await request('lanh_dao/xu_ly_tai_khoan.php',ld,{...form,current_password:'BaselineDemo!2026'},false);
check(r.url.endsWith('/lanh_dao/quan_ly_nguoi_dung.php') && r.text.includes('Biểu mẫu không còn hợp lệ'),'HTML stale CSRF returns to form with message');
check((await login('sv2@example.test')).cookie.length>0,'Stale CSRF did not lock target');
const expired=await login('ld1@example.test');expired.html=true;await request('lanh_dao/quan_ly_nguoi_dung.php',expired);
execFileSync('docker',['exec','-w','/var/www/html/WebsiteQuanLyDeTai','qldt-restore-errors','php','tests/account_ui/expire.php',expired.cookie.split('=')[1]]);
r=await request('lanh_dao/xu_ly_tai_khoan.php',expired,{...form,current_password:'BaselineDemo!2026'});
check(r.url.endsWith('/auth/login.php') && r.text.includes('Phiên đăng nhập đã hết hạn hoặc không còn hợp lệ'),'HTML expired session returns to login with reason');
check(!r.text.includes('value="BaselineDemo!2026"'),'Expired session never leaks password');
check((await login('sv2@example.test')).cookie.length>0,'Expired session cannot mutate account');
const missing=session();missing.html=true;
r=await request('lanh_dao/xu_ly_tai_khoan.php',missing,form,false);
check(r.url.endsWith('/auth/login.php') && r.text.includes('trước khi cập nhật tài khoản'),'Missing session gets explanatory login page');
const apiExpired=await login('ld1@example.test');await request('lanh_dao/quan_ly_nguoi_dung.php',apiExpired);
execFileSync('docker',['exec','-w','/var/www/html/WebsiteQuanLyDeTai','qldt-restore-errors','php','tests/account_ui/expire.php',apiExpired.cookie.split('=')[1]]);
check((await request('lanh_dao/xu_ly_tai_khoan.php',apiExpired,form)).status===401,'Technical expired session retains 401');
r=await request('lanh_dao/xu_ly_tai_khoan.php',ld,{...form,current_password:'BaselineDemo!2026'});
check(r.text.includes('Đã cập nhật tài khoản'),'Valid account operation still succeeds');
await request('lanh_dao/xu_ly_tai_khoan.php',ld,{...form,status:'active',current_password:'BaselineDemo!2026'});
console.log(`${count} account UI checks passed.`);
