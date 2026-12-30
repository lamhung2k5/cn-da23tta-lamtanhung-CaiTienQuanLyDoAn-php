// Student production behavior. All data and eligibility originate in PHP; all writes use existing endpoints.
(() => {
 const q=s=>document.querySelector(s),shell=window.TVUStudentShell;if(!shell)return;
 class StudentDrawer extends TVUContextualDrawer {
  open(options){if(!this.opened){this.rootState={top:shell.root.scrollTop,overflow:shell.root.style.overflow};this.extra=[q('.portal-sidebar'),q('.ias-footer')].map(el=>[el,el.inert]);}super.open(options);document.documentElement.style.scrollbarGutter=this.styles.gutter;shell.root.style.overflow='hidden';this.extra.forEach(([el])=>el.inert=true);this.measure();}
  finishClose(options={}){this.extra?.forEach(([el,inert])=>el.inert=inert);if(this.rootState){shell.root.style.overflow=this.rootState.overflow;shell.root.scrollTop=this.rootState.top;}super.finishClose(options);}
 }
 const drawer=new StudentDrawer(q('#topic-layer-host'));shell.root.addEventListener('scroll',drawer.boundary,{passive:true});
 document.addEventListener('click',e=>{const trigger=e.target.closest('[data-student-detail]');if(!trigger||e.ctrlKey||e.metaKey||e.shiftKey||e.altKey)return;const template=q('#student-document-'+CSS.escape(trigger.dataset.studentDetail)),card=trigger.closest('[data-topic-card]');if(!template||!card)return;e.preventDefault();shell.closeAll();drawer.open({html:template.innerHTML,trigger,academic:{category:card.dataset.category,label:card.querySelector('.topic-ribbon-category').textContent}});});
 shell.header.addEventListener('click',e=>{if(drawer.opened&&e.target.closest('a,button,summary'))drawer.close({navigation:true,restore:false});},true);
 const form=q('#student-filter-form'),panel=q('#st-filter'),search=q('#st-search'),clear=q('#student-search-clear');
 if(form&&panel){
  document.addEventListener('change',e=>{if(e.target.form===form&&e.target.matches('select')){search.value=search.dataset.applied;form.requestSubmit();}});
  search.addEventListener('input',()=>clear.hidden=!search.value);clear.onclick=()=>{search.value='';form.requestSubmit();};
  q('#st-filter-toggle').onclick=()=>{const open=panel.classList.toggle('is-mobile-open');q('#st-filter-toggle').setAttribute('aria-expanded',String(open));};
  const narrow=matchMedia('(max-width:1023px)'),place=()=>{q(narrow.matches?'#st-mobile-filter-slot':'#st-desktop-filter-slot').append(panel);tall();};
  function tall(){panel.classList.toggle('is-tall',!narrow.matches&&panel.getBoundingClientRect().height>innerHeight-shell.header.getBoundingClientRect().bottom-32);}
  narrow.addEventListener('change',place);window.addEventListener('resize',tall);new ResizeObserver(tall).observe(panel);place();
 }
 const dialog=q('#student-confirm'),submit=q('#student-confirm-submit'),cancel=q('#student-confirm-cancel');let pending=null,busy=false,trigger=null;
 const toast=(message,error=false)=>{const el=q('#student-toast');el.textContent=message;el.setAttribute('role',error?'alert':'status');el.hidden=false;};
 document.addEventListener('submit',e=>{const form=e.target;if(form.matches('[data-student-register],[data-student-delete]')){e.preventDefault();if(busy)return;shell.closeAll();pending=form;trigger=e.submitter;q('#student-confirm-heading').textContent=form.dataset.confirmTitle;q('#student-confirm-message').textContent=form.dataset.confirmMessage;submit.textContent=trigger.textContent.trim();dialog.showModal();cancel.focus();}else if(form.matches('[data-student-follow]')){if(form.dataset.pending){e.preventDefault();return;}form.dataset.pending='true';form.setAttribute('aria-busy','true');form.querySelector('button').disabled=true;}});
 cancel.onclick=()=>{if(!busy)dialog.close();};dialog.addEventListener('cancel',e=>{if(busy)e.preventDefault();});dialog.addEventListener('close',()=>{if(!busy){pending=null;trigger?.focus({preventScroll:true});}});
 document.addEventListener('keydown',e=>{if(busy&&dialog.open&&e.key==='Escape'){e.preventDefault();e.stopImmediatePropagation();}},true);
 submit.onclick=async()=>{if(!pending||busy)return;busy=true;submit.disabled=cancel.disabled=true;dialog.setAttribute('aria-busy','true');submit.textContent='Đang xử lý…';const target=pending;
  if(target.matches('[data-student-register]')){HTMLFormElement.prototype.submit.call(target);return;}
  try{const response=await fetch(target.action,{method:'POST',body:new FormData(target),headers:{Accept:'application/json','X-Requested-With':'XMLHttpRequest'},credentials:'same-origin'});const data=await response.json();if(!response.ok||!data.success)throw new Error(data.message||'Không thể xóa đăng ký. Vui lòng thử lại.');location.reload();}
  catch(error){busy=false;submit.disabled=cancel.disabled=false;dialog.removeAttribute('aria-busy');dialog.close();toast(error.message||'Không thể kết nối. Vui lòng thử lại.',true);trigger?.focus({preventScroll:true});}
 };
 const data=JSON.parse(q('#student-page-data').textContent),start=performance.now(),serverNow=Date.parse(data.serverNow);
 const classNames={before:'upcoming',closed:'ended',unconfigured:'missing'};
 function tick(){const now=serverNow+performance.now()-start;for(const schedule of data.schedules){const el=q('[data-student-schedule="'+schedule.category+'"]');if(!el)continue;const a=Date.parse(schedule.open),b=Date.parse(schedule.close);let state=schedule.state;if(state==='before'&&now>=a)state=now>b?'closed':'open';if(state==='open'&&now>b)state='closed';const running=state==='open'||state==='before';const remaining=running?Math.max(0,Math.ceil(((state==='before'?a:b)-now)/1000)):0;const values=[Math.floor(remaining/86400),Math.floor(remaining/3600)%24,Math.floor(remaining/60)%60,remaining%60];el.querySelectorAll('.digit b').forEach((n,i)=>n.textContent=running||state==='closed'?String(values[i]).padStart(2,'0'):'—');el.dataset.clockState=classNames[state]||state;const status=el.querySelector('.status');status.className='status '+(classNames[state]||state);status.textContent={open:'Đang mở đăng ký',before:'Chưa mở đăng ký',closed:'Đã hết hạn đăng ký',paused:'Đăng ký đang tạm đóng',unconfigured:'Chưa thiết lập lịch đăng ký'}[state];if(state==='closed'){document.querySelectorAll('[data-student-register]').forEach(form=>{if(form.closest('[data-category]').dataset.category===schedule.category)form.querySelector('button').disabled=true;});}const boundary=state==='before'?schedule.open:schedule.close;if(boundary){el.querySelector('time').dateTime=boundary;el.querySelector('time').textContent=new Date(boundary).toLocaleString('vi-VN',{timeZone:'Asia/Ho_Chi_Minh',hour:'2-digit',minute:'2-digit',day:'2-digit',month:'2-digit',year:'numeric',hourCycle:'h23'});el.querySelector('.clockfoot>span').textContent=state==='before'?'Bắt đầu:':'Kết thúc:';}}}
 tick();setInterval(tick,1000);window.TVUStudentPage={drawer};
})();
