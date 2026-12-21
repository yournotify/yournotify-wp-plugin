(function (blocks, element, components, blockEditor) {
    'use strict';
    blocks.registerBlockType('yournotify/form', {
        apiVersion: 3, title: 'Yournotify Form', icon: 'feedback', category: 'widgets',
        attributes: {id: {type: 'integer', default: 0}},
        edit: function (props) {
            return element.createElement('div', blockEditor.useBlockProps({className: 'yournotify-form-block'}),
                element.createElement(components.SelectControl, {
                    label: 'Form', value: props.attributes.id,
                    options: [{label: 'Select a form', value: 0}].concat(window.YournotifyForms || []),
                    onChange: function (id) {props.setAttributes({id: parseInt(id, 10) || 0});}
                })
            );
        },
        save: function () {return null;}
    });
}(window.wp.blocks, window.wp.element, window.wp.components, window.wp.blockEditor));
