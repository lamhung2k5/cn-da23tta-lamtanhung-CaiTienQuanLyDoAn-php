import assert from 'node:assert/strict';
const base = 'http://127.0.0.1:8093/WebsiteQuanLyDeTai/';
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
async function login(email) {
  const s=session(); await request('auth/login.php',s);
  const r=await request('auth/login.php',s,{email,password:'BaselineDemo!2026',csrf_token:s.token});
  assert.match(r.url,/dashboard\.php$/); return s;
}

check((await request('tests/registration_modes/environment.php')).text==='qldt_modes_test','Isolated database identity');
const ld=await login('ld1@example.test'),sv1=await login('sv1@example.test'),sv2=await login('sv2@example.test'),gv1=await login('gv1@example.test'),gv2=await login('gv2@example.test');
const policy=(csn,old='direct',cn='direct')=>({dang_ky_csn_co_che:csn,dang_ky_cn_co_che:cn,cu_dang_ky_csn_co_che:old,cu_dang_ky_cn_co_che:'direct',xac_nhan:'1'});
async function settings(open) {
  await request('lanh_dao/cai_dat_thong_so.php',ld);
  return request('lanh_dao/xu_ly_cai_dat_dang_ky.php',ld,{gioi_han_de_tai_quan_tam:'6',cho_phep_dang_ky:open?'1':'0',dang_ky_csn_bat_dau:'2000-01-01T00:00:00',dang_ky_csn_ket_thuc:'2100-01-01T00:00:00',dang_ky_cn_bat_dau:'2000-01-01T00:00:00',dang_ky_cn_ket_thuc:'2100-01-01T00:00:00'});
}
function selectedMode(html,key) { const s=html.match(new RegExp('<select[^>]*name="'+key+'"[^>]*>([\\s\\S]*?)</select>')); return s?.[1].match(/<option value="([^"]+)" selected>/)?.[1]; }
let r=await request('giang_vien/dashboard.php',gv1);
check(!r.text.includes('href="duyet_sinh_vien.php"'),'Review menu hidden when both modes are direct and no backlog');
await request('lanh_dao/cai_dat_thong_so.php',ld);
check((await request('lanh_dao/xu_ly_co_che_dang_ky.php',ld,policy('manual'),false)).status===403,'Policy writes require CSRF');
check((await request('lanh_dao/xu_ly_co_che_dang_ky.php',sv1,policy('manual'))).url.endsWith('/sinh_vien/dashboard.php'),'Student cannot change policy');
await request('lanh_dao/xu_ly_co_che_dang_ky.php',ld,policy('manual'));
r=await request('lanh_dao/cai_dat_thong_so.php',ld);
check(selectedMode(r.text,'dang_ky_csn_co_che')==='direct','Open registration prevents policy switch');
await settings(false);
await request('lanh_dao/xu_ly_co_che_dang_ky.php',ld,{...policy('manual'),xac_nhan:'0'});
check(selectedMode((await request('lanh_dao/cai_dat_thong_so.php',ld)).text,'dang_ky_csn_co_che')==='direct','Policy change needs explicit confirmation');
await request('lanh_dao/xu_ly_co_che_dang_ky.php',ld,policy('manual'));
r=await request('lanh_dao/cai_dat_thong_so.php',ld);
check(selectedMode(r.text,'dang_ky_csn_co_che')==='manual' && selectedMode(r.text,'dang_ky_cn_co_che')==='direct','Leadership switches one type independently');
await settings(true);
r=await request('sinh_vien/danh_sach_de_tai.php',sv1);
check(r.text.includes('Gửi yêu cầu đăng ký'),'Manual mode changes student action label');
check((await request('giang_vien/dashboard.php',gv1)).text.includes('href="duyet_sinh_vien.php"'),'Manual mode shows lecturer review menu');
for(const s of [sv1,sv2]) {await request('sinh_vien/de_tai_quan_tam.php',s);await request('sinh_vien/xu_ly_quan_tam.php',s,{action:'add',de_tai_id:'1',return_to:'followed'});}
await request('sinh_vien/dang_ky_de_tai.php',sv1,{id:'1'});
r=await request('sinh_vien/de_tai_cua_toi.php',sv1);
let first=r.text.match(/name="dang_ky_id" value="(\d+)"/)?.[1];assert.ok(first);
check(r.text.includes('Rút yêu cầu') && r.text.includes('CHỜ DUYỆT'),'Student sees pending request and withdrawal action');
r=await request('sinh_vien/dang_ky_de_tai.php',sv1,{id:'5'});
check(r.text.includes('một yêu cầu chờ duyệt cùng hệ'),'Second request of same type blocked');
r=await request('sinh_vien/de_tai_quan_tam.php',sv1);
check(r.text.includes('Đang chờ Giảng viên duyệt') && !r.text.includes('<strong>Đã đăng ký</strong>'),'Followed topic distinguishes pending from confirmed');
check((await request('sinh_vien/danh_sach_de_tai.php',sv2)).text.includes('data-register-topic="1"'),'Pending request does not hide topic from another student');
await request('sinh_vien/dang_ky_de_tai.php',sv2,{id:'1'});
r=await request('sinh_vien/de_tai_cua_toi.php',sv2);const second=r.text.match(/name="dang_ky_id" value="(\d+)"/)?.[1];assert.ok(second);
check(r.text.includes('CHỜ DUYỆT'),'Second student can request same topic');
check((await request('sinh_vien/rut_yeu_cau.php',sv1)).status===405,'Withdrawal cannot mutate over GET');
check((await request('sinh_vien/rut_yeu_cau.php',sv1,{dang_ky_id:first},false)).status===403,'Withdrawal requires CSRF');
await request('sinh_vien/rut_yeu_cau.php',sv1,{dang_ky_id:second});
check((await request('sinh_vien/de_tai_cua_toi.php',sv2)).text.includes('CHỜ DUYỆT'),'Student cannot withdraw another request');
await request('sinh_vien/rut_yeu_cau.php',sv1,{dang_ky_id:first});
check(!(await request('sinh_vien/de_tai_cua_toi.php',sv1)).text.includes('CHỜ DUYỆT'),'Own pending request withdrawn');
await request('sinh_vien/dang_ky_de_tai.php',sv1,{id:'1'});
first=(await request('sinh_vien/de_tai_cua_toi.php',sv1)).text.match(/name="dang_ky_id" value="(\d+)"/)?.[1];assert.ok(first);
await settings(false);
await request('lanh_dao/xu_ly_co_che_dang_ky.php',ld,policy('direct','manual'));
check(selectedMode((await request('lanh_dao/cai_dat_thong_so.php',ld)).text,'dang_ky_csn_co_che')==='manual','Pending backlog blocks mode switch');
check((await request('giang_vien/xu_ly_duyet.php',gv2,{action:'duyet',id:first})).status===403,'Other lecturer cannot approve request');
await request('giang_vien/xu_ly_duyet.php',gv1,{action:'duyet',id:first,loai:'co_so_nganh'});
check((await request('sinh_vien/de_tai_cua_toi.php',sv1)).text.includes('Đề tài đã được xác nhận cho bạn'),'Approval succeeds after submission closes');
r=await request('sinh_vien/de_tai_cua_toi.php',sv2);
check(r.text.includes('Đề tài đã được duyệt cho sinh viên khác.') && !r.text.includes('Rút yêu cầu'),'Competing student gets explicit automatic rejection');
check((await request('sinh_vien/de_tai_quan_tam.php',sv2)).text.includes('Đã có sinh viên đăng ký'),'Saved topic retained with occupied status');
await request('sinh_vien/rut_yeu_cau.php',sv1,{dang_ky_id:first});
check((await request('sinh_vien/de_tai_cua_toi.php',sv1)).text.includes('Đề tài đã được xác nhận cho bạn'),'Confirmed registration cannot be withdrawn');
await request('lanh_dao/xu_ly_co_che_dang_ky.php',ld,policy('direct','manual'));
check(selectedMode((await request('lanh_dao/cai_dat_thong_so.php',ld)).text,'dang_ky_csn_co_che')==='direct','Switch allowed after backlog resolved');
await request('lanh_dao/xu_ly_co_che_dang_ky.php',ld,policy('manual','manual'));
check(selectedMode((await request('lanh_dao/cai_dat_thong_so.php',ld)).text,'dang_ky_csn_co_che')==='direct','Stale policy form cannot overwrite current mode');
await settings(true);
await request('sinh_vien/dang_ky_de_tai.php',sv2,{id:'5'});
check((await request('sinh_vien/de_tai_cua_toi.php',sv2)).text.includes('Đề tài đã được xác nhận cho bạn'),'Direct mode still confirms immediately');
await request('sinh_vien/dang_ky_de_tai.php',sv1,{id:'2'});
check((await request('sinh_vien/de_tai_cua_toi.php',sv1)).text.includes('Đề tài mẫu CN'),'Other type remains independently available');
console.log(`${count} HTTP checks passed.`);
