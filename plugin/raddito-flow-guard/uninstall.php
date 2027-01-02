<?php
// Runs when the plugin is deleted, not when it is updated or deactivated.
// Without this, an AI app would be connected again as soon as the plugin is installed again.
defined('WP_UNINSTALL_PLUGIN') || exit;

$raddito_flow_clean=static function(){
    global $wpdb;
    foreach(array('raddito_flow_ai','raddito_flow_ai_always','rf_ai_log','rf_log_limit','rf_revision_limit') as $name)delete_option($name);
    foreach(array('rf_ai_conn_','rf_ai_code_','rf_ai_up_') as $prefix){
        foreach($wpdb->get_col($wpdb->prepare("SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s",$wpdb->esc_like($prefix).'%')) as $name)delete_option($name);
    }
};
if(is_multisite()){
    foreach(get_sites(array('fields'=>'ids','number'=>0)) as $raddito_flow_site){
        try{
            switch_to_blog($raddito_flow_site);
            $raddito_flow_clean();
        }finally{
            restore_current_blog();
        }
    }
}else $raddito_flow_clean();
