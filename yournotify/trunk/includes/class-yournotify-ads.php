<?php
if (!defined('ABSPATH')) exit;

/** Publisher adapter: measurement and billing stay in the shared Ads SDK. */
class Yournotify_Ads {
    const OPTION = 'yournotify_ads';
    static function settings() {
        $s = get_option(self::OPTION, []);
        // Carry existing standalone locations into the standard Ads controls.
        if (!empty($s['article_footer_enabled'])) {
            $s['articles'] = true;
            $s['placements']['article'] = $s['placements']['article_footer'] ?? '';
        }
        return $s;
    }
    static function boot() {
        add_action('admin_init', function () { register_setting('yournotify_ads', self::OPTION, ['type'=>'array','sanitize_callback'=>[__CLASS__,'sanitize']]); });
        add_action('init', function () {
            // Preserve installations of the earlier standalone adapter until it is deactivated.
            if (function_exists('yna_placement')) return;
            add_shortcode('yournotify_ad', [__CLASS__,'render']);
            wp_register_script('yournotify-ad-editor', plugins_url('../assets/js/ads-editor.js', __FILE__), ['wp-blocks','wp-element','wp-components','wp-block-editor','wp-i18n'], '2.4.2', true);
            register_block_type('yournotify/ad', ['api_version'=>3,'editor_script'=>'yournotify-ad-editor','attributes'=>['placement'=>['type'=>'string','default'=>'article']], 'render_callback'=>[__CLASS__,'render']]);
            add_filter('the_content', [__CLASS__,'content'], 20);
            foreach (['mta_tool_sidebar'=>'tools_sidebar', 'mta_expert_sidebar'=>'experts_sidebar'] as $hook=>$slot) {
                add_action($hook, function () use ($slot) { $s = self::settings(); if (!empty($s['sidebars'])) echo self::render(['placement'=>$slot]); });
            }
        });
    }
    static function sanitize($input) {
        $input = is_array($input) ? $input : [];
        $old = self::settings();
        $key = trim((string)($input['publicKey'] ?? ''));
        if ($key !== '' && !preg_match('/^yn_pub_[a-f0-9]{36}$/', $key)) {
            add_settings_error(self::OPTION,'key','Enter the publisher public key from your property.');
            return $old;
        }
        $out = ['enabled'=>!empty($input['enabled']), 'publicKey'=>$key, 'test'=>!empty($input['test']), 'persistViewer'=>!empty($input['persistViewer']), 'placements'=>[]];
        $out['placements'] = is_array($old['placements'] ?? null) ? $old['placements'] : [];
        $out['sidebars'] = array_key_exists('sidebars',$input) ? !empty($input['sidebars']) : !empty($old['sidebars']);
        foreach (['article','before_content','homepage_banner','page','manual','tools_sidebar','experts_sidebar'] as $slot) {
            if (!array_key_exists($slot,$input['placements'] ?? []) && in_array($slot,['tools_sidebar','experts_sidebar'],true)) continue;
            $id = trim((string)($input['placements'][$slot] ?? ''));
            if ($id !== '' && !preg_match('/^[A-Za-z0-9_-]{1,100}$/', $id)) {
                add_settings_error(self::OPTION,'placement','Enter a valid placement ID.'); return $old;
            }
            $out['placements'][$slot] = $id;
        }
        foreach (['articles','before','homepage','pages'] as $flag) $out[$flag] = !empty($input[$flag]);
        return $out;
    }
    static function render($attributes = []) {
        $s = self::settings();
        $name = sanitize_key($attributes['placement'] ?? 'article');
        $placement = $s['placements'][$name] ?? '';
        if (empty($s['enabled']) || !preg_match('/^yn_pub_[a-f0-9]{36}$/', (string)($s['publicKey'] ?? '')) || !$placement || is_feed()) return '';
        wp_enqueue_script('yournotify-publisher-sdk','https://cdn.yournotify.com/ads/v1/sdk.js',[],null,true);
        wp_enqueue_script('yournotify-publisher-mount',plugins_url('../assets/js/ads-mount.js',__FILE__),['yournotify-publisher-sdk'],'2.4.2',true);
        $categories = is_singular('post') ? wp_get_post_categories(get_queried_object_id(), ['fields'=>'names']) : [];
        $tags = is_singular('post') ? wp_get_post_tags(get_queried_object_id(), ['fields'=>'names']) : [];
        $config = ['publicKey'=>$s['publicKey'],'test'=>!isset($s['test']) || $s['test'] !== false,'persistViewer'=>!empty($s['persistViewer']),
            'context'=>['categories'=>is_wp_error($categories)?[]:array_slice($categories,0,12),'tags'=>is_wp_error($tags)?[]:array_slice($tags,0,12)]];
        return '<div class="yournotify-ad" data-yn-ad="'.esc_attr(wp_json_encode($config)).'" data-placement="'.esc_attr($placement).'"></div>';
    }
    static function content($content) {
        if (strpos($content,'data-yn-ad=') !== false || has_shortcode($content,'yournotify_ad')) return $content;
        if (is_admin() || !is_main_query() || !in_the_loop() || is_feed() || post_password_required()) return $content;
        $s = self::settings();
        if (!empty($s['homepage']) && is_front_page()) return self::render(['placement'=>'homepage_banner']).$content;
        if (is_singular('post')) {
            if (!empty($s['before'])) $content = self::render(['placement'=>'before_content']).$content;
            if (!empty($s['articles'])) $content .= self::render(['placement'=>'article']);
        } elseif (!empty($s['pages']) && is_singular('page')) $content .= self::render(['placement'=>'page']);
        return $content;
    }
    static function admin_page() {
        if (!current_user_can('manage_options')) return;
        $s = self::settings();
        if (function_exists('yna_placement')) echo '<div class="notice notice-warning"><p>The standalone Yournotify Ads plugin is active. Deactivate it to use the integrated placements; its saved publisher settings are retained.</p></div>';
        ?>
        <form method="post" action="options.php">
        <?php settings_fields('yournotify_ads'); settings_errors(self::OPTION); ?>
        <h2><?php esc_html_e('Ads','yournotify'); ?></h2>
        <p>Use the public key and placement IDs from <a href="https://web.yournotify.com/publisher/properties" target="_blank" rel="noopener noreferrer">your publisher property</a>. Register this website’s exact address before enabling live ads.</p>
        <table class="form-table">
        <tr><th>Publisher public key</th><td><input class="regular-text" name="yournotify_ads[publicKey]" value="<?php echo esc_attr($s['publicKey'] ?? ''); ?>" autocomplete="off"><p class="description">Public publisher key only. Do not enter your account API key or server secret.</p></td></tr>
        <?php foreach (['enabled'=>'Enable ads','test'=>'Test mode (no charges or earnings)','persistViewer'=>'Remember anonymous visitors for frequency limits (enable only with the necessary consent)'] as $key=>$label): ?>
        <tr><th><?php echo esc_html($label); ?></th><td><input type="hidden" name="yournotify_ads[<?php echo esc_attr($key); ?>]" value="0"><input type="checkbox" name="yournotify_ads[<?php echo esc_attr($key); ?>]" value="1" <?php checked($key==='test' ? (!isset($s['test']) || $s['test']!==false) : !empty($s[$key])); ?>></td></tr>
        <?php endforeach; ?>
        <?php foreach (['homepage_banner'=>['Homepage before content','homepage'],'before_content'=>['Articles before content','before'],'article'=>['Articles after content','articles'],'page'=>['Pages after content','pages'],'manual'=>['Manual block or shortcode','']] as $slot=>$row): ?>
        <tr><th><?php echo esc_html($row[0]); ?></th><td><input class="regular-text" aria-label="<?php echo esc_attr($row[0].' placement ID'); ?>" name="yournotify_ads[placements][<?php echo esc_attr($slot); ?>]" value="<?php echo esc_attr($s['placements'][$slot] ?? ''); ?>" placeholder="Placement ID">
        <?php if ($row[1]): ?><label><input type="checkbox" name="yournotify_ads[<?php echo esc_attr($row[1]); ?>]" value="1" <?php checked(!empty($s[$row[1]])); ?>> Insert automatically</label><?php endif; ?></td></tr>
        <?php endforeach; ?>
        <?php if (!empty($s['placements']['tools_sidebar']) || !empty($s['placements']['experts_sidebar'])): ?>
        <tr><th>Directory sidebar placements</th><td><input type="hidden" name="yournotify_ads[sidebars]" value="0"><label><input type="checkbox" name="yournotify_ads[sidebars]" value="1" <?php checked(!empty($s['sidebars'])); ?>> Enable existing directory locations</label></td></tr>
        <?php foreach (['tools_sidebar'=>'Tools sidebar','experts_sidebar'=>'Experts sidebar'] as $slot=>$label): ?>
        <tr><th><?php echo esc_html($label); ?></th><td><input class="regular-text" name="yournotify_ads[placements][<?php echo esc_attr($slot); ?>]" value="<?php echo esc_attr($s['placements'][$slot] ?? ''); ?>"></td></tr>
        <?php endforeach; endif; ?>
        </table>
        <p>For precise placement, add the <strong>Yournotify Ad</strong> editor block or <code>[yournotify_ad placement="manual"]</code>.</p>
        <?php submit_button(); ?></form>
        <?php
    }
}
Yournotify_Ads::boot();
