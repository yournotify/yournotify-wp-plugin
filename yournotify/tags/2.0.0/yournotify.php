<?php
/**
 * Plugin Name: Yournotify WP Plugin
 * Plugin URI: https://yournotify.com
 * Description: Yournotify WP Plugin — Subscriber Form and SMTP override. Minimal build.
 * Version: 2.0.0
 * Author: Yournotify
 * Author URI: https://yournotify.com
 * License: GPL2
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: yournotify
 * Domain Path: /languages
 */
if (!defined('ABSPATH')) exit;

// Register all options early so options.php accepts them
require_once __DIR__ . '/admin-settings-register.php';

// Settings UI + Router
require_once __DIR__ . '/admin-settings-tabbed.php';
require_once __DIR__ . '/admin-settings-router.php';

// SMTP + Subscribe logic
require_once __DIR__ . '/includes/class-yournotify-mailer.php';
require_once __DIR__ . '/includes/class-yournotify-optin.php';

// Menu
add_action('admin_menu', function(){
    add_menu_page('Yournotify Settings','Yournotify','manage_options','yournotify','yournotify_settings_page_router');
});

// Legacy selected_list_id -> use new yournotify_list_id
add_filter('pre_option_yournotify_selected_list_id', function($pre){
    $lid = get_option('yournotify_list_id', '');
    return $lid ? $lid : $pre;
});

// Client-side hidden api_key injector (non-invasive)
add_action('wp_footer', function(){
    $k = get_option('yournotify_api_key','');
    if (!$k) return;
    ?>
<script>
(function(){
  try{
    var k = <?php echo json_encode(get_option('yournotify_api_key','')); ?>;
    var nodes = document.querySelectorAll('form input[name="action"][value^="yournotify_subscribe"], form input[name="action"][value^="yournotify_optin"]');
    for (var i=0;i<nodes.length;i++){
      var f = nodes[i].form || nodes[i].closest('form');
      if (!f) continue;
      if (!f.querySelector('input[name="api_key"]')) {
        var s = document.createElement('input');
        s.type = 'hidden'; s.name = 'api_key'; s.value = k;
        f.appendChild(s);
      }
    }
  }catch(e){}
})();
</script>
    <?php
}, 100);
