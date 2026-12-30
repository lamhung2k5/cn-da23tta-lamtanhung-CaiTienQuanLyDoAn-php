// Production enhancement only: normal POST, existing backend authentication/CSRF.
(() => {
 const $=s=>document.querySelector(s),form=$('#login-form');if(!form)return;
 const email=$('#login-email'),password=$('#login-password'),toggle=$('#password-toggle'),button=$('#login-submit');let submitting=false;
 const error=(input,text)=>{input.setAttribute('aria-invalid','true');input.setAttribute('aria-describedby',input.id+'-error');const p=$('#'+input.id+'-error');p.textContent=text;p.hidden=false;};
 const clear=input=>{input.removeAttribute('aria-invalid');input.removeAttribute('aria-describedby');$('#'+input.id+'-error').hidden=true;};
 toggle.onclick=()=>{const visible=password.type==='password';password.type=visible?'text':'password';toggle.setAttribute('aria-pressed',String(visible));toggle.setAttribute('aria-label',visible?'Ẩn mật khẩu':'Hiện mật khẩu');toggle.innerHTML=tvuAuthEye(visible);};
 for(const input of[email,password])input.addEventListener('input',()=>clear(input));
 form.addEventListener('submit',event=>{if(submitting){event.preventDefault();return;}clear(email);clear(password);let first=null;if(!email.value.trim()){error(email,'Vui lòng nhập email.');first=email;}else if(email.validity.typeMismatch){error(email,'Vui lòng nhập địa chỉ email hợp lệ.');first=email;}if(!password.value){error(password,'Vui lòng nhập mật khẩu.');first=first||password;}if(first){event.preventDefault();first.focus();return;}submitting=true;button.disabled=true;button.textContent='Đang đăng nhập...';form.setAttribute('aria-busy','true');$('#login-status').textContent='Đang đăng nhập...';});
 const reset=()=>{submitting=false;button.disabled=false;button.textContent='Đăng nhập';form.setAttribute('aria-busy','false');$('#login-status').textContent='';};window.addEventListener('pageshow',reset);
 const invalid=form.querySelector('[aria-invalid=true]');if(invalid)invalid.focus();
})();
// Thông báo thành công ở trang đăng nhập: đóng được và tự ẩn. Lỗi nhập liệu vẫn giữ để người dùng sửa.
(() => {
 const done=document.querySelector('.auth-feedback[data-kind="success"]');if(!done)return;
 const close=document.createElement('button');close.type='button';close.className='auth-feedback-close';close.setAttribute('aria-label','Đóng thông báo');close.textContent='×';
 close.onclick=()=>done.remove();done.append(close);setTimeout(()=>done.remove(),15000);
})();
