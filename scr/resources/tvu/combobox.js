// Shared dropdown for every single-choice <select>. The native select stays in the form and keeps the
// value, so submitting works as before and the page still works without this script.
// data-search="placeholder" adds a search box for long lists; data-native leaves a select untouched.
(() => {
 const fold=s=>s.normalize('NFD').replace(/[\u0300-\u036f]/g,'').replace(/[đĐ]/g,'d').toLowerCase();
 const selector='select:not([multiple]):not([data-native])',valueProperty=Object.getOwnPropertyDescriptor(HTMLSelectElement.prototype,'value');
 const instances=new Set();let serial=0;
 function enhance(select){
  if(select.dataset.enhanced||!select.matches(selector))return;select.dataset.enhanced='true';
  const make=(tag,className)=>Object.assign(document.createElement(tag),{className});
  const box=make('div','tvu-combobox'),trigger=make('button','tvu-combobox-trigger'),value=make('span','tvu-combobox-value'),panel=make('div','tvu-combobox-panel'),list=make('ul','tvu-combobox-list');
  const searchable=select.dataset.search!==undefined,input=searchable?make('input','tvu-combobox-search'):null,empty=searchable?make('p','tvu-combobox-empty'):null;
  const id=(select.id||'tvu-select-'+(++serial))+'-combobox';
  const label=select.id?document.querySelector('label[for="'+CSS.escape(select.id)+'"]'):null,wrapper=label?null:select.closest('label');
  // A select wrapped by its label has no label[for]; keep the label's own words as the name.
  const caption=wrapper?[...wrapper.childNodes].filter(n=>n.nodeType===3).map(n=>n.textContent).join(' ').trim():(select.getAttribute('aria-label')||'');
  const height=select.offsetHeight;if(height)trigger.style.minHeight=height+'px';
  trigger.type='button';trigger.id=id;trigger.setAttribute('aria-haspopup','listbox');trigger.setAttribute('aria-expanded','false');trigger.setAttribute('aria-controls',id+'-list');value.id=id+'-value';trigger.append(value);
  if(label){label.id=label.id||id+'-label';label.htmlFor=id;trigger.setAttribute('aria-labelledby',label.id+' '+value.id);}
  list.id=id+'-list';list.setAttribute('role','listbox');
  if(searchable){
   input.type='text';input.autocomplete='off';input.spellcheck=false;input.placeholder=select.dataset.search||'Nhập để tìm…';
   input.setAttribute('role','combobox');input.setAttribute('aria-label',input.placeholder);input.setAttribute('aria-autocomplete','list');input.setAttribute('aria-expanded','true');input.setAttribute('aria-controls',list.id);
   empty.setAttribute('role','status');empty.textContent=select.dataset.empty||'Không có kết quả phù hợp';
  }
  panel.hidden=true;panel.classList.toggle('is-searchable',searchable);panel.append(...(searchable?[input,list,empty]:[list]));
  select.before(box);box.append(trigger,panel,select);select.hidden=true;
  let shown=[],active=-1;const holder=searchable?input:trigger;
  const sync=()=>{const text=select.selectedOptions[0]?.textContent.trim()??'';value.textContent=text;trigger.disabled=select.matches(':disabled');if(caption)trigger.setAttribute('aria-label',caption+': '+text);if(trigger.disabled)close(false);};
  function close(refocus){if(panel.hidden)return;const inside=box.contains(document.activeElement);panel.hidden=true;trigger.setAttribute('aria-expanded','false');holder.removeAttribute('aria-activedescendant');if(refocus&&inside)trigger.focus({preventScroll:true});}
  // Scrolls the list only, so opening or moving through it never scrolls the page.
  function highlight(index){
   active=index;[...list.children].forEach((li,i)=>li.classList.toggle('is-active',i===index));const li=list.children[index];
   if(!li){holder.removeAttribute('aria-activedescendant');return;}
   holder.setAttribute('aria-activedescendant',li.id);
   if(li.offsetTop<list.scrollTop)list.scrollTop=li.offsetTop;else if(li.offsetTop+li.offsetHeight>list.scrollTop+list.clientHeight)list.scrollTop=li.offsetTop+li.offsetHeight-list.clientHeight;
  }
  function render(){
   const needle=searchable?fold(input.value.trim().normalize('NFC')):'';list.textContent='';
   shown=[...select.options].filter(o=>!o.hidden&&!o.disabled&&(!needle||(o.value!==''&&o.value!=='0'&&fold(o.textContent.normalize('NFC')).includes(needle))));
   shown.forEach((option,i)=>{
    const li=document.createElement('li'),text=option.textContent.trim().normalize('NFC'),at=needle?fold(text).indexOf(needle):-1;
    li.id=id+'-option-'+i;li.setAttribute('role','option');li.setAttribute('aria-selected',String(option.selected));
    // NFC keeps one character per letter, so positions in the folded text match the original.
    if(at<0)li.textContent=text;else{const mark=document.createElement('strong');mark.textContent=text.slice(at,at+needle.length);li.append(text.slice(0,at),mark,text.slice(at+needle.length));}
    li.onclick=()=>choose(option.value);list.append(li);
   });
   list.hidden=!shown.length;if(empty)empty.hidden=!!shown.length;list.scrollTop=0;
   highlight(needle?(shown.length?0:-1):shown.findIndex(o=>o.selected));
  }
  function open(){
   if(searchable)input.value='';panel.hidden=false;trigger.setAttribute('aria-expanded','true');render();
   // Keep the list on screen when the control sits near the right edge.
   panel.classList.remove('is-end');panel.classList.toggle('is-end',panel.getBoundingClientRect().right>document.documentElement.clientWidth-8);
   // On touch screens wait for a tap on the search box, so the keyboard does not cover the list.
   (!searchable||matchMedia('(pointer:coarse)').matches?trigger:input).focus({preventScroll:true});
  }
  function choose(next){const changed=select.value!==next;select.value=next;close(true);if(changed){select.dispatchEvent(new Event('input',{bubbles:true}));select.dispatchEvent(new Event('change',{bubbles:true}));}}
  trigger.onclick=()=>panel.hidden?open():close(true);
  // Pressing inside the control must not move focus, except into the search box itself.
  box.addEventListener('mousedown',e=>{if(e.target!==input)e.preventDefault();});
  // Inside a wrapping <label>, a click on the list would otherwise be passed on to the trigger.
  box.addEventListener('click',e=>{if(!e.target.closest('button,input'))e.preventDefault();});
  if(searchable){
   // Typing a search is not an edit of the surrounding form.
   input.addEventListener('input',e=>{e.stopPropagation();render();});input.addEventListener('change',e=>e.stopPropagation());
  }
  box.addEventListener('keydown',e=>{
   if(e.isComposing)return;
   if(panel.hidden){if(e.key==='ArrowDown'||e.key==='ArrowUp'){e.preventDefault();open();}return;}
   if(e.key==='ArrowDown'||e.key==='ArrowUp'){e.preventDefault();if(shown.length)highlight((active+(e.key==='ArrowDown'?1:-1)+shown.length)%shown.length);}
   else if(e.key==='Enter'||(e.key===' '&&!searchable)){e.preventDefault();if(shown[active])choose(shown[active].value);}
   else if(e.key==='Escape'){e.preventDefault();e.stopPropagation();close(true);}
   else if(e.key==='Tab')close(true);
  });
  box.addEventListener('focusout',e=>{if(e.relatedTarget&&!box.contains(e.relatedTarget))close();});
  // Page scripts set .value, rewrite options or disable the select without firing events.
  Object.defineProperty(select,'value',{configurable:true,get:()=>valueProperty.get.call(select),set:next=>{valueProperty.set.call(select,next);sync();}});
  new MutationObserver(sync).observe(select,{subtree:true,childList:true,characterData:true,attributes:true,attributeFilter:['disabled','selected','label']});
  select.addEventListener('change',sync);instances.add({box,close,sync});sync();
 }
 const each=fn=>instances.forEach(i=>i.box.isConnected?fn(i):instances.delete(i));
 document.addEventListener('pointerdown',e=>each(i=>{if(!i.box.contains(e.target))i.close();}));
 document.addEventListener('reset',()=>setTimeout(()=>each(i=>i.sync())));
 window.addEventListener('pageshow',()=>each(i=>i.sync()));
 const scan=node=>{if(node.matches?.(selector))enhance(node);node.querySelectorAll?.(selector).forEach(enhance);};
 scan(document);
 // Drawers and dialogs add their forms later.
 new MutationObserver(records=>records.forEach(r=>r.addedNodes.forEach(node=>{if(node.nodeType===1&&node.isConnected)scan(node);}))).observe(document.body,{childList:true,subtree:true});
})();
