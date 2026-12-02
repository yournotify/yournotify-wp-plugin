(() => {
  if (window.__yournotifyPublisherAdapter) return;
  window.__yournotifyPublisherAdapter = true;
  const mounts = new Map(); let suspended = false; let sdk;
  function loadSdk() {
    if (window.Yournotify?.Ads) return Promise.resolve();
    if (!sdk) sdk = new Promise((resolve,reject) => {
      const script = document.createElement('script'); script.src='https://cdn.yournotify.com/ads/v1/sdk.js'; script.async=true;
      script.onload=resolve; script.onerror=()=>{sdk=null;script.remove();reject(new Error('Ad SDK unavailable'));}; document.head.appendChild(script);
    });
    return sdk;
  }
  async function mount(root=document) {
    if (suspended) return;
    for (const element of root.querySelectorAll('[data-yn-ad]')) {
      if (mounts.has(element)) continue;
      const entry={handle:null,cancelled:false}; mounts.set(element,entry);
      try {
        const config=JSON.parse(element.dataset.ynAd);
        if (!config.publicKey || !element.dataset.placement) {mounts.delete(element);continue;}
        await loadSdk(); if(entry.cancelled)continue;
        element.hidden=false;
        const handle=await window.Yournotify.Ads.init({...config,onNoFill:()=>{element.hidden=true;},onError:()=>{element.hidden=true;}}).mount(element,element.dataset.placement);
        if(entry.cancelled || suspended || !element.isConnected)handle.destroy();else entry.handle=handle;
      } catch {element.hidden=true;mounts.delete(element);}
    }
  }
  function clear(root) { for (const [element,entry] of mounts) if (!root || root===element || root.contains(element)) {entry.cancelled=true;entry.handle?.destroy();mounts.delete(element);} }
  if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',()=>mount(),{once:true});else void mount();
  document.addEventListener('shopify:section:load',event=>{void mount(event.target);});
  document.addEventListener('shopify:section:unload',event=>clear(event.target));
  window.addEventListener('pagehide',()=>{suspended=true;clear();});
  window.addEventListener('pageshow',event=>{if(event.persisted){suspended=false;void mount();}});
})();
