// Production public catalog: server-filtered data and escaped PHP templates only.
(() => {
 const $=s=>document.querySelector(s),form=$('#topic-catalog-form');if(!form)return;
 const search=$('#topic-search'),clear=$('#topic-search-clear'),panel=$('#topic-filter-panel');
 const drawer=new window.TVUContextualDrawer($('#topic-layer-host'));
 form.addEventListener('change',e=>{if(e.target.matches('[name=he_dao_tao],#topic-lecturer,#topic-sort')){search.value=search.dataset.applied;form.requestSubmit();}});
 search.addEventListener('input',()=>clear.hidden=!search.value);
 clear.addEventListener('click',()=>{search.value='';form.requestSubmit();});
 $('#topic-filter-toggle').onclick=()=>{const open=panel.classList.toggle('is-mobile-open');$('#topic-filter-toggle').setAttribute('aria-expanded',String(open));};
 const media=matchMedia('(max-width:1023px)');
 const responsive=()=>{const slot=media.matches?'mobile':'desktop';$('#topic-'+slot+'-filter-slot').append(panel);$('#topic-'+slot+'-sort-slot').append($('#topic-sort').closest('label'));};
 media.addEventListener('change',responsive);responsive();
 const tallFilter=()=>panel.classList.toggle('is-tall',!media.matches&&panel.getBoundingClientRect().height>innerHeight-document.querySelector('header.navsurface').getBoundingClientRect().bottom-32);
 new ResizeObserver(tallFilter).observe(panel);window.addEventListener('resize',tallFilter);tallFilter();
 document.addEventListener('click',e=>{
  const trigger=e.target.closest('[data-topic-open]');if(!trigger)return;
  const card=trigger.closest('[data-topic-card]'),template=document.getElementById('topic-document-'+trigger.dataset.topicOpen);if(!card||!(template instanceof HTMLTemplateElement))return;
  drawer.open({html:template.innerHTML,trigger,academic:{category:card.dataset.category,label:card.querySelector('.topic-ribbon-category').textContent},onClose:()=>card.classList.remove('is-selected')});
  card.classList.add('is-selected');
 });
})();
