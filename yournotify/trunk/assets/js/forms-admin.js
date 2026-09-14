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
    activate(tabs[0]);
}());
