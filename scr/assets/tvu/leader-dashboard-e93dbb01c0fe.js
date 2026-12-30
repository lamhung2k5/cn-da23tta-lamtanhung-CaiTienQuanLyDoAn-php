// Reuse the active workspace Drawer and C13; fetch only role-protected live PHP output.
(() => {
 const root=document.querySelector('#leader-dashboard');if(!root)return;
 const drawer=window.TVUStudentPage.drawer,shell=window.TVUWorkspaceShell,endpoint=root.dataset.endpoint;
 let controller=null,sequence=0;
 function toast(message,error=false){const el=document.querySelector('#student-toast');el.replaceChildren();const content=document.createElement('div');content.className='leader-toast-content';const text=document.createElement('span');text.textContent=message;const close=document.createElement('button');close.type='button';close.className='leader-toast-close';close.textContent='×';close.setAttribute('aria-label','Đóng thông báo');close.onclick=()=>el.hidden=true;content.append(text,close);el.append(content);el.setAttribute('role',error?'alert':'status');el.hidden=false;}
 const flash=document.querySelector('.student-flash');if(flash){toast(flash.textContent,flash.getAttribute('role')==='alert');flash.hidden=true;}
 const close=drawer.close.bind(drawer);drawer.close=options=>{controller?.abort();sequence++;close(options);};
 async function open(id,trigger){controller?.abort();controller=new AbortController();const current=++sequence;shell.closeAll();drawer.open({html:'<div class="leader-panel-state" role="status">Đang tải đề tài…</div>',trigger,academic:null});document.querySelector('#topic-drawer-heading').textContent='Chi tiết đề tài';
  try{const url=new URL(endpoint);url.searchParams.set('api','topic');url.searchParams.set('id',String(id));const response=await fetch(url,{signal:controller.signal,credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});let result;try{result=await response.json();}catch{throw Error('Không thể đọc phản hồi. Vui lòng thử lại.');}if(!response.ok||!result.success)throw Error(result.message||'Chưa thể tải chi tiết đề tài.');if(current!==sequence)return;drawer.open({html:result.html,footer:result.footer,trigger,academic:{category:result.category,label:result.categoryLabel},width:720});document.querySelector('#topic-drawer-heading').textContent='Chi tiết đề tài';
  }catch(error){if(error.name==='AbortError'||current!==sequence)return;const box=document.createElement('div');box.className='leader-panel-state';box.setAttribute('role','alert');const p=document.createElement('p');p.textContent=error.message;const button=document.createElement('button');button.type='button';button.className='topic-button';button.textContent='Thử lại';button.onclick=()=>open(id,trigger);box.append(p,button);drawer.body.replaceChildren(box);drawer.footer.replaceChildren();toast(error.message,true);}
 }
 document.addEventListener('click',e=>{const trigger=e.target.closest('[data-leader-topic]');if(!trigger||e.ctrlKey||e.metaKey||e.shiftKey||e.altKey)return;e.preventDefault();open(trigger.dataset.leaderTopic,trigger);});
 window.TVULeaderDashboard={open};
})();
