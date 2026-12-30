import fs from 'node:fs';import {execFileSync}from 'node:child_process';
import {connect,pause}from '../../../UI-design/playground/build/browser-cdp.mjs';
const out='storage/baseline/mvc-landing',c=await connect(9242),checks=[];
const check=(name,pass,detail)=>checks.push({name,pass:!!pass,detail});
const viewport=async w=>c.send('Emulation.setDeviceMetricsOverride',{width:w,height:1000,deviceScaleFactor:1,mobile:false});
const shot=async name=>{const p=await c.send('Page.captureScreenshot',{format:'png',captureBeyondViewport:true});fs.writeFileSync(`${out}/${name}.png`,Buffer.from(p.data,'base64'));};
await c.send('Emulation.setTimezoneOverride',{timezoneId:'Asia/Ho_Chi_Minh'});
await c.navigate('http://127.0.0.1:8082/',{tabler:false});c.errors.length=0;c.failedRequests.length=0;
for(const w of[1920,1440,1366,1280,1024,768,390,320])for(const mode of['light','dark']){
 await viewport(w);await c.navigate('http://127.0.0.1:8082/',{tabler:false});await c.evaluate(`document.documentElement.dataset.theme='${mode}'`);await pause(220);
 const state=await c.evaluate(`(()=>{const r=s=>document.querySelector(s).getBoundingClientRect();return {overflow:document.documentElement.scrollWidth>innerWidth,top:innerWidth<=850||Math.abs(r('.carousel').height-r('.clocks').height)<1,title:innerWidth<=850||Math.abs(r('#news-title').top-r('#calendar-title').top)<1,rows:document.querySelectorAll('.listrow').length,sidebar:!!document.querySelector('.portal-sidebar'),fixture:!!window.rc1Review,heading:document.querySelector('h1').textContent}})()`);
 check(`${w}/${mode}/layout`,!state.overflow&&state.top&&state.title&&!state.sidebar&&!state.fixture,state);
 if([1440,390,320].includes(w))await shot(`after-${w}-${mode}`);
 if(w>=1024){await c.evaluate('scrollTo(0,600)');await pause(100);check(`${w}/${mode}/sticky`,await c.evaluate("document.querySelector('header.navsurface').classList.contains('is-sticky')&&Math.abs(document.querySelector('header.navsurface').getBoundingClientRect().top)<1"));await c.evaluate('scrollTo(0,0)');}
}
await viewport(1440);
for(let n=0;n<=10;n++){
 execFileSync('docker',['compose','-f','tests/mvc/compose.yml','exec','-T','web','php','tests/mvc/scenario.php','news',String(n)]);
 await c.navigate('http://127.0.0.1:8098/',{tabler:false});
 const result=await c.evaluate(`(()=>{const list=document.querySelector('.listbody');return {count:document.querySelectorAll('.featured,.listrow').length,overflow:document.documentElement.scrollWidth>innerWidth,scroll:list.scrollHeight>list.clientHeight+1}})()`);
 check(`news-${n}`,result.count===Math.min(5,n)&&!result.overflow&&!result.scroll,result);
 if(n<=2)await shot('few-'+n);
}
const calendars=await c.evaluate(`(()=>{const results=[];function go(target){let loops=0;while(document.querySelector('#month').textContent!==target&&loops++<18)document.querySelector('#prev').click();}go('Tháng 8, 2026');for(let i=0;i<7;i++){const grid=document.querySelector('.days'),card=document.querySelector('.calendar');results.push({month:document.querySelector('#month').textContent,weeks:document.querySelectorAll('.day').length/7,height:card.getBoundingClientRect().height,grid:grid.getBoundingClientRect().height});document.querySelector('#next').click();}return results})()`);
check('calendar-4-5-6-stable',new Set(calendars.map(v=>v.weeks)).size===3&&new Set(calendars.map(v=>v.grid)).size===1&&new Set(calendars.map(v=>v.height)).size===1,calendars);
await viewport(390);await c.evaluate("document.querySelector('#menu').click()");check('mobile-menu-open',await c.evaluate("document.querySelector('#nav').classList.contains('open')"));await c.send('Input.dispatchKeyEvent',{type:'keyDown',key:'Escape',code:'Escape'});check('mobile-menu-escape',await c.evaluate("!document.querySelector('#nav').classList.contains('open')"));
await c.send('Input.dispatchKeyEvent',{type:'keyDown',key:'Tab',code:'Tab',windowsVirtualKeyCode:9});check('keyboard-focus',await c.evaluate('document.activeElement!==document.body'));
await viewport(1440);await c.navigate('http://127.0.0.1:8082/',{tabler:false});
const card=await c.evaluate("JSON.stringify(document.querySelector('.service-card').getBoundingClientRect().toJSON())");await c.evaluate("document.querySelector('.service-card').focus()");check('card-no-focus-shift',card===await c.evaluate("JSON.stringify(document.querySelector('.service-card').getBoundingClientRect().toJSON())"));
check('no-js-errors',c.errors.length===0,c.errors);check('no-asset-errors',c.failedRequests.length===0,c.failedRequests);
fs.writeFileSync(out+'/browser-results.json',JSON.stringify(checks,null,2));console.log(JSON.stringify({checks:checks.length,failed:checks.filter(v=>!v.pass)},null,2));c.close();process.exitCode=checks.some(v=>!v.pass)?1:0;
