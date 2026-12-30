// Hộp xác nhận dùng chung #student-confirm: nút đóng ×, thẻ tóm tắt đối tượng, màu đỏ cho thao tác
// không hoàn tác và dấu * ở ô lý do bắt buộc. Các script trang vẫn tự mở hộp và xử lý nút như trước.
(() => {
 const dialog=document.querySelector('#student-confirm');if(!dialog)return;
 const submit=dialog.querySelector('#student-confirm-submit'),cancel=dialog.querySelector('#student-confirm-cancel'),message=dialog.querySelector('#student-confirm-message');
 const close=document.createElement('button');close.type='button';close.className='confirm-close';close.setAttribute('aria-label','Đóng hộp thoại');close.textContent='×';
 // Hộp chứa biểu mẫu riêng ẩn hàng nút chung: × dùng nút Hủy của biểu mẫu đó.
 close.onclick=()=>{const inner=dialog.querySelector('[data-account-cancel]');(inner&&!cancel.getClientRects().length?inner:cancel).click();};
 dialog.append(close);
 const clear=()=>{delete dialog.dataset.category;dialog.querySelectorAll('.confirm-subject,.confirm-note').forEach(el=>el.remove());};
 const make=(tag,className,text)=>{const el=document.createElement(tag);el.className=className;el.textContent=text;return el;};
 window.TVUConfirm={subject(data){
  clear();
  if(data.confirmCategory)dialog.dataset.category=data.confirmCategory;
  let last=message;
  if(data.confirmItem){const box=make('div','confirm-subject','');box.append(make('strong','',data.confirmItem));if(data.confirmMeta)box.append(make('span','',data.confirmMeta));last.after(box);last=box;}
  if(data.confirmNote)last.after(make('p','confirm-note',data.confirmNote));
 }};
 const destructive=/^(Xóa|Từ chối|Rút|Khóa|Gỡ|Bỏ thay đổi|Hủy phân công)/;
 const refresh=()=>{
  if(!dialog.open){clear();return;}
  submit.classList.toggle('is-danger',destructive.test(submit.textContent.trim()));
  const reason=dialog.querySelector('#workspace-confirm-reason'),label=dialog.querySelector('label[for="workspace-confirm-reason"]');
  if(!reason||!label)return;
  const star=label.querySelector('.field-required');
  if(!reason.required){star?.remove();return;}
  if(!star){const mark=make('span','field-required',' *');mark.setAttribute('aria-hidden','true');label.append(mark);}
 };
 new MutationObserver(refresh).observe(dialog,{attributes:true,attributeFilter:['open']});
 new MutationObserver(refresh).observe(submit,{childList:true,characterData:true,subtree:true});
})();
