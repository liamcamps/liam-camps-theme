{
const $=i=>document.getElementById(i), root=document.documentElement, all=(q,e=document)=>[...e.querySelectorAll(q)];
const calm=()=>matchMedia('(prefers-reduced-motion: reduce)').matches;
const SOFT='cubic-bezier(.2,.9,.2,1)';

/* ---------- Menu ---------- */
// The bar sits in every section. Screen readers and the Tab key use only the first one that shows
let bars=[];
function clips(){
  bars=all('[data-clip]').filter(c=>c.offsetParent||c.getClientRects().length);
  bars.forEach((c,i)=>{i?c.setAttribute('aria-hidden','true'):c.removeAttribute('aria-hidden');all('a,button',c).forEach(e=>i?e.tabIndex=-1:e.removeAttribute('tabindex'))});
}
// Keyboard focus shows on every copy, because the first one can be out of sight
const mark=()=>{const a=bars.map(c=>all('a,button',c));if(!a.length)return;const i=a[0].findIndex(e=>e.matches(':focus-visible'));a.slice(1).forEach(b=>b.forEach((e,j)=>e.classList.toggle('outline-3',i===j)))};
document.addEventListener('focusin',mark);document.addEventListener('focusout',()=>setTimeout(mark));
document.addEventListener('mousedown',e=>{if(e.target.closest('[data-clip][aria-hidden] button'))e.preventDefault()});

// Full-screen menu
const sheet=$('sheet');
function openMenu(on,back){
  if(!sheet||on===sheet.hasAttribute('data-open'))return;
  sheet.toggleAttribute('data-open',on);sheet.inert=!on;
  all('main,.lc-footer').forEach(e=>e.inert=on);
  root.classList.toggle('overflow-hidden',on);
  if(on)$('close').focus({preventScroll:true,focusVisible:false});
  else if(back)bars[0]?.querySelector('[data-open]').focus({preventScroll:true,focusVisible:false});
}
if(sheet){
  $('close').onclick=()=>openMenu(false,true);
  addEventListener('keydown',e=>{if(e.key==='Escape')openMenu(false,true)});
  matchMedia('(min-width: 861px)').addEventListener('change',e=>{if(e.matches)openMenu(false)});
  addEventListener('pageshow',e=>{if(e.persisted)openMenu(false)});
}
document.addEventListener('click',e=>{
  if(e.target.closest('[data-clip] [data-open]'))openMenu(true);
  else if(e.target.closest('#sheet a[href^="#"]'))openMenu(false);
});

/* ---------- Animations ---------- */
// Lesson timelines fill up and the verbs appear when they scroll into view
const verbs=$('verbs'), list=verbs?JSON.parse(verbs.dataset.verbs):[], words=all('[data-verb]');
let verb=0, nextVerb;
function conjugate(){
  clearTimeout(nextVerb);if(list.length>1)nextVerb=setTimeout(rotate,4500);
  words.forEach((e,i)=>{
    e.textContent=list[verb][i];e.style.visibility='';
    if(!calm())e.animate({translate:['0 120%','0 0']},{duration:550,delay:i*260,easing:SOFT,fill:'backwards'});
  });
}
// go, went, gone: every few seconds the next verb takes over. It waits while you point at it or can't see it
function rotate(){
  const r=verbs.getBoundingClientRect();
  if(calm()||document.hidden||r.bottom<0||r.top>innerHeight||matchMedia('(hover: hover)').matches&&verbs.matches(':hover')){nextVerb=setTimeout(rotate,1000);return}
  const out=words.map((e,i)=>e.animate({translate:['0 0','0 -120%']},{duration:320,delay:i*90,easing:'ease-in',fill:'forwards'}));
  nextVerb=setTimeout(()=>{verb=(verb+1)%list.length;out.forEach(a=>a.cancel());conjugate()},520);
}
const wait=all('[data-wait]');
if(calm()||!('IntersectionObserver' in window))wait.forEach(e=>e.removeAttribute('data-wait'));
else{
  const seen=new IntersectionObserver(es=>es.forEach(e=>{
    if(!e.isIntersecting)return;
    seen.unobserve(e.target);
    e.target===verbs?conjugate():e.target.removeAttribute('data-wait');
  }),{threshold:.3});
  if(verbs){words.forEach(e=>e.style.visibility='hidden');wait.push(verbs)}
  // After a page change with a growing icon, start only when that is done
  const start=()=>wait.forEach(e=>seen.observe(e));
  document.readyState==='complete'?start():requestAnimationFrame(()=>requestAnimationFrame(()=>Promise.resolve(window.lcReady).finally(start)));
}

// Portrait: he blinks (theme.css), turns a page now and then, and his eyes follow the mouse
const portrait=document.querySelector('[data-portrait]'), leaf=portrait?.querySelector('[data-leaf]'), eyes=portrait?.querySelector('[data-eyes]');
let turning;
// He faces us, so his right-hand page is on our left: the page turns from left to right
function turnPage(){
  if(calm()||turning?.playState==='running')return;
  turning=leaf.animate([{opacity:1,fill:'#fff',transform:'skewY(0deg) scaleX(-1)'},{opacity:1,fill:'#ffd3de',transform:'skewY(24deg) scaleX(-.72)',offset:.28},{opacity:1,fill:'#ffb8cc',transform:'skewY(0deg) scaleX(-.02)',offset:.5},{opacity:1,fill:'#ffd3de',transform:'skewY(-24deg) scaleX(.72)',offset:.72},{opacity:1,fill:'#fff',transform:'skewY(0deg) scaleX(1)'}],{duration:900,easing:'ease-in-out'});
}
if(leaf){
  portrait.addEventListener('click',turnPage);
  setInterval(()=>{const r=portrait.getBoundingClientRect();if(!document.hidden&&r.bottom>0&&r.top<innerHeight)turnPage()},9000);
}
if(eyes&&matchMedia('(hover: hover) and (pointer: fine)').matches)addEventListener('pointermove',e=>{
  if(calm())return;
  const r=portrait.getBoundingClientRect(), x=e.clientX-r.left-r.width/2, y=e.clientY-r.top-r.height*.5, d=Math.hypot(x,y)||1, k=Math.min(1,d/160);
  eyes.style.transform=`translate(${(x/d*k*7).toFixed(1)}px,${(y/d*k*5).toFixed(1)}px)`;
},{passive:true});
all('[data-rise]').forEach(e=>e.addEventListener('animationend',()=>e.classList.remove('animate-rise')));

clips();
}
