// D3.2B+: non-modal detail drawer. Navbar remains interactive; main/footer are inert.
(() => {
 class ContextualDrawer {
  constructor(host){
   this.host=host;this.panel=host.querySelector('.topic-drawer');this.body=host.querySelector('.topic-drawer-body');this.footer=host.querySelector('.topic-drawer-footer');this.navbar=document.querySelector('header.navsurface');this.opened=false;this.frame=0;this.state='closed';this.motionVersion=0;
   this.boundary=()=>{if(this.frame)return;this.frame=requestAnimationFrame(()=>{this.frame=0;this.measure();});};
   new ResizeObserver(this.boundary).observe(this.navbar);
   new MutationObserver(()=>{if(this.opened)this.prepareForm();}).observe(this.body,{childList:true,subtree:true,attributes:true,attributeFilter:['required']});
   window.addEventListener('scroll',this.boundary,{passive:true});window.addEventListener('resize',this.boundary);
   window.visualViewport?.addEventListener('resize',this.boundary);window.visualViewport?.addEventListener('scroll',this.boundary);
   host.querySelector('.topic-drawer-close').onclick=()=>this.close();host.querySelector('.topic-contextual-backdrop').onclick=()=>this.close();
   window.addEventListener('keydown',e=>{
    if(!this.opened||e.key!=='Escape'||document.querySelector('dialog:modal'))return;
    e.preventDefault();e.stopImmediatePropagation();
    const dropdown=this.navbar.querySelector('details[open]');
    if(dropdown){dropdown.open=false;dropdown.querySelector('summary').focus({preventScroll:true});return;}
    const nav=this.navbar.querySelector('#nav');if(nav?.classList.contains('open')){nav.classList.remove('open');const menu=document.querySelector('#menu');menu.setAttribute('aria-expanded','false');menu.focus({preventScroll:true});return;}
    this.close();
   },true);
   window.addEventListener('click',e=>{if(!this.opened)return;const a=e.target.closest?.('a[href]');if(a&&this.navbar.contains(a))this.close({navigation:true});},true);
   document.addEventListener('focusin',e=>{if(!this.opened||document.querySelector('dialog:modal'))return;const skip=document.querySelector('.skip-link');if(e.target===skip){this.body.focus({preventScroll:true});}});
  }
  // Biểu mẫu: đánh dấu * cho ô bắt buộc và đưa con trỏ vào ô nhập đầu tiên khi vừa mở.
  prepareForm(){
   for(const control of this.body.querySelectorAll('form :is(input,select,textarea)')){
    if(['hidden','radio','checkbox'].includes(control.type))continue;
    const label=control.closest('label')||(control.id?this.body.querySelector('label[for="'+CSS.escape(control.id)+'"]'):null);if(!label)continue;
    const mark=label.querySelector('.field-required');
    if(!control.required){mark?.remove();continue;}
    if(mark||label.textContent.includes('*'))continue;
    const text=[...label.childNodes].find(n=>n.nodeType===3&&n.textContent.trim());if(!text)continue;
    const star=document.createElement('span');star.className='field-required';star.setAttribute('aria-hidden','true');star.textContent=' *';
    // Gói chữ và dấu * chung một dòng, kể cả khi nhãn xếp theo cột.
    const line=document.createElement('span');text.before(line);text.textContent=text.textContent.trimEnd();line.append(text,star);
   }
   // Đợi một khung hình để hộp chọn tự dựng thay xong <select> gốc.
   requestAnimationFrame(()=>{
    if(!this.opened||![this.panel,document.body].includes(document.activeElement))return;
    const first=[...this.body.querySelectorAll('form :is(input:not([type=hidden]):not([type=radio]):not([type=checkbox]),textarea,select,.tvu-combobox-trigger)')].find(el=>!el.disabled&&!el.readOnly&&el.getClientRects().length);
    first?.focus({preventScroll:true});
   });
  }
  measure(){
   const rect=this.navbar.getBoundingClientRect();
   document.documentElement.style.setProperty('--topic-navbar-bottom',Math.max(0,rect.bottom)+'px');
   if(!this.opened)return;
   const visual=window.visualViewport,bottom=visual?visual.offsetTop+visual.height:window.innerHeight;
   const top=Math.min(Math.max(0,rect.bottom),bottom);
   this.host.style.top=top+'px';this.host.style.height=Math.max(0,bottom-top)+'px';this.host.style.bottom='auto';
   const left=visual?.offsetLeft||0,availableWidth=Math.max(0,document.body.getBoundingClientRect().right-left);
   this.host.style.left=left+'px';this.host.style.width=Math.min(visual?.width||document.documentElement.clientWidth,availableWidth)+'px';this.host.style.right='auto';
  }
  configureAcademic(academic,width){
   const header=this.panel.querySelector('.topic-drawer-header'),close=header.querySelector('.topic-drawer-close');
   this.panel.classList.toggle('is-academic',!!academic);this.panel.classList.toggle('topic-academic',!!academic);
   if(academic){
    this.panel.dataset.category=academic.category;
    if(['640','720'].includes(String(width)))this.panel.dataset.academicWidth=String(width);else delete this.panel.dataset.academicWidth;
    let actions=header.querySelector('.topic-academic-header-actions');
    if(!actions){actions=document.createElement('div');actions.className='topic-academic-header-actions';const category=document.createElement('span'),separator=document.createElement('span');category.className='topic-drawer-category';separator.className='topic-header-separator';separator.setAttribute('aria-hidden','true');actions.append(category,separator,close);header.append(actions);}
    actions.querySelector('.topic-drawer-category').textContent=academic.label;
   }else{
    delete this.panel.dataset.category;delete this.panel.dataset.academicWidth;
    const actions=header.querySelector('.topic-academic-header-actions');if(actions){header.append(close);actions.remove();}
   }
  }
  open({html,footer='',trigger,large=false,academic=null,width=null,onClose=()=>{}}){
   const wasActive=this.state!=='closed';
   this.cancelMotion();
   if(wasActive){this.sectionNavigation?.destroy();this.onClose();}
   this.trigger=trigger;this.onClose=onClose;if(!wasActive)this.scroll={x:scrollX,y:scrollY};
   if(!wasActive)this.inertTargets=[document.querySelector('main'),document.querySelector('body>footer'),document.querySelector('.topic-lab-controls')].filter(Boolean).map(el=>[el,el.inert]);
   if(!wasActive)this.styles={overflow:document.documentElement.style.overflow,gutter:document.documentElement.style.scrollbarGutter,bodyOverflow:document.body.style.overflow};
   window.TVUTopicCombobox?.instances.forEach(c=>c.close());
   this.opened=true;this.host.hidden=false;this.panel.classList.toggle('is-large',large);this.configureAcademic(academic,width);
   // Only escaped component output is accepted by the caller; no remote HTML is loaded.
   this.body.innerHTML=html;this.footer.innerHTML=footer;this.body.scrollTop=0;
   this.sectionNavigation?.destroy();this.sectionNavigation=academic&&window.TVUTopicSectionNavigation?new window.TVUTopicSectionNavigation(this.body):null;
   this.inertTargets.forEach(([el])=>el.inert=true);
   // Lock the root only: body overflow:hidden would become the sticky ancestor.
   document.documentElement.style.scrollbarGutter='stable';document.documentElement.style.overflow='hidden';
   this.measure();this.setState('opening');
   // Commit the off-screen start frame before applying the entering state.
   void this.panel.offsetWidth;
   this.host.classList.add('is-open');this.panel.tabIndex=-1;this.panel.focus({preventScroll:true});this.prepareForm();
   this.afterMotion(280,()=>this.setState('open'));
  }
  close({navigation=false,restore=true}={}){
   if(this.state==='closed'||this.state==='closing')return;
   this.cancelMotion();this.setState('closing');this.host.classList.remove('is-open');
   const finish=()=>this.finishClose({navigation,restore});
   if(navigation)finish();else this.afterMotion(240,finish);
  }
  setState(state){this.state=state;this.host.dataset.drawerState=state;}
  cancelMotion(){this.motionVersion++;clearTimeout(this.motionTimer);if(this.motionEnd)this.panel.removeEventListener('transitionend',this.motionEnd);this.motionEnd=null;}
  afterMotion(duration,callback){
   const version=this.motionVersion;
   const done=()=>{if(version!==this.motionVersion)return;this.cancelMotion();callback();};
   if(matchMedia('(prefers-reduced-motion:reduce)').matches){done();return;}
   this.motionEnd=e=>{if(e.target===this.panel&&e.propertyName==='transform')done();};
   this.panel.addEventListener('transitionend',this.motionEnd);this.motionTimer=setTimeout(done,duration+100);
  }
  finishClose({navigation=false,restore=true}={}){
   this.cancelMotion();this.opened=false;this.setState('closed');this.host.hidden=true;this.host.classList.remove('is-open');
   this.sectionNavigation?.destroy();this.sectionNavigation=null;
   this.inertTargets.forEach(([el,inert])=>el.inert=inert);
   document.documentElement.style.overflow=this.styles.overflow;document.documentElement.style.scrollbarGutter=this.styles.gutter;document.body.style.overflow=this.styles.bodyOverflow;
   if(!navigation&&restore){const root=document.documentElement,behavior=root.style.scrollBehavior;root.style.scrollBehavior='auto';window.scrollTo(this.scroll.x,this.scroll.y);root.style.scrollBehavior=behavior;if(this.trigger?.isConnected&&!this.trigger.disabled&&!this.trigger.closest('[inert]')&&this.trigger.getClientRects().length)this.trigger.focus({preventScroll:true});}
   this.onClose();
  }
 }
 window.TVUContextualDrawer=ContextualDrawer;
})();
