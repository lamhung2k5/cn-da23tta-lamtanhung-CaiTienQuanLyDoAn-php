// Compose the existing C13 dialog with a real assignment form; commit UI only after server success.
(() => {
 const root=document.querySelector('#leader-assignment');if(!root)return;
 const shell=window.TVUWorkspaceShell,dialog=document.querySelector('#student-confirm'),save=document.querySelector('#student-confirm-submit'),cancel=document.querySelector('#student-confirm-cancel');
 const form=root.querySelector('#assignment-editor').content.firstElementChild.cloneNode(true);dialog.querySelector('.topic-confirm-content').append(form);
 const teacher=form.querySelector('[name=giang_vien_cham_id]'),search=form.querySelector('[type=search]'),error=form.querySelector('#assignment-error'),status=form.querySelector('#assignment-status');let trigger=null,busy=false,current=0;
 const normal=s=>s.normalize('NFD').replace(/[\u0300-\u036f]/g,'').replaceAll('đ','d').toLocaleLowerCase('vi');
 const filter=()=>{let n=0;for(const opt of teacher.options){opt.hidden=opt.value!=='0'&&!normal(opt.text).includes(normal(search.value));if(opt.value!=='0'&&!opt.hidden)n++;}form.querySelector('#assignment-no-options').hidden=n>0;};search.addEventListener('input',filter);
 root.addEventListener('click',e=>{const b=e.target.closest('[data-assign]');if(!b||busy)return;trigger=b;current=Number(b.dataset.current);shell.closeAll();form.reset();form.querySelector('[name=dang_ky_id]').value=b.dataset.assign;form.querySelector('[name=version]').value=b.dataset.version;teacher.value=String(current);filter();error.hidden=status.hidden=true;document.querySelector('#student-confirm-heading').textContent=current?'Thay đổi phân công':'Phân công giảng viên chấm';document.querySelector('#student-confirm-message').textContent=b.dataset.student+'\n'+b.dataset.title;save.textContent='Lưu phân công';save.disabled=false;dialog.showModal();search.focus();});
 const close=()=>{if(!busy)dialog.close();};cancel.onclick=close;dialog.addEventListener('cancel',e=>{if(busy)e.preventDefault();});dialog.addEventListener('close',()=>trigger?.focus({preventScroll:true}));
 save.onclick=()=>form.requestSubmit();
 form.addEventListener('submit',async e=>{e.preventDefault();if(busy)return;const chosen=Number(teacher.value);if(chosen===current){error.textContent=current?'Giảng viên chấm chưa thay đổi.':'Vui lòng chọn giảng viên chấm.';error.hidden=false;return;}
  if(!chosen&&!form.dataset.confirmRemoval){form.dataset.confirmRemoval='true';error.textContent='Bấm Xác nhận hủy để hủy phân công hiện tại.';error.hidden=false;save.textContent='Xác nhận hủy';return;}
  busy=true;save.disabled=cancel.disabled=teacher.disabled=search.disabled=true;dialog.setAttribute('aria-busy','true');error.hidden=true;status.hidden=false;status.textContent='Đang lưu phân công…';
  const payload=new FormData(form);payload.set('giang_vien_cham_id',String(chosen));
  try{const response=await fetch(form.action,{method:'POST',body:payload,credentials:'same-origin',cache:'no-store',headers:{Accept:'application/json'}});let data;try{data=await response.json();}catch{throw Error('Không thể đọc phản hồi. Vui lòng thử lại.');}if(!response.ok||!data.success)throw Object.assign(Error(data.message||'Chưa thể lưu phân công.'),{status:response.status});
   try{sessionStorage.setItem('tvu-assignment-return',JSON.stringify({url:root.dataset.endpoint,top:shell.root.scrollTop,message:data.message}));}catch{}location.assign(root.dataset.endpoint);
  }catch(ex){error.textContent=ex.message;error.hidden=false;if([401,403,404,409].includes(ex.status)){status.textContent='Đóng hộp thoại và tải lại trang để cập nhật dữ liệu.';}else status.hidden=true;busy=false;save.disabled=cancel.disabled=teacher.disabled=search.disabled=false;dialog.removeAttribute('aria-busy');}
 });
 teacher.addEventListener('change',()=>{delete form.dataset.confirmRemoval;save.textContent='Lưu phân công';error.hidden=true;});dialog.addEventListener('close',()=>{delete form.dataset.confirmRemoval;});
 root.querySelector('.assignment-filters').addEventListener('change',e=>{if(e.target.matches('select')){e.currentTarget.querySelector('[name=search]').value=root.querySelector('.ls-search [name=search]').value;e.currentTarget.requestSubmit();}});
 try{const previous=JSON.parse(sessionStorage.getItem('tvu-assignment-return')||'null');sessionStorage.removeItem('tvu-assignment-return');if(previous?.url===root.dataset.endpoint){requestAnimationFrame(()=>shell.root.scrollTop=previous.top);const toast=document.querySelector('#student-toast');toast.textContent=previous.message;toast.hidden=false;}}catch{}
})();
