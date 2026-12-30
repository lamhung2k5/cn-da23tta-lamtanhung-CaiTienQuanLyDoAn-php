// Authenticated disclosure only; session and logout policy remain server-side.
(() => {
 const trigger=document.querySelector('#ias-account-trigger'),panel=document.querySelector('#ias-account-panel');if(!trigger||!panel)return;
 const markCalendar=()=>{const nav=document.querySelector('#nav[data-navigation-context=student]');if(!nav||!location.pathname.endsWith('/index.php'))return;const home=nav.querySelector('[data-navigation-home]'),calendar=nav.querySelector('[data-navigation-calendar]'),selected=location.hash==='#calendar-title';for(const node of [home,calendar]){node.classList.remove('active');node.removeAttribute('aria-current');}const current=selected?calendar:home;current.classList.add('active');current.setAttribute('aria-current',selected?'location':'page');};window.addEventListener('hashchange',markCalendar);markCalendar();
 const header=trigger.closest('header'),menu=document.querySelector('#menu'),nav=document.querySelector('#nav');
 const position=()=>{panel.style.top=Math.max(0,header.getBoundingClientRect().bottom)+'px';};
 const close=(focus=false)=>{panel.hidden=true;trigger.setAttribute('aria-expanded','false');if(focus)trigger.focus({preventScroll:true});};
 trigger.addEventListener('click',()=>{const opening=panel.hidden;close();if(opening){document.dispatchEvent(new Event('tvu-account-open'));nav?.classList.remove('open');menu?.setAttribute('aria-expanded','false');header.querySelectorAll('details').forEach(d=>d.open=false);panel.hidden=false;trigger.setAttribute('aria-expanded','true');position();panel.querySelector('a,button')?.focus({preventScroll:true});}});
 document.addEventListener('pointerdown',e=>{if(!panel.hidden&&!panel.contains(e.target)&&!trigger.contains(e.target))close();});
 panel.addEventListener('focusout',e=>{if(e.relatedTarget&&!panel.contains(e.relatedTarget)&&!trigger.contains(e.relatedTarget))close();});
 document.addEventListener('keydown',e=>{if(e.key==='Escape'&&!panel.hidden){e.preventDefault();e.stopImmediatePropagation();close(true);}},true);
 document.addEventListener('tvu-close-account',()=>close());header.querySelectorAll('#nav summary,#menu').forEach(el=>el.addEventListener('click',()=>close()));
 new ResizeObserver(position).observe(header);window.addEventListener('resize',position);document.querySelector('#ias-shell')?.addEventListener('scroll',position,{passive:true});window.addEventListener('scroll',position,{passive:true});
})();
