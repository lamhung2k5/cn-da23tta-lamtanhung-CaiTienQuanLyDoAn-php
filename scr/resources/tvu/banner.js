// Ảnh đầu trang chủ: lướt ngang khi đổi ảnh, vuốt được trên điện thoại, dừng khi rê chuột hoặc thao tác bằng bàn phím.
(() => {
 const root=document.querySelector('.carousel.has-slides');if(!root)return;
 const slides=[...root.querySelectorAll('.banner-slide')],dots=[...root.querySelectorAll('.dots button')];if(slides.length<2)return;
 let index=0,timer=null,held=false,startX=null,startY=null,swiped=false;const still=matchMedia('(prefers-reduced-motion: reduce)').matches;
 const seconds=Number(root.dataset.interval??6);
 // Ảnh không xem thì ẩn hẳn, để bàn phím không nhảy vào liên kết nằm ngoài khung.
 const settle=()=>slides.forEach((s,i)=>{s.hidden=false;s.inert=i!==index;s.style.visibility=i===index?'visible':'hidden';});
 // direction: 1 = ảnh mới vào từ bên phải, -1 = từ bên trái.
 function show(next,direction){
  const target=(next+slides.length)%slides.length;if(target===index)return;
  const from=slides[index],to=slides[target];slides.forEach(s=>s.getAnimations?.().forEach(a=>a.cancel()));
  index=target;settle();
  dots.forEach((d,i)=>{if(i===index)d.setAttribute('aria-current','true');else d.removeAttribute('aria-current');});
  if(still||!to.animate)return;
  const timing={duration:600,easing:'cubic-bezier(.65,0,.35,1)'},move=(a,b)=>[{transform:'translateX('+a+'%)',visibility:'visible'},{transform:'translateX('+b+'%)',visibility:'visible'}];
  from.animate(move(0,-100*direction),timing);to.animate(move(100*direction,0),timing);
 }
 const forward=()=>show(index+1,1),back=()=>show(index-1,-1);
 function play(){clearInterval(timer);if(!still&&!held&&seconds>0)timer=setInterval(()=>{if(!document.hidden)forward();},seconds*1000);}
 const hold=value=>{held=value;play();};
 root.addEventListener('mouseenter',()=>hold(true));root.addEventListener('mouseleave',()=>hold(false));root.addEventListener('focusin',()=>hold(true));root.addEventListener('focusout',()=>hold(false));
 root.querySelector('[data-slide=prev]').onclick=()=>{back();play();};root.querySelector('[data-slide=next]').onclick=()=>{forward();play();};
 dots.forEach((dot,i)=>dot.onclick=()=>{show(i,i>index?1:-1);play();});
 root.addEventListener('pointerdown',e=>{swiped=false;startX=null;if(e.pointerType==='mouse'||e.target.closest('.banner-controls'))return;startX=e.clientX;startY=e.clientY;});
 root.addEventListener('pointerup',e=>{if(startX===null)return;const x=e.clientX-startX,y=e.clientY-startY;startX=null;if(Math.abs(x)<40||Math.abs(x)<Math.abs(y))return;swiped=true;if(x<0)forward();else back();play();});
 // Vuốt xong không mở liên kết của ảnh.
 root.addEventListener('click',e=>{if(swiped){e.preventDefault();e.stopPropagation();swiped=false;}},true);
 root.addEventListener('dragstart',e=>e.preventDefault());
 settle();play();
})();
