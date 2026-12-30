/* Enhance feedback and lock the shared shell while its existing C13 is open. POST handling stays shared. */
(() => {
 if(!document.querySelector('.personal-notifications'))return;
 const flash=document.querySelector('.student-flash'),toast=document.querySelector('#student-toast'),dialog=document.querySelector('#student-confirm'),shell=window.TVUWorkspaceShell;let scroll=null;
 if(flash&&toast){toast.textContent=flash.textContent;toast.setAttribute('role',flash.getAttribute('role')==='alert'?'alert':'status');toast.hidden=false;flash.hidden=true;}
 if(!dialog||!shell)return;
 new MutationObserver(()=>{if(dialog.open&&!scroll){scroll={top:shell.root.scrollTop,overflow:shell.root.style.overflow};shell.root.style.overflow='hidden';}else if(!dialog.open&&scroll){shell.root.style.overflow=scroll.overflow;shell.root.scrollTop=scroll.top;scroll=null;}}).observe(dialog,{attributes:true,attributeFilter:['open']});
})();
