import assert from 'node:assert/strict';
const base = 'http://127.0.0.1:8092/WebsiteQuanLyDeTai/';
let count = 0;
function check(value, label) { assert.ok(value, label); ++count; console.log(`PASS: ${label}`); }
function session() { return {cookie:'', token:''}; }
async function request(path, s = session(), data, csrf = true) {
  let url = new URL(path, base); let method = data ? 'POST' : 'GET';
  for (let i=0; i<8; ++i) {
    const headers = {Cookie:s.cookie};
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
async function login(email,password='BaselineDemo!2026') {
  const s=session(); await request('auth/login.php',s);
  const r=await request('auth/login.php',s,{email,password,csrf_token:s.token});
  assert.match(r.url,/(dashboard|change_password)\.php$/); return s;
}

check((await request('tests/password_support/environment.php')).text==='qldt_password_test','Isolated test database');
let r=await request('auth/login.php');
check(r.text.includes('ho_tro_mat_khau.php'),'Login exposes forgotten-password guidance');
r=await request('auth/ho_tro_mat_khau.php');
check(r.status===200 && r.text.includes('mã sinh viên') && !r.text.includes('<form'),'Public guidance without account lookup');
check((await request('auth/forgot_password.php')).status===404,'Old self-service recovery endpoint remains disabled');
const ld=await login('ld1@example.test');
await request('lanh_dao/cai_dat_thong_so.php',ld);
const support={email:'support@example.test',dien_thoai:'0123456789',huong_dan:'Contact office <script>alert(1)</script>'};
check((await request('lanh_dao/xu_ly_ho_tro_mat_khau.php',ld,support,false)).status===403,'Support settings require CSRF');
await request('lanh_dao/xu_ly_ho_tro_mat_khau.php',ld,support);
r=await request('auth/ho_tro_mat_khau.php');
check(r.text.includes('mailto:support@example.test') && r.text.includes('tel:0123456789') && r.text.includes('&lt;script&gt;') && !r.text.includes('<script>alert(1)</script>'),'Configured contacts and escaped guidance render');
await request('lanh_dao/xu_ly_ho_tro_mat_khau.php',ld,{...support,email:'javascript:bad'});
check((await request('auth/ho_tro_mat_khau.php')).text.includes('mailto:support@example.test'),'Invalid settings do not overwrite contacts');
const reset={action:'reset_password',user_id:'1',new_password:'InitialTemp!2026',confirm_password:'InitialTemp!2026',current_password:'BaselineDemo!2026'};
// Normalize the synthetic student's password through the real reset/change flow so reuse is safe.
await request('lanh_dao/xu_ly_tai_khoan.php',ld,reset);
const initial=await login('sv1@example.test','InitialTemp!2026');
await request('change_password.php',initial,{old_password:'InitialTemp!2026',new_password:'BaselineDemo!2026',confirm_password:'BaselineDemo!2026'});
const old=await login('sv1@example.test');
check((await request('lanh_dao/xu_ly_ho_tro_mat_khau.php',old,support)).url.endsWith('/sinh_vien/dashboard.php'),'Student cannot configure contacts');
check((await request('lanh_dao/xu_ly_tai_khoan.php',ld,reset,false)).status===403,'Leadership reset requires CSRF');
check((await request('lanh_dao/xu_ly_tai_khoan.php',ld,{...reset,current_password:'WrongPassword!'})).status===403,'Leadership reset requires current password confirmation');
check((await request('sinh_vien/dashboard.php',old)).status===200,'Rejected reset preserves student session');
const temp={...reset,new_password:'Temporary!2026',confirm_password:'Temporary!2026'};
await request('lanh_dao/xu_ly_tai_khoan.php',ld,temp);
check((await request('sinh_vien/dashboard.php',old)).url.endsWith('/auth/login.php'),'Reset invalidates old sessions');
const stale=session();await request('auth/login.php',stale);
r=await request('auth/login.php',stale,{email:'sv1@example.test',password:'BaselineDemo!2026',csrf_token:stale.token});
check(r.url.endsWith('/auth/login.php'),'Old password cannot authenticate after reset');
const forced=await login('sv1@example.test','Temporary!2026');
r=await request('change_password.php',forced);
check(r.text.includes('(được cấp lại)') && r.text.includes('name="old_password"'),'Temporary-password login enters mandatory-change form');
check((await request('sinh_vien/dashboard.php',forced)).url.endsWith('/change_password.php'),'Mandatory change blocks student dashboard');
check((await request('profile.php',forced)).url.endsWith('/change_password.php'),'Mandatory change blocks profile shortcut');
check((await request('sinh_vien/de_tai_quan_tam.php',forced)).url.endsWith('/change_password.php'),'Mandatory change blocks direct feature URL');
check((await request('sinh_vien/xu_ly_quan_tam.php',forced,{action:'add',de_tai_id:'1'})).status===403,'Mandatory change blocks feature POST');
const change={old_password:'Temporary!2026',new_password:'StudentPrivate!2026',confirm_password:'StudentPrivate!2026'};
check((await request('change_password.php',forced,change,false)).status===403,'Password change requires CSRF');
await request('change_password.php',forced,{...change,old_password:'WrongPassword!'});
check((await request('sinh_vien/dashboard.php',forced)).url.endsWith('/change_password.php'),'Wrong current password retains restriction');
await request('change_password.php',forced,{...change,new_password:'Temporary!2026',confirm_password:'Temporary!2026'});
check((await request('sinh_vien/dashboard.php',forced)).url.endsWith('/change_password.php'),'Cannot reuse temporary password');
await request('change_password.php',forced,{...change,confirm_password:'Mismatch!2026'});
check((await request('sinh_vien/dashboard.php',forced)).url.endsWith('/change_password.php'),'Mismatched confirmation retains restriction');
await request('change_password.php',forced,{...change,new_password:'ạ'.repeat(25),confirm_password:'ạ'.repeat(25)});
check((await request('sinh_vien/dashboard.php',forced)).url.endsWith('/change_password.php'),'Password limit enforced in bytes');
const second=await login('sv1@example.test','Temporary!2026');
r=await request('change_password.php',forced,change);
check(r.url.endsWith('/auth/login.php') && r.text.includes('Đã đổi mật khẩu'),'Successful change returns to login');
check((await request('change_password.php',second)).url.endsWith('/auth/login.php'),'Successful change invalidates other temporary sessions');
const normal=await login('sv1@example.test','StudentPrivate!2026');
check((await request('sinh_vien/dashboard.php',normal)).status===200,'New private password unlocks normal account use');
const again={...temp,new_password:'SecondTemporary!2026',confirm_password:'SecondTemporary!2026'};
await request('lanh_dao/xu_ly_tai_khoan.php',ld,again);
const forcedAgain=await login('sv1@example.test','SecondTemporary!2026');
check((await request('sinh_vien/dashboard.php',forcedAgain)).url.endsWith('/change_password.php'),'A later reset re-enables mandatory change');
check((await request('auth/logout.php',forcedAgain,{})).url.endsWith('/index.php'),'Mandatory-change session may log out');
await request('lanh_dao/xu_ly_tai_khoan.php',ld,{...reset,user_id:'3',new_password:'LecturerTemporary!2026',confirm_password:'LecturerTemporary!2026'});
const lecturer=await login('gv1@example.test','LecturerTemporary!2026');
check((await request('giang_vien/dashboard.php',lecturer)).url.endsWith('/change_password.php'),'Reset lecturer also must change password');
await request('change_password.php',lecturer,{old_password:'LecturerTemporary!2026',new_password:'BaselineDemo!2026',confirm_password:'BaselineDemo!2026'});
console.log(`${count} HTTP checks passed.`);
