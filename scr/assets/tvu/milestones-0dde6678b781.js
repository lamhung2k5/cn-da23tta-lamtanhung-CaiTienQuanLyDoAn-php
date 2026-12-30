// Ticks the countdown of every milestone card; reloads once when a deadline passes so the next step shows.
(() => {
 const counters=[...document.querySelectorAll('[data-mile-left]')];if(!counters.length)return;
 const started=performance.now();let reloading=false;
 function tick(){
  const passed=Math.floor((performance.now()-started)/1000);
  for(const counter of counters){
   const initial=Number(counter.dataset.mileLeft),left=Math.max(0,initial-passed);
   const values=[Math.floor(left/86400),Math.floor(left/3600)%24,Math.floor(left/60)%60,left%60];
   counter.querySelectorAll('b').forEach((b,i)=>b.textContent=String(values[i]).padStart(2,'0'));
   if(!left&&initial>0&&!reloading){reloading=true;setTimeout(()=>location.reload(),1500);}
  }
 }
 tick();setInterval(tick,1000);
})();
