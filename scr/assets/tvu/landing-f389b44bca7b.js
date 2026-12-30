(() => {
 'use strict';
 const $ = s => document.querySelector(s), root=document.documentElement;
 const data=JSON.parse($('#landing-data').textContent);
 const schedules=data.schedules, milestones=data.events||[];
 const started=performance.now(), serverTime=Date.parse(data.serverNow);
 const now=()=>serverTime+(performance.now()-started);
 const labels={open:'Đang mở đăng ký',before:'Chưa mở đăng ký',closed:'Đã hết hạn đăng ký',paused:'Đăng ký đang tạm đóng',unconfigured:'Chưa thiết lập lịch đăng ký'};
 const classes={before:'upcoming',closed:'ended',unconfigured:'missing'};
 const updateTheme=()=>{
  const dark=root.dataset.theme==='dark';$('#theme').setAttribute('aria-pressed',String(dark));
  $('#theme').innerHTML=dark?'<svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="4"/><path d="M12 2v3m0 14v3M2 12h3m14 0h3M5 5l2 2m10 10 2 2M19 5l-2 2M7 17l-2 2"/></svg>':'<svg viewBox="0 0 24 24"><path d="M20.5 14.5A9 9 0 0 1 9.5 3.5a9 9 0 1 0 11 11Z"/></svg>';
 };
 $('#theme').onclick=()=>{root.dataset.theme=root.dataset.theme==='dark'?'light':'dark';try{localStorage.setItem('tvu-theme',root.dataset.theme);}catch{}updateTheme();};updateTheme();
 $('#menu').onclick=()=>{$('#menu').setAttribute('aria-expanded',String($('#nav').classList.toggle('open')));};
 document.addEventListener('keydown',e=>{if(e.key==='Escape'){document.querySelectorAll('#nav details').forEach(d=>d.open=false);if($('#nav').classList.contains('open')){$('#nav').classList.remove('open');$('#menu').setAttribute('aria-expanded','false');$('#menu').focus();}}});
 document.addEventListener('click',e=>{if(!e.target.closest('#nav details'))document.querySelectorAll('#nav details').forEach(d=>d.open=false);});
 const civil=t=>{const parts=new Intl.DateTimeFormat('en-CA',{timeZone:'Asia/Ho_Chi_Minh',year:'numeric',month:'2-digit',day:'2-digit'}).formatToParts(new Date(t));const get=k=>Number(parts.find(x=>x.type===k).value);return new Date(get('year'),get('month')-1,get('day'),12);};
 const valid=s=>s.open&&s.close&&Number.isFinite(Date.parse(s.open))&&Date.parse(s.close)>=Date.parse(s.open);
 const active=(d,s)=>valid(s)&&d>=civil(s.open)&&d<=civil(s.close);
 // Mốc đồ án chỉ đánh dấu ngày bắt đầu và ngày hạn; tô cả khoảng sẽ phủ kín lịch.
 const marks=d=>milestones.map(m=>({m,starts:same(d,civil(m.from*1000)),ends:same(d,civil(m.to*1000))})).filter(x=>x.starts||x.ends);
 const tracks={co_so_nganh:'var(--blue)',chuyen_nganh:'var(--success)',chung:'var(--muted)'};
 const clock=t=>new Intl.DateTimeFormat('vi-VN',{timeZone:'Asia/Ho_Chi_Minh',hour:'2-digit',minute:'2-digit',hourCycle:'h23'}).format(new Date(t));
 const fmt=d=>d.toLocaleDateString('vi-VN',{day:'2-digit',month:'2-digit',year:'numeric'});
 const same=(a,b)=>a.getTime()===b.getTime();
 let today=civil(now()),selected=today,month=new Date(today.getFullYear(),today.getMonth(),1,12);
 function clocks(){
  schedules.forEach((s,i)=>{const el=document.querySelector(`[data-schedule="${i}"]`);if(!el)return;
   const t=now(),a=Date.parse(s.open),b=Date.parse(s.close);
   // Never grant a registration link that the server did not permit. Expiry disables it locally.
   let state=s.state;if(state==='open'&&t>b)state='closed';
   const running=state==='open'||state==='before';const remaining=running?Math.max(0,Math.ceil(((state==='before'?a:b)-t)/1000)):0;
   const digits=[Math.floor(remaining/86400),Math.floor(remaining/3600)%24,Math.floor(remaining/60)%60,remaining%60];
   el.querySelectorAll('.digit b').forEach((n,j)=>n.textContent=running||state==='closed'?String(digits[j]).padStart(2,'0'):'--');
   const status=el.querySelector('.status');status.className='status '+(classes[state]||state);status.textContent=labels[state];
   const n=state==='open'&&b>a?Math.round(25*Math.max(0,Math.min(1,(b-t)/(b-a)))):0;
   el.querySelector('.segments').classList.toggle('pending',!['open','closed'].includes(state));el.querySelectorAll('.segments i').forEach((p,j)=>p.classList.toggle('on',j<n));
   const allowed=s.canRegister&&state==='open';el.querySelector('.registration-link').hidden=!allowed;el.querySelector('.registration-status').hidden=allowed;
   el.querySelector('.registration-status').textContent=state==='before'&&t>=a?'Tải lại trang để cập nhật lịch':labels[state];
  });
 }
 const element=(tag,text,className)=>{const el=document.createElement(tag);if(text!==undefined)el.textContent=text;if(className)el.className=className;return el;};
 const jump=d=>{selected=d;month=new Date(d.getFullYear(),d.getMonth(),1,12);calendar();$('#days button[aria-pressed=true]')?.focus({preventScroll:true});};
 // Ba mốc gần nhất: chưa bắt đầu thì tính ngày bắt đầu, đang diễn ra thì tính ngày hạn.
 function upcoming(){const box=$('#upcoming');if(!box)return;const t=now();
  const next=milestones.filter(m=>m.to*1000>=t).map(m=>{const starts=m.from*1000>t;return {m,starts,day:civil((starts?m.from:m.to)*1000)};}).sort((a,b)=>a.day-b.day).slice(0,3);
  box.hidden=!next.length;box.querySelector('ul').replaceChildren(...next.map(({m,starts,day})=>{
   const left=Math.round((day-today)/86400000),row=element('li'),button=element('button'),text=element('span');button.type='button';button.style.setProperty('--track',tracks[m.category]);
   text.append(element('strong',m.label),element('small',(m.category==='chung'?'Mốc chung':m.name)+' · '+(starts?'Bắt đầu ':'Hạn ')+fmt(day)));
   button.append(text,element('em',left<=0?'Hôm nay':left===1?'Ngày mai':'Còn '+left+' ngày'));button.onclick=()=>jump(day);row.append(button);return row;}));
 }
 function calendar(){if(!$('#days'))return;
  const y=month.getFullYear(),m=month.getMonth(),offset=(new Date(y,m,1,12).getDay()+6)%7;
  const weeks=Math.ceil((offset+new Date(y,m+1,0).getDate())/7);$('#month').textContent=`Tháng ${m+1}, ${y}`;$('#days').style.setProperty('--weeks',weeks);$('#days').replaceChildren();
  for(let i=0;i<weeks*7;i++){
   const d=new Date(y,m,1-offset+i,12),button=element('button');button.type='button';button.className='day'+(d.getMonth()!==m?' out':'')+(same(d,today)?' today':'');button.setAttribute('aria-pressed',String(same(d,selected)));button.setAttribute('aria-label',fmt(d));if(same(d,today))button.setAttribute('aria-current','date');
   button.append(element('span',String(d.getDate())));for(let j=0;j<2;j++)button.append(element('i',undefined,schedules[j]&&active(d,schedules[j])?(j?'b':'a'):''));
   const due=marks(d),dots=element('b',undefined,'day-marks');button.append(dots);if(due.length){for(const category of new Set(due.map(x=>x.m.category))){const dot=element('em');dot.style.setProperty('--track',tracks[category]);dots.append(dot);}button.setAttribute('aria-label',fmt(d)+', có mốc đồ án');}
   button.onclick=()=>{selected=d;if(d.getMonth()!==m)month=new Date(d.getFullYear(),d.getMonth(),1,12);calendar();$('#days button[aria-pressed=true]')?.focus({preventScroll:true});};$('#days').append(button);
  }
  const events=schedules.filter(s=>active(selected,s));$('#dateLabel').textContent=selected.toLocaleDateString('vi-VN',{weekday:'long'})+', '+fmt(selected);const due=marks(selected);$('#count').textContent=[events.length&&events.length+' lịch đăng ký',due.length&&due.length+' mốc đồ án'].filter(Boolean).join(', ')||'Không có lịch';$('#detail').replaceChildren();
  if(!events.length&&!due.length)$('#detail').append(element('div','Không có lịch đăng ký hay mốc đồ án trong ngày này.','empty'));
  for(const {m,starts,ends} of due){const event=element('div',undefined,'event');event.style.setProperty('--track',tracks[m.category]);event.append(element('strong',m.label));
   const when=m.dateOnly?(starts&&ends?'Trong ngày':starts?'Ngày bắt đầu':'Hạn cuối'):starts&&ends?'Từ '+clock(m.from*1000)+' đến '+clock(m.to*1000):starts?'Bắt đầu lúc '+clock(m.from*1000):'Hạn cuối lúc '+clock(m.to*1000);
   event.append(element('p',when,'time'+(ends?' warn':'')));event.append(element('p',(m.category==='chung'?m.name:'Đồ án '+m.name)+(m.room?' · Phòng '+m.room:'')));$('#detail').append(event);
  }
  for(const s of events){const event=element('div',undefined,'event');event.style.setProperty('--track',s.type==='co_so_nganh'?'var(--blue)':'var(--success)');event.append(element('strong','Đồ án '+s.name));
   if(same(selected,civil(s.open))||same(selected,civil(s.close))){const isStart=same(selected,civil(s.open));const time=new Intl.DateTimeFormat('vi-VN',{timeZone:'Asia/Ho_Chi_Minh',hour:'2-digit',minute:'2-digit',hourCycle:'h23'}).format(new Date(isStart?s.open:s.close));event.append(element('p',(isStart?'Mở đăng ký lúc ':'Kết thúc đăng ký lúc ')+time,'time'+(isStart?'':' warn')));}
   event.append(element('p','Sinh viên kiểm tra điều kiện và thông tin đề tài trước khi đăng ký.'));$('#detail').append(event);
  }
  $('#detail').scrollTop=0;upcoming();
 }
 if($('#days')){for(const [id,delta]of[['prev',-1],['next',1]])$('#'+id).onclick=()=>{month=new Date(month.getFullYear(),month.getMonth()+delta,1,12);selected=month;calendar();};$('#today').onclick=()=>{selected=today;month=new Date(today.getFullYear(),today.getMonth(),1,12);calendar();};calendar();}
 clocks();setInterval(()=>{clocks();const current=civil(now());if(!same(current,today)){today=current;calendar();}},1000);
})();
