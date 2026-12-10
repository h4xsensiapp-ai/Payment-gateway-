(function(){
  var d=document;
  d.querySelectorAll('[data-theme-toggle]').forEach(function(b){b.addEventListener('click',function(){
    var t=d.documentElement.getAttribute('data-theme')==='dark'?'light':'dark';
    d.documentElement.setAttribute('data-theme',t);try{localStorage.setItem('theme',t)}catch(e){}
  })});
  var dr=d.getElementById('drawer');
  d.querySelectorAll('[data-menu]').forEach(function(b){b.addEventListener('click',function(){dr&&dr.classList.toggle('open')})});
  d.addEventListener('click',function(ev){
    var t=ev.target.closest('[data-copy]');
    if(t){var s=d.querySelector(t.getAttribute('data-copy'));var v=s?(s.value!==undefined&&s.tagName==='INPUT'?s.value:s.textContent):'';
      if(s&&s.dataset.full)v=s.dataset.full;
      (navigator.clipboard?navigator.clipboard.writeText(v):Promise.reject()).catch(function(){var a=d.createElement('textarea');a.value=v;d.body.appendChild(a);a.select();try{d.execCommand('copy')}catch(e){}a.remove()});
      var o=t.textContent;t.textContent='Copied';setTimeout(function(){t.textContent=o},1200);}
    var r=ev.target.closest('[data-reveal]');
    if(r){var i=d.querySelector(r.getAttribute('data-reveal'));if(i){if(i.tagName==='INPUT'){i.type=i.type==='password'?'text':'password'}else{var sh=i.dataset.shown==='1';i.textContent=sh?'•'.repeat(32):i.dataset.full;i.dataset.shown=sh?'0':'1'}}}
    var tb=ev.target.closest('[data-tab]');
    if(tb){var g=tb.closest('[data-tabs]');g.querySelectorAll('[data-tab]').forEach(function(x){x.classList.toggle('on',x===tb)});
      var sc=d.querySelector(g.getAttribute('data-tabs'));sc.querySelectorAll('[data-pane]').forEach(function(p){p.hidden=p.getAttribute('data-pane')!==tb.getAttribute('data-tab')})}
    var x=ev.target.closest('[data-dismiss]');if(x){var n=d.querySelector(x.getAttribute('data-dismiss'));if(n){n.remove();try{localStorage.setItem('hide-'+x.getAttribute('data-dismiss'),'1')}catch(e){}}}
  });
  d.querySelectorAll('form[data-confirm]').forEach(function(f){f.addEventListener('submit',function(e){if(!confirm(f.getAttribute('data-confirm')))e.preventDefault()})});
  d.querySelectorAll('[data-dismiss]').forEach(function(x){var s=x.getAttribute('data-dismiss');try{if(localStorage.getItem('hide-'+s)){var n=d.querySelector(s);n&&n.remove()}}catch(e){}});
})();
(function(){
  var d=document,reduce=window.matchMedia&&matchMedia('(prefers-reduced-motion: reduce)').matches;
  /* bell */
  d.addEventListener('click',function(ev){var b=ev.target.closest('[data-bell]'),n=d.getElementById('notif');
    if(b&&n){n.classList.toggle('open');return}
    if(n&&!ev.target.closest('.notif'))n.classList.remove('open')});
  /* count-up */
  d.querySelectorAll('[data-count]').forEach(function(el){
    var to=parseFloat(el.dataset.count)||0;if(reduce||to<=0)return;var t0=null,dur=1100;
    function f(v){return '₹'+v.toLocaleString('en-IN',{minimumFractionDigits:2,maximumFractionDigits:2})}
    function step(t){if(!t0)t0=t;var p=Math.min(1,(t-t0)/dur),e=1-Math.pow(1-p,3);el.textContent=f(to*e);if(p<1)requestAnimationFrame(step)}
    el.textContent=f(0);requestAnimationFrame(step)});
  if(reduce)return;
  /* 3D tilt */
  var sel='.hero,.card,.paybox,.premium-gate,.auth .box,.stat-dark';
  var els=[].slice.call(d.querySelectorAll(sel)).filter(function(e){return !e.closest('.drawer')});
  els.forEach(function(el){el.setAttribute('data-tilt','')});
  function set(el,x,y,r){var a=el.classList.contains('box')||el.classList.contains('hero')?9:5;
    el.style.setProperty('--ry',((x-.5)*a*2).toFixed(2)+'deg');el.style.setProperty('--rx',((.5-y)*a*2).toFixed(2)+'deg');
    el.style.setProperty('--mx',(x*100).toFixed(0)+'%');el.style.setProperty('--my',(y*100).toFixed(0)+'%')}
  function rst(el){el.style.setProperty('--rx','0deg');el.style.setProperty('--ry','0deg');el.classList.remove('tl')}
  els.forEach(function(el){
    function mv(ev){var r=el.getBoundingClientRect();set(el,(ev.clientX-r.left)/r.width,(ev.clientY-r.top)/r.height);el.classList.add('tl')}
    el.addEventListener('pointermove',function(ev){if(ev.target.closest('input,textarea,select,.chart'))return;mv(ev)});
    el.addEventListener('pointerdown',function(ev){if(ev.pointerType==='touch'&&!ev.target.closest('input,textarea,select,button,a,.chart'))mv(ev)});
    ['pointerleave','pointerup','pointercancel'].forEach(function(n){el.addEventListener(n,function(){rst(el)})});
  });
  /* gentle gyro tilt on phones for hero cards and login box */
  var gy=[].slice.call(d.querySelectorAll('.hero,.auth .box'));
  if(gy.length&&window.DeviceOrientationEvent&&matchMedia('(pointer:coarse)').matches){
    var busy=false;
    window.addEventListener('deviceorientation',function(e){if(busy||e.gamma==null)return;busy=true;
      requestAnimationFrame(function(){busy=false;
        var x=Math.max(-1,Math.min(1,e.gamma/30)),y=Math.max(-1,Math.min(1,((e.beta||45)-45)/30));
        gy.forEach(function(el){if(el.classList.contains('tl'))return;el.style.setProperty('--ry',(x*5).toFixed(2)+'deg');el.style.setProperty('--rx',(-y*5).toFixed(2)+'deg');el.style.setProperty('--mx',(50+x*40)+'%');el.style.setProperty('--my',(30+y*30)+'%')})})},{passive:true});
  }
})();
