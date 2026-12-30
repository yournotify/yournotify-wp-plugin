(function(){
 async function mount(){const nodes=document.querySelectorAll('[data-yn-support]');if(!nodes.length)return;
  try{const {createTickets}=await import('https://cdn.yournotify.com/tickets/v0.1.4/web.mjs');for(const node of nodes){if(node.dataset.ynSupportMounted)continue;const support=createTickets(JSON.parse(node.dataset.ynSupport));node.dataset.ynSupportMounted='1';if(node.tagName==='BUTTON')node.addEventListener('click',()=>support.open());else support.mount(node);}}
  catch(e){for(const node of nodes){const config=JSON.parse(node.dataset.ynSupport||'{}');if(config.ticketing){const link=document.createElement('a');link.textContent='Open support';link.href='https://web.yournotify.com/tickets/portal/'+config.ticketing;node.insertAdjacentElement('afterend',link);}}}
 }
 if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',mount,{once:true});else mount();
})();
