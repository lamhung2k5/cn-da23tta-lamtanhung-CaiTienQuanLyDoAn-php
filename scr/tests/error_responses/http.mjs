import assert from 'node:assert/strict';
import {execFileSync} from 'node:child_process';
import fs from 'node:fs';
const base = 'http://127.0.0.1:8094/WebsiteQuanLyDeTai/';
let count = 0;
function check(value, label) { assert.ok(value, label); ++count; console.log(`PASS: ${label}`); }
function session() { return {cookie:'', token:''}; }
async function request(path, s = session(), data, csrf = true) {
  let url = new URL(path, base); let method = data ? 'POST' : 'GET';
  for (let i=0; i<8; ++i) {
    const headers = {Cookie:s.cookie,Accept:s.html?'text/html':(s.ajax?'application/json':'*/*')};if(s.ajax)headers['X-Requested-With']='XMLHttpRequest';if(s.referer)headers.Referer=s.referer;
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
const ld=await login('ld1@example.test');ld.html=true;await request('lanh_dao/quan_ly_nguoi_dung.php',ld);
let r=await request('lanh_dao/xu_ly_tao_nguoi_dung.php',ld,{vai_tro:'lanh_dao',email:'draft-only@example.test',ho_ten:'Draft only',mat_khau:'ExampleOnly!2026',xac_nhan_mat_khau:'ExampleOnly!2026',current_password:'WrongPassword!'});
check(r.url.endsWith('/quan_ly_nguoi_dung.php') && r.text.includes('Cấp tài khoản Lãnh đạo cần xác nhận'),'Wrong creation confirmation returns to form');
check(r.text.includes('draft-only@example.test') && !r.text.includes('ExampleOnly!2026') && !r.text.includes('WrongPassword!'),'Creation draft preserves nonsecret fields only');
r=await request('lanh_dao/xu_ly_tao_nguoi_dung.php',ld,{vai_tro:'invalid'});
check(r.url.endsWith('/quan_ly_nguoi_dung.php') && r.text.includes('Vai trò không hợp lệ'),'Invalid role gets inline flash');
r=await request('lanh_dao/xu_ly_tao_nguoi_dung.php',ld,{vai_tro:'sinh_vien',mat_khau:'x'.repeat(73)});
check(r.url.endsWith('/quan_ly_nguoi_dung.php') && r.text.includes('72 byte'),'Overlong password gets inline flash');
const menuBefore=fs.readFileSync('config/links_config.json','utf8');
r=await request('lanh_dao/cau_hinh_menu.php',ld,{ket_qua_thi:'javascript:alert(1)',bieu_mau_sinh_vien:'https://example.test/student',bieu_mau_giang_vien:''});
check(r.status===200 && r.text.includes('<form') && r.text.includes('Cấu hình chưa được lưu'),'Invalid menu link renders error in page');
check(r.text.includes('https://example.test/student') && fs.readFileSync('config/links_config.json','utf8')===menuBefore,'Menu draft retained without writing configuration');
ld.referer='https://untrusted.example/';
r=await request('lanh_dao/quan_ly_noi_dung_do_an.php',ld,{action:'update_page'},false);
check(r.url.includes('/WebsiteQuanLyDeTai/lanh_dao/quan_ly_noi_dung_do_an.php') && r.text.includes('Biểu mẫu không còn hợp lệ'),'CSRF form returns to whitelisted local page');
for(const [email,path] of [['ld1@example.test','lanh_dao/quan_ly_thong_bao.php'],['ld1@example.test','lanh_dao/xu_ly_co_che_dang_ky.php'],['gv1@example.test','giang_vien/tao_de_tai.php'],['sv1@example.test','sinh_vien/dang_ky_de_tai.php'],['sv1@example.test','change_password.php']]){
 const s=await login(email);s.html=true;await request('profile.php',s);
 execFileSync('docker',['exec','-w','/var/www/html/WebsiteQuanLyDeTai','qldt-restore-errors','php','tests/account_ui/expire.php',s.cookie.split('=')[1]]);
 r=await request(path,s,{});
 check(r.url.endsWith('/auth/login.php') && r.text.includes('Phiên đăng nhập đã hết hạn'),`Expired form shows login explanation: ${path}`);
}
const ajax=await login('ld1@example.test');ajax.ajax=true;await request('lanh_dao/cai_dat_thong_so.php',ajax);
r=await request('lanh_dao/xu_ly_cai_dat.php',ajax,{action:'update_ke_hoach',so_ke_hoach:'AUDIT_24',ngay_ke_hoach:'2026-11-24'});
check(r.status===200 && JSON.parse(r.text).success,'Valid autosave returns confirmed JSON success');
r=await request('lanh_dao/xu_ly_cai_dat.php',ajax,{action:'update_ke_hoach',so_ke_hoach:'BROKEN',ngay_ke_hoach:'2026-02-30'});
check(r.status===400 && !JSON.parse(r.text).success,'Invalid plan date returns JSON error');
r=await request('lanh_dao/cai_dat_thong_so.php',ld);
check(r.text.includes('AUDIT_24') && !r.text.includes('value="BROKEN"'),'Rejected plan preserves prior number and date');
r=await request('lanh_dao/xu_ly_cai_dat.php',ajax,{action:'update_ke_hoach',so_ke_hoach:'CSRF_TEST',ngay_ke_hoach:'2026-11-24'},false);
check(r.status===403 && JSON.parse(r.text).code==='csrf_invalid','AJAX CSRF error is structured JSON');
execFileSync('docker',['exec','-w','/var/www/html/WebsiteQuanLyDeTai','qldt-restore-errors','php','tests/account_ui/expire.php',ajax.cookie.split('=')[1]]);
r=await request('lanh_dao/xu_ly_cai_dat.php',ajax,{action:'update_ke_hoach',so_ke_hoach:'EXPIRED',ngay_ke_hoach:'2026-11-24'});
check(r.status===401 && JSON.parse(r.text).code==='authentication_required' && JSON.parse(r.text).redirect.endsWith('/auth/login.php'),'Expired AJAX gets JSON with login destination');
r=await request('lanh_dao/xu_ly_cai_dat.php',ajax,{});
check(r.status===401 && !JSON.parse(r.text).success,'Missing-session AJAX stays JSON instead of redirecting to HTML');
const sv=await login('sv1@example.test');sv.ajax=true;
r=await request('lanh_dao/xu_ly_cai_dat.php',sv,{});
check(r.status===403 && !JSON.parse(r.text).success,'Wrong-role AJAX is rejected as JSON');
const anonymous=session();anonymous.html=true;
r=await request('giang_vien/tao_de_tai.php',anonymous,{},false);
check(r.url.endsWith('/auth/login.php') && r.text.includes('Vui lòng đăng nhập lại'),'Missing-session form gets useful login page');
r=await request('lanh_dao/sua_ngay_thong_bao.php',ld,{});
check(r.status===405 && r.text.includes('<main') && r.text.includes('Không thể hoàn tất yêu cầu'),'Unsupported HTML action gets readable error page with correct status');
console.log(`${count} response checks passed.`);
