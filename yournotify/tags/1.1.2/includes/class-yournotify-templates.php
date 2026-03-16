<?php
if (!defined('ABSPATH')) exit;

class Yournotify_Templates {
    public static function bootstrap() {
        add_action('init', [__CLASS__,'register_cpt']);
        add_action('admin_menu', [__CLASS__,'add_menu']);
    }

    public static function register_cpt() {
        register_post_type('yn_template', [
            'label' => 'Yournotify Templates',
            'public' => false,
            'show_ui' => true,
            'menu_icon' => 'dashicons-media-text',
            'supports' => ['title','editor','revisions'],
        ]);
    }

    public static function add_menu() {
        add_submenu_page('yournotify', __('Templates','yournotify'), __('Templates','yournotify'), 'manage_options', 'edit.php?post_type=yn_template');
    }
}
