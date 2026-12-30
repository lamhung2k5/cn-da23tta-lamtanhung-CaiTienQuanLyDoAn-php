// TN2+: automatic activation; one shared panel, no duplicated section data.
(() => {
 class TopicSectionNavigation {
  constructor(body){
   this.body=body;this.document=body.querySelector('.topic-academic-document');this.nav=this.document?.querySelector('.topic-section-navigation');this.abort=new AbortController();
   if(!this.nav)return;
   this.sections=[...this.document.querySelectorAll('[data-reading-section]')];this.items=[...this.nav.querySelectorAll('[role=tab]')];this.panel=this.document.querySelector('[role=tabpanel]');
   this.measure=()=>this.body.style.setProperty('--topic-section-nav-height',this.nav.getBoundingClientRect().height+'px');
   this.observer=new ResizeObserver(this.measure);this.observer.observe(this.nav);
   this.nav.addEventListener('click',e=>{const item=e.target.closest('[role=tab]');if(item)this.activate(item.dataset.readingTarget);},{signal:this.abort.signal});
   this.nav.addEventListener('keydown',e=>{
    if(!['ArrowLeft','ArrowRight','Home','End'].includes(e.key))return;
    const index=this.items.indexOf(document.activeElement);if(index<0)return;e.preventDefault();
    const next=e.key==='Home'?0:e.key==='End'?this.items.length-1:(index+(e.key==='ArrowRight'?1:-1)+this.items.length)%this.items.length;
    this.items[next].focus({preventScroll:true});this.activate(this.items[next].dataset.readingTarget);
   },{signal:this.abort.signal});this.measure();
  }
  activate(key){
   const selected=this.items.find(item=>item.dataset.readingTarget===key);if(!selected)return;
   const navTop=this.nav.getBoundingClientRect().top-this.body.getBoundingClientRect().top+this.body.scrollTop,wasSticky=this.body.scrollTop>=navTop-1;
   for(const item of this.items){const active=item===selected;item.setAttribute('aria-selected',String(active));item.tabIndex=active?0:-1;}
   for(const section of this.sections)section.hidden=key!=='all'&&section.dataset.readingSection!==key;
   this.panel.classList.toggle('is-single',key!=='all');this.panel.setAttribute('aria-labelledby',selected.id);
   if(wasSticky)this.body.scrollTop=Math.min(navTop,this.body.scrollHeight-this.body.clientHeight);
   const left=selected.offsetLeft,right=left+selected.offsetWidth;
   if(left<this.nav.scrollLeft)this.nav.scrollLeft=left;else if(right>this.nav.scrollLeft+this.nav.clientWidth)this.nav.scrollLeft=right-this.nav.clientWidth;
  }
  destroy(){this.abort.abort();this.observer?.disconnect();this.body.style.removeProperty('--topic-section-nav-height');}
 }
 window.TVUTopicSectionNavigation=TopicSectionNavigation;
})();
