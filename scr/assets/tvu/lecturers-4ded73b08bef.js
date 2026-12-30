// Production directory: filter only the already-public, server-rendered cards.
(() => {
 const main=document.querySelector('[data-lecturer-directory]');
 if(!main||main.dataset.unavailable==='true')return;
 const inputs=[...main.querySelectorAll('[name=lecturer-role]')],items=[...main.querySelectorAll('.lecturer-grid-item')];
 const summary=main.querySelector('#lecturer-results'),grid=main.querySelector('.lecturer-grid'),empty=main.querySelector('#lecturer-filter-empty'),strip=main.querySelector('.lecturer-filter-options');
 const keepSelectedVisible=()=>{
  const selected=inputs.find(input=>input.checked)?.closest('label');if(!selected||!strip)return;
  const a=selected.getBoundingClientRect(),b=strip.getBoundingClientRect(),left=a.left-b.left+strip.scrollLeft,right=left+a.width;
  if(left<strip.scrollLeft)strip.scrollLeft=left;else if(right>strip.scrollLeft+strip.clientWidth)strip.scrollLeft=right-strip.clientWidth;
 };
 const apply=()=>{
  const role=inputs.find(input=>input.checked)?.value||'all';let count=0;
  for(const item of items){item.hidden=role!=='all'&&item.dataset.lecturerRole!==role;if(!item.hidden)count++;}
  summary.textContent=`Hiển thị ${count}/${items.length} giảng viên`;
  if(grid)grid.hidden=count===0;
  if(empty)empty.hidden=count>0;
  keepSelectedVisible();
 };
 inputs.forEach(input=>input.addEventListener('change',apply));
 main.querySelector('[data-lecturer-reset-filter]')?.addEventListener('click',()=>{
  inputs.find(input=>input.value==='all').checked=true;apply();
  inputs[0].focus({preventScroll:true});
 });
 new ResizeObserver(keepSelectedVisible).observe(strip);
 apply();
})();
