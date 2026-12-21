<?php
if (!defined('WP_CLI') || wp_parse_url(home_url(), PHP_URL_HOST) !== '127.0.0.1') exit(1);
global $wpdb;
remove_action('shutdown','_wp_cron');
$prefix=getenv('YN_MIGRATION_QA_PREFIX');$role=getenv('YN_MIGRATION_QA_ROLE');
if (!preg_match('/^yn_migration_qa_[0-9]+_$/', $prefix)) exit(1);
$original=$wpdb->prefix;
if ($role==='setup') {
    foreach (['options','yournotify_subscriber_forms','yournotify_form_submissions'] as $suffix) {
        if ($wpdb->query("CREATE TABLE {$prefix}{$suffix} LIKE {$original}{$suffix}")===false) throw new RuntimeException('Test table setup failed');
    }
    $wpdb->query("INSERT INTO {$prefix}options (option_name,option_value,autoload) VALUES ('yournotify_forms_schema_version','5','no')");
    $wpdb->query("ALTER TABLE {$prefix}yournotify_form_submissions DROP INDEX verification_key, DROP INDEX request_key, DROP COLUMN request_key");
    return;
}
if ($role==='cleanup') {
    foreach (['options','yournotify_subscriber_forms','yournotify_form_submissions'] as $suffix) $wpdb->query("DROP TABLE IF EXISTS {$prefix}{$suffix}");
    return;
}
$wpdb->set_prefix($prefix);wp_cache_flush();
if (get_option('yournotify_forms_schema_version')!=='5') throw new RuntimeException('Expected pre-upgrade version');
$ddl=0;$paused=false;$barrier=getenv('YN_MIGRATION_QA_BARRIER');
add_filter('query',function($query)use(&$ddl,&$paused,$prefix,$role,$barrier){
    if(str_contains($query,$prefix)&&preg_match('/^(CREATE|ALTER) TABLE/i',trim($query)))$ddl++;
    if($role==='first'&&!$paused&&str_contains($query,$prefix)&&str_starts_with(trim($query),'DESCRIBE')){
        $paused=true;file_put_contents($barrier,'locked');usleep(2500000);
    }
    return $query;
});
Yournotify_Forms::upgrade();
$version=$wpdb->get_var("SELECT option_value FROM {$prefix}options WHERE option_name='yournotify_forms_schema_version'");
$indexes=$wpdb->get_col("SHOW INDEX FROM {$prefix}yournotify_form_submissions",2);
if($version!=='6'||!in_array('request_key',$indexes,true)||!in_array('verification_key',$indexes,true))throw new RuntimeException('Migration incomplete');
echo json_encode(['role'=>$role,'ddl'=>$ddl,'version'=>$version])."\n";
