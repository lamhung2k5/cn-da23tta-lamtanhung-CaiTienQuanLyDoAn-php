// Production IAS2 composition: real hrefs and server-rendered identity; no role/fixture adapter.
(() => {
 const q=s=>document.querySelector(s),root=q('#ias-shell'),header=q('#ias-header'),sidebar=q('.portal-sidebar');if(!root||!header||!sidebar)return;
 sidebar.style.transition='none';
 const navigation=new TVUHoverSidebar({sidebar,backdrop:q('.sidebar-overlay'),toggle:q('#ias-menu'),main:q('#ias-main'),workspace:q('#ias-workspace'),background:[header]});
 requestAnimationFrame(()=>requestAnimationFrame(()=>sidebar.style.removeProperty('transition')));
 sidebar.addEventListener('sidebar-select',e=>{const a=sidebar.querySelector('[data-sidebar-item="'+CSS.escape(e.detail.id)+'"]');if(a)location.assign(a.href);});
 const closePublic=()=>{q('#nav').classList.remove('open');q('#menu').setAttribute('aria-expanded','false');header.querySelectorAll('details').forEach(d=>d.open=false);document.dispatchEvent(new Event('tvu-close-account'));};
 sidebar.addEventListener('sidebar-state',e=>{if(e.detail.open)closePublic();});document.addEventListener('tvu-account-open',()=>navigation.close({suppress:true}));
 header.querySelectorAll('#nav summary,#menu').forEach(el=>el.addEventListener('click',()=>navigation.close({suppress:true})));
 const geometry=()=>{const rect=header.getBoundingClientRect();root.style.setProperty('--ias-shell-height',root.clientHeight+'px');root.style.setProperty('--ias-header-height',rect.height+'px');root.style.setProperty('--ias-header-bottom',rect.bottom+'px');root.style.setProperty('--ias-popup-top',rect.bottom+'px');header.classList.toggle('is-sticky',q('#ias-topbar').getBoundingClientRect().bottom<=root.getBoundingClientRect().top);};
 root.addEventListener('scroll',geometry,{passive:true});new ResizeObserver(geometry).observe(header);new ResizeObserver(geometry).observe(root);window.addEventListener('resize',geometry);geometry();
 window.TVUStudentShell={root,header,navigation,closeAll(){navigation.close({suppress:true});closePublic();}};
})();
