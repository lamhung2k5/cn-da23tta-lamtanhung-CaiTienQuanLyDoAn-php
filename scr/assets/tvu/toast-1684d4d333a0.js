// Shared look and behaviour for #student-toast. Page scripts keep writing its text, role and hidden state
// as before; this adds the status icon, the close button and the enter/leave transition around that.
// Optional one-shot hints set before showing: data-kind="success|error|warning|info" and data-title.
(() => {
 const toast=document.querySelector('#student-toast');if(!toast)return;
 const icons={success:'<circle cx="12" cy="12" r="9"/><path d="m8 12 3 3 5-6"/>',error:'<circle cx="12" cy="12" r="9"/><path d="m9 9 6 6m0-6-6 6"/>',warning:'<path d="M12 4 2.5 20h19Z"/><path d="M12 10v4m0 3v.01"/>',info:'<circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8v.01"/>',close:'<path d="m7 7 10 10M17 7 7 17"/>'};
 // Icons carry no text, so the toast's textContent stays the message itself.
 const svg=name=>'<svg viewBox="0 0 24 24" aria-hidden="true" focusable="false">'+icons[name]+'</svg>';
 let timer=null,auto=null;
 // Messages close by themselves; problems stay a little longer. Hovering or focusing the toast holds it.
 const stop=()=>clearTimeout(auto);
 const start=()=>{stop();if(!toast.hidden)auto=setTimeout(dismiss,['error','warning'].includes(toast.dataset.tone)?20000:15000);};
 toast.addEventListener('mouseenter',stop);toast.addEventListener('mouseleave',start);toast.addEventListener('focusin',stop);toast.addEventListener('focusout',start);
 // Thông báo sau một thao tác (thanh .student-flash) luôn chuyển thành toast: có nút đóng và tự ẩn.
 const flash=document.querySelector('.student-flash');
 if(flash){toast.textContent=flash.textContent.trim();toast.setAttribute('role',flash.getAttribute('role')||'status');toast.hidden=false;flash.remove();}
 const observer=new MutationObserver(records=>apply(records.some(r=>r.type==='childList'||r.type==='characterData'||r.attributeName==='hidden')));
 const watch=()=>observer.observe(toast,{childList:true,subtree:true,characterData:true,attributes:true,attributeFilter:['hidden','role']});
 function dismiss(){
  if(matchMedia('(prefers-reduced-motion: reduce)').matches){toast.hidden=true;return;}
  toast.classList.add('is-leaving');timer=setTimeout(()=>{toast.hidden=true;toast.classList.remove('is-leaving');},180);
 }
 function apply(replay){
  observer.disconnect();
  if(!toast.querySelector(':scope>.toast-body')&&toast.textContent.trim()){
   const icon=document.createElement('span'),body=document.createElement('div'),close=document.createElement('button');
   const kind=icons[toast.dataset.kind]&&toast.dataset.kind!=='close'?toast.dataset.kind:toast.getAttribute('role')==='alert'?'error':'success';
   icon.className='toast-icon';icon.innerHTML=svg(kind);body.className='toast-body';body.append(...toast.childNodes);
   if(toast.dataset.title){const title=document.createElement('strong');title.className='toast-title';title.textContent=toast.dataset.title;body.prepend(title);}
   close.type='button';close.className='toast-close';close.setAttribute('aria-label','Đóng thông báo');close.innerHTML=svg('close');close.onclick=dismiss;
   toast.append(icon,body,close);toast.dataset.tone=kind;delete toast.dataset.kind;delete toast.dataset.title;replay=true;
  }
  if(replay&&!toast.hidden){clearTimeout(timer);toast.classList.remove('is-leaving','is-entering');void toast.offsetWidth;toast.classList.add('is-entering');start();}
  watch();
 }
 apply(true);
})();
