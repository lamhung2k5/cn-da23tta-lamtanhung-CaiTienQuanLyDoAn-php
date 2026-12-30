// Reusable component controller. No role policy, demo controls or navigation destinations.
(() => {
 class TVUHoverSidebar {
  constructor({sidebar,backdrop,toggle,main,workspace,background=[]}){
   Object.assign(this,{sidebar,backdrop,toggle,main,workspace,background});this.opened=false;this.timer=null;this.suppressed=false;this.mode='auto';this.media=matchMedia('(hover: none), (max-width: 650px)');this.saved=[];
   sidebar.addEventListener('pointerenter',e=>{if(!this.mobile&&e.pointerType!=='touch'&&!this.suppressed){clearTimeout(this.timer);this.timer=setTimeout(()=>this.open('hover'),150);}});
   sidebar.addEventListener('pointerleave',e=>{if(e.pointerType==='touch')return;clearTimeout(this.timer);this.suppressed=false;if(!this.mobile&&!sidebar.contains(document.activeElement))this.close();});
   sidebar.addEventListener('focusin',()=>{if(!this.mobile&&!this.suppressed)this.open('focus');});
   sidebar.addEventListener('focusout',e=>{if(!this.mobile&&!sidebar.contains(e.relatedTarget))this.close();});
   toggle.addEventListener('click',()=>{if(this.opened)this.close({restore:true,suppress:true});else{this.suppressed=false;this.open('button');sidebar.querySelector(this.mobile?'[data-sidebar-close]':'a')?.focus({preventScroll:true});}});
   backdrop.addEventListener('click',()=>this.close({restore:true,suppress:true}));
   sidebar.querySelector('[data-sidebar-close]')?.addEventListener('click',()=>this.close({restore:true,suppress:true}));
   sidebar.addEventListener('click',e=>{const item=e.target.closest('[data-sidebar-item]');if(!item)return;e.preventDefault();this.setActive(item.dataset.sidebarItem);this.close({restore:true,suppress:true});sidebar.dispatchEvent(new CustomEvent('sidebar-select',{bubbles:true,detail:{id:item.dataset.sidebarItem,label:item.getAttribute('aria-label')}}));});
   document.addEventListener('keydown',e=>{if(e.key==='Escape'&&(this.opened||this.timer)){e.preventDefault();this.close({restore:true,suppress:true});}else if(this.mobile&&this.opened&&e.key==='Tab'){const nodes=[...sidebar.querySelectorAll('button,a')],first=nodes[0],last=nodes.at(-1);if(e.shiftKey&&document.activeElement===first){e.preventDefault();last.focus();}else if(!e.shiftKey&&document.activeElement===last){e.preventDefault();first.focus();}}});
   this.media.addEventListener('change',()=>this.updateMode());this.updateMode();
  }
  get mobile(){return this.mode==='mobile'||this.mode==='auto'&&this.media.matches;}
  setMode(mode='auto'){this.close({restore:this.sidebar.contains(document.activeElement)});this.mode=mode;this.updateMode();}
  updateMode(){this.close({restore:this.sidebar.contains(document.activeElement)});this.workspace.dataset.sidebarMode=this.mobile?'mobile':'desktop';this.sidebar.inert=this.mobile;this.sidebar.toggleAttribute('aria-hidden',this.mobile);if(this.mobile)this.sidebar.setAttribute('aria-hidden','true');}
  setActive(id){this.sidebar.querySelectorAll('[data-sidebar-item]').forEach(item=>{if(item.dataset.sidebarItem===id)item.setAttribute('aria-current','page');else item.removeAttribute('aria-current');});}
  open(source='manual'){
   clearTimeout(this.timer);this.timer=null;if(this.opened)return;this.opened=true;this.source=source;this.sidebar.inert=false;this.sidebar.removeAttribute('aria-hidden');this.sidebar.classList.add('is-open');this.backdrop.classList.add('is-visible');this.toggle.setAttribute('aria-expanded','true');this.main.inert=true;
   if(this.mobile){this.sidebar.setAttribute('role','dialog');this.sidebar.setAttribute('aria-modal','true');this.saved=this.background.map(el=>[el,el.inert]);this.background.forEach(el=>el.inert=true);this.previousOverflow=document.body.style.overflow;document.body.style.overflow='hidden';this.mainOverflow=this.main.style.overflow;this.main.style.overflow='hidden';this.scroll=[scrollX,scrollY];this.sidebar.querySelector('[data-sidebar-close]')?.focus({preventScroll:true});}
   this.sidebar.dispatchEvent(new CustomEvent('sidebar-state',{detail:{open:true,mobile:this.mobile}}));
  }
  close({restore=false,suppress=false}={}){
   clearTimeout(this.timer);this.timer=null;if(suppress)this.suppressed=true;const wasOpen=this.opened;this.opened=false;this.sidebar.classList.remove('is-open');this.backdrop.classList.remove('is-visible');this.toggle.setAttribute('aria-expanded','false');this.main.inert=false;
   if(this.saved.length){this.saved.forEach(([el,inert])=>el.inert=inert);this.saved=[];document.body.style.overflow=this.previousOverflow;this.main.style.overflow=this.mainOverflow;scrollTo(...this.scroll);}
   this.sidebar.removeAttribute('role');this.sidebar.removeAttribute('aria-modal');if(this.mobile){this.sidebar.inert=true;this.sidebar.setAttribute('aria-hidden','true');}
   if(restore)this.toggle.focus({preventScroll:true});if(wasOpen)this.sidebar.dispatchEvent(new CustomEvent('sidebar-state',{detail:{open:false,mobile:this.mobile}}));
  }
 }
 window.TVUHoverSidebar=TVUHoverSidebar;
})();
