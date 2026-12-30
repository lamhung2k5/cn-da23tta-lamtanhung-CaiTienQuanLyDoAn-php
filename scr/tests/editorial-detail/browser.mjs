import fs from 'node:fs';
import assert from 'node:assert/strict';
import{connect,pause}from '../../../UI-design/playground/build/browser-cdp.mjs';
const base='http://localhost:8082/',out=new URL('../../storage/baseline/editorial-detail/',import.meta.url);
fs.mkdirSync(out,{recursive:true});let checks=0;
const check=(v,label)=>{assert.ok(v,label);checks++};
const listing=await(await fetch(base+'thong_bao_cong_khai.php')).text();
const id=listing.match(/chi_tiet_thong_bao.php\?id=(\d+)/)?.[1];check(id,'Existing public announcement found');
for(const [query,status]of[['',404],['?id=0',404],['?id=-1',404],['?id=abc',404],['?id[]=1',404],[`?id=${id}`,200],[`?id=${id}&preview=1`,200]]){
 const r=await fetch(base+'chi_tiet_thong_bao.php'+query),text=await r.text();check(r.status===status,'HTTP '+query);check(r.headers.get('cache-control')==='no-store','No cache '+query);check(!text.includes('Fatal error')&&!text.includes('Warning:'),'No PHP errors');
 if(status===200)check(!text.includes('article-preview-section'),'Anonymous preview is not enabled');
}
// Global CSRF middleware can reject POST before the controller's GET-only gate.
check([403,405].includes((await fetch(base+'chi_tiet_thong_bao.php',{method:'POST'})).status),'HTTP POST rejected');
const c=await connect(9243);
try{
 for(const width of[1920,1440,1366,1280,1024,768,390,320])for(const theme of['light','dark']){
  await c.send('Emulation.setDeviceMetricsOverride',{width,height:900,deviceScaleFactor:1,mobile:false});
  await c.navigate(base+'chi_tiet_thong_bao.php?id='+id,{tabler:false});await c.evaluate(`document.documentElement.dataset.theme='${theme}'`);
  const r=await c.evaluate(`(()=>{const q=s=>document.querySelector(s);return {overflow:document.documentElement.scrollWidth>innerWidth,h1:document.querySelectorAll('h1').length,width:q('.reading-content').getBoundingClientRect().width,white:getComputedStyle(q('.reading-content')).whiteSpace,lab:!!q('.article-test-controls'),date:q('time').dateTime,back:q('.article-back-link').href,active:q('#nav .active').href}})()`);
  check(!r.overflow&&r.h1===1&&r.width<=880&&r.white==='pre-wrap'&&!r.lab,'Layout '+width+'/'+theme);
  check(r.date.includes('T')&&r.active.endsWith('thong_bao_cong_khai.php')&&r.back.endsWith('thong_bao_cong_khai.php'),'Metadata/navigation');
  if([1440,390].includes(width)){const shot=await c.send('Page.captureScreenshot',{format:'png',captureBeyondViewport:true});fs.writeFileSync(new URL(width+'-'+theme+'.png',out),Buffer.from(shot.data,'base64'));}
 }
 await c.evaluate(`document.querySelector('#menu').click()`);await c.send('Input.dispatchKeyEvent',{type:'keyDown',key:'Escape',code:'Escape',windowsVirtualKeyCode:27});
 check(await c.evaluate(`document.querySelector('#menu').getAttribute('aria-expanded')==='false'`),'Escape closes menu');
 const before=await c.evaluate('document.documentElement.dataset.theme');await c.evaluate(`document.querySelector('#theme').click()`);check(await c.evaluate('document.documentElement.dataset.theme')!==before,'Theme toggle');
 await c.navigate(base+'chi_tiet_thong_bao.php?id=0',{tabler:false});check(await c.evaluate(`!!document.querySelector('.article-error')&&!document.querySelector('.article-preview-section')`),'Real 404 page');
 for(const route of['index.php','thong_bao_cong_khai.php']){await c.navigate(base+route,{tabler:false});check(await c.evaluate(`!!document.querySelector('header.navsurface')&&${route==='index.php'?"!document.querySelector('.article-page')":"!!document.querySelector('.announcement-list-page')"}`),'Regression '+route);}
 check(!c.errors.length,'No browser exceptions');
 // The browser intentionally requests an HTTP 404 page above.
 check(c.failedRequests.every(url=>url.includes('chi_tiet_thong_bao.php?id=0')),'No failed assets');
 const result={passed:true,checks,publicId:id,viewports:[1920,1440,1366,1280,1024,768,390,320],themes:['light','dark'],limitations:['Authenticated preview tested with isolated model double, not a real leadership session.','No production database changes or new fixture rows.']};
 fs.writeFileSync(new URL('results.json',out),JSON.stringify(result,null,2));console.log(JSON.stringify(result,null,2));
}finally{c.close()}
