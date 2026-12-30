// Shared production composition for the existing role sidebar and public Header.
(() => {
 const q=s=>document.querySelector(s),root=q('#ias-shell')||q('#authenticated-shell'),header=q('#ias-header'),sidebar=q('.portal-sidebar');if(!root||!header||!sidebar)return;
 const publicPage=root.id==='authenticated-shell',main=q('#ias-main'),workspace=q('#ias-workspace'),toggle=q('#ias-menu');
 sidebar.style.transition='none';
 const navigation=new TVUHoverSidebar({sidebar,backdrop:q('.sidebar-overlay'),toggle,main,workspace,background:[header,q('#ias-topbar')].filter(Boolean)});
 requestAnimationFrame(()=>requestAnimationFrame(()=>sidebar.style.removeProperty('transition')));
 sidebar.addEventListener('sidebar-select',e=>{const a=sidebar.querySelector('[data-sidebar-item="'+CSS.escape(e.detail.id)+'"]');if(a)location.assign(a.href);});
 const closePublic=()=>{q('#nav')?.classList.remove('open');q('#menu')?.setAttribute('aria-expanded','false');header.querySelectorAll('details').forEach(d=>d.open=false);document.dispatchEvent(new Event('tvu-close-account'));};
 sidebar.addEventListener('sidebar-state',e=>{if(e.detail.open)closePublic();});document.addEventListener('tvu-account-open',()=>navigation.close({suppress:true}));
 header.querySelectorAll('#nav summary,#menu').forEach(el=>el.addEventListener('click',()=>navigation.close({suppress:true})));
 const geometry=()=>{const rect=header.getBoundingClientRect();root.style.setProperty('--ias-shell-height',(publicPage?innerHeight:root.clientHeight)+'px');root.style.setProperty('--ias-header-height',rect.height+'px');root.style.setProperty('--ias-header-bottom',Math.max(0,rect.bottom)+'px');root.style.setProperty('--ias-popup-top',Math.max(0,rect.bottom)+'px');const topbar=q('#ias-topbar');header.classList.toggle('is-sticky',!!topbar&&topbar.getBoundingClientRect().bottom<=(publicPage?0:root.getBoundingClientRect().top));};
 (publicPage?window:root).addEventListener('scroll',geometry,{passive:true});new ResizeObserver(geometry).observe(header);new ResizeObserver(geometry).observe(root);window.addEventListener('resize',geometry);geometry();
 // The existing detail drawer owns main-content focus/scroll. Disable the rail too,
 // while leaving the public Header usable as the drawer contract requires.
 if(publicPage){const host=q('#topic-layer-host');if(host){let prior=null;const footer=main.querySelector(':scope > footer');const sync=()=>{if(!host.hidden&&prior===null){navigation.close({suppress:true});prior=[sidebar.inert,toggle.disabled,footer?.inert];sidebar.inert=true;toggle.disabled=true;if(footer)footer.inert=true;}else if(host.hidden&&prior!==null){sidebar.inert=prior[0];toggle.disabled=prior[1];if(footer)footer.inert=prior[2];prior=null;}};new MutationObserver(sync).observe(host,{attributes:true,attributeFilter:['hidden']});sync();}
 document.addEventListener('click',e=>{if(e.target.closest('[data-topic-open],[data-student-detail],[data-profile-topic-open]'))navigation.close({suppress:true});},true);
 }
 const shell={root,header,navigation,closeAll(){navigation.close({suppress:true});closePublic();}};
 window.TVUWorkspaceShell=shell;if(!publicPage)window.TVUStudentShell=shell;
})();
