// Zwykłe adresy CMS pozostają aktywne bez WebGL, modułów JS oraz HTMX.
const el = id => document.getElementById('sl-' + id)
const scene=el('flight'), shell=el('shell'), skip=el('skip'), load=el('load')
const motion=el('motion'), replay=el('replay'), boot=el('boot')
const home = () => el('route')?.dataset.view==='home'
const marker=document.createComment('sl-shell')
shell.before(marker)
const pref=matchMedia('(prefers-reduced-motion: reduce)')
let enabled=!pref.matches
try { enabled=enabled && localStorage.getItem('miniportal:sl:motion')!=='off' } catch {}
let flight=null, engine=null, loading=null
const reflect=()=>motion.setAttribute('aria-checked', String(enabled))
reflect()
motion.parentElement.hidden=false
motion.onclick=()=>{
 enabled=!enabled;reflect()
 try {localStorage.setItem('miniportal:sl:motion',enabled?'on':'off')} catch {}
}
pref.addEventListener?.('change',e=>{ if(e.matches){enabled=false;reflect();finish()} })
function prepare(){
 if(!loading) {
  const meter=load.querySelector('progress')
  meter.value=0
  const image=name=>{const img=new Image();img.src=new URL(name,import.meta.url);return img.decode()}
  const assets=[import('./engine.js?v=1'),image('valley.webp'),image('mine.webp'),document.fonts.load('400 64px jersey')]
  loading=Promise.all(assets.map((asset,i)=>(i?asset.catch(()=>{}):asset).finally(()=>meter.value++)))
   .then(([api])=>engine=api).catch(err=>{loading=null;throw err})
 }
 return loading
}
function finish(focus=false){
 const state=flight
 if(!state)return
 flight=null
 clearTimeout(state.timeout);cancelAnimationFrame(state.frame)
 if(shell.parentNode!==marker.parentNode){
  if(marker.parentNode.moveBefore)marker.parentNode.moveBefore(shell,marker.nextSibling)
  else marker.after(shell)
 }
 engine?.dispose()
 scene.hidden=true;shell.inert=false
 document.documentElement.classList.remove('sl-flying')
 window.scrollTo({top:state.swapped?0:state.scroll,behavior:'instant'})
 if(focus)document.getElementById('content')?.focus({preventScroll:true})
}
function failed(error){
 console.warn('SyntaxLauncher – pominięto lot',error)
 finish(true)
}
async function start(intro,kind='start',xhr=null){
 if(flight)return
 const state={intro,scroll:window.scrollY,xhr,swapped:false,begin:null,frame:0}
 flight=state
 state.timeout=setTimeout(()=>finish(true),14500)
 scene.hidden=false;load.hidden=false
 shell.inert=true
 document.documentElement.classList.add('sl-flying')
 skip.focus({preventScroll:true})
 try{
  if(!engine)await prepare()
  if(flight!==state)return
  engine.begin(intro,kind)
  if(!intro)shell.scrollTop=state.scroll
  load.hidden=true
  function tick(now){
   if(flight!==state)return
   try{
    state.begin??=now
    const elapsed=now-state.begin
    if(!intro&&!state.swapped&&elapsed>4400){
     // Przy wolnym połączeniu nie pokazuj starej strony na ekranie docelowym.
     finish();return
    }
    if(elapsed>=(intro?8150:6300)){finish(true);return}
    engine.fly(elapsed,intro)
    state.frame=requestAnimationFrame(tick)
   }catch(error){failed(error)}
  }
  state.frame=requestAnimationFrame(tick)
 }catch(error){failed(error)}
}
replay.onclick=()=>start(true)
skip.onclick=()=>finish(true)
document.addEventListener('keydown',e=>{if(e.key==='Escape')finish(true)})
document.addEventListener('sl:cancel',()=>finish(true))
for(const event of ['pagehide','popstate','resize'])window.addEventListener(event,()=>finish())
function eligible(a){
 if(!a.matches('a[href]')||a.hasAttribute('download')||a.hasAttribute('target')||
    a.matches('[hx-boost],[data-hx-boost],[data-bs-toggle],[data-no-flight],[onclick],[role="button"],[hx-get],[hx-post]')||
    a.closest('form,[contenteditable=true],.modal,[data-no-flight]'))return false
 const url=new URL(a.href,location.href)
 if(url.origin!==location.origin||url.hash||a.getAttribute('href').includes('#'))return false
 if(url.pathname===location.pathname&&url.search===location.search)return false
 const path=url.searchParams.get('route')||url.pathname
 if(!path.startsWith('/')||path.startsWith('//')||/\.(?!php$)[a-z0-9]{1,8}$/i.test(path))return false
 if(/^\/(admin|auth|api|account|login|logout|oauth|download|downloads|files|uploads|assets|templates|install|checkout|cart|store|shop|metrics)(\/|$)/i.test(path))return false
 if(/\/(download|logout|delete|export|redirect|signout)(\/|$)/i.test(path)||['download','action','token','export'].some(k=>url.searchParams.has(k)))return false
 return true
}
// Atrybuty wyłącznie na kwalifikujących się linkach. Formularze i widżety
// modułów zachowują własne cele oraz sposób wysyłania.
document.addEventListener('htmx:beforeProcessNode',e=>{
 const a=e.detail.elt
 if(!a.closest('#sl-shell')||!eligible(a))return
 a.setAttribute('hx-boost','true')
 a.setAttribute('hx-target','#sl-route')
 a.setAttribute('hx-select','#sl-route')
 a.setAttribute('hx-swap','outerHTML show:window:top')
 a.setAttribute('hx-push-url','true')
 a.setAttribute('data-sl-link','')
})
const isPage=d=>d.requestConfig?.boosted&&d.requestConfig.elt.hasAttribute('data-sl-link')
document.addEventListener('htmx:beforeRequest',e=>{
 const d=e.detail
 if(!isPage(d))return
 if(flight){e.preventDefault();return}
 if(!enabled)return
 const path=d.requestConfig.elt.href
 const kind=['funkcje','pobierz','pomoc','poradnik'].find(k=>path.includes(k))||'start'
 start(false,kind,d.xhr)
})
document.addEventListener('htmx:beforeSwap',e=>{
 const d=e.detail
 if(!isPage(d))return
 const state=flight?.xhr===d.xhr?flight:null
 if(!d.shouldSwap||!d.serverResponse.includes('id="sl-route"')||d.serverResponse.includes('data-view="store"')||
    d.serverResponse.includes('admin-charts.js')||d.xhr.getResponseHeader('Content-Disposition')){
  d.shouldSwap=false
  if(state)finish()
  if(d.xhr.status!==204)location.assign(d.requestConfig.elt.href)
  return
 }
 if(!state)return
 // Zmiana treści następuje dopiero po odwróceniu kamery od poprzedniego ekranu.
 const elapsed=state.begin===null?0:performance.now()-state.begin
 const delay=Math.max(0,Math.ceil(1510-elapsed))
 d.swapOverride='outerHTML swap:'+delay+'ms show:window:top'
})
document.addEventListener('htmx:afterSwap',e=>{
 if(flight&&flight.xhr===e.detail.xhr){
  flight.swapped=true;shell.scrollTop=0
 }
})
for(const event of ['htmx:sendError','htmx:sendAbort','htmx:timeout','htmx:swapError']){
 document.addEventListener(event,e=>{if(flight&&flight.xhr===e.detail.xhr)finish(true)})
}
if(enabled && home() && !location.hash && performance.getEntriesByType('navigation')[0]?.type!=='back_forward'){
 start(true)
} else if(enabled) {
 prepare().catch(failed)
}
