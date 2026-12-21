(()=>{'use strict';
 function accessible(){
  const root=document.getElementById('yn-webchat-root');if(!root)return;
  const box=root.querySelector('.yn-box'),launcher=root.querySelector('.yn-bubble'),close=root.querySelector('.yn-close');if(!box||!launcher||!close)return;
  const logo=root.querySelector('.yn-logo'),name=root.querySelector('.yn-title')?.textContent||'';if(logo&&!logo.querySelector('img'))logo.textContent=name.trim().split(/\s+/).slice(0,2).map(word=>Array.from(word)[0]||'').join('').toUpperCase();
  box.id='yn-webchat-panel';box.setAttribute('role','region');box.setAttribute('aria-label',root.querySelector('.yn-title')?.textContent+' WebChat');launcher.setAttribute('aria-controls',box.id);
  root.querySelectorAll('.yn-field').forEach((field,i)=>{const control=field.querySelector('input,textarea'),label=field.querySelector('label');if(control&&label){control.id='yn-contact-'+i;label.htmlFor=control.id;if(control.name==='telephone')control.autocomplete='tel';else if(['name','email'].includes(control.name))control.autocomplete=control.name;}});
  const sync=()=>launcher.setAttribute('aria-expanded',String(box.style.display!=='none'));new MutationObserver(sync).observe(box,{attributes:true,attributeFilter:['style']});sync();
  launcher.addEventListener('click',()=>{const first=Array.from(box.querySelectorAll('input,textarea,button')).find(e=>e.matches('input,textarea')&&e.getClientRects().length);(first||close).focus();});
  close.addEventListener('click',()=>launcher.focus());box.addEventListener('keydown',event=>{if(event.key==='Escape'){event.preventDefault();close.click();}});
 }
 const load=()=>{if(document.getElementById('yn-webchat-root')||document.getElementById('yn-webchat-script'))return;const script=document.createElement('script');script.id='yn-webchat-script';script.src=YournotifyWebChat.url;script.async=true;script.onload=accessible;document.body.append(script);};
 if(document.readyState==='complete')load();else window.addEventListener('load',load,{once:true});
})();
