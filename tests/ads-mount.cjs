const test=require('node:test'),assert=require('node:assert/strict'),fs=require('node:fs');
const {JSDOM}=require('jsdom');
const source=fs.readFileSync('yournotify/trunk/assets/js/ads-mount.js','utf8');
const flush=()=>new Promise(r=>setImmediate(r));
test('multiple placements share SDK, theme re-renders destroy old units, bfcache remounts, failures collapse',async()=>{
 const dom=new JSDOM('<section id="section"><div data-yn-ad=\'{"publicKey":"public","test":true}\' data-placement="one"></div><div data-yn-ad=\'{"publicKey":"public","test":true}\' data-placement="two"></div></section>',{runScripts:'outside-only',url:'https://publisher.example'});
 let mounted=0,destroyed=0;dom.window.Yournotify={Ads:{init(config){assert.equal(config.test,true);return {async mount(el,id){mounted++;assert.ok(['one','two'].includes(id));return {destroy(){destroyed++}};}}}}};
 dom.window.eval(source);dom.window.document.dispatchEvent(new dom.window.Event('DOMContentLoaded'));await flush();assert.equal(mounted,2);
 dom.window.eval(source);await flush();assert.equal(mounted,2);
 const section=dom.window.document.querySelector('section');section.dispatchEvent(new dom.window.Event('shopify:section:unload',{bubbles:true}));assert.equal(destroyed,2);
 section.dispatchEvent(new dom.window.Event('shopify:section:load',{bubbles:true}));await flush();assert.equal(mounted,4);
 dom.window.dispatchEvent(new dom.window.PageTransitionEvent('pagehide'));assert.equal(destroyed,4);
 dom.window.dispatchEvent(new dom.window.PageTransitionEvent('pageshow',{persisted:true}));await flush();assert.equal(mounted,6);dom.window.close();
});
test('SDK network failure hides ad containers without changing page content',async()=>{
 const dom=new JSDOM('<p id="article">Article unchanged</p><div data-yn-ad=\'{"publicKey":"public"}\' data-placement="one"></div>',{runScripts:'outside-only'});
 dom.window.eval(source);dom.window.document.dispatchEvent(new dom.window.Event('DOMContentLoaded'));await flush();
 const scripts=dom.window.document.querySelectorAll('script');assert.equal(scripts.length,1);scripts[0].dispatchEvent(new dom.window.Event('error'));await flush();
 assert.equal(dom.window.document.querySelector('[data-yn-ad]').hidden,true);assert.equal(dom.window.document.querySelector('#article').textContent,'Article unchanged');dom.window.close();
});
