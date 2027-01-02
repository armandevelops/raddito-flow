<?php
defined('ABSPATH') || exit;

/**
 * Site setup: WordPress basics, Elementor global styles, pages, menus and a final check.
 *
 * plan() only reads. It returns every difference between the site and the wanted setup, each with a token.
 * apply() plans again, refuses a change whose token no longer fits, makes the chosen changes and reads them back.
 * Both work without a REST request, for a logged-in administrator.
 */
final class Raddito_Flow_Setup {
    const SECTIONS = array('site','design','pages','menus');
    const PLUGINS = array(
        'elementor'=>array('elementor/elementor.php','Elementor'),
        'elementskit-lite'=>array('elementskit-lite/elementskit-lite.php','ElementsKit'),
        'jeg-elementor-kit'=>array('jeg-elementor-kit/jeg-elementor-kit.php','Jeg Kit'),
        'metform'=>array('metform/metform.php','MetForm')
    );
    // What a new WordPress brings along. Both can be installed again from WordPress.org.
    const BUNDLED = array('akismet/akismet.php','hello.php','hello-dolly/hello.php');
    // Only needed while an import file is read. No other plugin can be deleted when it is active.
    const IMPORTER = 'wordpress-importer/wordpress-importer.php';
    // Elementor's own starting values. A site that still has them has not been styled.
    const FACTORY = array('primary'=>'#6EC1E4','secondary'=>'#54595F','text'=>'#7A7A7A','accent'=>'#61CE70');
    const COLORS = array('primary'=>'Primary','secondary'=>'Secondary','text'=>'Text','accent'=>'Accent');
    const UTILITY = array('Transparent'=>'#00000000',
        'White 10%'=>'#FFFFFF1A','White 20%'=>'#FFFFFF33','White 50%'=>'#FFFFFF80','White 70%'=>'#FFFFFFB3',
        'Black 10%'=>'#0000001A','Black 20%'=>'#00000033','Black 50%'=>'#00000080','Black 70%'=>'#000000B3');
    // H1 to H4 live in the four System Fonts. The other roles are Custom Fonts, unless an equal one exists.
    const SYSTEM = array('h1'=>'primary','h2'=>'secondary','h3'=>'text','h4'=>'accent');
    const ROLES = array('h1'=>'H1','h2'=>'H2','h3'=>'H3','h4'=>'H4','h5'=>'H5','h6'=>'H6','body'=>'Body','button'=>'Button','nav'=>'Navigation');
    const KIT = '_elementor_page_settings';

    public static function routes() {
        $routes=array(
            'setup'=>array('GET',static function(){return self::form();},false),
            'setup/check'=>array('GET',static function(){return array('checks'=>self::check());},false),
            'setup/plan'=>array('POST',static function($body){return array('changes'=>array_values(self::plan((string)($body['section']??''),(array)($body['input']??array()))));},false),
            'setup/apply'=>array('POST',static function($body){return self::apply((string)($body['section']??''),(array)($body['input']??array()),(array)($body['picks']??array()));},true)
        );
        foreach($routes as $path=>$route){
            register_rest_route(Raddito_Flow_Media_Guard_15::API,'/'.$path,array(
                'methods'=>$route[0],'permission_callback'=>array('Raddito_Flow_Media_Guard_15','allowed'),
                'callback'=>static function($request) use ($route){return Raddito_Flow_Kit_Prep::answer($route[1],$request,$route[2]);}
            ));
        }
    }

    public static function plan($section,$input) {
        return array_map(static function($c){unset($c['run'],$c['kit']);return $c;},self::changes($section,$input));
    }
    // $picks maps change ids to the tokens that plan() returned for them.
    public static function apply($section,$input,$picks) {
        if(!$picks||count($picks)>200)self::stop('Tick at least one change.',400);
        $changes=self::changes($section,$input);
        $kit=array();$run=array();
        foreach($picks as $id=>$token){
            $change=$changes[$id]??null;
            if(!$change||$change['state']!=='change'||!is_string($token)||!hash_equals($change['token'],$token)){
                self::stop('The site changed after this preview'.($change?' ('.$change['label'].')':'').'. Preview again before applying.');
            }
        }
        // The plan's own order, because later changes can rely on earlier ones.
        foreach($changes as $id=>$change){
            if(!isset($picks[$id]))continue;
            if($change['kit'])$kit[]=$change['kit'];else $run[$id]=$change;
        }
        $failed=array();
        if($kit)self::save($kit);
        foreach($run as $id=>$change){
            try{$change['run']();}
            catch(RuntimeException $ex){$failed[$id]=$ex->getMessage();}
        }
        // What counts is what the site says now, not that a call returned.
        wp_cache_flush_runtime();
        $after=self::changes($section,$input);
        foreach($picks as $id=>$token){
            if(!isset($failed[$id])&&($after[$id]['state']??'done')==='change')$failed[$id]='WordPress did not keep this change.';
        }
        $out=array();
        foreach($failed as $id=>$why)$out[]=array('id'=>(string)$id,'label'=>$changes[$id]['label'],'why'=>$why);
        return array('applied'=>count($picks)-count($failed),'failed'=>$out);
    }

    private static function changes($section,$input) {
        if(!in_array($section,self::SECTIONS,true))self::stop('Unknown setup step.',400);
        $list=array();
        foreach(self::$section($input) as $c)$list[$c['id']]=$c;
        return $list;
    }
    private static function stop($msg,$code=409) {
        throw new RuntimeException($msg,$code);
    }
    /**
     * One line of a preview. $now and $next are shown to the user and decide whether there is anything to do.
     * Options: run or kit (does the work), tick (preselected), note, blocked (why it cannot be done yet).
     */
    private static function change($id,$group,$label,$now,$next,$options=array()) {
        $o=$options+array('run'=>null,'kit'=>null,'tick'=>true,'note'=>'','blocked'=>'');
        $state=$now===$next?'done':($o['blocked']!==''?'blocked':'change');
        return array('id'=>$id,'group'=>$group,'label'=>$label,'now'=>$now,'next'=>$next,'state'=>$state,
            'tick'=>$state==='change'&&$o['tick'],'note'=>$state==='blocked'?$o['blocked']:($state==='change'?$o['note']:''),
            'token'=>hash('sha256',serialize(array($id,$now,$next))),'run'=>$o['run'],'kit'=>$o['kit']);
    }
    private static function text($input,$key,$max=200) {
        $value=$input[$key]??'';
        if(!is_scalar($value)||strlen((string)$value)>$max*4)self::stop('A value is too long.',400);
        return trim((string)$value);
    }
    private static function num($n,$places=6) {
        $text=number_format((float)$n,$places,'.','');
        if(strpos($text,'.')!==false)$text=rtrim(rtrim($text,'0'),'.');
        return $text==='-0'?'0':$text;
    }

    /* What is on the site */

    private static function elementor() {
        return class_exists('\Elementor\Plugin')&&did_action('elementor/init')&&\Elementor\Plugin::$instance->kits_manager;
    }
    // Published designs, without Elementor's own library.
    private static function designs() {
        global $wpdb;
        return (int)$wpdb->get_var("SELECT COUNT(DISTINCT p.ID) FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key='_elementor_data' AND LENGTH(m.meta_value)>10 WHERE p.post_status='publish' AND p.post_type NOT IN ('elementor_library','envato_tk_templates','revision')");
    }
    private static function atomic() {
        global $wpdb;
        return (int)$wpdb->get_var("SELECT COUNT(DISTINCT p.ID) FROM {$wpdb->posts} p JOIN {$wpdb->postmeta} m ON m.post_id=p.ID AND m.meta_key='_elementor_data' AND (m.meta_value LIKE '%\"elType\":\"e-%' OR m.meta_value LIKE '%\"widgetType\":\"e-%') WHERE p.post_status NOT IN ('trash','auto-draft','inherit')");
    }
    // The starter content of a new WordPress. The date shows whether anyone has edited it.
    private static function starters() {
        $out=array();
        foreach(array(1=>array('post','hello-world','Hello World post'),2=>array('page','sample-page','Sample Page')) as $id=>$d){
            $p=get_post($id);
            if(!$p||$p->post_type!==$d[0]||$p->post_status==='trash'||!in_array($p->post_name,array($d[1],sanitize_title(__($d[1]))),true))continue;
            $out[$d[1]]=array($p,$d[2],$p->post_modified_gmt===$p->post_date_gmt&&!get_post_meta($id,'_elementor_edit_mode',true));
        }
        $p=get_post((int)get_option('wp_page_for_privacy_policy'));
        if($p&&$p->post_type==='page'&&$p->post_status==='draft'&&strpos($p->post_content,'privacy-policy-tutorial')!==false){
            $out['privacy']=array($p,'Privacy Policy draft',$p->post_modified_gmt===$p->post_date_gmt||$p->post_modified===$p->post_date);
        }
        return $out;
    }
    // A site with nothing of its own yet. Only there are risky changes ticked in advance.
    private static function fresh() {
        global $wpdb;
        $own=array(0);
        foreach(self::starters() as $s)if($s[2])$own[]=(int)$s[0]->ID;
        return !self::designs()&&!(int)$wpdb->get_var("SELECT COUNT(*) FROM {$wpdb->posts} WHERE post_type IN ('post','page') AND post_status='publish' AND ID NOT IN (".implode(',',$own).") AND LENGTH(post_content)>0");
    }

    /* Step 1: WordPress and Elementor basics */

    private static function trash($post) {
        return static function() use ($post){
            if(!current_user_can('delete_post',$post->ID))self::stop('Your login cannot delete this.',403);
            if(!EMPTY_TRASH_DAYS)self::stop('Trash is switched off on this site, so this would delete it for good.');
            wp_trash_post($post->ID);
        };
    }
    private static function site($in) {
        $fresh=self::fresh();$list=array();
        $live='This site already has content. Check this one before you tick it.';
        // 1. Starter content
        $comment=get_comment(1);
        if($comment&&$comment->comment_author_email==='wapuu@wordpress.example'&&in_array($comment->comment_approved,array('0','1'),true)){
            $list[]=self::change('comment','Starter content','Default comment','On the site','In Trash',array('run'=>static function(){
                if(!EMPTY_TRASH_DAYS)self::stop('Trash is switched off on this site, so this would delete it for good.');
                wp_trash_comment(1);
            }));
        }
        foreach(self::starters() as $key=>$s){
            $used=in_array($s[0]->ID,array((int)get_option('page_on_front'),(int)get_option('page_for_posts')),true)&&$s[0]->post_type==='page'&&get_option('show_on_front')==='page';
            $list[]=self::change($key,'Starter content',$s[1],$s[0]->post_status==='draft'?'Draft':'Published','In Trash',array('run'=>self::trash($s[0]),
                'blocked'=>$used?'It is used as the homepage or posts page, so it is left alone.':($s[2]?'':'Someone edited it, so it is left alone.')));
        }
        // 2. Theme and plugins
        $direct=true;
        if(!function_exists('get_filesystem_method'))require_once ABSPATH.'wp-admin/includes/file.php';
        if(get_filesystem_method()!=='direct')$direct=false;
        $theme=wp_get_theme('hello-elementor');$active=wp_get_theme();
        $default=strpos($active->get_stylesheet(),'twenty')===0;
        $list[]=self::change('theme','Theme and plugins','Hello Elementor',get_stylesheet()==='hello-elementor'?'Active theme':($theme->exists()?'Installed, not active. '.$active->get('Name').' is active.':'Not installed. '.$active->get('Name').' is active.'),'Active theme',array(
            'run'=>static function() use ($theme){self::theme($theme->exists());},'tick'=>$default||$fresh,
            'note'=>$default||$fresh?'':'The look of every page changes when the theme changes. '.$live,
            'blocked'=>$active->parent()&&$active->get_template()==='hello-elementor'?'A child theme of Hello Elementor is active, which is fine.':self::barred(!$theme->exists(),'install_themes','switch_themes',$direct,'Hello Elementor','Appearance → Themes')));
        $spare=self::spare($direct);
        if($spare)$list[]=$spare;
        foreach(self::themes($direct) as $c)$list[]=$c;
        if(!function_exists('get_plugins'))require_once ABSPATH.'wp-admin/includes/plugin.php';
        $installed=get_plugins();
        $bundled=self::bundled($installed,$direct);
        if($bundled)$list[]=$bundled;
        $importer=self::importer($installed,$direct);
        if($importer)$list[]=$importer;
        foreach(self::PLUGINS as $slug=>$p){
            $there=isset($installed[$p[0]]);
            // A site whose header or footer was made with Jeg Kit does not need a second plugin for them.
            if($slug==='elementskit-lite'&&!is_plugin_active($p[0])&&self::jegSite())continue;
            $list[]=self::change('plugin-'.$slug,'Theme and plugins',$p[1],is_plugin_active($p[0])?'Active':($there?'Installed, not active':'Not installed'),'Active',array(
                'run'=>static function() use ($slug,$p){self::plugin($slug,$p[0]);},
                'blocked'=>self::barred(!$there,'install_plugins','activate_plugins',$direct,$p[1],'Plugins → Add New')));
        }
        // 3. WordPress settings
        $set=static function($id,$label,$option,$value,$now,$next,$o=array()) use (&$list){
            $list[]=self::change($id,'WordPress settings',$label,$now,$next,$o+array('run'=>static function() use ($option,$value){update_option($option,$value);}));
        };
        foreach(array('title'=>array('Site title','blogname'),'tagline'=>array('Tagline','blogdescription')) as $key=>$d){
            $value=sanitize_text_field(self::text($in,$key));
            if($value!=='')$set($key,$d[0],$d[1],$value,wp_specialchars_decode((string)get_option($d[1]),ENT_QUOTES),$value);
        }
        $zone=self::text($in,'timezone');
        if($zone!==''){
            if(!in_array($zone,timezone_identifiers_list(DateTimeZone::ALL_WITH_BC),true))self::stop('Choose a timezone from the list.',400);
            $set('timezone','Timezone','timezone_string',$zone,(string)get_option('timezone_string')?:'UTC'.((float)get_option('gmt_offset')?sprintf('%+g',(float)get_option('gmt_offset')):''),$zone);
        }
        $links=(string)get_option('permalink_structure');
        $list[]=self::change('permalink','WordPress settings','Permalinks',$links===''?'Plain':$links,'/%postname%/',array('tick'=>$fresh,'note'=>$fresh?'':'Existing links to posts can stop working. '.$live,'run'=>static function(){
            global $wp_rewrite;
            require_once ABSPATH.'wp-admin/includes/file.php';require_once ABSPATH.'wp-admin/includes/misc.php';
            $wp_rewrite->set_permalink_structure('/%postname%/');
            flush_rewrite_rules();
        }));
        $set('search','Search engines','blog_public','0',get_option('blog_public')?'Can index this site':'Asked not to index','Asked not to index',array('tick'=>$fresh,'note'=>$fresh?'':'Do not use this on a live site. It disappears from Google.'));
        // A value that somebody chose stays, unless the user ticks it. One that WordPress came with is changed.
        $days=array('Sunday','Monday','Tuesday','Wednesday','Thursday','Friday','Saturday');
        $role=(string)get_option('default_role');$week=(int)get_option('start_of_week');
        $usual=array(
            'membership'=>array('Membership','users_can_register','0',get_option('users_can_register')?'Anyone can register':'Off','Off','0'),
            'role'=>array('New user role','default_role','subscriber',translate_user_role(wp_roles()->roles[$role]['name']??$role),translate_user_role('Subscriber'),'subscriber'),
            'week'=>array('Week starts on','start_of_week','6',$days[$week]??(string)$week,'Saturday','1'),
            'posts'=>array('Posts on a blog page','posts_per_page','10',(string)get_option('posts_per_page'),'10','10'),
            'feed'=>array('Posts in the feed','posts_per_rss','10',(string)get_option('posts_per_rss'),'10','10'),
            'excerpt'=>array('Text in the feed','rss_use_excerpt','1',get_option('rss_use_excerpt')?'Excerpt':'Full text','Excerpt','0')
        );
        // In a network these two belong to the network administrator.
        if(is_multisite())unset($usual['membership'],$usual['role']);
        foreach($usual as $key=>$d){
            $safe=$fresh||(string)(get_option($d[1])?:'0')===$d[5];
            $set('wp-'.$key,$d[0],$d[1],$d[2],$d[3],$d[4],array('tick'=>$safe,'note'=>$safe?'':'Somebody chose the value that is there now. '.$live));
        }
        // 4. Elementor
        $wait=self::elementor()?'':'Elementor has to be active first. Apply the changes above, then preview again.';
        foreach(array('colors'=>array('Disable Default Colors','elementor_disable_color_schemes'),'fonts'=>array('Disable Default Fonts','elementor_disable_typography_schemes')) as $key=>$d){
            $list[]=self::change('default-'.$key,'Elementor',$d[0],get_option($d[1])?'On':'Off','On',array('blocked'=>$wait,'tick'=>!self::designs(),
                'note'=>self::designs()?'Widgets that never got their own '.$key.' can look different. '.$live:'','run'=>static function() use ($d){
                    update_option($d[1],'yes');
                    \Elementor\Plugin::$instance->files_manager->clear_cache();
                }));
        }
        if($wait===''){
            $x=\Elementor\Plugin::$instance->experiments;
            if($x->get_features('container'))$list[]=self::feature($x,'container','Flexbox and Grid containers','active',true,'');
            $v4=self::atomic();
            foreach(array('e_opt_in_v4'=>'Editor V4','e_atomic_elements'=>'Elementor V4 elements') as $name=>$label){
                if($x->get_features($name))$list[]=self::feature($x,$name,$label,'inactive',!$v4,$v4?$v4.($v4===1?' design uses':' designs use').' V4 elements. They stop showing when V4 is off.':'');
            }
        }else $list[]=self::change('v3','Elementor','Classic V3 editor, V4 off','Unknown','V3',array('blocked'=>$wait));
        return $list;
    }
    private static function feature($x,$name,$label,$state,$tick,$note) {
        $words=array('active'=>'On','inactive'=>'Off');
        return self::change('feature-'.$name,'Elementor',$label,$x->is_feature_active($name)?'On':'Off',$words[$state],array('tick'=>$tick,'note'=>$note,'run'=>static function() use ($x,$name,$state){
            // Elementor's own switch also turns off the features that depend on this one. Older versions do that on their next load.
            if(method_exists($x,'set_feature_state'))try{$x->set_feature_state($name,$state);return;}catch(Exception $ex){self::stop(wp_strip_all_tags($ex->getMessage()));}
            update_option($x->get_feature_option_key($name),$state);
            \Elementor\Plugin::$instance->files_manager->clear_cache();
        }));
    }
    private static function barred($install,$cap,$use,$direct,$name,$where) {
        if(!current_user_can($use))return 'Your login cannot activate '.$name.'.';
        if(!$install)return '';
        if(!current_user_can($cap))return 'Installing is switched off on this site.';
        return $direct?'':'This hosting asks for an FTP login to install. Install '.$name.' from '.$where.'.';
    }
    private static function upgrader($type,$link) {
        require_once ABSPATH.'wp-admin/includes/class-wp-upgrader.php';
        $skin=new WP_Ajax_Upgrader_Skin();
        $u=$type==='theme'?new Theme_Upgrader($skin):new Plugin_Upgrader($skin);
        $done=$u->install($link);
        $error=is_wp_error($done)?$done:(is_wp_error($skin->result)?$skin->result:($skin->get_errors()->has_errors()?$skin->get_errors():null));
        if($error)self::stop(wp_strip_all_tags($error->get_error_message().' '.(is_string($error->get_error_data())?$error->get_error_data():'')),503);
        if(!$done)self::stop('WordPress could not install it.',503);
    }
    private static function fetch_theme($slug) {
        require_once ABSPATH.'wp-admin/includes/theme.php';
        $info=themes_api('theme_information',array('slug'=>$slug,'fields'=>array('sections'=>false)));
        if(is_wp_error($info))self::stop('WordPress.org could not be reached: '.wp_strip_all_tags($info->get_error_message()),503);
        self::upgrader('theme',$info->download_link);
    }
    private static function theme($there) {
        require_once ABSPATH.'wp-admin/includes/theme.php';
        if(!$there)self::fetch_theme('hello-elementor');
        $ok=validate_theme_requirements('hello-elementor');
        if(is_wp_error($ok))self::stop(wp_strip_all_tags($ok->get_error_message()));
        switch_theme('hello-elementor');
    }
    // The backup theme, when there is none.
    private static function spare($direct) {
        if(is_multisite())return null;
        $there=WP_Theme::get_core_default_theme();
        return self::change('backup','Theme and plugins','Backup theme',$there?'Installed':'None','Installed',array('blocked'=>self::barred(true,'install_themes','switch_themes',$direct,'a default theme of WordPress','Appearance → Themes'),
            'note'=>'WordPress falls back to one of its own themes when the active one breaks. It stays inactive.','run'=>static function(){self::fetch_theme(WP_DEFAULT_THEME);wp_clean_themes_cache();}));
    }
    // Akismet and Hello Dolly, as long as nobody activated them.
    private static function bundled($installed,$direct) {
        if(is_multisite())return null;
        $names=array();
        foreach(self::BUNDLED as $file)if(isset($installed[$file])&&!is_plugin_active($file))$names[$file]=(string)$installed[$file]['Name'];
        return self::change('unused-plugins','Theme and plugins','Unused default plugins',$names?'Installed, not active: '.implode(', ',$names):'None','None',array(
            'blocked'=>!current_user_can('delete_plugins')?'Deleting plugins is switched off on this site or for your login.':($direct?'':'This hosting asks for an FTP login. Delete them in Plugins.'),
            'note'=>'They are deleted, not moved to Trash. You can install them again from WordPress.org.','run'=>static function() use ($names){
                foreach(array('file','plugin') as $part)require_once ABSPATH.'wp-admin/includes/'.$part.'.php';
                // Looked up again, right before the files go.
                $files=array_values(array_filter(array_keys($names),static function($file){return !is_plugin_active($file);}));
                $done=$files?delete_plugins($files):true;
                wp_clean_plugins_cache(false);
                if(is_wp_error($done))self::stop(wp_strip_all_tags($done->get_error_message()),503);
                if(!$done)self::stop('WordPress could not delete them.',503);
            }));
    }
    // WordPress Importer, only when somebody asks for it. Without the plugin there is no line for it.
    private static function importer($installed,$direct) {
        if(is_multisite()||!isset($installed[self::IMPORTER]))return null;
        return self::change('importer','Theme and plugins','WordPress Importer',is_plugin_active(self::IMPORTER)?'Active':'Installed, not active','Deleted',array(
            'tick'=>false,'blocked'=>!current_user_can('delete_plugins')||!current_user_can('deactivate_plugin',self::IMPORTER)?'Deleting plugins is switched off on this site or for your login.':($direct?'':'This hosting asks for an FTP login. Delete it in Plugins.'),
            'note'=>'It is switched off and deleted, not moved to Trash. Everything it imported stays. Wait until a running import is finished. You can install it again from Tools → Import.','run'=>static function(){
                foreach(array('file','plugin') as $part)require_once ABSPATH.'wp-admin/includes/'.$part.'.php';
                deactivate_plugins(self::IMPORTER);
                if(is_plugin_active(self::IMPORTER))self::stop('WordPress could not switch it off.',503);
                $done=delete_plugins(array(self::IMPORTER));
                wp_clean_plugins_cache(false);
                if(is_wp_error($done))self::stop(wp_strip_all_tags($done->get_error_message()),503);
                if(!$done)self::stop('WordPress could not delete it.',503);
            }));
    }
    // One active theme and one backup: the newest default theme of WordPress. WordPress falls back to it when the active one breaks.
    // Its other default themes can always be installed again. Any other theme could be the only copy, so that one is never ticked.
    private static function themes($direct) {
        if(is_multisite())return array();
        $active=wp_get_theme();$backup=WP_Theme::get_core_default_theme();
        $keep=array($active->get_stylesheet(),$active->get_template(),$backup?$backup->get_stylesheet():'');
        $extra=array('themes'=>array(),'themes-other'=>array());
        foreach(wp_get_themes() as $slug=>$t){
            $slug=(string)$slug;
            if(in_array($slug,$keep,true))continue;
            $extra[self::stock($slug,$t)?'themes':'themes-other'][$slug]=(string)$t->get('Name');
        }
        $why=$active->get_template()!=='hello-elementor'?'Hello Elementor has to be active first. Then preview again.':
            (!current_user_can('delete_themes')?'Deleting themes is switched off on this site or for your login.':($direct?'':'This hosting asks for an FTP login. Delete them in Appearance → Themes.'));
        $goal='Only '.$active->get('Name').($backup?' and the backup '.$backup->get('Name'):', no backup theme');
        $out=array();
        foreach(array('themes'=>array('Extra WordPress themes',true,'They are deleted, not moved to Trash. You can install them again from WordPress.org.'),
            'themes-other'=>array('Other unused themes',false,'They are deleted for good and may have no other copy. Check that nobody needs them.')) as $id=>$d){
            $names=$extra[$id];
            if(!$names&&$id==='themes-other')continue;
            $out[]=self::change($id,'Theme and plugins',$d[0],$names?'Also installed: '.implode(', ',$names):$goal,$goal,array('tick'=>$d[1],'note'=>$d[2],'blocked'=>$why,'run'=>static function() use ($names){
                // WordPress remembers the list of themes, also when one of them could not be deleted.
                try{foreach(array_keys($names) as $slug)self::drop((string)$slug);}finally{wp_clean_themes_cache();}
            }));
        }
        return $out;
    }
    private static function stock($slug,$theme) {
        return (strpos($slug,'twenty')===0||$slug===WP_DEFAULT_THEME)&&strcasecmp(trim(wp_strip_all_tags((string)$theme->get('Author'))),'the WordPress team')===0&&!$theme->parent();
    }
    private static function drop($slug) {
        // The active theme and its parent are looked up again, right before the files go.
        if(in_array($slug,array('',get_stylesheet(),get_template()),true))self::stop('This theme is in use.');
        foreach(array('file','theme') as $part)require_once ABSPATH.'wp-admin/includes/'.$part.'.php';
        $done=delete_theme($slug);
        if(is_wp_error($done))self::stop(wp_strip_all_tags($done->get_error_message()),503);
        if(!$done)self::stop('WordPress could not delete the theme '.$slug.'.',503);
    }
    private static function plugin($slug,$file) {
        require_once ABSPATH.'wp-admin/includes/plugin.php';require_once ABSPATH.'wp-admin/includes/plugin-install.php';
        if(!isset(get_plugins()[$file])){
            $info=plugins_api('plugin_information',array('slug'=>$slug,'fields'=>array('sections'=>false)));
            if(is_wp_error($info))self::stop('WordPress.org could not be reached: '.wp_strip_all_tags($info->get_error_message()),503);
            self::upgrader('plugin',$info->download_link);
            wp_clean_plugins_cache();
        }
        $ok=activate_plugin($file);
        if(is_wp_error($ok))self::stop(wp_strip_all_tags($ok->get_error_message()));
        // The next admin page would otherwise jump to a welcome wizard in the middle of this setup. Their settings stay reachable from their own menus.
        if($slug==='elementor'){delete_transient('elementor_activation_redirect');delete_option('elementor_onboarding_pending');}
        if($slug==='jeg-elementor-kit')add_option('jkit_wizard_action_complete',true);
        if($slug==='elementskit-lite')add_option('elements_kit_onboard_status','onboarded');
    }

    /* Step 2: Elementor global styles */

    // #RRGGBB, or #RRGGBBAA when it is see-through. Null when it is not a color.
    private static function hex($value) {
        $v=strtoupper(trim((string)$value));
        if($v==='')return '';
        if(preg_match('/^RGBA?\(\s*(\d{1,3})\s*,\s*(\d{1,3})\s*,\s*(\d{1,3})\s*(?:,\s*([\d.]+)(%?)\s*)?\)$/D',$v,$m)){
            if(max($m[1],$m[2],$m[3])>255)return null;
            $a=isset($m[4])?(float)$m[4]/($m[5]?100:1):1;
            $v=sprintf('#%02X%02X%02X%02X',$m[1],$m[2],$m[3],(int)round(min(1,$a)*255));
        }
        if(!preg_match('/^#?([0-9A-F]{3,4}|[0-9A-F]{6}|[0-9A-F]{8})$/D',$v,$m))return null;
        $h=$m[1];
        if(strlen($h)<5)$h=preg_replace('/./','$0$0',$h);
        return '#'.(strlen($h)===8&&substr($h,6)==='FF'?substr($h,0,6):$h);
    }
    private static function color($in,$key,$name) {
        $hex=self::hex(self::text($in,$key,60));
        if($hex===null)self::stop($name.': write the color like #1A2B3C.',400);
        return $hex;
    }
    private static function number($in,$key,$name,$min,$max) {
        $v=self::text($in,$key,20);
        if($v==='')return null;
        if(!is_numeric($v)||$v<$min||$v>$max)self::stop($name.': use a number from '.$min.' to '.$max.'.',400);
        return (float)$v;
    }
    private static function kit() {
        if(!self::elementor())self::stop('Elementor must be active. Do step 1 first.');
        $kit=\Elementor\Plugin::$instance->kits_manager->get_active_kit();
        if(!$kit||!$kit->get_id())self::stop('Elementor has no active Global Kit. Open Elementor → Tools → Recreate Kit first.');
        return $kit;
    }
    // The saved Site Settings, with the System rows filled in when Elementor has not stored them yet.
    private static function settings($kit) {
        $s=get_post_meta($kit->get_id(),self::KIT,true);
        if(!is_array($s))$s=array();
        foreach(array('system_colors','system_typography') as $key){
            if(empty($s[$key])||!is_array($s[$key]))$s[$key]=(array)($kit->get_controls($key)['default']??array());
        }
        foreach(array('custom_colors','custom_typography','__globals__') as $key)if(!isset($s[$key])||!is_array($s[$key]))$s[$key]=array();
        return $s;
    }
    private static function row($s,$lists,$id) {
        foreach((array)$lists as $list)foreach($s[$list] as $i=>$row)if((string)($row['_id']??'')===(string)$id)return array($list,$i,$row);
        return null;
    }
    // A stored size in words, such as 1.5rem or clamp(...). Empty when nothing is set.
    private static function size($v) {
        if(!is_array($v)||!isset($v['size'])||$v['size']==='')return '';
        return ($v['unit']??'px')==='custom'?(string)$v['size']:(is_numeric($v['size'])?self::num($v['size']):$v['size']).($v['unit']??'px');
    }
    private static function font($row) {
        $get=static function($key) use ($row){$v=$row['typography_'.$key]??'';return is_array($v)?self::size($v):(string)$v;};
        $plain=static function($v){return in_array($v,array('none','normal'),true)?'':$v;};
        $out=array('family'=>$get('font_family'),'weight'=>$plain($get('font_weight')),'size'=>$get('font_size'),'line'=>$get('line_height'),'spacing'=>$get('letter_spacing'),
            'transform'=>$plain($get('text_transform')),'style'=>$plain($get('font_style')),'decoration'=>$plain($get('text_decoration')),'word'=>$get('word_spacing'),'screens'=>array());
        if($out['weight']==='bold')$out['weight']='700';
        foreach($row as $key=>$v){
            if(preg_match('/^typography_(font_size|line_height|letter_spacing|word_spacing)_([a-z_]+)$/D',(string)$key,$m)&&self::size($v)!=='')$out['screens'][$m[1].' '.$m[2]]=self::size($v);
        }
        ksort($out['screens']);
        if(in_array($out['spacing'],array('0px','0em','0rem'),true))$out['spacing']='';
        return $out;
    }
    private static function fontText($row) {
        if(!$row)return 'None';
        $f=self::font($row);
        $parts=array_filter(array(trim($f['family'].' '.$f['weight']),$f['size'],$f['line']!==''?'line '.$f['line']:'',$f['spacing']!==''?'spacing '.$f['spacing']:'',$f['word']!==''?'word spacing '.$f['word']:'',$f['transform'],$f['style'],$f['decoration']),'strlen');
        foreach($f['screens'] as $key=>$v)$parts[]=str_replace('_',' ',$key).' '.$v;
        return (string)($row['title']??'').': '.($parts?implode(' · ',$parts):'not set');
    }
    // Fluid sizes grow in a straight line between two screen widths. A fixed size stays plain rem.
    private static function scale($min,$max,$a) {
        if($min===null||$min==$max)return array('unit'=>'rem','size'=>(float)self::num($max/$a['root']),'sizes'=>array());
        $slope=($max-$min)/($a['to']-$a['from']);
        $base=$min-$slope*$a['from'];
        return array('unit'=>'custom','size'=>'clamp('.self::num($min/$a['root']).'rem, '.self::num($base/$a['root']).'rem + '.self::num(100*$slope).'vw, '.self::num($max/$a['root']).'rem)','sizes'=>array());
    }
    // Reads a stored size back into pixels, with the screen widths it was made for.
    private static function pixels($text,$root=16) {
        if(preg_match('/^([\d.]+)(px|rem)$/D',$text,$m))return array('max'=>$m[1]*($m[2]==='rem'?$root:1),'min'=>null);
        if(!preg_match('/^clamp\(\s*([\d.]+)rem\s*,\s*(-?[\d.]+)rem\s*\+\s*([\d.]+)vw\s*,\s*([\d.]+)rem\s*\)$/D',$text,$m)||!(float)$m[3])return null;
        return array('min'=>$m[1]*$root,'max'=>$m[4]*$root,'from'=>(int)round(($m[1]-$m[2])*$root/($m[3]/100)),'to'=>(int)round(($m[4]-$m[2])*$root/($m[3]/100)));
    }
    // Figma gives line height as pixels or percent, and spacing as pixels or percent. Elementor gets em.
    private static function em($value,$size,$name) {
        $v=strtolower(str_replace(array(' ','−','–'),array('','-','-'),$value));
        if($v===''||$v==='auto')return null;
        if(!preg_match('/^(-?\d*\.?\d+)(px|%|em)?$/D',$v,$m))self::stop($name.': write it like 64px, 120% or 1.2em.',400);
        $unit=$m[2]??'px';
        return array('unit'=>'em','size'=>(float)self::num($unit==='em'?$m[1]:($unit==='%'?$m[1]/100:$m[1]/$size),4),'sizes'=>array());
    }
    private static function wanted($f,$name,$a) {
        $family=preg_replace('/\s+/',' ',self::text($f,'family',80));
        if($family==='')return null;
        if(!preg_match('/^[\p{L}\p{N} _\-]+$/uD',$family))self::stop($name.': check the font name.',400);
        foreach(\Elementor\Fonts::get_fonts() as $known=>$group)if(strcasecmp($known,$family)===0)$family=(string)$known;
        $weight=self::text($f,'weight',10);
        if(!preg_match('/^[1-9]00$/D',$weight))self::stop($name.': choose a font weight.',400);
        $max=self::number($f,'size',$name.' size',6,400);$min=self::number($f,'min',$name.' mobile size',6,400);
        if($max===null)self::stop($name.': enter the desktop size.',400);
        if($min!==null&&$min>$max)self::stop($name.': the mobile size is larger than the desktop size.',400);
        $row=array('title'=>$name.' ('.self::num($max,2).'px)','typography_typography'=>'custom','typography_font_family'=>$family,'typography_font_weight'=>$weight,'typography_font_size'=>self::scale($min,$max,$a));
        $line=self::em(self::text($f,'line',20),$max,$name.' line height');$space=self::em(self::text($f,'spacing',20),$max,$name.' letter spacing');
        if($line&&($line['size']<=0||$line['size']>5))self::stop($name.': check the line height.',400);
        if($line)$row['typography_line_height']=$line;
        if($space&&$space['size'])$row['typography_letter_spacing']=$space;
        foreach(array('transform'=>array('text_transform',array('uppercase','lowercase','capitalize')),'style'=>array('font_style',array('italic','oblique'))) as $key=>$d){
            $v=self::text($f,$key,20);
            if(in_array($v,$d[1],true))$row['typography_'.$d[0]]=$v;
        }
        return $row;
    }
    private static function same($a,$b) {
        return self::font($a)===self::font($b);
    }
    // A preset of the same exact color, System colors first.
    private static function preset($s,$hex) {
        foreach(array('system_colors','custom_colors') as $list)foreach($s[$list] as $row)if(self::hex($row['color']??'')===$hex)return $row;
        return null;
    }
    private static function bound($s,$key) {
        return preg_match('/\?id=([\w-]+)$/D',(string)($s['__globals__'][$key]??''),$m)?$m[1]:'';
    }
    private static function colorText($s,$key) {
        $id=self::bound($s,$key);
        if($id!==''){
            $row=self::row($s,array('system_colors','custom_colors'),$id);
            return $row?'Global: '.$row[2]['title'].' '.self::hex($row[2]['color']??''):'A deleted Global Color';
        }
        $hex=self::hex($s[$key]??'');
        return $hex?$hex.', not linked':'Not set';
    }
    // The font keys a Theme Style keeps for itself, next to its link to a Global Font.
    private static function local($s,$name) {
        $keys=array();
        foreach($s as $key=>$v)if(strpos((string)$key,$name.'_')===0&&$key!==$name.'_typography'&&(is_array($v)?self::size($v)!=='':(string)$v!==''))$keys[]=$key;
        return $keys;
    }
    private static function fontLink($s,$name) {
        $id=self::bound($s,$name.'_typography');$local=self::local($s,$name);
        $row=$id===''?null:self::row($s,array('system_typography','custom_typography'),$id);
        $text=$id===''?($local?'Own values':'Not set'):($row?'Global: '.self::plain($row[2]):'A deleted Global Font');
        return $text.($id!==''&&$local?' with own values':'');
    }
    private static function box($v) {
        if(!is_array($v))return 'Not set';
        $side=array();
        foreach(array('top','right','bottom','left') as $k)$side[]=(string)($v[$k]??'');
        if(implode('',$side)==='')return 'Not set';
        $side=array_map(static function($n){return $n===''?'0':(is_numeric($n)?self::num($n):$n);},$side);
        $unit=$v['unit']??'px';
        return count(array_unique($side))===1?$side[0].$unit:implode($unit.' ',$side).$unit;
    }
    private static function sides($top,$right,$unit) {
        $a=self::num($top,4);$b=self::num($right,4);
        return array('unit'=>$unit,'top'=>$a,'right'=>$b,'bottom'=>$a,'left'=>$b,'isLinked'=>$a===$b);
    }
    // Which preset a role has now: its System slot, the Global Font its Theme Style uses, or the preset named after it.
    private static function holder($s,$role) {
        if(isset(self::SYSTEM[$role]))return self::row($s,'system_typography',self::SYSTEM[$role]);
        $id=$role==='nav'?'':self::bound($s,$role.'_typography_typography');
        if($id!==''&&($row=self::row($s,array('custom_typography','system_typography'),$id)))return $row;
        return self::named($s,self::ROLES[$role]);
    }
    // A preset's name without its size, so "Body (16px)" and "Body (18px)" are one preset.
    private static function plain($row) {
        return trim(preg_replace('/\s*\([\d.]+px\)$/D','',(string)($row['title']??'')));
    }
    private static function named($s,$name) {
        foreach($s['custom_typography'] as $i=>$row){
            if(strcasecmp(self::plain($row),$name)===0)return array('custom_typography',$i,$row);
        }
        return null;
    }
    private static function fresh_id($s,$seed) {
        for($i=0;;$i++){
            $id=substr(md5('raddito-flow-'.$seed.($i?:'')),0,7);
            if(!self::row($s,array('system_colors','custom_colors','system_typography','custom_typography'),$id))return $id;
        }
    }
    private static function design($in) {
        $kit=self::kit();$s=self::settings($kit);$w=$s;$list=array();$designs=self::designs();
        $barred=$kit->is_editable_by_current_user()?'':'Your login cannot edit the Global Kit.';
        // Every step is tried on a copy first, so later steps find the presets of earlier ones.
        $add=static function($id,$group,$label,$read,$do,$o=array()) use (&$list,&$w,$s,$barred){
            $now=$read($s);$do($w);
            $list[]=self::change($id,$group,$label,$now,$read($w),$o+array('kit'=>$do,'blocked'=>$barred));
        };
        $a=array('from'=>self::number($in,'from','Smallest screen',200,1000)??320,'to'=>self::number($in,'to','Design screen',600,4000)??1440,'root'=>16);
        if($a['from']>=$a['to'])self::stop('The smallest screen must be narrower than the design screen.',400);
        // 5. Global Colors
        $colorRow=static function($list,$id){return static function($s) use ($list,$id){$r=self::row($s,$list,$id);return $r?$r[2]['title'].' '.(self::hex($r[2]['color']??'')?:'not set'):'None';};};
        foreach(self::COLORS as $id=>$name){
            $hex=self::color((array)($in['colors']??array()),$id,$name);
            if($hex==='')continue;
            $add('color-'.$id,'Global Colors',$name,$colorRow('system_colors',$id),static function(&$s) use ($id,$hex,$name){
                $r=self::row($s,'system_colors',$id);
                if($r)$s['system_colors'][$r[1]]['color']=$hex;else $s['system_colors'][]=array('_id'=>$id,'title'=>$name,'color'=>$hex);
            },array('note'=>$designs?'Used wherever a design is linked to this color.':''));
        }
        $custom=static function($title,$hex,$group,$tick=true) use (&$w,$add,$colorRow){
            if(self::preset($w,$hex))return;
            $own=null;
            foreach($w['custom_colors'] as $row)if(strcasecmp((string)($row['title']??''),$title)===0)$own=(string)$row['_id'];
            $id=$own??self::fresh_id($w,'color-'.strtolower($title));
            $add('custom-'.$id,$group,$title,$colorRow('custom_colors',$id),static function(&$s) use ($id,$title,$hex){
                $r=self::row($s,'custom_colors',$id);
                if($r)$s['custom_colors'][$r[1]]['color']=$hex;else $s['custom_colors'][]=array('_id'=>$id,'title'=>$title,'color'=>$hex);
            },array('tick'=>$tick));
        };
        foreach(array_slice((array)($in['extra']??array()),0,60) as $c){
            $title=sanitize_text_field(self::text((array)$c,'title',80));$hex=self::color((array)$c,'color',$title?:'Extra color');
            if($hex==='')continue;
            if($title==='')self::stop('Give the color '.$hex.' a name.',400);
            $custom($title,$hex,'Global Colors');
        }
        if(!empty($in['utility']))foreach(self::UTILITY as $title=>$hex)$custom($title,$hex,'See-through colors');
        // 5. Global Fonts
        $known=array_change_key_case(\Elementor\Fonts::get_fonts());$roles=array();
        $want=array();
        foreach((array)($in['fonts']??array()) as $f){
            $f=(array)$f;$role=self::text($f,'role',20);
            $name=self::ROLES[$role]??preg_replace('/\s*\([\d.]+px\)$/D','',sanitize_text_field(self::text($f,'title',80)));
            if($name===''||count($want)>40)continue;
            $row=self::wanted($f,$name,$a);
            if($row)$want[]=array(isset(self::ROLES[$role])?$role:'',$name,$row);
        }
        $taken=array();
        $order=array_flip(array_keys(self::ROLES));
        usort($want,static function($x,$y) use ($order){return ($order[$x[0]]??99)<=>($order[$y[0]]??99);});
        foreach($want as $item){
            list($role,$name,$row)=$item;$target='';
            if(isset(self::SYSTEM[$role]))$target=self::SYSTEM[$role];
            else{
                // Equal fonts share one preset. A System Font goes before a Custom Font.
                foreach(array('system_typography','custom_typography') as $l)foreach($w[$l] as $have)if($target===''&&self::same($have,$row))$target=(string)$have['_id'];
                if($target!==''){
                    $taken[$target]=true;
                    if($role)$roles[$role]=$target;
                    continue;
                }
                $own=$role?self::holder($w,$role):self::named($w,$name);
                if($own&&($own[0]!=='custom_typography'||isset($taken[(string)$own[2]['_id']])||strcasecmp(self::plain($own[2]),$name)!==0))$own=null;
                $target=$own?(string)$own[2]['_id']:self::fresh_id($w,'font-'.strtolower($name));
            }
            $taken[$target]=true;
            if($role)$roles[$role]=$target;
            $where=isset(self::SYSTEM[$role])?'system_typography':'custom_typography';
            $family=$row['typography_font_family'];
            $add('font-'.$target,'Global Fonts',$name,static function($s) use ($where,$target){$r=self::row($s,$where,$target);return self::fontText($r?$r[2]:null);},static function(&$s) use ($where,$target,$row){
                $r=self::row($s,$where,$target);
                // Old tablet and mobile sizes would overrule the new size, so the font is written whole.
                $keep=$r?array_filter($r[2],static function($key){return strpos((string)$key,'typography_')!==0;},ARRAY_FILTER_USE_KEY):array('_id'=>$target);
                $new=array_merge($keep,$row);
                if($r)$s[$where][$r[1]]=$new;else $s[$where][]=$new;
            },array('note'=>isset($known[strtolower($family)])?'':'Elementor does not list the font '.$family.'. Upload it or check the name, or the browser shows another font.'));
        }
        // 6. Theme Styles
        $link=static function($id,$group,$label,$name,$font) use ($add){
            $key=$name.'_typography';
            $add($id,$group,$label,static function($s) use ($name){return self::fontLink($s,$name);},static function(&$s) use ($name,$key,$font){
                foreach(self::local($s,$name) as $k)unset($s[$k]);
                $s[$key]='custom';$s['__globals__'][$key]='globals/typography?id='.$font;
            });
        };
        $paint=static function($id,$group,$label,$key,$hex,$extra=array()) use ($add,&$w){
            if($hex==='')return;
            $row=self::preset($w,$hex);
            $add($id,$group,$label,static function($s) use ($key){return self::colorText($s,$key);},static function(&$s) use ($key,$hex,$row,$extra){
                foreach($extra as $k=>$v)$s[$k]=$v;
                if($row){$s['__globals__'][$key]='globals/colors?id='.$row['_id'];$s[$key]='';}
                else{unset($s['__globals__'][$key]);$s[$key]=$hex;}
            });
        };
        $dims=static function($id,$group,$label,$key,$value,$extra=array()) use ($add){
            if(!$value)return;
            $add($id,$group,$label,static function($s) use ($key){
                $text=self::box($s[$key]??null);
                foreach(array('tablet','mobile') as $screen)if(self::box($s[$key.'_'.$screen]??null)!=='Not set')$text.=', '.$screen.' '.self::box($s[$key.'_'.$screen]);
                return $text;
            },static function(&$s) use ($key,$value,$extra){
                foreach($extra as $k=>$v)$s[$k]=$v;
                unset($s[$key.'_tablet'],$s[$key.'_mobile']);$s[$key]=$value;
            });
        };
        $st=(array)($in['styles']??array());
        $c=static function($key,$name) use ($st){return self::color($st,$key,$name);};
        $n=static function($key,$name,$max=200) use ($st){return self::number($st,$key,$name,0,$max);};
        $paint('body-color','Text and links','Body text color','body_color',$c('text','Body text color'));
        if(isset($roles['body']))$link('body-font','Text and links','Body font','body_typography',$roles['body']);
        $paint('background','Text and links','Page background','body_background_color',$c('background','Page background'),array('body_background_background'=>'classic'));
        $heading=$c('heading','Heading color');
        foreach(array('h1','h2','h3','h4','h5','h6') as $h){
            if(isset($roles[$h]))$link($h.'-font','Headings',strtoupper($h).' font',$h.'_typography',$roles[$h]);
            $paint($h.'-color','Headings',strtoupper($h).' color',$h.'_color',$heading);
        }
        $paint('link-color','Text and links','Link color','link_normal_color',$c('link','Link color'));
        $paint('link-hover','Text and links','Link hover color','link_hover_color',$c('linkHover','Link hover color'));
        if(isset($roles['button']))$link('button-font','Buttons','Button font','button_typography',$roles['button']);
        $paint('button-text','Buttons','Text color','button_text_color',$c('buttonText','Button text'));
        $paint('button-bg','Buttons','Background','button_background_color',$c('buttonBg','Button background'),array('button_background_background'=>'classic'));
        $paint('button-hover-text','Buttons','Hover text color','button_hover_text_color',$c('buttonHoverText','Button hover text'));
        $paint('button-hover-bg','Buttons','Hover background','button_hover_background_color',$c('buttonHoverBg','Button hover background'),array('button_hover_background_background'=>'classic'));
        $pad=static function($id,$group,$label,$key,$y,$x) use ($dims){
            if($y===null&&$x===null)return;
            $dims($id,$group,$label,$key,self::sides(($y??0)/16,($x??0)/16,'rem'));
        };
        $round=static function($id,$group,$key,$v) use ($dims){if($v!==null)$dims($id,$group,'Corner radius',$key,self::sides($v,$v,'px'));};
        $round('button-radius','Buttons','button_border_radius',$n('buttonRadius','Button radius',999));
        $pad('button-padding','Buttons','Padding','button_padding',$n('buttonY','Button padding'),$n('buttonX','Button padding'));
        $edge=static function($id,$group,$label,$name,$width,$hex) use ($dims,$paint){
            if($width!==null)$dims($id.'-width',$group,$label.' width',$name.'_width',self::sides($width,$width,'px'),array($name.'_border'=>$width?'solid':'none'));
            $paint($id.'-color',$group,$label.' color',$name.'_color',$hex,$width===null?array():array($name.'_border'=>$width?'solid':'none'));
        };
        $edge('button-border','Buttons','Border','button_border',$n('buttonBorder','Button border',40),$c('buttonBorderColor','Button border color'));
        if(isset($roles['body'])&&!empty($st['forms'])){
            $link('label-font','Forms','Label font','form_label_typography',$roles['body']);
            $link('field-font','Forms','Field font','form_field_typography',$roles['body']);
        }
        $paint('label-color','Forms','Label color','form_label_color',$c('label','Label color'));
        $paint('field-text','Forms','Field text color','form_field_text_color',$c('fieldText','Field text'));
        $paint('field-bg','Forms','Field background','form_field_background_color',$c('fieldBg','Field background'));
        $border=$n('fieldBorder','Field border',40);
        $edge('field-border','Forms','Border','form_field_border',$border,$c('fieldBorderColor','Field border color'));
        $edge('field-focus','Forms','Focus border','form_field_focus_border',$c('fieldFocus','Field focus color')===''?null:$border,$c('fieldFocus','Field focus color'));
        $round('field-radius','Forms','form_field_border_radius',$n('fieldRadius','Field radius',999));
        $pad('field-padding','Forms','Padding','form_field_padding',$n('fieldY','Field padding'),$n('fieldX','Field padding'));
        // 7. Layout
        $width=self::number($in,'width','Content width',300,2560);
        $care=$designs?'Changes the spacing of every design that relies on Elementor\'s defaults.':'';
        if($width!==null)$add('width','Layout','Content width',static function($s){return self::size($s['container_width']??null)?:'1140px';},static function(&$s) use ($width){
            $s['container_width']=array('unit'=>'px','size'=>$width,'sizes'=>array());
        },array('note'=>$care,'tick'=>!$designs));
        if(!empty($in['reset'])){
            $zero=self::sides(0,0,'px');
            $add('container-padding','Layout','Container padding',static function($s){
                $text=self::box($s['container_padding']??null);
                foreach(array('tablet','mobile') as $screen)if(self::box($s['container_padding_'.$screen]??null)!=='Not set')$text.=', '.$screen.' '.self::box($s['container_padding_'.$screen]);
                return $text==='Not set'?'10px':$text;
            },static function(&$s) use ($zero){unset($s['container_padding_tablet'],$s['container_padding_mobile']);$s['container_padding']=$zero;},array('note'=>$care,'tick'=>!$designs));
            $add('gaps','Layout','Gap between widgets',static function($s){
                $v=$s['space_between_widgets']??null;
                if(!is_array($v))return '20px';
                $r=$v['row']??$v['size']??20;$c=$v['column']??$v['size']??20;
                return ($r==$c?$r:$r.' '.$c).($v['unit']??'px');
            },static function(&$s){$s['space_between_widgets']=array('column'=>'0','row'=>'0','isLinked'=>true,'unit'=>'px','size'=>0,'sizes'=>array());},array('note'=>$care,'tick'=>!$designs));
        }
        return $list;
    }
    // Writes the chosen styles in one save. The old styles stay in Site Settings → History.
    private static function save($steps) {
        $kit=self::kit();$id=$kit->get_id();
        if(!$kit->is_editable_by_current_user())self::stop('Your login cannot edit the Global Kit.',403);
        $raw=get_post_meta($id,self::KIT,true);
        $s=self::settings($kit);
        foreach($steps as $do)$do($s);
        foreach($s['__globals__'] as $key=>$ref){
            if(!preg_match('#^globals/(colors|typography)\?id=([\w-]+)$#D',(string)$ref,$m)||!isset($s[$key]))continue;
            $lists=$m[1]==='colors'?array('system_colors','custom_colors'):array('system_typography','custom_typography');
            if(!self::row($s,$lists,$m[2])&&($raw['__globals__'][$key]??'')!==$ref)self::stop('A style needs a Global '.($m[1]==='colors'?'Color':'Font').' that is not ticked. Tick the new colors and fonts too.',400);
        }
        foreach(array('custom_colors','custom_typography','__globals__') as $key)if(!$s[$key]&&!isset($raw[$key]))unset($s[$key]);
        if($s===$raw)return;
        if($raw&&wp_revisions_enabled(get_post($id)))_wp_put_post_revision($id);
        if(!$kit->save(array('settings'=>$s)))self::stop('Elementor did not save the Global Kit.',503);
        if(get_post_meta($id,self::KIT,true)==$raw)self::stop('Elementor did not save the Global Kit.',503);
    }

    /* Step 3: pages */

    private static function lines($text) {
        $out=array();
        foreach(preg_split('/\R/u',(string)$text) as $line){
            $line=trim($line);
            if($line==='')continue;
            preg_match('/^(-*)\s*(.*)$/Du',$line,$m);
            $parts=array_map('trim',explode('|',$m[2],2));
            $label=sanitize_text_field($parts[0]);
            if($label==='')self::stop('A line has no name: '.$line,400);
            $out[]=array('depth'=>strlen($m[1]),'label'=>$label,'link'=>$parts[1]??'');
            if(count($out)>150)self::stop('The list is too long.',400);
        }
        return $out;
    }
    private static function pageAt($slug,$parent=0) {
        global $wpdb;
        return get_post((int)$wpdb->get_var($wpdb->prepare("SELECT ID FROM {$wpdb->posts} WHERE post_type='page' AND post_name=%s AND post_parent=%d AND post_status IN ('publish','draft','private','pending','future') ORDER BY ID LIMIT 1",$slug,$parent)));
    }
    private static function layout($id) {
        $names=array(''=>'Default','default'=>'Default','elementor_header_footer'=>'Full Width','elementor_canvas'=>'Canvas','elementor_theme'=>'Theme');
        $t=(string)get_post_meta($id,'_wp_page_template',true);
        return ($names[$t]??$t).((get_post_meta($id,self::KIT,true)['hide_title']??'')==='yes'?', title hidden':'');
    }
    private static function hollow($p) {
        $data=json_decode((string)get_post_meta($p->ID,'_elementor_data',true),true);
        return trim($p->post_content)===''&&!$data;
    }
    private static function dress($id) {
        update_post_meta($id,'_wp_page_template','elementor_header_footer');
        $s=get_post_meta($id,self::KIT,true);
        update_post_meta($id,self::KIT,wp_slash(array('hide_title'=>'yes')+(is_array($s)?$s:array())));
    }
    private static function pages($in) {
        $fresh=self::fresh();$list=array();$path=array();$seen=array();
        $status=self::text($in,'status',10)==='publish'?'publish':'draft';
        $wait=self::elementor()?'':'Elementor has to be active first. Do step 1.';
        $words=array('publish'=>'Published','draft'=>'Draft','private'=>'Private','pending'=>'Pending','future'=>'Scheduled');
        foreach(self::lines(self::text($in,'list',20000)) as $n=>$l){
            if($l['depth']>count($path))self::stop($l['label'].': a page under another page needs that page on the line above.',400);
            $slug=sanitize_title($l['link']!==''?basename(trim($l['link'],'/ ')):$l['label']);
            if($slug===''||is_numeric($slug))$slug=$l['label']==='404'||$slug==='404'?'404-error':'page-'.$slug;
            $path=array_slice($path,0,$l['depth']);$path[]=$slug;$full=implode('/',$path);
            if(isset($seen[$full]))self::stop($l['label'].' is in the list twice.',400);
            $seen[$full]=true;
            // Parents are looked up again when the page is made, because they can be new too.
            $parent=static function() use ($path){$id=0;foreach(array_slice($path,0,-1) as $s){$p=self::pageAt($s,$id);if(!$p)return null;$id=$p->ID;}return $id;};
            $at=$parent();$p=$at===null?null:self::pageAt($slug,$at);
            if($p){
                $list[]=self::change('page-'.$full,'Pages',$l['label'],'/'.$full.'/','/'.$full.'/');
                if($status==='publish'&&$p->post_status==='draft'&&self::hollow($p))$list[]=self::change('status-'.$p->ID,'Pages',$p->post_title.': status','Draft','Published',array('tick'=>$fresh,'run'=>static function() use ($p){wp_update_post(array('ID'=>$p->ID,'post_status'=>'publish'));}));
                if(self::hollow($p))$list[]=self::change('layout-'.$p->ID,'Pages',$p->post_title.': layout',self::layout($p->ID),'Full Width, title hidden',array('blocked'=>$wait,'run'=>static function() use ($p){self::dress($p->ID);}));
                continue;
            }
            $other=get_posts(array('post_type'=>'page','title'=>$l['label'],'post_status'=>array('publish','draft','private','pending'),'numberposts'=>1));
            $trashed=get_posts(array('post_type'=>'page','post_status'=>'trash','meta_key'=>'_wp_desired_post_slug','meta_value'=>$slug,'numberposts'=>1));
            $busy=!$at&&get_page_by_path($slug,OBJECT,'post')&&get_option('permalink_structure')==='/%postname%/';
            $label=$l['label'];
            $list[]=self::change('page-'.$full,'Pages',$label,'Not on the site','/'.$full.'/, Full Width, title hidden, '.$words[$status],array(
                'blocked'=>$wait?:($busy?'A blog post already uses this address.':''),'tick'=>!$other&&!$trashed,
                'note'=>$other?'A page with this name exists at /'.get_page_uri($other[0]).'/. Tick only if you want a second one.':($trashed?'A page with this address is in Trash. Restore that one, or tick to make a new one.':''),
                'run'=>static function() use ($label,$slug,$parent,$status,$n){
                    $id=$parent();
                    if($id===null)self::stop('Its parent page is missing. Tick the parent too.');
                    $doc=\Elementor\Plugin::$instance->documents->create('wp-page',array('post_title'=>wp_slash($label),'post_name'=>$slug,'post_type'=>'page','post_status'=>$status,'post_parent'=>$id,'menu_order'=>$n+1));
                    if(is_wp_error($doc))self::stop('WordPress could not create this page.',503);
                    self::dress($doc->get_main_id());
                }));
        }
        $home=self::text($in,'home',200);
        if($home!==''){
            $slug=sanitize_title($home);$p=self::pageAt($slug);
            $front=get_option('show_on_front')==='page'?get_post((int)get_option('page_on_front')):null;
            $same=$front&&$p&&$front->ID===$p->ID;
            $list[]=self::change('home','Reading','Homepage',$same?'/'.$slug.'/':($front?'/'.get_page_uri($front).'/':'Latest posts'),'/'.$slug.'/',array(
                'tick'=>$fresh||!$front,'note'=>$front&&!$same?'Visitors will see another homepage.':($status==='draft'&&(!$p||$p->post_status!=='publish')?'The homepage has to be published for visitors to see it.':''),
                'blocked'=>!$p&&!isset($seen[$slug])?'There is no page with this address. Add it to the list.':'',
                'run'=>static function() use ($slug){
                    $p=self::pageAt($slug);
                    if(!$p||$p->post_status!=='publish')self::stop('Publish the page '.$slug.' first.');
                    update_option('page_on_front',$p->ID);update_option('show_on_front','page');
                }));
            $posts=(int)get_option('page_for_posts');
            if($posts&&get_post($posts))$list[]=self::change('posts-page','Reading','Posts page','/'.get_page_uri($posts).'/','Not set',array('tick'=>$fresh,
                'note'=>'WordPress shows its own post list on that page instead of the Elementor design. Leave this off if the site has a real blog.','run'=>static function(){update_option('page_for_posts',0);}));
        }
        return $list;
    }

    /* Step 4: menus, header and footer */

    private static function published() {
        $out=array();
        foreach(get_pages(array('sort_column'=>'menu_order,ID','post_status'=>'publish')) as $p)$out[$p->ID]=$p;
        return $out;
    }
    // Turns one written line into a menu item. Null when no page fits.
    private static function target($l,$pages) {
        $link=$l['link'];
        if(preg_match('#^(?:https?://|mailto:|tel:|\#)#i',$link)){
            $url=esc_url_raw($link,array('http','https','mailto','tel'));
            if(!$url)self::stop($l['label'].': check the link.',400);
            return array('type'=>'custom','page'=>0,'url'=>$url);
        }
        $slug=trim($link,'/ ');
        foreach($pages as $p){
            if($link!==''?get_page_uri($p)===$slug||$p->post_name===$slug:($p->post_name===sanitize_title($l['label'])||strcasecmp(trim(wp_specialchars_decode($p->post_title,ENT_QUOTES)),$l['label'])===0))return array('type'=>'post_type','page'=>$p->ID,'url'=>'');
        }
        return $link===''?null:($link[0]==='/'?array('type'=>'custom','page'=>0,'url'=>home_url($link)):null);
    }
    private static function current($menu) {
        $out=array();$depth=array();
        foreach($menu?(array)wp_get_nav_menu_items($menu->term_id,array('update_post_term_cache'=>false)):array() as $i){
            $parent=(int)$i->menu_item_parent;$depth[$i->ID]=$parent&&isset($depth[$parent])?$depth[$parent]+1:0;
            $out[]=array('depth'=>$depth[$i->ID],'label'=>wp_specialchars_decode($i->title,ENT_QUOTES),'type'=>$i->type,'page'=>$i->type==='custom'?0:(int)$i->object_id,'object'=>$i->object,'url'=>$i->type==='custom'?$i->url:'','item'=>$i);
        }
        return $out;
    }
    private static function menuText($items) {
        return implode("\n",array_map(static function($i){
            $to=$i['type']==='custom'?$i['url']:($i['type']==='post_type'&&get_post($i['page'])?'/'.get_page_uri($i['page']).'/':$i['type'].' '.$i['page']);
            return str_repeat('– ',$i['depth']).$i['label'].'  →  '.$to;
        },$items))?:'Empty';
    }
    private static function menus($in) {
        $list=array();$fresh=self::fresh();$pages=self::published();$names=array();$firstFooter=true;
        foreach(array_slice((array)($in['menus']??array()),0,12) as $k=>$m){
            $m=(array)$m;$name=sanitize_text_field(self::text($m,'name',80));$main=!empty($m['main']);
            $lines=self::lines(self::text($m,'lines',20000));
            if(!$lines&&!$main)continue;
            if(!$lines&&empty($m['pages']))continue;
            if($name==='')self::stop('Give every menu a name.',400);
            if(isset($names[strtolower($name)]))self::stop('Two menus have the name '.$name.'.',400);
            $names[strtolower($name)]=true;
            $want=array();$missing=array();$used=array();$hasPages=false;$last=-1;
            foreach($lines as $n=>$l){
                if($l['depth']>$last+1)self::stop($l['label'].': a sub item needs an item on the line above.',400);
                $last=$l['depth'];$kids=($lines[$n+1]['depth']??0)>$l['depth'];
                $dropdown=$main&&$l['depth']===0&&strcasecmp($l['label'],'Pages')===0;
                if($dropdown)$hasPages=true;
                $to=$l['link']===''&&$dropdown?array('type'=>'custom','page'=>0,'url'=>'#'):self::target($l,$pages);
                // An item that only opens a dropdown needs no page of its own.
                if(!$to&&$kids&&$l['link']==='')$to=array('type'=>'custom','page'=>0,'url'=>'#');
                if(!$to){$missing[]=$l['label'];continue;}
                if($to['page'])$used[$to['page']]=true;
                $want[]=array('depth'=>$l['depth'],'label'=>$l['label'],'object'=>$to['page']?'page':'custom')+$to;
                if($dropdown&&!$kids&&!empty($m['pages'])&&!$missing)$hasPages=count($want);
            }
            if($main&&!empty($m['pages'])&&$hasPages!==true){
                $rest=array();
                foreach($pages as $id=>$p){
                    if(isset($used[$id])||$id===(int)get_option('page_on_front')||$id===(int)get_option('wp_page_for_privacy_policy')||$p->post_parent&&isset($used[$p->post_parent]))continue;
                    $rest[]=array('depth'=>1,'label'=>wp_specialchars_decode($p->post_title,ENT_QUOTES),'object'=>'page','type'=>'post_type','page'=>$id,'url'=>'');
                }
                if($hasPages)array_splice($want,$hasPages,0,$rest);
                elseif($rest)$want=array_merge($want,array(array('depth'=>0,'label'=>'Pages','object'=>'custom','type'=>'custom','page'=>0,'url'=>'#')),$rest);
            }
            $menu=wp_get_nav_menu_object($name);
            if($menu&&strcasecmp($menu->name,$name)!==0)$menu=false;
            $have=self::current($menu);
            $now=$menu?self::menuText($have):'Not on the site';
            $list[]=self::change('menu-'.sanitize_title($name),'Menus',$name,$now,self::menuText($want),array(
                'tick'=>$fresh||!$have,'note'=>$have&&!$fresh?'This replaces the menu that is there now. Items that stay keep their settings.':'',
                'blocked'=>$missing?'No published page fits: '.implode(', ',$missing).'. Make it under Pages first, or publish it if it is a draft. You can also write the address after a line, such as '.$missing[0].' | about-us.':'',
                'run'=>static function() use ($name,$want){self::build($name,$want);}));
            if($main){
                if($menu&&self::adds_pages($menu))$list[]=self::change('auto','Menus','Add new pages to '.$name.' automatically','On','Off',array('run'=>static function() use ($menu){self::adds_pages($menu,true);}));
            }
            // The theme shows its own menu until a designed header or footer replaces it.
            $spot='';
            if($main||$firstFooter)foreach(get_registered_nav_menus() as $key=>$label){
                if($spot===''&&preg_match($main?'/header|primary|main|^menu-1$/i':'/footer|^menu-2$/i',$key.' '.$label))$spot=$key;
            }
            if(!$main)$firstFooter=false;
            if($spot!==''){
                $set=wp_get_nav_menu_object((int)(get_nav_menu_locations()[$spot]??0));
                $list[]=self::change('place-'.$spot,'Menus','Theme location: '.get_registered_nav_menus()[$spot],$set?$set->name:'Empty',$name,array('tick'=>!$set||$fresh,'note'=>$set?'Another menu is shown there now.':'',
                    'blocked'=>$missing&&!$menu?'The menu has to be made first.':'','run'=>static function() use ($name,$spot){
                        $menu=wp_get_nav_menu_object($name);
                        if(!$menu)self::stop('The menu has to be made first. Tick it too.');
                        set_theme_mod('nav_menu_locations',array($spot=>(int)$menu->term_id)+get_nav_menu_locations());
                    }));
            }
        }
        if(!empty($in['shells'])){
            foreach(array('header'=>'Header — Main','footer'=>'Footer — Main') as $part=>$title){
                $p=self::shell($part);
                $next=$p?$p->post_title:$title.', empty draft';
                $list[]=self::change('shell-'.$part,'Header and footer',ucfirst($part).' template',$p?$next:'None',$next,array('blocked'=>self::noShell(),
                    'note'=>'Stays a draft, so visitors do not get an empty '.$part.'. Design it, then publish it.','run'=>static function() use ($part,$title){self::add_shell($part,$title);}));
            }
        }
        return $list;
    }
    // The AI connection writes menus with the same code and the same checks as this screen.
    public static function menu_text($menu) {
        return self::written(self::current($menu));
    }
    // $place is header, footer or ''. Returns whether the menu now has that place in the theme.
    // Does WordPress put every new top-level page into this menu by itself?
    public static function adds_pages($menu,$off=false) {
        $all=(array)get_option('nav_menu_options');$ids=array_map('intval',(array)($all['auto_add']??array()));
        if(!in_array((int)$menu->term_id,$ids,true))return false;
        if(!$off)return true;
        $all['auto_add']=array_values(array_diff($ids,array((int)$menu->term_id)));
        update_option('nav_menu_options',$all);
        return self::adds_pages($menu);
    }
    public static function write_menu($name,$lines,$place) {
        if(!current_user_can('edit_theme_options'))self::stop('Your login cannot edit menus.',403);
        $input=array('menus'=>array(array('name'=>$name,'lines'=>$lines,'main'=>$place==='header')));
        $picks=array();$placed=false;
        foreach(self::changes('menus',$input) as $id=>$c){
            $spot=strpos($id,'place-')===0;
            if($spot&&$place===''||!$spot&&strpos($id,'menu-')!==0)continue;
            if($c['state']==='blocked')self::stop($c['note']);
            if($spot)$placed=true;
            if($c['state']==='change')$picks[$id]=$c['token'];
        }
        if($picks)foreach(self::apply('menus',$input,$picks)['failed'] as $f)self::stop($f['label'].': '.$f['why']);
        return $placed;
    }

    // Header and footer. New ones are made with ElementsKit. One that was made with Jeg Kit before stays in use.

    const EKIT = 'elementskit_template';
    // header, footer, or '' for every other design.
    public static function part($post) {
        if($post->post_type===self::EKIT){$part=(string)get_post_meta($post->ID,'elementskit_template_type',true);return in_array($part,array('header','footer'),true)?$part:'';}
        return array('jkit-header'=>'header','jkit-footer'=>'footer')[$post->post_type]??'';
    }
    public static function maker($post) {
        return $post->post_type===self::EKIT?'ElementsKit':'Jeg Kit';
    }
    public static function designed($post) {
        return (bool)json_decode((string)get_post_meta($post->ID,'_elementor_data',true),true);
    }
    // Do visitors get this template? ElementsKit has its own switch and condition, and its free version only knows the entire site.
    // A published Jeg Kit template without conditions shows on every page, even when it is empty.
    public static function live($post) {
        if($post->post_status!=='publish')return false;
        return $post->post_type!==self::EKIT||get_post_meta($post->ID,'elementskit_template_activation',true)==='yes'&&(get_post_meta($post->ID,'elementskit_template_condition_a',true)==='entire_site'||self::ekitPro());
    }
    // Pro has more conditions, so several headers can each have their own pages. (The free version has a class named ElementsKit too.)
    public static function ekitPro() {
        return class_exists('ElementsKit_Lite')&&\ElementsKit_Lite::package_type()!=='free';
    }
    public static function status($post) {
        return $post->post_status==='publish'&&self::part($post)!==''&&!self::live($post)?'published, but switched off in ElementsKit':$post->post_status;
    }
    // Every header or footer template. When several from ElementsKit are on, its free version shows the oldest, so that one comes first.
    public static function shells($part) {
        $list=array();$find=array('post_status'=>array('publish','draft','private','pending'),'numberposts'=>50);
        if(post_type_exists(self::EKIT))$list=get_posts($find+array('post_type'=>self::EKIT,'meta_key'=>'elementskit_template_type','meta_value'=>$part,'orderby'=>'ID','order'=>'ASC'));
        return post_type_exists('jkit-'.$part)?array_merge($list,get_posts($find+array('post_type'=>'jkit-'.$part))):$list;
    }
    // The template that counts as the header or footer of this site: the one that visitors get, or else the one with a design.
    public static function shell($part) {
        $best=null;$top=-1;
        foreach(self::shells($part) as $p){
            $own=$p->post_type===self::EKIT;$designed=self::designed($p);
            // An empty Jeg Kit draft was left by an earlier version of this setup. ElementsKit takes its place.
            if(!$own&&!$designed&&$p->post_status!=='publish'&&post_type_exists(self::EKIT))continue;
            $score=(self::live($p)?4:0)+($designed?2:0)+($own?1:0);
            if($score>$top){$best=$p;$top=$score;}
        }
        return $best;
    }
    private static function jegSite() {
        if(post_type_exists(self::EKIT))return false;
        foreach(array('header','footer') as $part){
            $p=self::shell($part);
            if($p&&($p->post_status==='publish'||self::designed($p)))return true;
        }
        return false;
    }
    // Why a header or footer template cannot be made now, or ''.
    public static function noShell() {
        if(!self::elementor())return 'Elementor has to be active first. Do step 1.';
        if(post_type_exists(self::EKIT)||self::jegSite())return '';
        return class_exists('ElementsKit_Lite')?'The module Header Footer is switched off. Turn it on in ElementsKit → Modules.':'ElementsKit has to be active first. Do step 1.';
    }
    public static function add_shell($part,$title) {
        $why=self::noShell();
        if($why!=='')self::stop($why);
        $own=post_type_exists(self::EKIT);
        $id=wp_insert_post(array('post_title'=>wp_slash($title),'post_type'=>$own?self::EKIT:'jkit-'.$part,'post_status'=>'draft','meta_input'=>array('_elementor_edit_mode'=>'builder','_elementor_template_type'=>$own?'wp-post':'page','_elementor_data'=>'[]','_wp_page_template'=>'elementor_canvas')
            // Switched on for the entire site already, so publishing is all that is left. A draft is never shown.
            +($own?array('elementskit_template_type'=>$part,'elementskit_template_activation'=>'yes','elementskit_template_condition_a'=>'entire_site','elementskit_template_condition_singular'=>'','elementskit_template_condition_singular_id'=>''):array('jkit-condition'=>array()))),true);
        if(is_wp_error($id))self::stop('WordPress could not create this template.',503);
        return (int)$id;
    }
    private static function build($name,$want) {
        if(!current_user_can('edit_theme_options'))self::stop('Your login cannot edit menus.',403);
        $menu=wp_get_nav_menu_object($name);
        $id=$menu?(int)$menu->term_id:wp_create_nav_menu(wp_slash($name));
        if(is_wp_error($id))self::stop(wp_strip_all_tags($id->get_error_message()));
        $have=self::current($menu);$parents=array();$made=array();
        $fail=static function() use (&$made){foreach($made as $i)wp_delete_post($i,true);self::stop('WordPress could not save the menu.',503);};
        foreach($want as $n=>$w){
            $keep=null;
            foreach($have as $k=>$h){
                if($h['type']===$w['type']&&$h['page']===$w['page']&&$h['url']===$w['url']&&$h['label']===$w['label']){$keep=$h['item'];unset($have[$k]);break;}
            }
            $args=array('menu-item-title'=>$w['label'],'menu-item-type'=>$w['type'],'menu-item-object'=>$w['object'],'menu-item-object-id'=>$w['page'],'menu-item-url'=>$w['url'],
                'menu-item-status'=>'publish','menu-item-position'=>$n+1,'menu-item-parent-id'=>$w['depth']?$parents[$w['depth']-1]:0);
            if($keep)$args+=array('menu-item-classes'=>implode(' ',(array)$keep->classes),'menu-item-xfn'=>$keep->xfn,'menu-item-target'=>$keep->target,'menu-item-attr-title'=>$keep->attr_title,'menu-item-description'=>$keep->description);
            $item=wp_update_nav_menu_item($id,$keep?$keep->ID:0,wp_slash($args));
            if(is_wp_error($item)||!$item)$fail();
            if(!$keep)$made[]=$item;
            $parents[$w['depth']]=(int)$item;
        }
        // Only the menu entries go. Their pages stay.
        foreach($have as $h)wp_delete_post($h['item']->ID,true);
    }

    /* What the forms start with */

    public static function form() {
        $fresh=self::fresh();
        $zone=(string)get_option('timezone_string');
        $out=array('fresh'=>$fresh,'designs'=>self::designs(),'elementor'=>self::elementor(),'zones'=>timezone_identifiers_list(),
            'basics'=>array('title'=>wp_specialchars_decode((string)get_option('blogname'),ENT_QUOTES),'tagline'=>wp_specialchars_decode((string)get_option('blogdescription'),ENT_QUOTES),'timezone'=>$zone?:($fresh?'Asia/Dhaka':'')));
        $front=get_option('show_on_front')==='page'?get_post((int)get_option('page_on_front')):null;
        $lines=array();
        foreach(array('home'=>'Home','blog'=>'Blog','blog-details'=>'Blog Details','404-error'=>'404 | 404-error') as $slug=>$line)$lines[]=$slug==='home'&&$front&&$front->post_name!=='home'?$front->post_title.' | '.$front->post_name:$line;
        $out['pages']=array('list'=>implode("\n",$lines),'home'=>$front?$front->post_name:'home','status'=>$fresh?'publish':'draft');
        $out['published']=count(self::published());
        $out['menus']=array();$locations=get_nav_menu_locations();$found=array();
        foreach(wp_get_nav_menus() as $menu){
            $spots=implode(' ',array_keys($locations,$menu->term_id));
            $main=!isset($found['main'])&&(strcasecmp($menu->name,'Primary Menu')===0||preg_match('/header|primary|main|menu-1/i',$spots));
            if($main)$found['main']=true;
            elseif(!preg_match('/footer/i',$menu->name.' '.$spots))continue;
            $out['menus'][]=array('name'=>wp_specialchars_decode($menu->name,ENT_QUOTES),'main'=>(bool)$main,'lines'=>self::written(self::current($menu)));
        }
        if(!isset($found['main']))array_unshift($out['menus'],array('name'=>'Primary Menu','main'=>true,'lines'=>''));
        usort($out['menus'],static function($a,$b){return $b['main']<=>$a['main'];});
        if(count($out['menus'])===1)$out['menus'][]=array('name'=>'Footer Quick Links','main'=>false,'lines'=>'');
        $out['design']=self::elementor()?self::styles():null;
        return $out;
    }
    private static function written($items) {
        return implode("\n",array_map(static function($i){
            $line=str_repeat('-',$i['depth']).($i['depth']?' ':'').$i['label'];
            if($i['type']==='custom')return $line.' | '.$i['url'];
            return $i['type']==='post_type'&&$i['object']==='page'&&get_post($i['page'])?$line.' | '.get_page_uri($i['page']):$line.' | '.($i['item']->url??'');
        },$items));
    }
    // The current styles as form values. Elementor's factory values stay blank, so they are never saved as a choice.
    private static function styles() {
        $s=self::settings(self::kit());
        $out=array('from'=>320,'to'=>1440,'colors'=>array(),'extra'=>array(),'fonts'=>array(),'styles'=>array(),'width'=>'1280');
        foreach(self::COLORS as $id=>$name){
            $r=self::row($s,'system_colors',$id);$hex=$r?(string)self::hex($r[2]['color']??''):'';
            $out['colors'][$id]=$hex===self::FACTORY[$id]?'':$hex;
        }
        foreach($s['custom_colors'] as $row){
            $hex=(string)self::hex($row['color']??'');
            if($hex!==''&&!in_array($hex,self::UTILITY,true))$out['extra'][]=array('title'=>(string)($row['title']??''),'color'=>$hex);
        }
        $used=array();
        $read=static function($row) use (&$out){
            $f=self::font($row);$px=self::pixels($f['size']);
            if($px&&isset($px['from'])){$out['from']=$px['from'];$out['to']=$px['to'];}
            $blank=!$px;
            return array('family'=>$blank?'':$f['family'],'weight'=>$blank?'':$f['weight'],'size'=>$blank?'':self::num($px['max'],2),'min'=>$px&&$px['min']!==null?self::num($px['min'],2):'',
                'line'=>$blank?'':$f['line'],'spacing'=>$blank?'':$f['spacing'],'transform'=>$blank?'':$f['transform'],'style'=>$blank?'':$f['style']);
        };
        foreach(self::ROLES as $role=>$name){
            $r=self::holder($s,$role);
            // Body linked to a heading slot is Elementor's old habit, not a choice for this role.
            if($r&&!isset(self::SYSTEM[$role])&&$r[0]==='system_typography'&&!self::pixels(self::font($r[2])['size']))$r=null;
            if($r)$used[(string)$r[2]['_id']]=true;
            $out['fonts'][]=array('role'=>$role,'title'=>$name)+$read($r?$r[2]:array());
        }
        foreach($s['custom_typography'] as $row){
            if(isset($used[(string)($row['_id']??'')]))continue;
            $f=$read($row);
            if($f['family']!=='')$out['fonts'][]=array('role'=>'','title'=>self::plain($row))+$f;
        }
        $color=static function($key) use ($s){
            $id=self::bound($s,$key);$r=$id===''?null:self::row($s,array('system_colors','custom_colors'),$id);
            $hex=(string)self::hex($r?$r[2]['color']??'':($s[$key]??''));
            return $r&&(self::FACTORY[$id]??'')===$hex?'':$hex;
        };
        foreach(array('text'=>'body_color','background'=>'body_background_color','heading'=>'h1_color','link'=>'link_normal_color','linkHover'=>'link_hover_color','buttonText'=>'button_text_color','buttonBg'=>'button_background_color',
            'buttonHoverText'=>'button_hover_text_color','buttonHoverBg'=>'button_hover_background_color','buttonBorderColor'=>'button_border_color','label'=>'form_label_color','fieldText'=>'form_field_text_color','fieldBg'=>'form_field_background_color',
            'fieldBorderColor'=>'form_field_border_color','fieldFocus'=>'form_field_focus_border_color') as $key=>$control)$out['styles'][$key]=$color($control);
        $side=static function($key,$which) use ($s){
            $v=$s[$key]??null;$n=is_array($v)?(string)($v[$which]??''):'';
            return is_numeric($n)&&in_array($v['unit']??'px',array('px','rem'),true)?self::num($n*(($v['unit']??'px')==='rem'?16:1),2):'';
        };
        foreach(array('buttonRadius'=>array('button_border_radius','top'),'buttonY'=>array('button_padding','top'),'buttonX'=>array('button_padding','right'),'buttonBorder'=>array('button_border_width','top'),
            'fieldRadius'=>array('form_field_border_radius','top'),'fieldY'=>array('form_field_padding','top'),'fieldX'=>array('form_field_padding','right'),'fieldBorder'=>array('form_field_border_width','top')) as $key=>$d)$out['styles'][$key]=$side($d[0],$d[1]);
        return $out;
    }

    /* Step 5: the check. Reads only. */

    public static function check() {
        $out=array();
        $add=static function($group,$label,$ok,$detail='') use (&$out){$out[]=array('group'=>$group,'label'=>$label,'ok'=>$ok,'detail'=>$ok===true?'':$detail);};
        $fresh=array('site'=>array(),'menus'=>array());
        foreach(self::site(array()) as $c){
            if($c['group']==='Starter content'){$fresh['site'][]=$c['label'];continue;}
            // Search engines are a choice on a site that is already public, and the usual settings are only a suggestion.
            $add($c['group'],$c['label'],$c['state']==='done'?true:(in_array($c['id'],array('search','importer'),true)||(strpos($c['id'],'wp-')===0&&empty($c['tick']))?null:false),$c['id']==='search'?'Search engines may index this site. Fine for a live site.':'Now: '.$c['now'].($c['state']==='blocked'?'. '.$c['note']:''));
        }
        $add('WordPress settings','Starter content removed',!$fresh['site'],'Still there: '.implode(', ',$fresh['site']).'.');
        $zone=(string)get_option('timezone_string');
        $add('WordPress settings','Title and tagline',trim((string)get_option('blogname'))!==''&&!in_array(trim((string)get_option('blogdescription')),array('','Just another WordPress site'),true),'The tagline is empty or still the default.');
        $add('WordPress settings','Timezone',$zone!=='','No city is chosen, so the site uses a fixed UTC time.');
        if(self::elementor())self::checkStyles($add);
        self::checkPages($add);self::checkMenus($add);
        foreach(array('header','footer') as $part){
            $label=ucfirst($part).' template';$p=self::shell($part);$from=array();$same=0;
            foreach(self::shells($part) as $x)if(self::live($x)){$from[self::maker($x)]='"'.$x->post_title.'" from '.self::maker($x);if($x->post_type===self::EKIT)$same++;}
            if(!$p)$add('Header and footer',$label,false,'There is none yet. Make it in step 4.');
            elseif(count($from)>1)$add('Header and footer',$label,false,'Visitors get two: '.implode(' and ',$from).'. Set one of them to draft.');
            elseif(self::live($p)&&!self::designed($p))$add('Header and footer',$label,false,'It is published but empty, so visitors get no '.$part.'. Set it to draft.');
            elseif($p->post_status==='publish'&&!self::live($p))$add('Header and footer',$label,null,'It is published, but visitors do not get it. Open ElementsKit → Header Footer → Edit, choose Entire Site and switch it on.');
            elseif($same>1&&!self::ekitPro())$add('Header and footer',$label,null,'ElementsKit has '.$same.' of them switched on and shows only the oldest, "'.$p->post_title.'". Switch the others off.');
            else $add('Header and footer',$label,true);
        }
        return $out;
    }
    private static function checkStyles($add) {
        $s=self::settings(self::kit());$g='Global styles';$left=array();
        foreach(self::FACTORY as $id=>$hex){$r=self::row($s,'system_colors',$id);if(!$r||in_array(self::hex($r[2]['color']??''),array('',$hex),true))$left[]=self::COLORS[$id];}
        $add($g,'Brand colors in the four System Colors',!$left,'Still Elementor\'s own: '.implode(', ',$left).'.');
        $left=array();
        foreach(self::UTILITY as $title=>$hex)if(!self::preset($s,$hex))$left[]=$title;
        $add($g,'See-through colors',!$left,'Missing: '.implode(', ',$left).'.');
        $seen=array();$double=array();
        foreach(array('system_colors','custom_colors') as $l)foreach($s[$l] as $row){
            $hex=self::hex($row['color']??'');
            if(!$hex)continue;
            if($l==='custom_colors'&&isset($seen[$hex]))$double[]=$row['title'].' is the same as '.$seen[$hex];else $seen[$hex]=(string)$row['title'];
        }
        $add($g,'No color saved twice',!$double,implode(', ',$double).'.');
        $left=array();$bad=array();$rows=array_merge($s['system_typography'],$s['custom_typography']);$double=array();$seen=array();
        foreach(self::SYSTEM as $role=>$id){$r=self::row($s,'system_typography',$id);if(!$r||self::font($r[2])['size']==='')$left[]=self::ROLES[$role];}
        $add($g,'H1 to H4 in the four System Fonts',!$left,'No size yet: '.implode(', ',$left).'.');
        foreach($rows as $i=>$row){
            $f=self::font($row);$name=(string)($row['title']??'');
            if($f['size']==='')continue;
            if(!preg_match('/^(?:clamp\(.*rem|[\d.]+rem$)/D',$f['size'])||$f['line']!==''&&substr($f['line'],-2)!=='em'||$f['spacing']!==''&&substr($f['spacing'],-2)!=='em')$bad[]=$name;
            $key=serialize($f);
            if(isset($seen[$key])&&$i>3)$double[]=$name.' is the same as '.$seen[$key];else $seen[$key]=$name;
        }
        $add($g,'Font sizes in rem or clamp(), spacing in em',!$bad,'Check: '.implode(', ',$bad).'.');
        $add($g,'No font saved twice',!$double,implode(', ',$double).'.');
        $left=array();
        foreach(array('body','h1','h2','h3','h4','h5','h6','button') as $k)if(strpos(self::fontLink($s,$k.'_typography'),'Global: ')!==0)$left[]=self::ROLES[$k];
        $add($g,'Body, headings and buttons use Global Fonts',!$left,'Not linked: '.implode(', ',$left).'.');
        $left=array();
        foreach(array('body_color'=>'Body','h1_color'=>'H1','h2_color'=>'H2','h3_color'=>'H3','h4_color'=>'H4','h5_color'=>'H5','h6_color'=>'H6','link_normal_color'=>'Link','link_hover_color'=>'Link hover','button_text_color'=>'Button text','button_background_color'=>'Button background') as $key=>$name)if(self::colorText($s,$key)==='Not set'||strpos(self::colorText($s,$key),'A deleted')===0)$left[]=$name;
        $add($g,'Text, link and button colors',!$left,'Not set: '.implode(', ',$left).'.');
        $width=self::size($s['container_width']??null)?:'1140px';
        $add($g,'Content width 1280px',$width==='1280px','Now '.$width.'.');
        $gap=$s['space_between_widgets']??array();
        $add($g,'Container padding and gaps at zero',self::box($s['container_padding']??null)==='0px'&&(string)($gap['row']??'20')==='0'&&(string)($gap['column']??'20')==='0','Elementor adds its own space to every container.');
    }
    private static function checkPages($add) {
        $g='Pages';$bad=array();
        foreach(array('blog'=>'Blog','blog-details'=>'Blog Details','404-error'=>'404') as $slug=>$name)if(!self::pageAt($slug))$bad[]=$name;
        $add($g,'Blog, Blog Details and 404 pages',!$bad,'Missing: '.implode(', ',$bad).'.');
        $front=get_option('show_on_front')==='page'?get_post((int)get_option('page_on_front')):null;
        $add($g,'Homepage',$front&&$front->post_status==='publish',$front?'The homepage is not published.':'The homepage still shows the latest posts.');
        $posts=(int)get_option('page_for_posts');
        $add($g,'Posts page not set',$posts?null:true,'WordPress shows its own post list there. Fine for a real blog, not for a template kit.');
        $double=array();$plain=array();
        foreach(self::published() as $p){
            if(preg_match('/^(.+)-\d$/D',$p->post_name,$m)&&self::pageAt($m[1],$p->post_parent))$double[]=$p->post_title.' (/'.$p->post_name.'/)';
            if(self::hollow($p)&&strpos(self::layout($p->ID),'Full Width')!==0&&strpos(self::layout($p->ID),'Canvas')!==0)$plain[]=$p->post_title;
        }
        $add($g,'No page made twice',!$double,'Check: '.implode(', ',$double).'.');
        $add($g,'Empty pages are Full Width',!$plain,'Not yet: '.implode(', ',$plain).'.');
    }
    private static function checkMenus($add) {
        $g='Menus';$menu=wp_get_nav_menu_object('Primary Menu')?:wp_get_nav_menu_object((int)(get_nav_menu_locations()['menu-1']??0));
        if(!$menu)foreach(wp_get_nav_menus() as $m)if(!$menu&&preg_match('/primary|main|header/i',$m->name))$menu=$m;
        $add($g,'Main menu',(bool)$menu,'There is no Primary Menu yet.');
        foreach(wp_get_nav_menus() as $m){
            $broken=array();$count=array();$pages=0;$items=self::current($m);
            foreach($items as $n=>$i){
                if($i['type']==='post_type'&&get_post_status($i['page'])!=='publish'||!empty($i['item']->_invalid))$broken[]=$i['label'];
                if($i['type']==='custom'&&$i['url']==='#'&&($items[$n+1]['depth']??0)<=$i['depth'])$broken[]=$i['label'].' (#)';
                if($i['page'])$count[$i['type'].$i['page']][]=$i['label'];
                if($i['depth']===0&&strcasecmp($i['label'],'Pages')===0)$pages++;
            }
            $name=wp_specialchars_decode($m->name,ENT_QUOTES);
            $add($g,$name.': every link works',!$broken,'No published page behind: '.implode(', ',$broken).'.');
            $double=array_filter($count,static function($l){return count($l)>1;});
            $add($g,$name.': no page twice',!$double,implode(', ',array_map(static function($l){return $l[0];},$double)).'.');
            if($menu&&$m->term_id===$menu->term_id)$add($g,$name.': one Pages dropdown',$pages===1?true:null,$pages?'There are '.$pages.'.':'There is none. A template kit needs one, a client site may not.');
        }
    }
}
add_action('rest_api_init',array('Raddito_Flow_Setup','routes'));
