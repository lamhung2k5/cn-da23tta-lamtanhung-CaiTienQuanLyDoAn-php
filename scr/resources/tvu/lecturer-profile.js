(() => {
 const $=s=>document.querySelector(s),main=$('[data-lecturer-profile]');if(!main)return;
 const form=$('#profile-filter-form');form?.addEventListener('change',e=>{if(e.target.matches('[name=he_dao_tao]'))form.requestSubmit();});
 const navbar=$('header.navsurface'),layout=$('.profile-layout'),overview=$('.lecturer-overview');let frame=0;
 const measure=()=>{frame=0;if(!layout||!overview)return;const bottom=Math.max(0,navbar.getBoundingClientRect().bottom),two=getComputedStyle(layout).gridTemplateColumns.split(' ').filter(v=>parseFloat(v)>.1).length===2;document.documentElement.style.setProperty('--profile-navbar-bottom',bottom+'px');layout.classList.toggle('overview-too-tall',two&&overview.getBoundingClientRect().height>Math.min(innerHeight,window.visualViewport?.height||innerHeight)-bottom-32);};
 const schedule=()=>{if(!frame)frame=requestAnimationFrame(measure);};const observer=new ResizeObserver(schedule);observer.observe(navbar);if(overview)observer.observe(overview);window.addEventListener('scroll',schedule,{passive:true});window.addEventListener('resize',schedule);window.visualViewport?.addEventListener('resize',schedule);measure();
 const drawer=new TVUContextualDrawer($('#topic-layer-host'));
 document.addEventListener('click',e=>{const trigger=e.target.closest('[data-topic-open]');if(!trigger||!main.contains(trigger))return;const card=trigger.closest('[data-topic-card]'),template=document.getElementById('topic-document-'+trigger.dataset.topicOpen);if(!card||!(template instanceof HTMLTemplateElement))return;drawer.open({html:template.innerHTML,trigger,academic:{category:card.dataset.category,label:card.querySelector('.topic-ribbon-category').textContent},onClose:()=>card.classList.remove('is-selected')});card.classList.add('is-selected');});
})();
