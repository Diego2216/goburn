/* GoBurn Motion Engine. Canvas, native CSS, SVG and Web Animations.
 * Decorative effects never alter financial data, authentication or form payloads. */
(() => {
  'use strict';
  const root=document.documentElement;
  const reduced=matchMedia('(prefers-reduced-motion: reduce)');
  const fine=matchMedia('(hover: hover) and (pointer: fine)');
  const modes=['lite','performance','ultra'];
  let requested=(navigator.connection?.saveData||(navigator.deviceMemory&&navigator.deviceMemory<=2)||(navigator.hardwareConcurrency&&navigator.hardwareConcurrency<=2))?'lite':'performance';
  try { const v=localStorage.getItem('goburn-motion'); if(modes.includes(v))requested=v; } catch {}
  const control=document.getElementById('motion-mode');
  let mode='performance';
  const networks=[];
  const active=()=>mode!=='lite'&&!reduced.matches;
  function applyMode(){
    mode=reduced.matches?'lite':requested;
    root.dataset.motion=mode;
    if(control){control.value=mode;control.disabled=reduced.matches;control.title=reduced.matches?'Preferência do sistema por movimento reduzido':'';}
    networks.forEach(n=>n.refresh());
    if(mode!=='ultra') document.querySelectorAll('.intel-card,.intel-metric,.hero .button,[data-network]').forEach(el=>['--gb-rx','--gb-ry','--gb-lift','--gb-mx','--gb-my','--gb-px','--gb-py'].forEach(k=>el.style.removeProperty(k)));
    if(!active()) document.querySelectorAll('.gb-enter,.gb-reveal,.gb-draw').forEach(el=>el.classList.remove('gb-enter','gb-reveal','gb-draw'));
  }
  root.classList.add('motion-ready');
  if(control)control.addEventListener('change',()=>{requested=modes.includes(control.value)?control.value:'performance';try{localStorage.setItem('goburn-motion',requested)}catch{} applyMode();});
  reduced.addEventListener?.('change',applyMode);
  function network(scene){
    const c=document.createElement('canvas');c.className='motion-network';c.setAttribute('aria-hidden','true');scene.prepend(c);
    const ctx=c.getContext('2d');if(!ctx){c.remove();return;}
    let w=0,h=0,points=[],mouse=null,visible=true,raf=0,last=0,resizeFrame=0;
    const isHero=scene.dataset.network==='hero';
    const mobile=matchMedia('(max-width:740px)');
    function size(){
      const r=scene.getBoundingClientRect();w=Math.max(1,r.width);h=Math.max(1,r.height);
      const dpr=Math.min(devicePixelRatio||1,mode==='ultra'?2:1.5);
      c.width=Math.round(w*dpr);c.height=Math.round(h*dpr);ctx.setTransform(dpr,0,0,dpr,0,0);
      const limit=mode==='ultra'?90:mode==='lite'?18:55;
      const count=Math.min(limit,Math.max(10,Math.round(w*h/(isHero?7000:4500))));
      points=Array.from({length:count},()=>({x:Math.random()*w,y:Math.random()*h,vx:(Math.random()-.5)*.32,vy:(Math.random()-.5)*.32,r:1+Math.random()*.9}));
      draw(false);start();
    }
    function edge(p,q,a){
      if(a<=.01)return;ctx.beginPath();ctx.moveTo(p.x,p.y);ctx.lineTo(q.x,q.y);ctx.strokeStyle='rgba(250,24,57,'+a+')';ctx.lineWidth=.7;ctx.stroke();
    }
    function draw(move){
      ctx.clearRect(0,0,w,h);
      const range=mode==='ultra'?135:105,reach=mode==='ultra'?185:145;
      for(const p of points)if(move){p.x+=p.vx;p.y+=p.vy;if(p.x<0||p.x>w){p.x=Math.max(0,Math.min(w,p.x));p.vx*=-1}if(p.y<0||p.y>h){p.y=Math.max(0,Math.min(h,p.y));p.vy*=-1}}
      for(let i=0;i<points.length;i++){
        const p=points[i],m=mouse?Math.hypot(mouse.x-p.x,mouse.y-p.y):Infinity;
        for(let j=i+1;j<points.length;j++){
          const q=points[j],dx=p.x-q.x,dy=p.y-q.y,d2=dx*dx+dy*dy;
          if(d2<range*range){const near=mouse&&Math.min(m,Math.hypot(mouse.x-q.x,mouse.y-q.y))<reach;edge(p,q,(1-Math.sqrt(d2)/range)*(near?.85:.19));}
        }
        if(mouse&&m<reach)edge(p,mouse,(1-m/reach)*.65);
        ctx.beginPath();ctx.arc(p.x,p.y,p.r+(m<reach?.6:0),0,Math.PI*2);ctx.fillStyle=m<reach?'#ff6c80':'#b33749';ctx.fill();
      }
    }
    function tick(now){raf=0;if(!visible||document.hidden||!active()||mobile.matches)return;if(now-last>=(mode==='ultra'?16:32)){draw(true);last=now}raf=requestAnimationFrame(tick);}
    function start(){if(!raf&&visible&&!document.hidden&&active()&&!mobile.matches)raf=requestAnimationFrame(tick);}
    function stop(){if(raf)cancelAnimationFrame(raf);raf=0;mouse=null;}
    scene.addEventListener('pointermove',e=>{if(!active()||e.pointerType==='touch')return;const r=scene.getBoundingClientRect();mouse={x:e.clientX-r.left,y:e.clientY-r.top};scene.style.setProperty('--gb-x',mouse.x+'px');scene.style.setProperty('--gb-y',mouse.y+'px');if(mode==='ultra'&&fine.matches){scene.style.setProperty('--gb-px',((mouse.x/w-.5)*12)+'px');scene.style.setProperty('--gb-py',((mouse.y/h-.5)*9)+'px')}});
    scene.addEventListener('pointerleave',()=>{mouse=null;scene.style.removeProperty('--gb-px');scene.style.removeProperty('--gb-py')});
    const queueSize=()=>{if(!resizeFrame)resizeFrame=requestAnimationFrame(()=>{resizeFrame=0;size()})};
    if('ResizeObserver'in window)new ResizeObserver(queueSize).observe(scene);else window.addEventListener('resize',queueSize,{passive:true});
    mobile.addEventListener?.('change',()=>{stop();queueSize()});
    if('IntersectionObserver'in window)new IntersectionObserver(entries=>{visible=entries[0].isIntersecting;if(visible)start();else stop()}).observe(scene);
    document.addEventListener('visibilitychange',()=>document.hidden?stop():start());
    networks.push({refresh(){stop();size();}});size();
  }
  applyMode();
  if(fine.matches&&!matchMedia('(max-width:740px)').matches)document.querySelectorAll('[data-network="hero"]').forEach(network);
  const panels=[...document.querySelectorAll('.panel,.intel-card,.intel-metric')];
  if(fine.matches)panels.filter(el=>el.closest('.hero,.subscription-panel')).forEach(el=>{
    let raf=0,xy=null;
    el.addEventListener('pointermove',e=>{if(!active()||e.pointerType==='touch')return;xy={x:e.clientX,y:e.clientY};if(raf)return;raf=requestAnimationFrame(()=>{raf=0;if(!xy||!active())return;const r=el.getBoundingClientRect(),x=xy.x-r.left,y=xy.y-r.top;el.style.setProperty('--gb-x',x+'px');el.style.setProperty('--gb-y',y+'px');if(mode==='ultra'&&el.matches('.unused-tilt')){el.style.setProperty('--gb-rx',((.5-y/r.height)*4)+'deg');el.style.setProperty('--gb-ry',((x/r.width-.5)*4)+'deg');el.style.setProperty('--gb-lift','-2px')}})});
    el.addEventListener('pointerleave',()=>{xy=null;if(raf)cancelAnimationFrame(raf);raf=0;['--gb-x','--gb-y','--gb-rx','--gb-ry','--gb-lift'].forEach(k=>el.style.removeProperty(k));});
  });
  if(fine.matches)document.querySelectorAll('.unused-magnetic-button').forEach(el=>{
    el.addEventListener('pointermove',e=>{if(mode!=='ultra'||!active())return;const r=el.getBoundingClientRect();el.style.setProperty('--gb-mx',((e.clientX-r.left-r.width/2)*.06)+'px');el.style.setProperty('--gb-my',((e.clientY-r.top-r.height/2)*.1)+'px')});
    el.addEventListener('pointerleave',()=>{el.style.removeProperty('--gb-mx');el.style.removeProperty('--gb-my')});
  });
  // Reveal only on entry. Content stays visible if JS or observers are unavailable.
  const reveal=el=>{if(!active())return;el.classList.add(el.matches('[data-motion-reveal]')?'gb-reveal':'gb-enter');el.addEventListener('animationend',()=>el.classList.remove('gb-enter','gb-reveal'),{once:true})};
  const entries=[...document.querySelectorAll('[data-motion-reveal],.landing-grid .panel,.intel-grid .intel-card,.intel-metric')];
  if('IntersectionObserver'in window){const io=new IntersectionObserver(items=>items.forEach((x,i)=>{if(x.isIntersecting){x.target.style.setProperty('--gb-delay',Math.min(i,5)*45+'ms');reveal(x.target);io.unobserve(x.target)}}),{threshold:.12});entries.forEach(el=>io.observe(el));}
  else entries.forEach(reveal);
  // Animate only numeric server-rendered values. Preserve exact displayed value and accessible label.
  const numbers=[...document.querySelectorAll('.intel-metric strong,.intel-count strong')];
  function count(el){
    const original=el.textContent.trim();
    if(!active()||!/^\d{1,3}(\.\d{3})*(,\d+)?$|^\d+(,\d+)?$/.test(original))return;
    const n=Number(original.replace(/\./g,'').replace(',','.'));if(!Number.isFinite(n)||n<100)return;
    const precision=original.includes(',')?original.split(',')[1].length:0;
    const format=new Intl.NumberFormat('pt-BR',{minimumFractionDigits:precision,maximumFractionDigits:precision});
    const visual=document.createElement('span');visual.setAttribute('aria-hidden','true');
    const sr=document.createElement('span');sr.className='gb-sr-only';sr.textContent=original;
    el.replaceChildren(sr,visual);const start=performance.now();
    function step(now){const p=!active()||document.hidden?1:Math.min(1,(now-start)/550);visual.textContent=p===1?original:format.format(n*(1-(1-p)**3));if(p<1)requestAnimationFrame(step);else el.textContent=original;}
    requestAnimationFrame(step);
  }
  if('IntersectionObserver'in window){const io=new IntersectionObserver(es=>es.forEach(x=>{if(x.isIntersecting){count(x.target);io.unobserve(x.target)}}));numbers.forEach(el=>io.observe(el));}
  else numbers.forEach(count);
  document.querySelectorAll('.motion-chart-line').forEach(el=>{if(active())el.classList.add('gb-draw')});
  // Decorative decoder: never scramble semantic headings, prices or real data.
  document.querySelectorAll('.motion-radar-copy .kicker').forEach(el=>{
    if(!active())return;
    const value=el.textContent, glyphs='01/+', visual=document.createElement('span');
    const sr=document.createElement('span');sr.className='gb-sr-only';sr.textContent=value;
    visual.setAttribute('aria-hidden','true');visual.textContent=value;el.replaceChildren(sr,visual);
    const start=performance.now();
    function decode(now){const p=!active()||document.hidden?1:Math.min(1,(now-start)/480);
      visual.textContent=[...value].map((ch,i)=>ch===' '||i<Math.floor(value.length*p)?ch:glyphs[Math.floor(Math.random()*glyphs.length)]).join('');
      if(p<1)requestAnimationFrame(decode);else el.textContent=value;
    }requestAnimationFrame(decode);
  });
  // Skeleton only while a real image is pending; fail gracefully on network error.
  document.querySelectorAll('.creative-figure img').forEach(img=>{
    const figure=img.closest('.creative-figure');
    if(img.complete){if(!img.naturalWidth)figure.classList.add('gb-media-error');return}
    figure.classList.add('gb-media-loading');
    img.addEventListener('load',()=>figure.classList.remove('gb-media-loading'),{once:true});
    img.addEventListener('error',()=>{figure.classList.remove('gb-media-loading');figure.classList.add('gb-media-error')},{once:true});
  });
  // Real server feedback, never fabricated success. Existing inline message remains.
  const status=document.querySelector('main [role="alert"],main [role="status"]');
  if(status&&active()&&status.textContent.trim()){
    const toast=document.createElement('div');toast.className='gb-toast';toast.setAttribute('aria-hidden','true');if(status.getAttribute('role')==='alert')toast.dataset.error='';
    const msg=document.createElement('span');msg.textContent=status.textContent.trim();toast.append(msg);toast.addEventListener('pointerdown',()=>toast.remove());document.body.append(toast);setTimeout(()=>toast.remove(),5000);
  }
  // Show indeterminate feedback only during actual native submission. No disabled submitter.
  document.querySelectorAll('form').forEach(form=>form.addEventListener('submit',()=>{if(active())form.classList.add('gb-submitting')}));
  window.addEventListener('pageshow',()=>document.querySelectorAll('.gb-submitting').forEach(el=>el.classList.remove('gb-submitting')));
})();
