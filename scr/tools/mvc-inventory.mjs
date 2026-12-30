// Read-only source inventory. No bootstrap, database, credentials or user data are loaded.
import fs from 'node:fs';
import path from 'node:path';
import {createHash} from 'node:crypto';
const root=path.resolve(import.meta.dirname,'..');
const ignored=new Set(['.git','vendor','uploads','storage','bao_cao','bao_tri','tools']);
const sha=b=>createHash('sha256').update(b).digest('hex');
const files=[];
function walk(dir,relative=''){
 for(const entry of fs.readdirSync(dir,{withFileTypes:true}).sort((a,b)=>a.name.localeCompare(b.name))){
  if(entry.isSymbolicLink())continue;
  const p=relative?relative+'/'+entry.name:entry.name;
  if(entry.isDirectory()){if(!ignored.has(entry.name))walk(path.join(dir,entry.name),p);continue;}
  if(entry.name.startsWith('.')&&entry.name!=='.htaccess')continue;
  if(p==='config/local.php'||/oauth|otp_config/i.test(p))continue;
  if(!/\.(php|css|js|json)$/.test(p)&&p!=='.htaccess')continue;
  const bytes=fs.readFileSync(path.join(dir,entry.name)),text=bytes.toString('utf8');
  const group=p.includes('/')?p.split('/')[0]:'root';
  const endpoint=p.endsWith('.php')&&(group==='root'||['auth','api','sinh_vien','giang_vien','lanh_dao'].includes(group))&&!p.includes('/includes/')&&p!=='bootstrap.php';
  files.push({path:p,bytes:bytes.length,lines:text.split('\n').length,sha256:sha(bytes),group,endpoint,
   ...(p.endsWith('.php')?{hasPresentation:/<html|<div|<section|<style/i.test(text),hasSql:/\b(?:SELECT\s+.+?FROM|INSERT\s+INTO|UPDATE\s+\w+\s+SET|DELETE\s+FROM)\b/is.test(text),usesRequest:/\$_(?:GET|POST|REQUEST|FILES)/.test(text),pathSensitive:/SCRIPT_FILENAME|securityRequestPath/.test(text)}:{})});
 }
}
walk(root);
const report={scope:'Source only; credentials, uploads, vendor, storage and backups excluded. Endpoint flag is a candidate classification, not authorization proof.',files,summary:{files:files.length,php:files.filter(f=>f.path.endsWith('.php')).length,endpointCandidates:files.filter(f=>f.endpoint).length,pathSensitive:files.filter(f=>f.pathSensitive).map(f=>f.path)}};
const out=path.join(root,'bao_cao/mvc');fs.mkdirSync(out,{recursive:true});
fs.writeFileSync(path.join(out,'inventory.json'),JSON.stringify(report,null,2)+'\n');
console.log(JSON.stringify(report.summary));
