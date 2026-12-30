// Existing C13 handles confirmation, reason validation, duplicate protection and native POST.
(() => {
 const root=document.querySelector('#lecturer-review');if(!root)return;
 const flash=document.querySelector('.student-flash'),toast=document.querySelector('#student-toast');
 if(flash&&toast){const message=document.createElement('span');message.textContent=flash.textContent;const close=document.createElement('button');close.type='button';close.textContent='×';close.dataset.reviewToastClose='';close.setAttribute('aria-label','Đóng thông báo');close.onclick=()=>toast.hidden=true;toast.replaceChildren(message,close);toast.setAttribute('role',flash.getAttribute('role')||'status');toast.hidden=false;flash.hidden=true;}
 const legacy=root.querySelector('[data-review-open]');if(legacy)legacy.click();
})();
