(() => {const form=document.querySelector('#leader-export-filters');if(!form)return;form.addEventListener('change',e=>{if(e.target.matches('select'))form.requestSubmit();});})();
