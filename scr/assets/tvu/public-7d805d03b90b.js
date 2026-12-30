(() => {
 const $=s=>document.querySelector(s),root=document.documentElement;
 const updateTheme=()=>{
  const dark=root.dataset.theme==='dark';$('#theme').setAttribute('aria-pressed',String(dark));
  $('#theme').innerHTML=dark?'<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v3m0 14v3M2 12h3m14 0h3M5 5l2 2m10 10 2 2M19 5l-2 2M7 17l-2 2"/></svg>':'<svg viewBox="0 0 24 24"><path d="M20.5 14.5A9 9 0 0 1 9.5 3.5a9 9 0 1 0 11 11Z"/></svg>';
 };
 $('#theme').onclick=()=>{root.dataset.theme=root.dataset.theme==='dark'?'light':'dark';try{localStorage.setItem('tvu-theme',root.dataset.theme);}catch{}updateTheme();};updateTheme();
 $('#menu').onclick=()=>{$('#menu').setAttribute('aria-expanded',String($('#nav').classList.toggle('open')));};
 document.addEventListener('keydown',e=>{if(e.key==='Escape'){document.querySelectorAll('#nav details').forEach(d=>d.open=false);if($('#nav').classList.contains('open')){$('#nav').classList.remove('open');$('#menu').setAttribute('aria-expanded','false');$('#menu').focus();}}});
 document.addEventListener('click',e=>{if(!e.target.closest('#nav details'))document.querySelectorAll('#nav details').forEach(d=>d.open=false);});

})();
