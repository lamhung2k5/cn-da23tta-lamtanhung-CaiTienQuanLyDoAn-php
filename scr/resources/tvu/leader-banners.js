(() => {
 const root=document.querySelector('#leader-banners');if(!root)return;
 const list=root.querySelector('[data-banner-list]'),drop=root.querySelector('[data-banner-drop]'),picker=drop.querySelector('input'),token=root.querySelector('[name=csrf_token]').value;
 const max=Number(root.dataset.max),maxBytes=Number(root.dataset.maxBytes),shell=window.TVUWorkspaceShell,dialog=document.querySelector('#student-confirm'),yes=document.querySelector('#student-confirm-submit'),no=document.querySelector('#student-confirm-cancel');
 let busy=false,dragged=null;
 const toast=(text,error=false)=>{const t=document.querySelector('#student-toast');t.textContent=text;t.setAttribute('role',error?'alert':'status');t.hidden=false;};
 const cards=()=>[...list.querySelectorAll('.banner-card')];
 const changed=card=>[...card.querySelectorAll('input')].some(i=>i.value!==i.defaultValue);
 // Giữ nội dung đang gõ dở của các ảnh khác khi danh sách được vẽ lại.
 function render(data,savedId){
  const drafts=new Map(cards().filter(c=>c.dataset.id!==savedId&&changed(c)).map(c=>[c.dataset.id,[...c.querySelectorAll('input')].map(i=>i.value)]));
  list.innerHTML=data.html;
  for(const card of cards()){const draft=drafts.get(card.dataset.id);if(!draft)continue;card.querySelectorAll('input').forEach((i,n)=>i.value=draft[n]);card.querySelector('[data-banner-save]').disabled=!changed(card);}
  root.querySelector('[data-banner-count]').textContent=data.count;picker.disabled=data.count>=max;drop.classList.toggle('is-full',data.count>=max);
 }
 async function send(fields,savedId){
  const body=new FormData();body.set('csrf_token',token);for(const [key,value]of Object.entries(fields)){if(Array.isArray(value))value.forEach(v=>body.append(key+'[]',v));else body.set(key,value);}
  const response=await fetch(root.dataset.action,{method:'POST',body,credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});
  let data;try{data=await response.json();}catch{throw Error('Chưa thể đọc phản hồi. Vui lòng thử lại.');}
  if(!response.ok||!data.success)throw Error(data.message||'Chưa thể lưu thay đổi.');
  render(data,savedId);return data;
 }
 async function run(task){if(busy)return;busy=true;root.setAttribute('aria-busy','true');try{await task();}catch(error){toast(error.message,true);}finally{busy=false;root.removeAttribute('aria-busy');}}
 function upload(files){run(async()=>{
  let added=0;const problems=[];
  for(const file of files){
   if(!['image/jpeg','image/png','image/webp'].includes(file.type)){problems.push(file.name+': chỉ nhận JPG, PNG, WebP.');continue;}
   if(file.size>maxBytes){problems.push(file.name+': lớn hơn 5 MB.');continue;}
   try{await send({op:'upload',image:file});added++;}catch(error){problems.push(file.name+': '+error.message);}
  }
  picker.value='';
  if(problems.length)toast((added?'Đã thêm '+added+' ảnh. ':'')+problems.join(' '),true);else if(added)toast('Đã thêm '+added+' ảnh.');
 });}
 const reorder=ids=>run(async()=>toast((await send({op:'order',order:ids})).message));
 picker.addEventListener('change',()=>upload([...picker.files]));
 const interval=root.querySelector('[data-banner-interval]');let savedInterval=interval.value;
 interval.addEventListener('change',()=>{if(busy){interval.value=savedInterval;return;}run(async()=>{try{toast((await send({op:'interval',seconds:interval.value})).message);savedInterval=interval.value;}catch(error){interval.value=savedInterval;throw error;}});});
 const hasFiles=e=>e.dataTransfer.types.includes('Files');
 for(const type of ['dragenter','dragover'])drop.addEventListener(type,e=>{if(!hasFiles(e))return;e.preventDefault();drop.classList.add('is-over');});
 drop.addEventListener('dragleave',()=>drop.classList.remove('is-over'));
 drop.addEventListener('drop',e=>{e.preventDefault();drop.classList.remove('is-over');if(!picker.disabled)upload([...e.dataTransfer.files]);});
 list.addEventListener('dragstart',e=>{dragged=e.target.closest?.('.banner-card')||null;if(!dragged)return;e.dataTransfer.effectAllowed='move';e.dataTransfer.setData('text/plain',dragged.dataset.id);dragged.classList.add('is-dragging');});
 list.addEventListener('dragend',()=>{dragged?.classList.remove('is-dragging');dragged=null;});
 list.addEventListener('dragover',e=>{if(dragged&&e.target.closest('.banner-card'))e.preventDefault();});
 list.addEventListener('drop',e=>{const target=e.target.closest('.banner-card');if(!dragged||!target||target===dragged)return;e.preventDefault();const ids=cards().map(c=>c.dataset.id),from=ids.indexOf(dragged.dataset.id),to=ids.indexOf(target.dataset.id);ids.splice(to,0,...ids.splice(from,1));reorder(ids);});
 list.addEventListener('input',e=>{const card=e.target.closest('.banner-card');if(card)card.querySelector('[data-banner-save]').disabled=!changed(card);});
 list.addEventListener('keydown',e=>{if(e.key==='Enter'&&e.target.matches('input'))e.target.closest('.banner-card').querySelector('[data-banner-save]').click();});
 function ask(title,text,action){const focus=document.activeElement,overflow=shell.root.style.overflow;document.querySelector('#student-confirm-heading').textContent=title;document.querySelector('#student-confirm-message').textContent=text;yes.textContent=action;no.textContent='Hủy';shell.root.style.overflow='hidden';shell.closeAll();dialog.showModal();no.focus();
  return new Promise(resolve=>{const answer=value=>{yes.onclick=no.onclick=dialog.oncancel=null;dialog.close();shell.root.style.overflow=overflow;focus?.focus({preventScroll:true});resolve(value);};yes.onclick=()=>answer(true);no.onclick=()=>answer(false);dialog.oncancel=e=>{e.preventDefault();answer(false);};});}
 list.addEventListener('click',async e=>{const button=e.target.closest('button');if(!button||busy)return;const card=button.closest('.banner-card'),id=card.dataset.id;
  if(button.matches('[data-banner-move]')){const ids=cards().map(c=>c.dataset.id),from=ids.indexOf(id),to=from+Number(button.dataset.bannerMove);if(to<0||to>=ids.length)return;[ids[from],ids[to]]=[ids[to],ids[from]];reorder(ids);return;}
  if(button.matches('[data-banner-toggle]')){run(async()=>toast((await send({op:'toggle',id})).message));return;}
  if(button.matches('[data-banner-delete]')){if(!await ask('Xóa ảnh này?','Ảnh sẽ bị xóa hẳn khỏi hệ thống.','Xóa ảnh'))return;run(async()=>toast((await send({op:'delete',id},id)).message));return;}
  if(button.matches('[data-banner-save]')){const [alt,link]=card.querySelectorAll('input');if(!link.checkValidity()){toast('Liên kết phải bắt đầu bằng http:// hoặc https://.',true);link.focus();return;}run(async()=>toast((await send({op:'update',id,alt:alt.value,link:link.value},id)).message));}
 });
 window.addEventListener('beforeunload',e=>{if(busy||cards().some(changed)){e.preventDefault();e.returnValue='';}});
})();
