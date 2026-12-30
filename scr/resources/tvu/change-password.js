// Production only: normal POST. The shared controller never performs password mutations.
(() => {const form=document.querySelector('#change-password-form');if(form)new TVUChangePassword.Controls({form,eye:tvuAuthEye});})();
