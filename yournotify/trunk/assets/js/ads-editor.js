(function (wp) {
  wp.blocks.registerBlockType('yournotify/ad', {
    apiVersion: 3, title: 'Yournotify Ad', icon: 'megaphone', category: 'widgets',
    attributes: {placement: {type: 'string', default: 'article'}},
    edit: function (props) {
      return wp.element.createElement('div', wp.blockEditor.useBlockProps(),
        wp.element.createElement(wp.components.SelectControl, {
          label: 'Yournotify placement', value: props.attributes.placement,
          options: [['article','Article after content'],['before_content','Article before content'],['homepage_banner','Homepage'],['page','Page'],['manual','Manual']].map(function(row){return {value:row[0],label:row[1]};}),
          onChange: function(value){props.setAttributes({placement:value});}
        }), wp.element.createElement('p',null,'Uses the publisher settings in Yournotify → Ads.'));
    }, save: function () {return null;}
  });
})(window.wp);
