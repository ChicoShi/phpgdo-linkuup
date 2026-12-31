/* LinkUUp waterfront. Shared between both clients. No media or external requests. */
(() => {
 'use strict';
 const root=document.documentElement;
 const team=root.classList.contains('lup-backend-ui');
 const key=team?'linkuup.backend.theme':'linkuup.app.theme';
 const attr=team?'lupTheme':'theme';
 const mode=()=>root.dataset[attr]==='light'?'light':'dark';
 const controls=new Set();
 const labels={
  de:['Nachtmodus','Zum Tagmodus','Zum Nachtmodus'],en:['Night mode','Switch to day','Switch to night'],
  es:['Modo nocturno','Cambiar al día','Cambiar a la noche'],fr:['Mode nuit','Passer en mode jour','Passer en mode nuit'],
  it:['Modalità notte','Passa al giorno','Passa alla notte'],ko:['야간 모드','주간 모드로 전환','야간 모드로 전환']
 };
 let counter=0;
 function scene(){
  const id='lupSky'+ ++counter;
  return `<svg width="152" height="70" viewBox="0 0 152 70" aria-hidden="true" focusable="false">
   <defs>
    <linearGradient id="${id}a" x2="0" y2="1"><stop stop-color="#55b5eb"/><stop offset=".62" stop-color="#fff5da"/><stop offset=".64" stop-color="#86c5d5"/><stop offset="1" stop-color="#23769e"/></linearGradient>
    <linearGradient id="${id}b" x2="0" y2="1"><stop stop-color="#07142d"/><stop offset=".62" stop-color="#364975"/><stop offset=".64" stop-color="#213967"/><stop offset="1" stop-color="#071530"/></linearGradient>
    <radialGradient id="${id}c" cx=".49" cy=".62" r=".65"><stop stop-color="#fff4af"/><stop offset=".22" stop-color="#ffac59"/><stop offset=".5" stop-color="#cf6255"/><stop offset="1" stop-color="#473454"/></radialGradient>
    <radialGradient id="${id}d"><stop stop-color="#fffcbd"/><stop offset="1" stop-color="#fffbce" stop-opacity="0"/></radialGradient>
   </defs>
   <rect width="152" height="70" fill="url(#${id}a)"/>
   <g class="sky-light" fill="#fff" opacity=".8"><path d="M66 21q2-5 9-4q5-12 15-2q7-4 12 3l9 3zM106 27q2-4 8-3q4-8 12-1l14 4z"/></g>
   <g class="sky-deep">
    <rect width="152" height="70" fill="url(#${id}b)"/>
    <path d="m41 8 1.4 4.7L47 14l-4.6 1.3L41 20l-1.4-4.7L35 14l4.6-1.3zm36 8 .9 3.1L81 20l-3.1.9L77 24l-.9-3.1L73 20l3.1-.9z" fill="#c6f4ff"/>
    <path d="M64 9h1m-47 20h1m40-4h1m-33-4h1m65-10h1m41 18h1" stroke="#fff" stroke-width="2.1" stroke-linecap="round"/>
   </g>
   <rect class="sky-dusk" width="152" height="70" fill="url(#${id}c)"/>
   <g class="sky-track">
    <g class="sky-arc">
     <circle cx="34" cy="24" r="26" fill="url(#${id}d)" opacity=".74"/>
     <g class="sky-sun" fill="#fffbe0">
      <circle cx="34" cy="24" r="11"/>
      <path d="M34 6v3m0 30v3M16 24h3m30 0h3m-31-13 2 2m22 22 2 2M21 37l2-2m22-22 2-2" stroke="#fff" stroke-width="2.6" stroke-linecap="round"/>
     </g>
     <path class="sky-moon" d="M36 10a14 14 0 1 0 12 20A13 13 0 0 1 36 10" fill="#f3fbff"/>
    </g>
    <path d="M27 47h14m-18 3h8m3 0h9m-17 3h13m-10 3h11m-14 3h9m-4 3h6" stroke="#fff" stroke-width="1.25" opacity=".72" stroke-linecap="round"/>
   </g>
   <path d="m0 37 19-4 16 6 17-5 28 9 23-5 13 3 26-9 10 5v8H0" fill="#33527d" opacity=".45"/>
   <path d="M0 50V32l14 3v6h6v-6h7v7h9v-4h7v4h14v2h9v1H40L20 50zm152-2V30l-11 5v5h-6v-6h-6v7h-5V28l-4-7-4 7v12h-9v-5h-7v7h-7v3h26z" fill="#133250"/>
   <path d="M39 43h65M52 43V31m43 12V31M37 41l15-8q21 14 43 0l13 7" fill="none" stroke="#132b46" stroke-width="1.6"/>
   <path d="M23 39h1m104 4h1m-11-11h1m-1 4h1m-76 6h1m8-11h1m41 0h1m9 8h1" stroke="#ffce91" stroke-linecap="round" stroke-width="2"/>
   <path d="M40 57h18m5-9h19m4 10h10m-43 5h19m-58-9h8m81-3h10" stroke="#bfe7ff" opacity=".48"/>
  </svg>`;
 }
 function reflect(){
  const night=mode()==='dark';
  for(const [btn,copy] of controls){
   btn.setAttribute('aria-checked',String(night));
   btn.title=copy[night?1:2];
  }
  if(!team)document.querySelector('meta[name="theme-color"]')?.setAttribute('content',night?'#0d1d35':'#eef7ff');
 }
 function select(value,save){
  if(!['dark','light'].includes(value))return;
  root.dataset[attr]=value;
  if(save)try{localStorage.setItem(key,value)}catch{}
  reflect();
 }
 function mount(btn,lang){
  const copy=labels[(lang||root.lang||'de').slice(0,2).toLowerCase()]||labels.en;
  btn.classList.add('lup-horizon');
  btn.type='button';
  btn.setAttribute('role','switch');
  btn.setAttribute('aria-label',copy[0]);
  btn.innerHTML=scene();
  const entry=[btn,copy];
  controls.add(entry);reflect();
  let pulse,arc;
  btn.onclick=()=>{
   select(mode()==='light'?'dark':'light',true);
   pulse?.cancel();arc?.cancel();
   if(!matchMedia('(prefers-reduced-motion: reduce)').matches&&btn.animate){
    arc=btn.querySelector('.sky-arc').animate([{transform:'translateY(0)'},{transform:'translateY(17px)'},{transform:'translateY(0)'}],{duration:680,easing:'ease-in-out'});
    const horizon=document.createElement('div');
    horizon.className='lup-sunset-wash';
    horizon.setAttribute('aria-hidden','true');
    document.querySelector('.lup-sunset-wash')?.remove();
    document.body.append(horizon);
    const wash=horizon.animate([{opacity:0},{opacity:1,offset:.34},{opacity:0}],{duration:680});
    wash.onfinish=wash.oncancel=()=>horizon.remove();
    pulse=btn.querySelector('.sky-dusk').animate([{opacity:0},{opacity:1,offset:.46},{opacity:0}],{duration:680,easing:'ease-in-out'});
   }
  };
  return ()=>{controls.delete(entry);pulse?.cancel();arc?.cancel();btn.onclick=null;};
 }
 addEventListener('storage',e=>{if(e.key===key)select(e.newValue||'dark',false)});
 if(team)window.LinkUUpSky={mount};
 else{
  let saved;
  try{saved=localStorage.getItem(key)}catch{}
  select(saved||'dark',false);
  if(!customElements.get('lup-horizon')){
   customElements.define('lup-horizon',class extends HTMLElement{
    connectedCallback(){
     if(this.unmount)return;
     const btn=document.createElement('button');
     this.replaceChildren(btn);
     this.unmount=mount(btn);
    }
    disconnectedCallback(){this.unmount?.();this.unmount=null;}
   });
  }
 }
})();
