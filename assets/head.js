!function(){
var r=document.documentElement,s=null;try{s=sessionStorage}catch(e){}
// Page to page: the icon you clicked grows into the large one of the next page, and shrinks back when you return
var path=function(u){try{return new URL(u).pathname}catch(e){return''}},inView=function(e){var b=e.getBoundingClientRect();return b.width&&b.bottom>0&&b.top<innerHeight};
var put=function(e,vt,n){if(!e)return;e.style.viewTransitionName=n||'icon';vt.finished.finally(function(){e.style.viewTransitionName=''})};
var link=function(p){return[].slice.call(document.querySelectorAll('main a[href]')).filter(function(a){return path(a.href)===p&&!a.closest('article,[data-clip]')}).map(function(a){return a.querySelector('svg:not(.size-6)')||(a.closest('[data-card]')||a).querySelector('svg')}).filter(function(e){return e&&inView(e)})[0]};
var head=function(){var e=document.querySelector('.head-icon');return e&&document.querySelector('body.single')&&inView(e)?e:null};
// Language switch: the block slides to the other side, and you stay where you were on the page
var thumb=function(){return[].slice.call(document.querySelectorAll('[data-clip] [data-thumb]')).filter(function(e){var b=e.getBoundingClientRect(),x=document.elementFromPoint(b.x+b.width/2,b.y+b.height/2);return x&&e.parentNode.contains(x)})[0]};
var swap=null;try{swap=s.getItem('swap');s.removeItem('swap')}catch(e){}
document.addEventListener('click',function(e){var a=e.target.closest&&e.target.closest('[data-lang] a');if(a&&s)try{s.setItem('swap',scrollY/Math.max(1,r.scrollHeight-innerHeight))}catch(e){}});
var place=function(){if(swap!==null)scrollTo({top:swap*(r.scrollHeight-innerHeight),behavior:'instant'})};
window.lcReady=null;
addEventListener('pageswap',function(e){if(!e.viewTransition||!e.activation||!e.activation.entry)return;
  var now=null;try{now=s.getItem('swap')}catch(x){}
  if(now!==null)return put(thumb(),e.viewTransition,'thumb');
  var icon=link(path(e.activation.entry.url));if(icon)put(icon,e.viewTransition);else put(head(),e.viewTransition)});
addEventListener('pagereveal',function(e){if(swap!==null)place();if(!e.viewTransition)return;window.lcReady=e.viewTransition.finished;
  if(swap!==null){put(thumb(),e.viewTransition,'thumb');swap=null;return}
  var a=window.navigation&&navigation.activation,from=a&&a.from?path(a.from.url):'';if(!from)return;
  if(document.querySelector('body.single')&&a.navigationType!=='traverse')put(head(),e.viewTransition);else put(link(from)||head(),e.viewTransition)});
if(!('onpagereveal' in window))addEventListener('DOMContentLoaded',place);
// "Hello" rises once per visit
try{if(s.getItem('hello'))r.classList.add('lc-seen');addEventListener('pagehide',function(){if(document.querySelector('[data-rise]'))s.setItem('hello',1)})}catch(e){}
}();
