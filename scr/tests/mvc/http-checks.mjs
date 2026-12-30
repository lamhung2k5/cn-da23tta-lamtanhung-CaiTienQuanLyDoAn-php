import fs from 'node:fs';
import {execFileSync} from 'node:child_process';
const base='http://127.0.0.1:8098',results=[];
execFileSync('docker',['compose','-f','tests/mvc/compose.yml','exec','-T','web','php','tests/mvc/scenario.php','password','0']);
const check=(name,pass)=>{results.push({name,pass:!!pass});};
const request=async(p,options={})=>{const r=await fetch(base+p,{redirect:'manual',headers:{Accept:'text/html',...options.headers},...options});return {status:r.status,location:r.headers.get('location'),html:await r.text(),headers:r.headers};};
for(const p of ['/','/index.php','/thong_bao_cong_khai.php','/auth/login.php','/danh_sach_de_tai_cong_khai.php'])check('GET '+p,(await request(p)).status===200);
for(const p of ['/app/Core/View.php','/app/Views/layouts/public.php','/routes/anything.php','/config/tvu-assets.json','/vendor/autoload.php','/storage/','/tools/build-tvu-assets.mjs'])check('private '+p,(await request(p)).status===403);
const home=await request('/');
for(const hidden of ['PRIVATE_MUST_NOT_LEAK','HIDDEN_MUST_NOT_LEAK','FUTURE_MUST_NOT_LEAK','EXPIRED_MUST_NOT_LEAK'])check('filter '+hidden,!home.html.includes(hidden));
check('XSS escaped title',home.html.includes('&lt;img src=x onerror=alert(1)&gt;')&&!home.html.includes('<img src=x'));
check('No fixture markup',!/(data-demo|rc1Review|Prototype|sampleNews|component-preview)/.test(home.html));
check('Exact total',home.html.includes('5/13'));
check('5 previews',(home.html.match(/class="featured"|class="listrow"/g)||[]).length===5);
const listing=await request('/thong_bao_cong_khai.php?page=2');check('Pagination',(listing.html.match(/class="listrow"/g)||[]).length===3);
check('Detail access',(await request('/chi_tiet_thong_bao.php?id=99999999')).status===404);
check('Listing POST CSRF',(await request('/thong_bao_cong_khai.php',{method:'POST'})).status===403);
for(const p of ['/','/thong_bao_cong_khai.php?page=-3','/?count=0&unpinned=1&state=missing'])check('Stable input '+p,(await request(p)).html.includes('MVC public'));
const manifest=JSON.parse(fs.readFileSync('config/tvu-assets.json','utf8'));
for(const [key,p]of Object.entries(manifest.files)){const r=await request('/'+p);check('asset '+key,r.status===200);if(key.endsWith('.js'))check('asset no mocks '+key,!/(sampleNews|fixedNow|rc1Review|testSchedule|data-demo)/.test(r.html));}
async function login(email){
 const get=await request('/auth/login.php');let cookie=get.headers.getSetCookie().map(c=>c.split(';')[0]).join('; ');
 const token=get.html.match(/name="csrf_token"[^>]*value="([^"]+)"/)?.[1];if(!token)throw Error('Missing login CSRF');
 const r=await request('/auth/login.php',{method:'POST',headers:{Cookie:cookie,'Content-Type':'application/x-www-form-urlencoded',Accept:'text/html'},body:new URLSearchParams({email,password:'BaselineDemo!2026',csrf_token:token})});
 const jar=new Map(cookie.split('; ').map(c=>{const at=c.indexOf('=');return [c.slice(0,at),c.slice(at+1)];}));
 for(const line of r.headers.getSetCookie()){const pair=line.split(';')[0],at=pair.indexOf('=');jar.set(pair.slice(0,at),pair.slice(at+1));}
 cookie=[...jar].map(([k,v])=>k+'='+v).join('; ');return {r,cookie};
}
for(const [email,target]of [['sv1@example.test','sinh_vien'],['gv1@example.test','giang_vien'],['ld1@example.test','lanh_dao']]){
 const {r,cookie}=await login(email);check('Login redirect '+target,r.status===302&&r.location?.includes(target+'/dashboard.php'));
 const index=await request('/',{headers:{Cookie:cookie,Accept:'text/html'}});check('Root role redirect '+target,index.status===302&&index.location?.includes(target+'/dashboard.php'));
 if(target==='sinh_vien')check('Role enforcement',(await request('/lanh_dao/dashboard.php',{headers:{Cookie:cookie,Accept:'application/json'}})).status===403);
}
execFileSync('docker',['compose','-f','tests/mvc/compose.yml','exec','-T','web','php','tests/mvc/scenario.php','password']);
const forced=await login('sv1@example.test');check('Forced password login',forced.r.location?.includes('change_password.php'));
check('Forced password root',(await request('/',{headers:{Cookie:forced.cookie,Accept:'text/html'}})).location?.includes('change_password.php'));
const json=await request('/sinh_vien/dang_ky_de_tai.php',{method:'POST',headers:{Accept:'application/json','Content-Type':'application/x-www-form-urlencoded'}});check('Guest mutation denied',[401,403].includes(json.status)&&json.html.startsWith('{'));
fs.mkdirSync('storage/baseline/mvc-landing',{recursive:true});fs.writeFileSync('storage/baseline/mvc-landing/http-results.json',JSON.stringify(results,null,2));
console.log(JSON.stringify({checks:results.length,failed:results.filter(r=>!r.pass)},null,2));process.exitCode=results.some(r=>!r.pass)?1:0;
