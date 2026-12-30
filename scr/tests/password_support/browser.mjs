import fs from 'node:fs';
import assert from 'node:assert/strict';
const targets=await (await fetch('http://127.0.0.1:9225/json/list')).json();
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
async function evaluate(expression){const r=await send('Runtime.evaluate',{expression,returnByValue:true}); if(r.exceptionDetails)throw Error(r.exceptionDetails.text);return r.result.value;}
async function waitFor(expression){for(let i=0;i<150;i++){await delay(100);if(await evaluate(expression))return;}throw Error('Timed out: '+expression);}
async function navigate(path){await send('Page.navigate',{url:'http://127.0.0.1:8092/WebsiteQuanLyDeTai/'+path});await delay(150);await waitFor('document.readyState === "complete"');}
function check(condition,label){assert.ok(condition,label);checks++;console.log('PASS: '+label);}
async function screenshot(name){const r=await send('Page.captureScreenshot',{format:'png',captureBeyondViewport:false});fs.writeFileSync('storage/baseline/password-support-'+name+'.png',Buffer.from(r.data,'base64'));}

try {
  await send('Runtime.enable');await send('Page.enable');
  await send('Emulation.setDeviceMetricsOverride',{width:390,height:844,deviceScaleFactor:1,mobile:true});
  await navigate('auth/login.php');
  check(await evaluate('Array.from(document.links).some(a=>a.getAttribute("href")==="ho_tro_mat_khau.php")'),'Forgotten-password link visible');
  await navigate('auth/ho_tro_mat_khau.php');
  check(await evaluate('document.forms.length === 0 && document.querySelector("a[href^=mailto]") !== null'),'Public support guidance and configured contact');
  check(await evaluate('document.documentElement.scrollWidth <= innerWidth'),'Support page fits mobile viewport');
  await screenshot('guidance-mobile');
  await navigate('auth/login.php');
  await evaluate(`document.querySelector('[name=email]').value='sv1@example.test';document.querySelector('[name=password]').value='SecondTemporary!2026';document.querySelector('form').requestSubmit()`);
  await waitFor('location.pathname.endsWith("/change_password.php") && document.readyState === "complete"');
  check(await evaluate('document.querySelector(".alert-warning").textContent.includes("được cấp lại")'),'Mandatory-change explanation shown');
  check(await evaluate('getComputedStyle(document.querySelector(".sidebar")).display === "none" && document.documentElement.scrollWidth <= innerWidth'),'Mandatory form hides feature sidebar and fits mobile viewport');
  check(await evaluate('document.querySelector("#old_password").type === "password" && document.querySelector("#new_password").type === "password"'),'Password fields masked');
  check(await evaluate('Array.from(document.forms).every(f=>f.querySelector("[name=csrf_token]"))'),'Password and logout forms include CSRF');
  await evaluate('document.querySelector(".change-password-card").scrollIntoView()');await screenshot('mandatory-mobile');
  await navigate('sinh_vien/dashboard.php');
  check(await evaluate('location.pathname.endsWith("/change_password.php")'),'Direct dashboard navigation cannot bypass change');
  await evaluate(`document.querySelector('#old_password').value='SecondTemporary!2026';document.querySelector('#new_password').value='BrowserPrivate!2026';document.querySelector('#confirm_password').value='BrowserPrivate!2026';document.querySelector('form[action=""]').requestSubmit()`);
  await waitFor('location.pathname.endsWith("/auth/login.php") && document.readyState === "complete"');
  check(await evaluate('!document.querySelector("#passwordField").value'),'Successful change returns to clean login form');
  await evaluate(`document.querySelector('[name=email]').value='sv1@example.test';document.querySelector('[name=password]').value='BrowserPrivate!2026';document.querySelector('form').requestSubmit()`);
  await waitFor('location.pathname.endsWith("/sinh_vien/dashboard.php") && document.readyState === "complete"');
  check(await evaluate('location.pathname.endsWith("/sinh_vien/dashboard.php")'),'New private password opens dashboard');
  if(errors.length) console.log(errors.join('\n'));
  check(errors.length===0,'No JavaScript runtime exceptions');
  console.log(`${checks} browser checks passed.`);
} finally {socket.close();}
