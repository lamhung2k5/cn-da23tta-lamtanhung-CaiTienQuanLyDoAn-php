import fs from 'node:fs';import assert from 'node:assert/strict';
import{connect}from '../../../UI-design/playground/build/browser-cdp.mjs';
const base='http://localhost:8082/',out=new URL('../../storage/baseline/announcement-list/',import.meta.url);fs.mkdirSync(out,{recursive:true});let checks=0;
const check=(v,s)=>{assert.ok(v,s);checks++};
for(const page of['1','2','999','0','-1','abc','1.5']){
 const r=await fetch(base+'thong_bao_cong_khai.php?page='+page),html=await r.text();
 check(r.status===200&&r.headers.get('cache-control')==='no-store','HTTP/list '+page);
 check(!html.includes('Fatal error')&&!html.includes('Warning:')&&!html.includes('Dữ liệu minh họa'),'No errors or annotation');
}
const c=await connect(9243);
try{
 for(const width of[1920,1440,1366,1280,1024,768,390,320])for(const theme of['light','dark']){
  await c.send('Emulation.setDeviceMetricsOverride',{width,height:900,deviceScaleFactor:1,mobile:false});
  await c.navigate(base+'thong_bao_cong_khai.php',{tabler:false});await c.evaluate(`document.documentElement.dataset.theme='${theme}'`);
  const r=await c.evaluate(`(()=>{const q=s=>document.querySelector(s),items=[...document.querySelectorAll('.announcement-list-item')];return {overflow:document.documentElement.scrollWidth>innerWidth,h1:document.querySelectorAll('h1').length,count:q('.announcement-list-summary')?.textContent.trim(),items:items.length,dates:items.every(e=>!!e.querySelector('time').dateTime),fake:!!q('#landing-data,script[src*="announcement-list.js"],.article-test-controls,.article-sample-note'),link:items[0]?.querySelector('a').href,active:q('#nav .active').href}})()`);
  check(!r.overflow&&r.h1===1&&r.items<=10&&r.dates&&!r.fake,'Layout '+width+'/'+theme);
  check(r.count?.startsWith(r.items+' / ')&&r.active.endsWith('thong_bao_cong_khai.php'),'Counter/navigation');
  if(r.link){const detail=await fetch(r.link);check(detail.status===200,'Real detail route');}
  if([1440,390].includes(width)){const shot=await c.send('Page.captureScreenshot',{format:'png',captureBeyondViewport:true});fs.writeFileSync(new URL(width+'-'+theme+'.png',out),Buffer.from(shot.data,'base64'));}
 }
 await c.navigate(base+'index.php',{tabler:false});check(await c.evaluate(`!document.querySelector('.announcement-list-page')&&!!document.querySelector('#landing-data')`),'Landing retains its own adapter');
 check(!c.errors.length,'No JavaScript errors');check(!c.failedRequests.length,'No failed assets');
 const result={passed:true,checks,viewports:[1920,1440,1366,1280,1024,768,390,320],themes:['light','dark'],limitations:['Multiple-page, empty and unavailable datasets exercised in isolated PHP tests; live database was not altered.']};fs.writeFileSync(new URL('results.json',out),JSON.stringify(result,null,2));console.log(JSON.stringify(result,null,2));
}finally{c.close()}
