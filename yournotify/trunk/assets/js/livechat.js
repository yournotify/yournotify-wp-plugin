(()=>{'use strict';
 function accessible(){
  const root=document.getElementById('yn-livechat-root');if(!root)return;
  const surface=root.shadowRoot||root;const box=surface.querySelector('.yn-box'),launcher=surface.querySelector('.yn-bubble'),close=surface.querySelector('.yn-close');if(!box||!launcher||!close)return;
  const logo=surface.querySelector('.yn-logo'),name=surface.querySelector('.yn-title')?.textContent||'';if(logo&&!logo.querySelector('img'))logo.textContent=name.trim().split(/\s+/).slice(0,2).map(word=>Array.from(word)[0]||'').join('').toUpperCase();
  box.id='yn-livechat-panel';box.setAttribute('role','region');box.setAttribute('aria-label',surface.querySelector('.yn-title')?.textContent+' Live Chat');launcher.setAttribute('aria-controls',box.id);
  surface.querySelectorAll('.yn-field').forEach((field,i)=>{const control=field.querySelector('input,textarea'),label=field.querySelector('label');if(control&&label){control.id='yn-contact-'+i;label.htmlFor=control.id;if(control.name==='telephone')control.autocomplete='tel';else if(['name','email'].includes(control.name))control.autocomplete=control.name;}});
  const sync=()=>launcher.setAttribute('aria-expanded',String(box.style.display!=='none'));new MutationObserver(sync).observe(box,{attributes:true,attributeFilter:['style']});sync();
  launcher.addEventListener('click',()=>{const first=Array.from(box.querySelectorAll('input,textarea,button')).find(e=>e.matches('input,textarea')&&e.getClientRects().length);(first||close).focus();});
  close.addEventListener('click',()=>launcher.focus());box.addEventListener('keydown',event=>{if(event.key==='Escape'){event.preventDefault();close.click();}});
 }
 const load=()=>{if(document.getElementById('yn-livechat-root')||document.getElementById('yn-livechat-script'))return;const script=document.createElement('script');script.id='yn-livechat-script';script.src=YournotifyLiveChat.url;script.async=true;script.onload=accessible;document.body.append(script);};
 if(document.readyState==='complete')load();else window.addEventListener('load',load,{once:true});
})();
