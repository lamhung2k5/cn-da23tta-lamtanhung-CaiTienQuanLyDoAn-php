/* A validated server document opens in the existing Drawer; no second detail UI or client data fetch. */
(() => {
 const data=document.querySelector('#student-detail-context');if(!data||!window.TVUStudentPage)return;
 const selected=JSON.parse(data.textContent),template=document.querySelector('#student-document-'+CSS.escape(String(selected.id)));if(!template)return;
 const drawer=window.TVUStudentPage.drawer,shell=window.TVUWorkspaceShell,trigger=document.querySelector('[data-topic-card="'+selected.id+'"] [data-student-detail]')||document.querySelector('#home'),onClose=drawer.onClose;
 drawer.onClose=function(...args){onClose?.apply(this,args);const url=new URL(location.href);if(url.searchParams.get('drawer')===String(selected.id)){url.searchParams.delete('drawer');history.replaceState(history.state,'',url.pathname+url.search+url.hash);}};
 shell.closeAll();drawer.open({html:template.innerHTML,trigger,academic:{category:selected.category,label:selected.label}});
})();
