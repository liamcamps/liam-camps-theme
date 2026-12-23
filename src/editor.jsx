/* The editor side of every block: a live preview, and the boxes to fill in underneath it. Built into assets/editor.js */
const {createElement:h,Fragment,useState,useEffect,useRef,useMemo}=wp.element;
const {registerBlockType}=wp.blocks, {useSelect,useDispatch,select}=wp.data;
const {useBlockProps,useInnerBlocksProps,InnerBlocks,InspectorControls,MediaUpload,MediaUploadCheck}=wp.blockEditor;
const {PanelBody,SelectControl,Modal,SearchControl,Button}=wp.components;
const B=LC.blocks;

/* ---------- Colours that never repeat: the same calculation as lc_colours() in inc/helpers.php ---------- */
const COST={paper:1,pink:1.1,field:1.4,flame:3};
const clash=(a,b)=>a===b||(a==='hero'&&(b==='pink'||b==='field'))||(b==='hero'&&(a==='pink'||a==='field'));
function colours(list,last){
  const best=[];
  for(let i=list.length-1;i>=0;i--){
    const hero=list[i]==='hero';best[i]={};
    for(const [c,cost] of Object.entries(hero?{hero:0}:COST)){
      const [want,hand]=list[i], price=hero?0:c===(hand||want)?0:cost+(hand?20:0);
      let rest=Infinity,pick=null;
      if(i===list.length-1)rest=clash(c,last)?90:0;
      else for(const [d,x] of Object.entries(best[i+1])){const y=x[0]+(clash(c,d)?90:0);if(y<rest){rest=y;pick=d}}
      best[i][c]=[price+rest,pick];
    }
  }
  let c=null;
  return list.map((_,i)=>c=i?best[i-1][c][1]:Object.entries(best[0]).reduce((a,b)=>b[1][0]<a[1][0]?b:a)[0]);
}
// {tone, first} for one block, from its place on the page
function useTone(id){
  return useSelect(s=>{
    const e=s('core/block-editor'), type=s('core/editor')?.getCurrentPostType?.();
    if(e.getBlockRootClientId(id))return '|';
    const want=[],place={};let loose=false;
    for(const b of e.getBlocks()){
      const n=b.name.startsWith('lc/')?b.name.slice(3):'', x=B[n];
      if(!x?.tone){if(!loose){want.push(['paper',''])}loose=true;continue}
      loose=false;
      want.push(x.tone==='hero'?'hero':[x.tone,b.attributes.color]);
      place[b.clientId]=want.length-1;
    }
    if(!(id in place))return '|';
    const last=type==='post'||type==='lesson'?'pink':'field';
    return colours(want,last)[place[id]]+'|'+(place[id]===0?1:'');
  },[id]);
}

/* ---------- Live preview, closed off from the styles of WordPress ---------- */
let css;const sheets=new WeakMap, seen=new Map;
const getCss=()=>css??=fetch(LC.css).then(r=>r.text());
function Preview({name,attrs}){
  const box=useRef(), [html,setHtml]=useState(null), post=useSelect(s=>s('core/editor')?.getCurrentPostId?.(),[]);
  const key=JSON.stringify([post,name,attrs]);
  useEffect(()=>{
    if(seen.has(key)){setHtml(seen.get(key));return}
    let on=true;const t=setTimeout(()=>wp.apiFetch({path:'/lc/v1/preview',method:'POST',data:{name,attrs,post:Number(post)||0}}).then(r=>{if(name!=='lesson-info')seen.set(key,r.html);if(on)setHtml(r.html)}).catch(()=>on&&setHtml('<p style="padding:24px">The preview could not load.</p>')),html===null?0:250);
    return()=>{on=false;clearTimeout(t)};
  },[key,post]);
  useEffect(()=>{
    if(html===null||!box.current)return;
    let on=true;
    getCss().then(text=>{
      if(!on)return;
      const el=box.current, doc=el.ownerDocument, root=el.shadowRoot||el.attachShadow({mode:'open'});
      if(!sheets.has(doc)){const s=new doc.defaultView.CSSStyleSheet();s.replaceSync(text+':host{display:block;color-scheme:light}*,*::before,*::after{animation:none!important;transition:none!important}');sheets.set(doc,s)}
      if(!root.adoptedStyleSheets.length)root.adoptedStyleSheets=[sheets.get(doc)];
      root.innerHTML=`<div class="font-sans text-lg text-ink antialiased">${html}</div>`;
      root.querySelectorAll('[data-wait]').forEach(e=>e.removeAttribute('data-wait'));
      root.querySelectorAll('.md\\:min-h-140').forEach(e=>e.style.minHeight='0');
    });
    return()=>{on=false};
  },[html]);
  return <div className="lcv" ref={box} />;
}

/* ---------- Icon picker ---------- */
let set;const getIcons=()=>set??=fetch(LC.icons).then(r=>r.json());
function useIcons(){const [x,s]=useState(null);useEffect(()=>{let on=true;getIcons().then(v=>on&&s(v));return()=>{on=false}},[]);return x}
const svg=inner=>`<svg viewBox="0 0 256 256" aria-hidden="true">${inner}</svg>`;
const nice=n=>{const s=n.replace(/-/g,' ');return s[0].toUpperCase()+s.slice(1)};
function Icons({value,onPick,onClose}){
  const all=useIcons(), [q,setQ]=useState(''), [cat,setCat]=useState(''), first=useRef();
  useEffect(()=>{const t=setTimeout(()=>first.current?.focus(),50);return()=>clearTimeout(t)},[]);
  const cats=useMemo(()=>all?[...new Set(Object.values(all).flatMap(x=>x[2]))].sort():[],[all]);
  const list=useMemo(()=>{
    if(!all)return [];
    const w=q.toLowerCase().trim().split(/\s+/).filter(Boolean);
    // Words that start with what you type; names before keywords, and exact names first
    const starts=(t,k)=>(' '+t.replace(/-/g,' ')).includes(' '+k);
    const score=([n,x])=>w.reduce((t,k)=>t+(n===k?6:n.startsWith(k+'-')?5:n.split('-').includes(k)?4:(' '+x[1]+' ').includes(' '+k+' ')?3:starts(n,k)?2:1),0);
    const hit=Object.entries(all).filter(([n,x])=>(!cat||x[2].includes(cat))&&w.every(k=>starts(n,k)||starts(x[1],k)));
    return w.length?hit.map(e=>[score(e),e]).sort((a,b)=>b[0]-a[0]).map(e=>e[1]):hit;
  },[all,q,cat]);
  const html=useMemo(()=>list.map(([n,x])=>`<button type="button" data-n="${n}" title="${nice(n)}" aria-pressed="${n===value}">${svg(x[0])}<span>${nice(n)}</span></button>`).join(''),[list,value]);
  return <Modal title="Choose an icon" onRequestClose={onClose} className="lci" size="large">
    <div className="lci-top"><SearchControl __nextHasNoMarginBottom label="Search icons" placeholder="Search, for example car, book or sound" value={q} onChange={setQ} ref={first} />
      <SelectControl __nextHasNoMarginBottom __next40pxDefaultSize label="Subject" hideLabelFromVision value={cat} onChange={setCat} options={[{label:'All subjects',value:''},...cats.map(c=>({label:nice(c),value:c}))]} /></div>
    <p className="lci-count" role="status">{all?(list.length?`${list.length} icons`:'No icon found. Try another English word.'):'Loading the icons…'}</p>
    <div className="lci-grid" onClick={e=>{const b=e.target.closest('button');if(b){onPick(b.dataset.n);onClose()}}} dangerouslySetInnerHTML={{__html:html}} />
  </Modal>;
}
function IconField({label,value,onChange}){
  const all=useIcons(), [open,setOpen]=useState(false);
  return <div className="lcf"><span className="lcf-l">{label}</span>
    <button type="button" className="lcf-icon" onClick={()=>setOpen(true)}><span dangerouslySetInnerHTML={{__html:svg(all?.[value]?.[0]||'')}} /><b>{value?nice(value):'No icon'}</b><i>Change</i></button>
    {open&&<Icons value={value} onPick={onChange} onClose={()=>setOpen(false)} />}</div>;
}

/* ---------- The boxes ---------- */
function Area({value,onChange,rows=1,...p}){
  const r=useRef();
  useEffect(()=>{const e=r.current;if(e&&!e.style.fieldSizing&&!CSS.supports('field-sizing','content')){e.style.height='auto';e.style.height=e.scrollHeight+2+'px'}},[value]);
  return <textarea ref={r} rows={rows} value={value} onChange={e=>onChange(e.target.value)} {...p} />;
}
const One=({long,...p})=>long?<Area rows={2} {...p} />:<input type="text" {...p} onChange={e=>p.onChange(e.target.value)} />;
let uid=0;
function Field({f,a,set}){
  const [k,type,label,help]=f, v=a[k]??f[4]??'', id=useMemo(()=>'lcf'+uid++,[]);
  const hint=help&&type!=='l'?<small>{help}</small>:null;
  if(type==='l')return <List f={f} rows={a[k]||[]} set={x=>set({[k]:x})} />;
  if(type==='i')return <IconField label={label} value={v} onChange={x=>set({[k]:x})} />;
  if(type==='b'||type==='B')return <fieldset className="lcf lcf-two"><legend className="lcf-l">{label}{hint}</legend>
    <label><em>English</em><One long={type==='B'} lang="en" spellCheck value={v} onChange={x=>set({[k]:x})} /></label>
    <label><em>Dutch</em><One long={type==='B'} lang="nl" spellCheck value={a[k+'Nl']??''} onChange={x=>set({[k+'Nl']:x})} /></label></fieldset>;
  if(type==='m')return <div className="lcf"><span className="lcf-l">{label}{hint}</span><div className="lcf-row">
    {v&&<img src={v} alt="" />}<MediaUploadCheck><MediaUpload allowedTypes={['image']} onSelect={m=>set({[k]:m.sizes?.large?.url||m.url})} render={({open})=><button type="button" className="lcf-b" onClick={open}>{v?'Other photo':'Choose photo'}</button>} /></MediaUploadCheck>
    {v&&<button type="button" className="lcf-b" onClick={()=>set({[k]:''})}>Use the drawing</button>}</div></div>;
  return <div className={'lcf'+(type==='n'?' lcf-n':type==='T'?' lcf-wide':'')}><label className="lcf-l" htmlFor={id}>{label}{hint}</label>
    {type==='S'||type==='T'?<Area id={id} rows={type==='S'?4:2} spellCheck value={v} onChange={x=>set({[k]:x})} />
    :type==='o'?<select id={id} value={v} onChange={e=>set({[k]:e.target.value})}>{Object.entries(f.options||{}).map(([o,l])=><option key={o} value={o}>{l}</option>)}</select>
    :type==='n'?<input id={id} type="number" min="1" value={v} onChange={e=>set({[k]:Math.max(1,parseInt(e.target.value)||1)})} />
    :<input id={id} type="text" spellCheck={type==='t'} value={v} list={type==='u'?'lc-links':undefined} placeholder={type==='u'?'Choose a page or paste a web address':undefined} onChange={e=>set({[k]:e.target.value})} />}</div>;
}
function List({f,rows,set}){
  const [,,label,one]=f, fields=f.fields, [open,setOpen]=useState(null);
  const change=(i,x)=>set(rows.map((r,j)=>j===i?{...r,...x}:r));
  const move=(i,d)=>{const r=[...rows];[r[i],r[i+d]]=[r[i+d],r[i]];set(r);setOpen(open===i?i+d:open===i+d?i:open)};
  const add=()=>{const x={};for(const g of fields)if(g[4]!==undefined&&g[4]!=='')x[g[0]]=g[4];set([...rows,x]);setOpen(rows.length)};
  const name=(r,i)=>{const t=['title','big','label','text','when'].map(k=>r[k]||r[k+'Nl']).find(Boolean);return (r.min?r.min+' min: ':'')+(t||`New ${one}`)};
  return <div className="lcf lcl"><span className="lcf-l">{label}</span>
    <ol>{rows.map((r,i)=>{const on=open===i, single=fields.length===1;return <li key={i} className={on?'is-open':''}>
      <div className="lcl-h">{single?<Field f={[...fields[0].slice(0,2),`${label} ${i+1}`]} a={r} set={x=>change(i,x)} />:<button type="button" className="lcl-n" aria-expanded={on} onClick={()=>setOpen(on?null:i)}>{name(r,i)}</button>}
        <button type="button" aria-label={`Move ${one} up`} title="Up" disabled={!i} onClick={()=>move(i,-1)}>↑</button>
        <button type="button" aria-label={`Move ${one} down`} title="Down" disabled={i===rows.length-1} onClick={()=>move(i,1)}>↓</button>
        <button type="button" aria-label={`Remove ${one}`} title="Remove" onClick={()=>{set(rows.filter((_,j)=>j!==i));setOpen(null)}}>×</button></div>
      {on&&!single&&<div className="lcl-b">{fields.map(g=><Field key={g[0]} f={g} a={r} set={x=>change(i,x)} />)}</div>}</li>})}</ol>
    <button type="button" className="lcf-b" onClick={add}>Add {one}</button></div>;
}
const Links=()=><datalist id="lc-links">{LC.links.map(([u,t])=><option key={u} value={u}>{t}</option>)}<option value="#contact">Contact, at the bottom of every page</option></datalist>;

/* ---------- Every block ---------- */
const said=(f,a)=>f[1]==='l'?!f.quiet&&(a[f[0]]||[]).some(r=>f.fields.some(g=>'tTbBl'.includes(g[1])&&said(g,r))):!!(a[f[0]]||a[f[0]+'Nl']);
const filled=(b,a)=>{const own=b.fields.filter(f=>'tTbBl'.includes(f[1]));return !own.length||own.some(f=>said(f,a))};
const Colour=({b,a,set})=>b.tone&&b.tone!=='hero'&&!b.only?<InspectorControls><PanelBody title="Colour"><SelectControl __nextHasNoMarginBottom __next40pxDefaultSize label="Colour of this section" value={a.color} onChange={color=>set({color})} options={Object.entries(LC.tones).map(([value,label])=>({value,label}))} help="Automatic picks a colour that differs from the sections above and below. If you choose one yourself, the neighbours adapt." /></PanelBody></InspectorControls>:null;
// While you type in a box, the keys belong to that box: Ctrl+A, Backspace and paste must not touch the whole page. Saving and undo still work
const guard=e=>{
  if(!e||e.lcGuard)return;e.lcGuard=true;
  e.addEventListener('keydown',k=>{if(!(k.ctrlKey||k.metaKey)||'acxv'.includes(k.key.toLowerCase()))k.stopPropagation()});
  for(const n of ['copy','cut','paste'])e.addEventListener(n,k=>k.stopPropagation());
};
function Edit({name,b,attributes:a,setAttributes:set,isSelected,clientId}){
  const [tone,first]=useTone(clientId).split('|');
  // An empty block shows only its boxes, and keeps doing so until you click somewhere else. A filled one shows the preview, with the boxes under it when selected
  const ok=filled(b,a), [blank,setBlank]=useState(!ok), form=useRef();
  useEffect(()=>{if(!ok)setBlank(true);else if(!isSelected)setBlank(false)},[ok,isSelected]);
  const show=(isSelected||blank)&&b.fields.length>0, props=useBlockProps({className:'lcb'});
  useEffect(()=>{if(!isSelected||blank)return;const t=setTimeout(()=>{const e=form.current,v=e?.ownerDocument.defaultView;if(!e)return;const w=e.parentNode.getBoundingClientRect(),o=Math.min(w.bottom-v.innerHeight,w.top-64);if(o>0)v.scrollBy({top:o,behavior:'smooth'})},60);return()=>clearTimeout(t)},[isSelected]);
  const attrs=useMemo(()=>({...a,...(tone&&tone!=='hero'?{autoTone:tone}:{}),autoFirst:!!first}),[a,tone,first]);
  // The title box is also the title WordPress uses in its lists and in the web address
  const type=b.only==='lesson'||b.only==='post'?b.only:'', ed=useDispatch('core/editor');
  useEffect(()=>{if(type&&'title' in a&&(name==='lesson-info'||name==='article-info')){const t=a.title||'';if(t!==select('core/editor').getEditedPostAttribute('title'))ed.editPost({title:t},{undoIgnore:true})}},[a.title]);
  return <div {...props}><Colour {...{b,a,set}} />
    {!blank&&<Preview name={name} attrs={attrs} />}
    {show&&<div ref={e=>{form.current=e;guard(e)}} className={'lcp'+(blank?'':' lcp-dock')}><h3>{b.title}</h3><p>{b.about}</p><Links />{b.fields.map(f=><Field key={f[0]} f={f} a={a} set={set} />)}</div>}</div>;
}
// Free section and the two texts of an article: ordinary writing
const WRITE=['core/paragraph','core/heading','core/list','core/list-item','core/quote','core/image','core/gallery','core/video','core/embed','core/table','core/file','lc/example','lc/button','lc/icon'];
function EditInner({name,b,attributes:a,setAttributes:set,clientId}){
  const [tone]=useTone(clientId).split('|'), art=name==='article-text';
  const props=useBlockProps({className:`lcb lcw lcw-${tone||'paper'}${art?' lcw-art':''}`});
  const inner=useInnerBlocksProps({className:'lc-text'},{templateLock:false,allowedBlocks:art?WRITE:undefined});
  return <div {...props}><Colour {...{b,a,set}} /><div {...inner} /></div>;
}
for(const [name,b] of Object.entries(B)){
  // PHP sends a list with extra keys as an object; put it back
  const fix=f=>{const x=Object.assign([],f);if(x.fields)x.fields=Object.values(x.fields).map(fix);return x};
  b.fields=Object.values(b.fields).map(fix);
  registerBlockType('lc/'+name,{
    icon:<svg viewBox="0 0 256 256" fill="currentColor" dangerouslySetInnerHTML={{__html:b.icon.replace(/fill:var\(--i2\)/g,'opacity:.2')}} />,
    edit:p=>b.inner?<EditInner {...p} name={name} b={b} />:<Edit {...p} name={name} b={b} />,
    ...(name==='free'?{template:[['core/paragraph',{placeholder:'Write something, or press / for a picture, icon, button or example sentences'}]]}:{}),
    save:b.inner?()=><InnerBlocks.Content />:()=>null});
}
wp.domReady(()=>['taxonomy-panel-category','taxonomy-panel-post_tag'].forEach(x=>wp.data.dispatch('core/editor').removeEditorPanel?.(x)));
