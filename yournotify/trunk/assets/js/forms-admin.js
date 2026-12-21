(function () {
    'use strict';
    var editor = document.getElementById('yn-form-editor');
    if (!editor) return;
    var picker=document.getElementById('yn-form-list'),page=1;
    async function loadLists(more) {
        var status=document.getElementById('yn-list-status');status.textContent='Loading…';
        var button=document.getElementById(more?'yn-list-more':'yn-list-load');button.disabled=true;
        var requestedPage=more?page+1:1;
        try {
            var query=new URLSearchParams({action:'yournotify_form_lists',_ajax_nonce:picker.dataset.nonce,page:requestedPage,search:document.getElementById('yn-list-search').value});
            var response=await fetch(ajaxurl+'?'+query.toString(),{credentials:'same-origin'});var result=await response.json();
            if (!result.success) throw new Error(result.data.message);
            if (!more) [...picker.options].forEach(o=>{if(o.value && !o.selected)o.remove();});
            result.data.items.forEach(item=>{var opt=[...picker.options].find(o=>o.value===item.id);if(opt)opt.textContent=item.name;else picker.add(new Option(item.name,item.id));});
            page=requestedPage;document.getElementById('yn-list-more').hidden=!result.data.more;status.textContent=result.data.items.length?'':'No matching lists.';
        } catch(error) {status.textContent=error.message||'Unable to load lists.';} finally {button.disabled=false;}
    }
    document.getElementById('yn-list-load').addEventListener('click',()=>loadLists(false));
    document.getElementById('yn-list-more').addEventListener('click',()=>loadLists(true));
    document.getElementById('yn-list-search').addEventListener('keydown',event=>{if(event.key==='Enter'){event.preventDefault();loadLists(false);}});
    editor.addEventListener('change',event=>{if(event.target.matches('[data-sync-to]')){var input=event.target.parentNode.querySelector('[data-attribute-key]');input.hidden=event.target.value!=='__attribute';input.required=!input.hidden;}});
    editor.addEventListener('submit',event=>{
        editor.querySelectorAll('[data-sync-to]').forEach(select=>{if(select.value==='__attribute'){
            var key=select.parentNode.querySelector('[data-attribute-key]').value.trim();
            if(!/^[a-z][a-z0-9_]{0,63}$/.test(key)){event.preventDefault();select.parentNode.querySelector('input').setCustomValidity('Use a lowercase attribute key.');select.parentNode.querySelector('input').reportValidity();return;}
            select.add(new Option('Attribute: '+key,'attribute:'+key,true,true));
        }});
    });
    editor.addEventListener('input',event=>{
        if(event.target.matches('[data-attribute-key]'))event.target.setCustomValidity('');
        if(event.target.name && event.target.name.startsWith('appearance[')) {
            var frame=document.getElementById('yn-form-preview');if(!frame)return;
            var parsed=new DOMParser().parseFromString(frame.srcdoc,'text/html'),form=parsed.querySelector('form');if(!form)return;
            ['accent','background','text'].forEach(key=>{var value=editor.querySelector('[name="appearance['+key+']"]').value.trim();if(/^#[a-f0-9]{3}([a-f0-9]{3})?$/i.test(value))form.style.setProperty('--yn-form-'+key,value);else form.style.removeProperty('--yn-form-'+key);});
            var bg=editor.querySelector('[name="appearance[background]"]').value,fg=editor.querySelector('[name="appearance[text]"]').value;form.style.backgroundColor=bg;form.style.color=fg;
            var width=Number(editor.querySelector('[name="appearance[width]"]').value);form.style.maxWidth=width>=240&&width<=1200?width+'px':'';
            frame.srcdoc='<!doctype html>'+parsed.documentElement.outerHTML;
        }
    });
    var tabs = Array.from(editor.querySelectorAll('[role="tab"]'));
    var panels = Array.from(editor.querySelectorAll('[role="tabpanel"]'));
    function activate(tab, focus) {
        tabs.forEach(function (item) {
            var selected = item === tab;
            item.setAttribute('aria-selected', selected ? 'true' : 'false');
            item.tabIndex = selected ? 0 : -1;
            item.classList.toggle('button-primary', selected);
        });
        panels.forEach(function (panel) { panel.hidden = panel.id !== tab.getAttribute('aria-controls'); });
        if (focus) tab.focus();
    }
    tabs.forEach(function (tab, i) {
        tab.addEventListener('click', function () { activate(tab); });
        tab.addEventListener('keydown', function (event) {
            var index;
            if (event.key === 'ArrowRight') index = (i + 1) % tabs.length;
            if (event.key === 'ArrowLeft') index = (i + tabs.length - 1) % tabs.length;
            if (event.key === 'Home') index = 0;
            if (event.key === 'End') index = tabs.length - 1;
            if (index !== undefined) { event.preventDefault(); activate(tabs[index], true); }
        });
    });
    // Show the section containing an invalid field before native validation focuses it.
    editor.addEventListener('invalid', function (event) {
        var panel = event.target.closest('[role="tabpanel"]');
        if (panel && panel.hidden) activate(tabs.find(function (tab) { return tab.getAttribute('aria-controls') === panel.id; }));
    }, true);
    var list = document.getElementById('yn-fields-list');
    function refreshEmailFields() {
        var picker=document.getElementById('yn-confirm-field');if(!picker)return;
        var selected=picker.value;picker.replaceChildren();
        editor.querySelectorAll('#yn-fields-list .yn-field-editor').forEach(row=>{
            if(row.querySelector('[data-field-type]').value!=='email')return;
            var key=row.querySelector('input[name$="[name]"]').value,label=row.querySelector('input[name$="[label]"]').value;
            if(key)picker.add(new Option(label||key,key,false,key===selected));
        });
    }
    editor.addEventListener('input',event=>{if(event.target.matches('input[name$="[name]"],input[name$="[label]"]'))refreshEmailFields();});
    function updateRow(row) {
        row.querySelector('.yn-phone-country').hidden = row.querySelector('[data-field-type]').value !== 'international_tel';
        refreshEmailFields();
        row.querySelector('.yn-select-options').hidden = !['select','multiselect'].includes(row.querySelector('[data-field-type]').value);
    }
    Array.from(list.querySelectorAll('.yn-field-editor')).forEach(updateRow);
    list.addEventListener('change', function (event) { if (event.target.matches('[data-field-type]')) updateRow(event.target.closest('.yn-field-editor')); });
    list.addEventListener('click', function (event) { if (event.target.matches('[data-remove-field]')) {event.target.closest('.yn-field-editor').remove();refreshEmailFields();} });
    var sequence = 0;
    document.getElementById('yn-add-field').addEventListener('click', function () {
        var fragment = document.getElementById('yn-new-field-template').content.cloneNode(true);
        var rowKey = 'new_' + Date.now() + '_' + (++sequence);
        fragment.querySelectorAll('[name]').forEach(function (input) { input.name = input.name.replace('__ROW__', rowKey); });
        var row = fragment.querySelector('.yn-field-editor');
        row.querySelector('input[name$="[position]"]').value = list.children.length + 1;
        list.appendChild(fragment); updateRow(row); row.querySelector('input').focus();
    });
    activate(tabs.find(function (tab) { return tab.id === 'yn-tab-' + editor.dataset.initialSection; }) || tabs[0]);
}());
