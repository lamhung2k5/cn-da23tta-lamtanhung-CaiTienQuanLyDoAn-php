import fs from 'node:fs';import {execFileSync}from 'node:child_process';
const docker=(...args)=>execFileSync('docker',['compose','-f','tests/mvc/compose.yml',...args],{stdio:'pipe'});
let result;
try{
 docker('stop','db');
 const r=await fetch('http://127.0.0.1:8098/',{signal:AbortSignal.timeout(10000)}),html=await r.text();
 result={status:r.status,pass:r.status===503&&!html.includes('class="registration-link"')&&!html.includes('PDOException')};
}finally{docker('up','-d','--wait','db');}
fs.writeFileSync('storage/baseline/mvc-landing/unavailable-results.json',JSON.stringify(result,null,2));
console.log(JSON.stringify(result));process.exitCode=result.pass?0:1;
