(function () {
    'use strict';
    var editor = document.getElementById('yn-form-editor');
    if (!editor) return;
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
    function updateRow(row) {
        row.querySelector('.yn-select-options').hidden = row.querySelector('[data-field-type]').value !== 'select';
    }
    Array.from(list.querySelectorAll('.yn-field-editor')).forEach(updateRow);
    list.addEventListener('change', function (event) { if (event.target.matches('[data-field-type]')) updateRow(event.target.closest('.yn-field-editor')); });
    list.addEventListener('click', function (event) { if (event.target.matches('[data-remove-field]')) event.target.closest('.yn-field-editor').remove(); });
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
