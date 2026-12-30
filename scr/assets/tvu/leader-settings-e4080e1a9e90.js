(() => {
 const root=document.querySelector('#leader-settings');if(!root)return;const shell=window.TVUWorkspaceShell,forms=[...root.querySelectorAll('[data-settings-form]')],dialog=document.querySelector('#student-confirm'),confirm=document.querySelector('#student-confirm-submit'),cancel=document.querySelector('#student-confirm-cancel');let busy=false,pending=null,focus=null,scroll=null;
 const toast=(message,error=false,kind='')=>{const t=document.querySelector('#student-toast');t.dataset.kind=kind;t.textContent=message;t.setAttribute('role',error?'alert':'status');t.hidden=false;};
 const flash=document.querySelector('.student-flash');if(flash){toast(flash.textContent,flash.getAttribute('role')==='alert');flash.hidden=true;}
 const snapshots=new Map();forms.forEach(form=>{const fallback=form.querySelector('.settings-confirm-fallback');if(fallback){fallback.hidden=true;fallback.querySelector('input').required=false;}snapshots.set(form,new URLSearchParams(new FormData(form)).toString());});
 const dirty=()=>forms.some(form=>new URLSearchParams(new FormData(form)).toString()!==snapshots.get(form));
 function close(){if(!busy)dialog.close();}cancel.onclick=close;dialog.addEventListener('keydown',e=>{if(e.key==='Escape'){e.preventDefault();e.stopPropagation();close();}});dialog.addEventListener('cancel',e=>{if(busy)e.preventDefault();});dialog.addEventListener('close',()=>{if(scroll){shell.root.style.overflow=scroll.overflow;shell.root.scrollTop=scroll.top;scroll=null;}focus?.focus({preventScroll:true});pending=null;});
 function ask(title,message,action,trigger){pending=action;focus=trigger;document.querySelector('#student-confirm-heading').textContent=title;document.querySelector('#student-confirm-message').textContent=message;confirm.textContent=action.label||(action.url?'Bỏ thay đổi':'Lưu thay đổi');scroll={top:shell.root.scrollTop,overflow:shell.root.style.overflow};shell.root.style.overflow='hidden';shell.closeAll();dialog.showModal();cancel.focus();}
 confirm.onclick=()=>{const action=pending;dialog.close();if(action?.url){snapshots.clear();forms.length=0;location.assign(action.url);}else if(action?.form)save(action.form);else action?.run?.();};
 root.querySelectorAll('[data-settings-tab]').forEach(link=>link.addEventListener('click',e=>{if(busy){e.preventDefault();return;}if(e.ctrlKey||e.metaKey||e.shiftKey||e.altKey||!dirty())return;e.preventDefault();ask('Bỏ thay đổi chưa lưu?','Các thay đổi chưa lưu sẽ không được giữ khi chuyển mục.',{url:link.href},link);}));
 window.addEventListener('beforeunload',e=>{if(!busy&&dirty()){e.preventDefault();e.returnValue='';}});
  /* Save buttons stay off until something differs from what was loaded. */
 forms.filter(form=>form.hasAttribute('data-save-when-changed')).forEach(form=>{const button=form.querySelector('[type=submit]');if(!button)return;const update=()=>button.disabled=new URLSearchParams(new FormData(form)).toString()===snapshots.get(form);form.addEventListener('input',update);form.addEventListener('change',update);update();});
 /* Support tab: live preview of the public page and the same format checks the server applies. */
 const supportRules={email:[input=>input.validity.typeMismatch,'Email hỗ trợ không hợp lệ.'],dien_thoai:[input=>!/^[0-9+(). \-]{0,40}$/.test(input.value.trim()),'Số điện thoại hỗ trợ không hợp lệ.']};
 const unmarkField=input=>{input.removeAttribute('aria-invalid');input.removeAttribute('aria-describedby');input.closest('.tm-form-field')?.querySelector('.settings-field-error')?.remove();};
 function checkField(input){const rule=supportRules[input.name];if(!rule||!rule[0](input))return true;unmarkField(input);const p=document.createElement('p');p.className='settings-field-error';p.id='error-'+input.name;p.textContent=rule[1];input.setAttribute('aria-invalid','true');input.setAttribute('aria-describedby',p.id);input.closest('.tm-form-field').append(p);return false;}
 function checkSupport(form){const bad=Object.keys(supportRules).map(name=>form.elements.namedItem(name)).filter(input=>!checkField(input));bad[0]?.focus();return !bad.length;}
 forms.filter(form=>form.dataset.op==='support').forEach(form=>{form.noValidate=true;const preview=form.querySelector('.support-preview'),part=name=>preview.querySelector('[data-preview="'+name+'"]');
  const render=()=>{for(const name of['email','dien_thoai']){const value=form.elements.namedItem(name).value.trim();part(name).textContent=value;preview.querySelector('[data-preview-row="'+name+'"]').hidden=!value;}preview.querySelector('[data-preview-empty]').hidden=!!(form.elements.namedItem('email').value.trim()||form.elements.namedItem('dien_thoai').value.trim());};
  form.addEventListener('input',e=>{unmarkField(e.target);render();});form.addEventListener('focusout',e=>{if(e.target.matches('input'))checkField(e.target);});render();});
  /* Hạn mức hướng dẫn: đặt chung, tìm tên, đếm ô đã đổi. Máy chủ vẫn kiểm tra lại khi lưu. */
 forms.filter(form=>form.dataset.op==='limits').forEach(form=>{form.noValidate=true;
  const inputs=[...form.querySelectorAll('input[data-group]')],rows=[...form.querySelectorAll('tbody tr')],search=form.querySelector('[data-limits-search]'),bulk=form.querySelector('[data-limits-bulk]'),count=form.querySelector('[data-limits-count]');
  search.hidden=false;bulk.hidden=false;
  const update=()=>{let changed=0;for(const input of inputs){const on=input.value!==input.defaultValue;changed+=on;input.classList.toggle('is-changed',on);const badge=input.parentElement.querySelector('[data-full]'),limit=Number(input.value);badge.hidden=input.value===''||(limit>0&&Number(input.dataset.used)<limit);badge.textContent=limit===0?'Không nhận':'Đã đủ';}count.textContent=changed?changed+' ô đã đổi':'';};
  form.addEventListener('input',e=>{if(e.target.matches('input[data-group]'))e.target.removeAttribute('aria-invalid');update();});
  const apply=()=>{let any=false;for(const source of form.querySelectorAll('[data-bulk]')){if(source.value==='')continue;any=true;for(const input of inputs)if(input.dataset.group===source.dataset.bulk)input.value=source.value;}if(!any){toast('Nhập số ở ít nhất một hệ rồi bấm Áp dụng.',false,'info');return;}update();form.dispatchEvent(new Event('change',{bubbles:true}));toast('Đã điền vào các ô. Kiểm tra rồi bấm Lưu thay đổi.',false,'info');};
  form.querySelector('[data-bulk-apply]').addEventListener('click',apply);
  const fold=text=>text.normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/[đĐ]/g,'d').toLowerCase();
  search.addEventListener('input',()=>{const term=fold(search.value.trim());let shown=0;for(const row of rows){row.hidden=!fold(row.dataset.searchText).includes(term);shown+=!row.hidden;}form.querySelector('[data-limits-none]').hidden=!!shown;});
  form.addEventListener('keydown',e=>{if(e.key!=='Enter'||!e.target.matches('input'))return;if(e.target===search||e.target.dataset.bulk){e.preventDefault();if(e.target.dataset.bulk)apply();}});
  update();});
 function submitLimits(form,trigger){const inputs=[...form.querySelectorAll('input[data-group]')],bad=inputs.filter(input=>!/^\d{1,3}$/.test(input.value)||Number(input.value)>100);
  if(bad.length){bad.forEach(input=>input.setAttribute('aria-invalid','true'));const search=form.querySelector('[data-limits-search]');search.value='';search.dispatchEvent(new Event('input',{bubbles:true}));bad[0].focus();toast('Chưa lưu. Hạn mức phải là số từ 0 đến 100.',true);return;}
  const lowered=inputs.filter(input=>input.value!==input.defaultValue&&Number(input.value)<Number(input.dataset.used));
  if(!lowered.length){save(form);return;}
  ask('Đặt thấp hơn số đang hướng dẫn?',lowered.length+' ô có hạn mức thấp hơn số sinh viên đang hướng dẫn. Sinh viên đã nhận vẫn giữ nguyên, chỉ không nhận thêm.',{form},trigger);}
  for(const form of forms){
  const preview=form.querySelector('[data-plan-preview]');if(preview){const number=form.querySelector('[name^=so_ke_hoach]'),date=form.querySelector('[name^=ngay_ke_hoach]');const render=()=>{preview.textContent=number.value.trim()&&date.value?'Kế hoạch số '+number.value.trim()+'/KH-KT&CN ngày '+date.value.split('-').reverse().join('/'):'';};form.addEventListener('input',render);render();}
  form.addEventListener('submit',e=>{e.preventDefault();if(busy)return;if(form.dataset.op.startsWith('round_')){saveRounds();return;}if(form.dataset.op==='support'&&!checkSupport(form))return;if(form.dataset.op==='limits'){submitLimits(form,e.submitter);return;}if(form.dataset.op==='modes'){const changes=[],data=new FormData(form);for(const group of form.querySelectorAll('[data-mode]')){const name=group.dataset.mode,previous=data.get('cu_'+name),chosen=group.querySelector('input:checked');if(chosen&&chosen.value!==previous){const before=group.querySelector('input[value="'+previous+'"]')?.dataset.label;changes.push(group.dataset.modeLabel+': '+before+' → '+chosen.dataset.label);}}if(!changes.length){toast('Cơ chế đăng ký chưa thay đổi.',false,'info');return;}ask('Xác nhận đổi cơ chế đăng ký',changes.join('\n')+'\nCác đăng ký hiện có được giữ nguyên.',{form},e.submitter);}else if(form.dataset.op==='pause'){if(new URLSearchParams(new FormData(form)).toString()===snapshots.get(form)){toast('Trạng thái đăng ký chưa thay đổi.',false,'info');return;}const closing=new FormData(form).get('cho_phep_dang_ky')==='0';ask(closing?'Tạm đóng đăng ký?':'Mở đăng ký theo lịch?',closing?'Sinh viên của cả hai hệ sẽ không đăng ký được cho đến khi mở lại.':'Sinh viên đăng ký được trong khoảng thời gian đã lưu của từng hệ.',{form},e.submitter);}else save(form);});
 }
 async function save(form){if(busy)return;busy=true;const drafts=forms.filter(other=>other!==form&&new URLSearchParams(new FormData(other)).toString()!==snapshots.get(other)).map(other=>({op:other.dataset.op,values:[...new FormData(other)].filter(([name])=>name!=='csrf_token'&&name!=='xac_nhan')}));const payload=new FormData(form);if(form.dataset.op==='modes')payload.set('xac_nhan','1');const message=form.querySelector('.settings-form-message');message.hidden=true;form.querySelectorAll('[aria-invalid]').forEach(el=>{el.removeAttribute('aria-invalid');el.removeAttribute('aria-describedby');});form.querySelectorAll('.settings-field-error').forEach(el=>el.remove());const disabled=[...form.elements].map(el=>[el,el.disabled]);disabled.forEach(([el])=>el.disabled=true);form.setAttribute('aria-busy','true');
  try{const response=await fetch(form.action,{method:'POST',body:payload,credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});let data;try{data=await response.json();}catch{throw Error('Không thể đọc phản hồi. Vui lòng thử lại.');}if(!response.ok||!data.success)throw Object.assign(Error(data.message||'Chưa thể lưu cài đặt.'),{fields:data.fields,status:response.status});
   try{sessionStorage.setItem('tvu-settings-return',JSON.stringify({tab:root.dataset.tab,top:shell.root.scrollTop,message:data.message,drafts}));}catch{}forms.length=0;location.assign(data.redirect);
  }catch(error){message.textContent=error.message;message.hidden=false;for(const [field,text]of Object.entries(error.fields||{})){const input=form.elements.namedItem(field);if(!input?.setAttribute)continue;const p=document.createElement('p');p.className='settings-field-error';p.id='error-'+field;p.textContent=text;input.setAttribute('aria-invalid','true');input.setAttribute('aria-describedby',p.id);input.after(p);}if([401,403,409].includes(error.status)){const a=document.createElement('a');a.href=location.href;a.textContent='Tải lại trang';a.addEventListener('click',()=>{forms.length=0;});message.append(document.createTextNode(' '),a);}disabled.forEach(([el,was])=>el.disabled=was);form.removeAttribute('aria-busy');busy=false;(form.querySelector('[aria-invalid]')||message).focus?.();toast(error.message,true);}
 }
 const saveRounds=roundTabs();
 try{const state=JSON.parse(sessionStorage.getItem('tvu-settings-return')||'null');sessionStorage.removeItem('tvu-settings-return');if(state?.tab===root.dataset.tab){for(const draft of state.drafts||[]){const form=forms.find(f=>f.dataset.op===draft.op);if(!form)continue;for(const [name,value]of draft.values){const el=form.elements.namedItem(name);if(el&&!el.disabled)el.value=value;}form.dispatchEvent(new Event('input',{bubbles:true}));}requestAnimationFrame(()=>shell.root.scrollTop=state.top);toast(state.message);}}catch{}
 /* Đợt đồ án: hai tab hệ, một thanh lưu cho các nhóm đã sửa; mỗi nhóm vẫn lưu bằng thao tác riêng. */
 function roundTabs(){
  const box=root.querySelector('[data-round-tabs]');if(!box)return ()=>{};
  const rounds=forms.filter(f=>f.dataset.op.startsWith('round_')),tabs=[...box.querySelectorAll('[data-round-tab]')],bar=root.querySelector('[data-round-bar]'),button=bar.querySelector('[data-round-save]'),summary=bar.querySelector('[data-round-summary]');
  const encode=form=>new URLSearchParams(new FormData(form)).toString(),changed=()=>rounds.filter(f=>encode(f)!==snapshots.get(f)||[...f.elements].some(el=>el.validity?.badInput));
  const show=group=>{tabs.forEach(tab=>{const on=tab.dataset.roundTab===group;tab.setAttribute('aria-selected',String(on));tab.tabIndex=on?0:-1;});box.querySelectorAll('[data-round-panel]').forEach(p=>p.hidden=p.dataset.roundPanel!==group);box.querySelectorAll('[data-round-copy]').forEach(c=>c.hidden=c.dataset.roundTarget!==group);try{sessionStorage.setItem('tvu-round-tab',group);}catch{}};
  const refresh=()=>{const list=changed();button.disabled=!list.length;summary.textContent=list.length?'Chưa lưu: '+list.map(f=>f.dataset.roundLabel).join(', ')+'.':'Chưa có thay đổi.';tabs.forEach(tab=>tab.querySelector('.round-dirty').hidden=!list.some(f=>f.dataset.op==='round_'+tab.dataset.roundTab));};
  const format=(value,type)=>{const m=/^(\d{4})-(\d\d)-(\d\d)(?:T(\d\d:\d\d))?/.exec(value);return m?m[3]+'/'+m[2]+'/'+m[1]+(type==='datetime-local'&&m[4]?' '+m[4]:''):'';};
  const titles=()=>root.querySelectorAll('input[type=date],input[type=datetime-local]').forEach(input=>input.title=format(input.value,input.type));
  const unmark=input=>{input.removeAttribute('aria-invalid');input.removeAttribute('aria-describedby');input.closest('.tm-form-field')?.querySelector('.settings-field-error')?.remove();};
  const mark=(input,text)=>{unmark(input);const p=document.createElement('p');p.className='settings-field-error';p.id='error-'+input.name;p.textContent=text;input.setAttribute('aria-invalid','true');input.setAttribute('aria-describedby',p.id);input.closest('.tm-form-field').append(p);};
  /* Field checks only; the order between stages is decided by the server. full=false skips "missing" messages while still typing. */
  function problems(form,full){
   const found=new Map(),el=name=>form.elements.namedItem(name),add=(input,text)=>{if(input&&!found.has(input))found.set(input,text);},empty=input=>!input.value&&!input.validity.badInput,missing='Vui lòng nhập trường này.';
   for(const input of form.querySelectorAll('input:not([type=hidden])')){if(input.validity.badInput)add(input,input.type==='date'?'Nhập đủ ngày, tháng, năm.':'Nhập đủ ngày, tháng, năm và giờ.');else if(full&&input.required&&!input.value)add(input,missing);}
   for(const from of form.querySelectorAll('input[name$="_bat_dau"]')){
    const base=from.name.slice(0,-8),to=el(base+'_ket_thuc'),room=el(base+'_phong');
    if(from.value&&to.value&&to.value<from.value)add(to,'Thời gian kết thúc không được trước thời gian bắt đầu.');
    if(!full)continue;
    if(empty(from)&&!empty(to))add(from,missing);if(!empty(from)&&empty(to))add(to,missing);
    if(room?.value.trim()&&empty(from)&&empty(to))add(from,'Nhập thời gian trước khi nhập phòng.');
   }
   const number=form.querySelector('[name^=so_ke_hoach]'),date=form.querySelector('[name^=ngay_ke_hoach]');
   if(full&&number&&date){if(!number.value.trim()&&date.value)add(number,missing);if(number.value.trim()&&empty(date))add(date,missing);}
   return found;
  }
  rounds.forEach(form=>{form.noValidate=true;
   form.addEventListener('input',e=>unmark(e.target));
   form.addEventListener('focusout',e=>{if(!e.target.matches('input'))return;const found=problems(form,false),partner=form.elements.namedItem(e.target.name.replace(/_bat_dau$/,'_ket_thuc'));for(const input of [e.target,partner]){if(!input?.matches?.('input'))continue;if(found.has(input))mark(input,found.get(input));}refresh();});
  });
  root.addEventListener('input',()=>{titles();refresh();});root.addEventListener('change',()=>{titles();refresh();});
  box.querySelector('[role=tablist]').hidden=false;box.classList.add('has-tabs');bar.hidden=false;root.querySelectorAll('[data-round-fallback]').forEach(el=>el.hidden=true);
  tabs.forEach((tab,i)=>{tab.onclick=()=>show(tab.dataset.roundTab);tab.onkeydown=e=>{if(e.key!=='ArrowLeft'&&e.key!=='ArrowRight')return;e.preventDefault();const next=tabs[(i+1)%tabs.length];show(next.dataset.roundTab);next.focus();};});
  let first=box.querySelector('[aria-invalid]')?.closest('[data-round-panel]')?.dataset.roundPanel;if(!first){try{first=sessionStorage.getItem('tvu-round-tab');}catch{}}
  show(tabs.some(t=>t.dataset.roundTab===first)?first:tabs.find(t=>t.getAttribute('aria-selected')==='true').dataset.roundTab);
  box.querySelectorAll('[data-round-copy]').forEach(copy=>{copy.onclick=()=>{const from=copy.dataset.roundCopy,to=copy.dataset.roundTarget,source=rounds.find(f=>f.dataset.op==='round_'+from),target=rounds.find(f=>f.dataset.op==='round_'+to);
   const pairs=[...target.querySelectorAll('input[name^="dang_ky_"],input[name^="moc_"]')].map(input=>[input,source.elements.namedItem(input.name.replace('_'+to+'_','_'+from+'_'))]).filter(([input,other])=>other&&input.value!==other.value);
   if(!pairs.length){toast('Lịch của hai hệ đang giống nhau.',false,'info');return;}
   const apply=()=>{for(const[input,other]of pairs){input.value=other.value;unmark(input);}titles();refresh();toast('Đã sao chép từ '+copy.dataset.sourceLabel+'. Hãy kiểm tra rồi bấm Lưu thay đổi.');};
   if(!pairs.some(([input])=>input.value)){apply();return;}
   ask('Sao chép lịch từ '+copy.dataset.sourceLabel+' sang '+target.dataset.roundLabel+'?','Ngày giờ và phòng đang có của '+target.dataset.roundLabel+', kể cả lịch đăng ký, sẽ được thay bằng của '+copy.dataset.sourceLabel+'. Số và ngày kế hoạch giữ nguyên. Chưa lưu cho đến khi bạn bấm Lưu thay đổi.',{label:'Sao chép',run:apply},copy);};});
  const clearErrors=form=>{form.querySelector('.settings-form-message').hidden=true;form.querySelectorAll('[aria-invalid]').forEach(el=>{el.removeAttribute('aria-invalid');el.removeAttribute('aria-describedby');});form.querySelectorAll('.settings-field-error').forEach(el=>el.remove());};
  const showError=(form,error)=>{const message=form.querySelector('.settings-form-message');message.textContent=error.message;message.hidden=false;for(const[field,text]of Object.entries(error.fields||{})){const input=form.elements.namedItem(field);if(!input?.setAttribute)continue;const p=document.createElement('p');p.className='settings-field-error';p.id='error-'+field;p.textContent=text;input.setAttribute('aria-invalid','true');input.setAttribute('aria-describedby',p.id);input.closest('.tm-form-field').append(p);}
   if([401,403,409].includes(error.status)){const a=document.createElement('a');a.href=location.href;a.textContent='Tải lại trang';message.append(document.createTextNode(' '),a);}
   const panel=form.closest('[data-round-panel]');if(panel)show(panel.dataset.roundPanel);const target=form.querySelector('[aria-invalid]')||message;target.scrollIntoView({block:'center'});target.focus?.({preventScroll:true});};
  // Takes new versions and status labels from the server without reloading, so other unsaved input stays.
  async function sync(done){const response=await fetch(location.href,{credentials:'same-origin',cache:'no-store'});if(!response.ok)throw Error();const doc=new DOMParser().parseFromString(await response.text(),'text/html');
   for(const form of done){const fresh=doc.querySelector('[data-settings-form][data-op="'+form.dataset.op+'"]');form.elements.namedItem('version').value=fresh.querySelector('[name=version]').value;snapshots.set(form,encode(form));
   }
   root.querySelectorAll('[data-round-now]').forEach(now=>{const next=doc.querySelector('[data-round-now="'+now.dataset.roundNow+'"]');if(next){now.dataset.state=next.dataset.state;now.innerHTML=next.innerHTML;}});}
  async function saveRounds(){
   const list=changed();if(busy||!list.length)return;rounds.forEach(clearErrors);
   const invalid=list.flatMap(form=>[...problems(form,true)].map(([input,text])=>[form,input,text]));
   if(invalid.length){for(const[,input,text]of invalid)mark(input,text);const[form,input]=invalid[0],panel=form.closest('[data-round-panel]');if(panel)show(panel.dataset.roundPanel);input.scrollIntoView({block:'center'});input.focus({preventScroll:true});toast('Chưa lưu. Kiểm tra '+invalid.length+' trường được đánh dấu.',true);return;}
   busy=true;const done=[];let failed=null;
   const payloads=list.map(form=>[form,new FormData(form)]),locked=rounds.flatMap(f=>[...f.elements]).map(el=>[el,el.disabled]);locked.forEach(([el])=>el.disabled=true);
   button.disabled=true;button.textContent='Đang lưu…';bar.setAttribute('aria-busy','true');
   for(const[form,body]of payloads){try{const response=await fetch(form.action,{method:'POST',body,credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});let data;try{data=await response.json();}catch{throw Error('Không thể đọc phản hồi. Vui lòng thử lại.');}if(!response.ok||!data.success)throw Object.assign(Error(data.message||'Chưa thể lưu cài đặt.'),{fields:data.fields,status:response.status});done.push(form);}catch(error){failed=[form,error];break;}}
   locked.forEach(([el,was])=>el.disabled=was);
   let synced=true;if(done.length){try{await sync(done);}catch{synced=false;}}
   button.textContent='Lưu thay đổi';bar.removeAttribute('aria-busy');busy=false;refresh();
   const names=done.map(f=>f.dataset.roundLabel).join(', ');
   if(failed){showError(...failed);toast((names?'Đã lưu '+names+'. ':'')+'Chưa lưu '+failed[0].dataset.roundLabel+': '+failed[1].message,true);}
   else toast(synced?'Đã lưu '+names+'.':'Đã lưu '+names+'. Hãy tải lại trang trước khi sửa tiếp.',!synced);
  }
  button.onclick=saveRounds;titles();refresh();return saveRounds;
 }
 const legacy={'#tab-ke-hoach':'dot-do-an','#tab-gioi-han':'dot-do-an','#tab-dang-ky':'dot-do-an','#ho-tro-mat-khau':'ho-tro'}[location.hash];if(legacy&&legacy!==root.dataset.tab){const url=new URL(root.dataset.base);url.searchParams.set('tab',legacy);location.replace(url);}
})();
