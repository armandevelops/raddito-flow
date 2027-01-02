<?php
/**
 * Plugin Name: Raddito Flow
 * Plugin URI: https://github.com/armandevelops/raddito-flow
 * Description: Set up a new site, compress and upload images, clean up unused media, and prepare Elementor designs for Envato Template Kit export. AI apps can connect if you allow it. Open it from Raddito Flow in the admin menu. For administrators only. Updates come from the armandevelops/raddito-flow repository on GitHub.
 * Version: 1.0.3
 * Author: Arman Ahmed
 * Author URI: https://github.com/armandevelops
 * Update URI: https://armandevelops.github.io/raddito-flow/plugin/
 * Requires PHP: 7.4
 * Requires at least: 6.2
 * License: GPL-2.0-or-later
 */
defined('ABSPATH') || exit;
require_once __DIR__.'/setup.php';
require_once __DIR__.'/design-check.php';
require_once __DIR__.'/project.php';

final class Raddito_Flow_Media_Guard_15 {
    const MARK = '_rf15_trashed';
    const API = 'raddito-flow/v1';
    // Storage outside core tables that the scan reads. Everything else is reported by unchecked().
    const BUILDER = '/^(?:elementor|envato|kit_|template|e_templates|e_kit|jeg_|metform|revslider|layerslider|slider|smartslider|jet_|et_builder|bricks|acf_|wpml_|wpr_|wpforms|wpcode|snippets)/i';
    // Written out, because plugins can add their own tables to the list that WordPress keeps.
    const CORE = array('posts','postmeta','comments','commentmeta','options','links','terms','termmeta','term_taxonomy','term_relationships','users','usermeta',
        'blogs','blogmeta','signups','site','sitemeta','registration_log','blog_versions','sitecategories','categories','post2cat','link2cat');
    private $rows = array();
    private $names = array();
    private $doubts = array();
    private $size = 0;
    private $started;
    // Earlier versions of posts, and whether one is being read right now.
    private $versions = array();
    private $old = false;
    // A number stored under one of these names is a measurement or a setting, never a Media ID.
    const MEASURE = '/(?:^|[_-])(?:width|height|size|sizes|count|columns?|cols|gap|spacing|space|padding|margin|radius|opacity|duration|delay|speed|position|indent|rotate|angle|zoom|version|limit|quality|weight|offset|interval|timeout|timestamp|per_page|per_row)$/';
    // Stops "18px" or "1.8em" from being read as Media ID 18 or 1.
    // A letter after the digits also means that it is no Media ID: Elementor names its elements like "7f3a2b1".
    const NOT_UNIT = '(?![0-9a-z_%]|\.[0-9])';
    // Statistics and bookkeeping of Elementor. They count widgets and never use an image.
    const COUNTERS = '/^_?elementor_(?:controls_usage|page_assets|global_class_usage_indexed(?:_preview)?|data_last_editor|migrations_state_[a-z0-9]+|log)$/D';
    // Freemius, the licence service inside many plugins such as Jeg Kit, keeps its own plugin, plan and account numbers here.
    const LICENCES = '/^fs_(?:api_cache|accounts|active_plugins|options|gdpr|debug_mode)$/D';

    public static function unmarked($id) {
        if (get_post_type($id)==='attachment') delete_post_meta($id,self::MARK);
    }
    public static function routes() {
        foreach (array('scan'=>'GET','trash'=>'POST','bin'=>'GET','restore'=>'POST','delete'=>'POST') as $action=>$method) {
            register_rest_route(self::API, '/'.$action, array(
                'methods'=>$method, 'permission_callback'=>array(__CLASS__,'allowed'),
                'callback'=>static function ($request) use ($action) {
                    return (new self())->handle($action,$request);
                }
            ));
        }
    }
    public static function allowed() {
        return get_current_user_id() && current_user_can('manage_options') && current_user_can('upload_files');
    }
    private static function stop($msg='Scan incomplete. No cleanup allowed.', $code=409) {
        throw new RuntimeException($msg,$code);
    }
    private function budget($bytes=0) {
        $this->size+=$bytes;
        if ($this->size>134217728 || microtime(true)-$this->started>40) {
            self::stop('This site exceeds the scan budget. No incomplete result was accepted.',413);
        }
    }
    // All SQL identifiers originate from WordPress or a validated database table list.
    private function query($sql) {
        global $wpdb;
        $result=$wpdb->get_results($sql, ARRAY_A);
        if ($wpdb->last_error || !is_array($result)) self::stop('Database scan incomplete. Cleanup blocked.',503);
        return $result;
    }
    private function keep($id,$reason) {
        $id=(int)$id;
        if (!isset($this->rows[$id])) return;
        if ($this->old && $this->rows[$id]['state']==='candidate') {$this->doubt($id,$reason.', but only in an earlier version');return;}
        // A real use counts more than a doubt.
        if ($this->rows[$id]['state']==='candidate' || (!$this->old && isset($this->doubts[$id]))) {
            unset($this->doubts[$id]);
            $this->rows[$id]['state']='protected';
            $this->rows[$id]['reason']=$reason;
        }
    }
    // Protected as well, although no use was found.
    private function doubt($id,$reason) {
        if ($this->rows[$id]['state']!=='candidate') return;
        $this->rows[$id]['state']='protected';
        $this->rows[$id]['reason']=$reason;
        $this->doubts[$id]=true;
    }
    private static function norm($s) {
        $s=rawurldecode(html_entity_decode((string)$s, ENT_QUOTES|ENT_HTML5, 'UTF-8'));
        $s=str_ireplace(array('\\u002f','\\u002e','\\u002d','\\u005f','\\/'),array('/','.','-','_','/'),$s);
        $s=str_ireplace(array('\\u0022','\\u0027','\\u003a','\\u003d'),array('"',"'",':','='),$s);
        // Other escaped characters right after a number, such as a tag or a new line, must not look like letters.
        $s=(string)preg_replace(array('/(?<=[0-9])\\\\+u00[2-7][0-9a-f]/i','/(?<=[0-9])\\\\+[nrt]/'),' ',$s);
        return strtolower(str_replace('\\','',$s));
    }
    private function names($id,$file,$meta) {
        $names=array(wp_basename($file));
        if (!empty($meta['original_image'])) $names[]=$meta['original_image'];
        foreach ((array)($meta['sizes']??array()) as $size) {
            if (is_array($size) && !empty($size['file'])) $names[]=$size['file'];
        }
        foreach (array_unique($names) as $n) {
            $n=self::norm(wp_basename($n));
            if (''===$n) continue;
            $root=preg_replace('/(?:-(?:[0-9]{1,6}x[0-9]{1,6}|scaled|rotated))+(?=\.[a-z0-9]{2,6}$)/i','',$n);
            foreach(array_unique(array($n,$root)) as $alias){
                $this->names[$alias][$id]=true;
                $this->rows[$id]['names'][]=$alias;
            }
            if (preg_match('/logo|favicon|site[-_ ]?icon|apple[-_ ]?touch|brand[-_ ]?mark|logotype|site[-_ ]?identity|app[-_ ]?icon/i',$n)) $this->doubt($id,'The file name looks like a logo or site icon');
        }
    }
    // $strict is for theme code and stylesheets, where most bare numbers are sizes. File names always count.
    private function inspect($value,$reason,$key='',$strict=false) {
        if (!is_scalar($value) || $value==='') return;
        $this->budget(strlen((string)$value));
        $s=trim(self::norm($value));
        if (strlen($s)>16777216) self::stop('A stored record is too large to verify.');
        // A stored reference may be an original, scaled, cropped, CDN or thumbnail URL.
        if (strpos($s,'.')!==false) {
            $original=preg_replace('/(?:-(?:[0-9]{1,6}x[0-9]{1,6}|scaled|rotated))+(?=\.[a-z0-9]{2,6}\b)/i','',$s);
            if($original===null)self::stop();
            foreach ($this->names as $file=>$owners) {
                if (strpos($s,$file)!==false||($s!==$original&&strpos($original,$file)!==false)) {
                    foreach ($owners as $id=>$unused) $this->keep($id,$reason);
                }
            }
        }
        if ($key && preg_match(self::MEASURE,strtolower($key)) && preg_match('/^[0-9]+$/D',$s)) return;
        if (preg_match('/^[0-9]+(?:\s*,\s*[0-9]+)*$/D',$s)) {
            foreach(explode(',',$s) as $n) $this->keep((int)$n,$reason);
            return;
        }
        if (!preg_match('/[0-9]/',$s)) return;
        // JSON (including escaped nested JSON), blocks, shortcodes, HTML, CSS and PHP arrays.
        // Each pattern returns the setting name (when there is one) and its numbers.
        $media='image|attachment|media|thumbnail|logo|icon|photo|poster|background|gallery|banner|cover|preview|screenshot|picture|portrait|avatar|masthead|backdrop';
        $assign='["\x27]?\s*(?::|=>|=)\s*(?:array\s*\(\s*)?["\x27\[ ]*';
        $list='(?<ids>[0-9]++(?:[\s,"\x27]+[0-9]++)*+)'.self::NOT_UNIT;
        $patterns=array(
            '~\b(?:wp_get_attachment_(?:url|image(?:_src|_url|_srcset|_sizes)?|metadata|thumb_url)|get_attached_file|wp_get_original_image_url|get_attachment_link)\s*\(\s*["\x27]?(?<ids>[0-9]+)\b~i',
            '~(?:wp-image-|wp-attachment-|attachment[_-]|attachment_id=|attachment=|media[-_]id[-=]|/wp/v2/media/|#gallery-)(?<ids>[0-9]+)\b~i'
        );
        if ($strict) {
            $patterns[]='~(?<name>(?:'.$media.'|bg)s?[_-]?ids?)'.$assign.$list.'~i';
        } else {
            $patterns[]='~(?:^|[^a-z0-9])(?<name>[a-z0-9_-]*(?:'.$media.'|bg_id|bg_img|file_id)[a-z0-9_-]*|id|ids|include|featured_media|src|url)'.$assign.$list.'~i';
            $patterns[]='~\[\s*(?<ids>[0-9]+(?:\s*,\s*[0-9]+)*)\s*\]~';
            // The closing ";" is only looked at, so it can also open the next pair in the same PHP array.
            $patterns[]='~(?:^|[;{])(?:s:[0-9]+:"(?<name>[^"]*)";|i:[0-9]+;)(?:i:|s:[0-9]+:")(?<ids>[0-9]+(?:,\s*[0-9]+)*)"?(?=;)~i';
            $patterns[]='~^s:[0-9]+:"(?<ids>[0-9]+(?:,\s*[0-9]+)*)";~i';
        }
        foreach ($patterns as $re) {
            if (false===preg_match_all($re,$s,$matches,PREG_SET_ORDER)) self::stop('A content reference could not be checked.');
            foreach ($matches as $match) {
                if (!empty($match['name']) && preg_match(self::MEASURE,$match['name'])) continue;
                foreach (preg_split('/[^0-9]+/',$match['ids']) as $n) $this->keep($n,$reason);
            }
        }
        if ($key && !preg_match(self::MEASURE,strtolower($key)) && preg_match('/gallery|logo|favicon|site_icon|attachment_ids|thumbnail_id|featured_media|image_id|media_id/i',$key)) {
            // Drop PHP length markers such as s:12:"..." so a text length is not read as a Media ID.
            $plain=preg_replace('/\b[sao]:[0-9]+:(?=["{])/','',$s);
            if (null===$plain || false===preg_match_all('/\b[0-9]+\b/',$plain,$numbers)) self::stop();
            foreach ($numbers[0] as $id) $this->keep($id,$reason);
        }
    }
    // With $trash, images already in Trash are loaded too, so they can be rechecked before permanent deletion.
    private function attachments($trash=false) {
        global $wpdb;
        $images=$this->query("SELECT ID,post_status,post_parent,post_title,post_name,post_mime_type,post_date_gmt,post_modified_gmt FROM {$wpdb->posts} WHERE post_type='attachment' AND post_mime_type LIKE 'image/%' ".($trash?'':"AND post_status<>'trash' ")."ORDER BY ID DESC LIMIT 2001");
        if (count($images)>2000) self::stop('More than 2,000 images. This release cannot safely review the whole library.',413);
        $icon=(int)get_option('site_icon');
        $logo=(int)get_theme_mod('custom_logo');
        foreach($images as $a) {
            $this->budget();
            $id=(int)$a['ID'];
            $file=(string)get_post_meta($id,'_wp_attached_file',true);
            $meta=wp_get_attachment_metadata($id,true);
            $url=wp_get_attachment_url($id);
            if ($wpdb->last_error) self::stop();
            $this->rows[$id]=array('id'=>$id,'name'=>wp_basename($file)?:$a['post_title'],'url'=>$url?:'',
                'date'=>$a['post_date_gmt'],'modified'=>$a['post_modified_gmt'],'state'=>'candidate',
                'reason'=>'No reference found','names'=>array(),
                'width'=>(int)($meta['width']??0),'height'=>(int)($meta['height']??0));
            if ($id===$logo || $id===$icon) $this->keep($id,'Site logo or favicon');
            if (preg_match('/logo|favicon|site[-_ ]?icon|brand[-_ ]?mark|app[-_ ]?icon/i',$a['post_title'].' '.$a['post_name'])) $this->doubt($id,'The name looks like a logo or icon');
            if ($a['post_parent']) $this->keep($id,'Attached to post #'.(int)$a['post_parent']);
            $trashed=$trash&&$a['post_status']==='trash';
            if (!$trashed&&(get_post_meta($id,self::MARK,true)||$a['post_status']!=='inherit'||!current_user_can('edit_post',$id)||!current_user_can('delete_post',$id))) $this->keep($id,'Restricted or nonstandard item');
            if (!in_array($a['post_mime_type'],array('image/jpeg','image/png','image/webp','image/avif','image/gif'),true)) $this->keep($id,'Special image type');
            $path=get_attached_file($id,true);
            if (!$trashed&&(!$file||!$url||!is_array($meta)||empty($meta['width'])||empty($meta['height'])||!$path||!is_file($path)||!is_readable($path))) $this->keep($id,'File or metadata not verified');
            if (!empty($meta['file']) && $file!==$meta['file']) $this->keep($id,'Inconsistent file metadata');
            if (get_post_meta($id,'_wp_attachment_backup_sizes',true)) $this->keep($id,'Edited image or backup');
            $this->names($id,$file,is_array($meta)?$meta:array());
        }
        foreach($this->names as $owners) if(count($owners)>1) foreach($owners as $id=>$v) $this->keep($id,'Shared filename or derivative');
    }
    private function walk($table,$col,$fields,$callback,$where='1=1') {
        global $wpdb;
        $last=0;
        do {
            $rows=$this->query("SELECT $col AS rf_key, $fields FROM `$table` WHERE $col > ".(int)$last." AND ($where) ORDER BY $col LIMIT 80");
            foreach($rows as $r){
                $last=(int)$r['rf_key'];unset($r['rf_key']);$callback($r,$last);
            }
            $this->budget();
        }while(count($rows)===80);
    }
    private function database() {
        global $wpdb;
        // An autosave can hold work that is not saved yet, so it counts like the page itself.
        foreach($this->query("SELECT ID FROM {$wpdb->posts} WHERE post_type='revision' AND post_name NOT LIKE '%-autosave-%'") as $r)$this->versions[(int)$r['ID']]=true;
        $this->walk($wpdb->posts,'ID','post_type,post_content,post_excerpt,post_content_filtered,post_title,post_parent',function($r,$id){
            $type=$r['post_type'];unset($r['post_type']);
            $this->old=isset($this->versions[$id]);
            $why=preg_match('/elementor|envato|template|kit|metform|jeg/i',$type)?'Saved template #'.$id:'Content #'.$id;
            $this->keep((int)$r['post_parent'],'Parent of another record');unset($r['post_parent']);
            if ($type==='attachment') unset($r['post_title']);
            foreach($r as $s)$this->inspect($s,$why);
            $this->old=false;
        });
        $this->walk($wpdb->postmeta,'meta_id','post_id,meta_key,meta_value',function($r){
            $key=$r['meta_key'];$owner=(int)$r['post_id'];
            if(in_array($key,array('_wp_attachment_metadata','_wp_attached_file','_wp_attachment_backup_sizes',self::MARK,'_edit_lock','_edit_last','_wp_trash_meta_time','_wp_trash_meta_status'),true)||preg_match(self::COUNTERS,$key))return;
            if (preg_match('/_wp_attachment_(is_|context)|favicon|custom_logo|site_icon/i',$key)) $this->keep($owner,'Branding metadata');
            if ($key==='_elementor_data' && trim((string)$r['meta_value'])!=='') {
                if(strlen($r['meta_value'])>16777216) self::stop('Elementor content is too large to verify.');
                $elements=json_decode($r['meta_value'],true,512);
                if(!is_array($elements)) self::stop('An Elementor document could not be read. Check saved templates and revisions.');
                unset($elements);
            }
            if ($key==='_thumbnail_id')$reason='Featured image for #'.$owner;
            elseif(preg_match('/elementor|envato|template|kit|metform|jeg/i',$key))$reason='Builder or kit #'.$owner.' ('.$key.')';
            else $reason='Post settings #'.$owner.' ('.$key.')';
            $this->old=isset($this->versions[$owner]);
            $this->inspect($r['meta_value'],$reason,$key);
            $this->old=false;
        });
        $this->walk($wpdb->options,'option_id','option_name,option_value',function($r){
            $key=$r['option_name'];
            // The list of changes by AI names images, but does not use them.
            if($key==='rf_ai_log'||preg_match(self::COUNTERS,$key)||preg_match(self::LICENCES,$key))return;
            if(preg_match('/^(_site_)?_?transient_|^(_site_transient_|close_comments_days_old$|thread_comments_depth$|cron$|rewrite_rules$|posts_per_page$|posts_per_rss$|start_of_week$|gmt_offset$|comment_max_links$|initial_db_version$|db_version$|users_can_register$|blog_public$|comments_per_page$|thumbnail_size_|medium_size_|large_size_)/',$key)) return;
            if(preg_match('/(?:envato|elementor|template_kit|favicon|site_icon|logo)/i',$key))$this->inspect($key,'Site or kit identifier');
            $this->inspect($r['option_value'],'Site setting '.$key,$key);
        });
        foreach(array($wpdb->termmeta=>'meta_id',$wpdb->usermeta=>'umeta_id',$wpdb->commentmeta=>'meta_id') as $table=>$col){
            $this->walk($table,$col,'meta_key,meta_value',function($r){
                if (preg_match('/^(session_tokens|_application_passwords|_wp_session|wp_user-settings)|user_level$/',$r['meta_key']))return;
                $this->inspect($r['meta_value'],'Taxonomy, profile or comment settings',$r['meta_key']);
            });
        }
        $this->walk($wpdb->term_taxonomy,'term_taxonomy_id','description',function($r){$this->inspect($r['description'],'Term description');});
        $this->walk($wpdb->comments,'comment_ID','comment_content,comment_post_ID',function($r){$this->keep((int)$r['comment_post_ID'],'Has comments');$this->inspect($r['comment_content'],'Comment');});
        $this->walk($wpdb->links,'link_id','link_image,link_url,link_description',function($r){foreach($r as $value)$this->inspect($value,'Link or banner');});
        // Inspect potential builder/kit storage outside core tables. Text never leaves the site.
        $tables=$this->query('SHOW TABLES');
        if (!$tables) self::stop('Unable to enumerate builder storage.');
        foreach ($tables as $row) {
            $t=(string)reset($row);
            if(strpos($t,$wpdb->prefix)!==0 || !preg_match(self::BUILDER,substr($t,strlen($wpdb->prefix))))continue;
            if(!preg_match('/^[a-z0-9_]+$/iD',$t)) self::stop();
            $columns=$this->query("SHOW COLUMNS FROM `$t`");
            if(!$columns)self::stop();
            $cols=array();$order=array();
            foreach($columns as $column){
                $name=$column['Field'];
                if(!preg_match('/^[a-z0-9_]+$/iD',$name))self::stop();
                if($column['Key']==='PRI')$order[]="`$name`";
                if(preg_match('/char|text|json|blob/i',$column['Type'])||preg_match('/image|media|attachment|thumbnail|logo|icon|preview|screenshot|picture|photo|cover|banner/i',$name))$cols[]="`$name`";
            }
            if(!$cols)continue;
            if(!$order)self::stop('Builder table cannot be read consistently.');
            $offset=0;
            do{
                $rows=$this->query('SELECT '.implode(',',$cols)." FROM `$t` ORDER BY ".implode(',',$order).' LIMIT 50 OFFSET '.$offset);
                foreach($rows as $r)foreach($r as $key=>$v)$this->inspect($v,'Builder or kit storage',$key);
                $offset+=count($rows);
            }while(count($rows)===50);
        }
    }
    // Lists plugin tables that hold data but were not read, grouped by the plugin they seem to belong to.
    // It only informs the user, so a problem here never changes or blocks the scan itself.
    private function unchecked() {
        global $wpdb;
        $all=array();
        foreach($this->query('SHOW TABLES') as $row)$all[]=(string)reset($row);
        // Other WordPress sites can share this database under a longer prefix. Their tables are not this site's data.
        $others=array();
        foreach($all as $t){
            if(substr($t,-7)!=='options')continue;
            $p=substr($t,0,-7);
            if($p!==$wpdb->prefix&&$p!==$wpdb->base_prefix&&strpos($p,$wpdb->base_prefix)===0&&in_array($p.'posts',$all,true)&&in_array($p.'postmeta',$all,true))$others[]=$p;
        }
        $found=array();
        $quiet=$wpdb->suppress_errors(true);
        foreach($all as $t){
            $own=strpos($t,$wpdb->prefix)===0;
            if(!$own&&strpos($t,$wpdb->base_prefix)!==0)continue;
            foreach($others as $p)if(strpos($t,$p)===0&&strlen($p)>($own?strlen($wpdb->prefix):0))continue 2;
            $name=substr($t,strlen($own?$wpdb->prefix:$wpdb->base_prefix));
            if($name===''||in_array(strtolower($name),self::CORE,true)||($own&&preg_match(self::BUILDER,$name)))continue;
            // An empty table hides nothing. One that cannot be read is listed.
            if(preg_match('/^[a-z0-9_]+$/iD',$t)){
                $any=$wpdb->get_results("SELECT 1 FROM `$t` LIMIT 1",ARRAY_A);
                if(!$wpdb->last_error&&!$any)continue;
            }
            $found[]=$name;
        }
        $wpdb->suppress_errors($quiet);
        if(!$found)return array();
        $groups=array();
        foreach($this->owners($found) as $table=>$plugin)$groups[$plugin][]=(string)$table;
        ksort($groups,SORT_NATURAL|SORT_FLAG_CASE);
        if(isset($groups[''])){$rest=$groups[''];unset($groups['']);$groups['']=$rest;}
        $out=array();
        foreach($groups as $plugin=>$tables)$out[]=array('plugin'=>(string)$plugin,'tables'=>$tables);
        return $out;
    }
    // Finds the plugin behind each table, by its name first and then by the plugin's own code. '' means not identified.
    private function owners($tables) {
        require_once ABSPATH.'wp-admin/includes/plugin.php';
        $owner=array_fill_keys($tables,'');
        $plugins=array();
        foreach(get_plugins() as $file=>$data){
            if($file===plugin_basename(__FILE__))continue;
            $slug=dirname($file)==='.'?basename($file,'.php'):dirname($file);
            $plugins[$file]=array('title'=>trim(wp_strip_all_tags($data['Name']))?:$slug,'keys'=>array_unique(array($slug,(string)$data['TextDomain'])));
        }
        $length=array_fill_keys($tables,0);
        foreach($tables as $t){
            foreach($plugins as $plugin)foreach($plugin['keys'] as $key){
                $key=strtolower(str_replace('-','_',$key));
                if(strlen($key)>3&&strlen($key)>$length[$t]&&strpos(strtolower($t).'_',$key.'_')===0){
                    $length[$t]=strlen($key);$owner[$t]=$plugin['title'];
                }
            }
        }
        $left=array();
        foreach($tables as $t)if($owner[$t]==='')$left[strtolower($t)]=$t;
        if(!$left)return $owner;
        $quoted=array_map(static function($t){return preg_quote((string)$t,'~');},array_keys($left));
        $re='~(?<![a-z0-9_])(?:'.implode('|',$quoted).')(?![a-z0-9_])~i';
        $made=array();$named=array();$end=microtime(true)+5;
        foreach($plugins as $file=>$plugin){
            try{
                $path=WP_PLUGIN_DIR.'/'.$file;
                $files=dirname($file)==='.'?array(new SplFileInfo($path)):new RecursiveIteratorIterator(new RecursiveDirectoryIterator(dirname($path),FilesystemIterator::SKIP_DOTS));
                foreach($files as $entry){
                    // Without enough time a table is shown by its own name instead.
                    if(microtime(true)>$end)break 2;
                    if(!$entry->isFile()||strtolower($entry->getExtension())!=='php'||!$entry->isReadable()||$entry->getSize()>2097152)continue;
                    $code=(string)file_get_contents($entry->getPathname());
                    if(!preg_match_all($re,$code,$hits))continue;
                    $creates=stripos($code,'create table')!==false;
                    foreach(array_unique(array_map('strtolower',$hits[0])) as $t){
                        $named[$t][$plugin['title']]=true;
                        if($creates)$made[$t][$plugin['title']]=true;
                    }
                }
            }catch(Exception $ex){continue;}
        }
        foreach($left as $key=>$t){
            // Several plugins can ship the same library. A mere mention counts only when it is the only one.
            if(!empty($made[$key]))$owner[$t]=implode(' or ',array_slice(array_keys($made[$key]),0,3));
            elseif(count($named[$key]??array())===1)$owner[$t]=(string)key($named[$key]);
        }
        return $owner;
    }
    private function styles() {
        $uploads=wp_get_upload_dir();
        if(!empty($uploads['error']))self::stop('Upload path unavailable.');
        $roots=array_unique(array(get_stylesheet_directory(),get_template_directory(),$uploads['basedir'].'/elementor/css'));
        foreach ($roots as $root) {
            if(!is_dir($root)){
                if($root===$uploads['basedir'].'/elementor/css')continue;
                self::stop('Active theme unavailable.');
            }
            $it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::SELF_FIRST);
            foreach($it as $entry){
                if($entry->isLink())self::stop('Theme contains an unverified linked path.');
                if(!$entry->isFile() || !preg_match('/\.(?:php|css|html?|js|json|scss|svg|twig|txt)$/i',$entry->getFilename()))continue;
                if(!$entry->isReadable()||$entry->getSize()>16777216)self::stop('Theme or stylesheet incomplete.');
                $body=file_get_contents($entry->getPathname());
                if(false===$body) self::stop('Theme or CSS file unavailable.');
                $code=!preg_match('/\.(?:php|html?|json|twig)$/i',$entry->getFilename());
                $this->inspect($body,'Active theme or Elementor CSS','',$code);
            }
        }
    }
    private function bin() {
        global $wpdb;
        $out=array();
        $sql="SELECT p.ID,p.post_title,p.post_modified_gmt FROM {$wpdb->posts} p INNER JOIN {$wpdb->postmeta} m ON p.ID=m.post_id WHERE p.post_type='attachment' AND p.post_status='trash' AND p.post_mime_type LIKE 'image/%' AND m.meta_key='_rf15_trashed' ORDER BY p.ID DESC";
        foreach($this->query($sql) as $p){
            $id=(int)$p['ID'];
            if(!current_user_can('edit_post',$id) || !current_user_can('delete_post',$id)) continue;
            $name=wp_basename((string)get_post_meta($id,'_wp_attached_file',true));
            if(!$name)$name=$p['post_title'];
            $out[$id]=array('id'=>$id,'name'=>$name,'date'=>$p['post_modified_gmt'],'state'=>'trash','reason'=>'Moved by Flow');
        }
        return $out;
    }
    private static function proof($action,$list,$issued) {
        $data=wp_json_encode(array(self::API,get_current_blog_id(),home_url('/'),get_current_user_id(),$action,$issued,(int)EMPTY_TRASH_DAYS,$list));
        if(false===$data) self::stop('Cannot validate list.');
        return hash_hmac('sha256',$data,wp_salt('nonce'));
    }
    private static function reply($body){
        $response=new WP_REST_Response($body,200);
        $response->header('Cache-Control','private, no-store, max-age=0');
        return $response;
    }
    private function move($id,$restore){
        clean_post_cache($id);
        $p=get_post($id);
        if(!$p || $p->post_type!=='attachment' || strpos($p->post_mime_type,'image/')!==0 || !current_user_can('delete_post',$id) || !current_user_can('edit_post',$id))return false;
        if($restore){
            if($p->post_status!=='trash' || !get_post_meta($id,self::MARK,true) || get_post_meta($id,'_wp_trash_meta_status',true)!=='inherit')return false;
            wp_untrash_post($id);
            clean_post_cache($id);
            $after=get_post($id);
            if(!$after||$after->post_status!=='inherit')return false;
            delete_post_meta($id,self::MARK);
            return true;
        }
        // WordPress permanently deletes when its trash retention is zero. Never enter that path.
        if(!defined('EMPTY_TRASH_DAYS') || (int)EMPTY_TRASH_DAYS<1 || $p->post_status!=='inherit' || $p->post_parent || (int)get_option('site_icon')===$id || (int)get_theme_mod('custom_logo')===$id)return false;
        if(!add_post_meta($id,self::MARK,time(),true))return false;
        wp_trash_post($id);
        clean_post_cache($id);
        $after=get_post($id);
        if($after && $after->post_status==='trash')return true;
        if($after) delete_post_meta($id,self::MARK);
        return false;
    }
    // Permanently deletes one image and its files. Only for images that Flow itself moved to Trash.
    private function purge($id){
        clean_post_cache($id);
        $p=get_post($id);
        if(!$p || $p->post_type!=='attachment' || strpos($p->post_mime_type,'image/')!==0 || $p->post_status!=='trash' || !get_post_meta($id,self::MARK,true) || !current_user_can('delete_post',$id) || !current_user_can('edit_post',$id))return false;
        wp_delete_attachment($id,true);
        clean_post_cache($id);
        return !get_post($id);
    }
    // The same cleanup for the AI connection. Every call scans the whole site again, right before it moves anything.
    // $doubtful also moves images without any use that only have the name of a logo or stand in an earlier version.
    public function tidy($ids,$move,$doubtful=false) {
        $this->started=microtime(true);
        if(!self::allowed())self::stop('This needs an administrator login.');
        if((int)EMPTY_TRASH_DAYS<1)self::stop('The Trash is switched off on this site, so this would delete the images for good. The user has to do it in WordPress.');
        $this->attachments();
        $this->database();
        $this->styles();
        $this->budget();
        $out=array('unused'=>array(),'doubtful'=>array(),'kept'=>array(),'moved'=>array());
        foreach($ids as $id){
            $row=$this->rows[$id]??null;
            $item=array('id'=>$id)+($row?array('name'=>$row['name']):array());
            if(!$row)$out['kept'][]=$item+array('why'=>'There is no image with this ID.');
            elseif(isset($this->doubts[$id])&&!($move&&$doubtful))$out['doubtful'][]=$item+array('why'=>$row['reason']);
            elseif($row['state']!=='candidate'&&!isset($this->doubts[$id]))$out['kept'][]=$item+array('why'=>$row['reason']);
            elseif(!$move)$out['unused'][]=$item;
            elseif($this->move($id,false))$out['moved'][]=$item;
            else $out['kept'][]=$item+array('why'=>'WordPress could not move it to the Trash.');
        }
        try{$out['not_checked']=array_values((array)$this->unchecked());}catch(Throwable $ex){$out['not_checked']=null;}
        return $out;
    }
    public function untidy($ids) {
        if(!self::allowed())self::stop('This needs an administrator login.');
        $out=array('restored'=>array(),'not_restored'=>array());
        foreach($ids as $id)$out[$this->move($id,true)?'restored':'not_restored'][]=$id;
        return $out;
    }
    public function handle($action,$request) {
        try{
            $this->started=microtime(true);
            if(!self::allowed())self::stop('This needs an administrator login.',403);
            if(!in_array($action,array('scan','bin','restore','trash','delete'),true))self::stop();
            $delete=($action==='delete');
            $write=($action==='trash'||$action==='restore'||$delete);
            $restore=($action==='bin'||$action==='restore'||$delete);
            $op=$restore?'restore':'trash';
            $days=defined('EMPTY_TRASH_DAYS')?(int)EMPTY_TRASH_DAYS:0;
            if($write){
                $body=$request->get_json_params();
                if($request->get_method()!=='POST'||!is_array($body)||($body['confirmed']??false)!==true||!isset($body['ids'],$body['issued'],$body['proof'])||!is_array($body['ids'])||!count($body['ids'])||count($body['ids'])>2000||!is_string($body['proof'])||!is_int($body['issued']))self::stop('A confirmed image list is required.',400);
                if($delete&&($body['permanent']??false)!==true)self::stop('Permanent deletion must be confirmed.',400);
                $issued=$body['issued'];
                if($issued>time()||$issued<time()-600)self::stop('Scan expired. Scan again.');
                if(!$restore && $days<1)self::stop('Trash is disabled on this site. Cleanup is blocked.');
            }else $issued=time();
            if($restore)$list=$this->bin();
            else{
                $this->attachments();
                $this->database();
                $this->styles();
                $list=$this->rows;
            }
            $this->budget();
            $proof=self::proof($op,$list,$issued);
            $info=array('protocol'=>1,'site'=>home_url('/'),'blog'=>(int)get_current_blog_id(),'days'=>$days,'purge'=>true);
            if($action==='scan'){
                try{$info['unchecked']=$this->unchecked();}catch(Throwable $ex){$info['unchecked']=null;}
            }
            if(!$write)return self::reply($info+array('items'=>array_values($list),'issued'=>$issued,'proof'=>$proof));
            if(!hash_equals($proof,$body['proof']))self::stop('The site or image list changed. Review a fresh scan.');
            $allowed=array();
            foreach($body['ids'] as $id){
                if(!is_int($id)||$id<1||isset($allowed[$id])||!isset($list[$id])||$list[$id]['state']!==($restore?'trash':'candidate'))self::stop('The selection includes an unavailable or protected item.');
                $allowed[$id]=true;
            }
            $changed=array();$skipped=array();$used=array();
            if($delete){
                // Trashed files still load on the site, so a missed use is easy to overlook. Check again first.
                $this->attachments(true);
                $this->database();
                $this->styles();
                $this->budget();
                foreach($allowed as $id=>$yes){
                    if(!isset($this->rows[$id])||$this->rows[$id]['state']!=='candidate'){
                        $used[]=array('id'=>$id,'reason'=>$this->rows[$id]['reason']??'Not verified');
                        $skipped[]=$id;
                        unset($allowed[$id]);
                    }
                }
            }
            $started=microtime(true);
            foreach($allowed as $id=>$yes){
                if(microtime(true)-$started>15 || !($delete?$this->purge($id):$this->move($id,$restore))) $skipped[]=$id;
                else $changed[]=$id;
            }
            return self::reply($info+array('changed'=>$changed,'skipped'=>$skipped,'used'=>$used));
        }catch(RuntimeException $ex){
            $code=(int)$ex->getCode();
            if(in_array($code,array(400,403,409,413,503),true))return new WP_Error('flow_review',$ex->getMessage(),array('status'=>$code));
        }catch(Throwable $ex){}
        return new WP_Error('flow_incomplete','The site could not complete this request. Refresh the library and Flow Trash before retrying.',array('status'=>503));
    }
}

// Prepares finished Elementor designs for the Envato Template Kit Export plugin.
// Pages, headers, footers and forms are only read. The work goes to separate export copies.
final class Raddito_Flow_Kit_Prep {
    const COPY = 'envato_tk_templates';
    const OPTIONS = 'envato_tk_post_meta';
    const LICENSE = 'tk_image_user_data';
    const SOURCE = '_rf_kit_source';
    // The state of a copy right after Flow wrote it. A copy that still has it was not changed by hand.
    const WRITTEN = '_rf_kit_written';
    // The exporter refuses larger images.
    const HEAVY = 250000;
    // The parts of a design that the exporter and Elementor need. Display conditions, locks and caches stay behind.
    const DESIGN = array('_elementor_data','_elementor_page_settings','_wp_page_template');
    const DETAILS = array('_elementor_edit_mode','_elementor_version','_elementor_pro_version');
    // Elementor rebuilds these on its own, so a change here is not a change to the design.
    const CACHES = '/^(?:_edit_|_elementor_(?:css|element_cache|page_assets|migrations_state|controls_usage|inline_svg|used_global_class|global_class_us|markdown_cache|agents_inline_cache|screenshot))/';

    public static function routes() {
        foreach (array('kit'=>array('GET','scan'),'kit/item'=>array('POST','item'),'kit/check'=>array('GET','check'),'kit/images'=>array('POST','images'),'kit/setup'=>array('POST','setup'),'kit/activate'=>array('POST','activate')) as $path=>$route) {
            register_rest_route(Raddito_Flow_Media_Guard_15::API,'/'.$path,array(
                'methods'=>$route[0],'permission_callback'=>array('Raddito_Flow_Media_Guard_15','allowed'),
                'callback'=>static function ($request) use ($route) {
                    return self::answer(static function ($body) use ($route) {return self::{$route[1]}($body);},$request);
                }
            ));
        }
    }
    // Runs one request and gives every answer the same shape. $changes is false for a POST that only reads.
    public static function answer($run,$request,$changes=true) {
        try{
            $body=array();
            if($request->get_method()==='POST'){
                $body=$request->get_json_params();
                if(!is_array($body)||$changes&&($body['confirmed']??false)!==true)self::stop('This change was not confirmed.',400);
            }
            $data=$run($body);
            $response=new WP_REST_Response(array('protocol'=>1,'site'=>home_url('/'),'blog'=>(int)get_current_blog_id())+$data,200);
            $response->header('Cache-Control','private, no-store, max-age=0');
            return $response;
        }catch(RuntimeException $ex){
            $code=(int)$ex->getCode();
            if(in_array($code,array(400,403,409,413,503),true))return new WP_Error('flow_review',$ex->getMessage(),array('status'=>$code));
        }catch(Throwable $ex){}
        return new WP_Error('flow_incomplete','The site could not complete this request. Scan again before retrying.',array('status'=>503));
    }
    private static function stop($msg,$code=409) {
        throw new RuntimeException($msg,$code);
    }
    // Why this site cannot be prepared yet.
    private static function missing() {
        $missing=array();
        if(!class_exists('\Elementor\Plugin'))$missing[]='Elementor';
        if(!class_exists('Template_Kit_Export_Builders_Elementor')||!post_type_exists(self::COPY))$missing[]='Template Kit Export by Envato';
        return $missing;
    }
    // The plugin file of the Envato exporter, or an empty string when it is not installed.
    private static function exporterFile() {
        require_once ABSPATH.'wp-admin/includes/plugin.php';
        foreach(array_keys(get_plugins()) as $file)if(dirname($file)==='template-kit-export')return $file;
        return '';
    }
    // Whether the exporter runs on this site, is only switched off, or has to be installed first.
    public static function exporterState() {
        $file=self::exporterFile();
        if(class_exists('Template_Kit_Export_Builders_Elementor')||$file!==''&&is_plugin_active($file))return array('state'=>'on');
        if($file!=='')return array('state'=>'off','can'=>current_user_can('activate_plugin',$file));
        $add='plugin-install.php?tab=search&type=term&s=Template+Kit+Export';
        return array('state'=>'absent','add'=>current_user_can('install_plugins')?(is_multisite()?network_admin_url($add):admin_url($add)):'');
    }
    // Switches the installed exporter on, for this site only. It never installs a plugin, and it takes no plugin name from the request.
    private static function activate() {
        $file=self::exporterFile();
        if($file==='')self::stop('Template Kit Export by Envato is not installed on this site.');
        if(!is_plugin_active($file)){
            if(!current_user_can('activate_plugin',$file))self::stop('Your login cannot activate plugins on this site.',403);
            $done=activate_plugin($file,'',false);
            // WordPress also reports an error when a plugin prints something while it starts. It is active then.
            if(!is_plugin_active($file))self::stop(is_wp_error($done)?wp_strip_all_tags($done->get_error_message()):'WordPress could not activate Template Kit Export.');
        }
        return array('active'=>true);
    }
    private static function exporter() {
        if(self::missing())self::stop('Elementor and the Envato Template Kit Export plugin must be active.');
        return new Template_Kit_Export_Builders_Elementor();
    }
    // The categories come from the installed exporter, never from a list kept here.
    private static function types() {
        $groups=array();
        foreach(self::exporter()->get_template_meta_fields() as $field){
            if(($field['name']??'')!=='template_type')continue;
            foreach($field['options'] as $option){
                if(!is_array($option))continue;
                $list=array();
                foreach($option['options'] as $value=>$label)$list[]=array((string)$value,(string)$label);
                $groups[]=array('label'=>(string)$option['label'],'options'=>$list);
            }
        }
        if(!$groups)self::stop('The installed Envato exporter lists no template types.');
        return $groups;
    }
    private static function options($id) {
        $meta=get_post_meta($id,self::OPTIONS,true);
        return is_array($meta)?$meta:array();
    }
    private static function design($id) {
        $design=array();
        foreach(self::DESIGN as $key)$design[$key]=get_post_meta($id,$key,true);
        if($design['_wp_page_template']==='default')$design['_wp_page_template']='';
        if(!$design['_elementor_page_settings'])$design['_elementor_page_settings']='';
        return $design;
    }
    private static function hash($design) {
        return hash('sha256',serialize($design));
    }
    // An address of this site. A buyer has no use for it, and it breaks on another site.
    private static function own($url) {
        $url=trim(html_entity_decode($url,ENT_QUOTES,'UTF-8'));
        if($url==='')return false;
        if($url[0]==='/'&&substr($url,0,2)!=='//')return true;
        $strip=static function($u){return strtolower(untrailingslashit(preg_replace('#^(?:https?:)?//(?:www\.)?#i','',$u)));};
        if(!preg_match('#^(?:https?:)?//#i',$url))return false;
        $home=$strip(home_url('/'));$url=$strip(preg_replace('/[?#].*$/s','',$url));
        return $url===$home||strpos($url,$home.'/')===0;
    }
    // Turns links to this site into #. Images keep their address, because the exporter needs it.
    private static function unlink($value,$key='') {
        if(is_string($value)){
            if(stripos($value,'href')===false)return $value;
            $clean=preg_replace_callback('/(<a\b[^>]*?\shref\s*=\s*)(["\'])(.*?)\2/is',static function($m){return self::own($m[3])?$m[1].$m[2].'#'.$m[2]:$m[0];},$value);
            return is_string($clean)?$clean:$value;
        }
        if(!is_array($value))return $value;
        if(isset($value['url'])&&is_string($value['url'])&&empty($value['id'])
            &&(array_key_exists('is_external',$value)||array_key_exists('nofollow',$value)||preg_match('/(?:^|_)link$/',(string)$key))&&self::own($value['url']))$value['url']='#';
        foreach($value as $k=>$v)$value[$k]=self::unlink($v,is_int($k)?$key:$k);
        return $value;
    }
    // The design as the kit gets it. Without a link to this site it stays the same, byte for byte.
    private static function ready($design) {
        $data=json_decode((string)$design['_elementor_data'],true);
        if(!is_array($data))return $design;
        $clean=self::unlink($data);
        if($clean!==$data)$design['_elementor_data']=(string)wp_json_encode($clean);
        return $design;
    }
    // Which parts of a copy differ from its page. The same JSON written with other escaping is equal.
    private static function differs($a,$b) {
        $out=array();
        if($a['_elementor_data']!==$b['_elementor_data']){
            $x=json_decode((string)$a['_elementor_data'],true);
            if(null===$x||$x!==json_decode((string)$b['_elementor_data'],true))$out[]='design';
        }
        if($a['_elementor_page_settings']!=$b['_elementor_page_settings'])$out[]='page settings';
        if($a['_wp_page_template']!==$b['_wp_page_template'])$out[]='page layout';
        return $out;
    }
    // Everything stored for an original, so a run can show that it was left alone.
    private static function fingerprint($id) {
        global $wpdb;
        $row=$wpdb->get_row($wpdb->prepare("SELECT * FROM {$wpdb->posts} WHERE ID=%d",$id),ARRAY_A);
        $meta=$wpdb->get_results($wpdb->prepare("SELECT meta_key,meta_value FROM {$wpdb->postmeta} WHERE post_id=%d ORDER BY meta_id",$id),ARRAY_A);
        if(!$row||!is_array($meta))self::stop('An original could not be read.',503);
        $meta=array_values(array_filter($meta,static function($m){return !preg_match(self::CACHES,$m['meta_key']);}));
        return hash('sha256',serialize(array($row,$meta)));
    }
    // Elementor Pro templates and landing pages are listed by the exporter itself, so they need no copy.
    private static function listed($type) {
        return $type==='e-landing-page'||($type==='elementor_library'&&defined('ELEMENTOR_PRO_VERSION'));
    }
    private static function excluded($type) {
        return in_array($type,array('post','attachment','revision','nav_menu_item',self::COPY),true)||($type==='elementor_library'&&!self::listed($type));
    }
    private static function normal($title) {
        return trim(preg_replace('/[^\p{L}\p{N}]+/u',' ',mb_strtolower(html_entity_decode((string)$title,ENT_QUOTES,'UTF-8'))));
    }
    // Reads the widgets, forms and private-looking values inside one design.
    private static function look($data) {
        $found=array('v3'=>0,'v4'=>0,'pro'=>false,'forms'=>array(),'emails'=>array(),'keys'=>array(),'absent'=>array(),'blocks'=>array(),'ids'=>array(),'media'=>array(),'uses'=>array());
        $plugin=\Elementor\Plugin::$instance;
        $walk=static function($list) use (&$walk,&$found,$plugin){
            foreach($list as $el){
                if(!is_array($el))continue;
                $kind=(string)($el['elType']??'');
                $widget=$kind==='widget'?(string)($el['widgetType']??''):'';
                $found[strpos($widget?:$kind,'e-')===0?'v4':'v3']++;
                $object=$widget!==''?$plugin->widgets_manager->get_widget_types($widget):$plugin->elements_manager->get_element_types($kind);
                if(!$object)$found['absent'][$widget?:$kind]=true;
                elseif(strpos(get_class($object),'ElementorPro\\')===0)$found['pro']=true;
                if($object&&$widget!==''&&($from=Raddito_Flow_Design_Check::widgetFile($object)))$found['uses'][$from]=true;
                $settings=is_array($el['settings']??null)?$el['settings']:array();
                if(defined('ELEMENTOR_PRO_VERSION')&&!empty($settings['__dynamic__']))$found['pro']=true;
                // MetForm can store its form as "12" or "12***34".
                if(isset($settings['mf_form_id'])&&is_scalar($settings['mf_form_id'])&&(int)$settings['mf_form_id'])$found['forms'][(int)$settings['mf_form_id']]=true;
                $name=$widget?:$kind;
                array_walk_recursive($settings,static function($value,$key) use (&$found,$name){
                    if($key==='id'&&is_numeric($value)&&(int)$value>0)$found['media'][(int)$value]=true;
                    if(!is_string($value)||$value==='')return;
                    if(preg_match('/(?:api_?key|secret|access_?token|list_id)$/i',(string)$key))$found['keys'][(string)$key]=true;
                    // Only an address in a link counts. The same address as plain text is demo content.
                    $mail='[\w.+-]+@[\w-]+(?:\.[\w-]+)+';
                    if(preg_match_all('/mailto:\s*('.$mail.')/i',rawurldecode($value),$m)||$key==='url'&&preg_match_all('/^\s*('.$mail.')\s*$/',$value,$m))foreach($m[1] as $address)$found['emails'][$address]=true;
                    self::blocks($value,(string)$key,$name,$found);
                });
                if(is_array($el['elements']??null))$walk($el['elements']);
            }
        };
        $walk($data);
        foreach(array('forms','emails','keys','absent','blocks','ids','uses') as $key)$found[$key]=array_slice(array_keys($found[$key]),0,20);
        $found['media']=array_keys($found['media']);
        return $found;
    }
    // What the exporter refuses in a template, found before any copy is made. The rules are those of its version 1.0.23.
    private static function blocks($value,$key,$name,&$found) {
        $short=static function($text){$text=trim(preg_replace('/\s+/',' ',$text));return mb_strlen($text)>70?mb_substr($text,0,70).'…':$text;};
        if($key==='custom_css')$found['blocks']['Custom CSS in '.$name]=true;
        elseif($key==='_css_classes')$found['blocks']['CSS class "'.$short($value).'" on '.$name]=true;
        elseif($key==='_element_id')$found['ids']['CSS ID "'.$short($value).'" on '.$name]=true;
        if(strpos($value,'=')===false&&strpos($value,'<')===false)return;
        if(preg_match_all('#style=[\'"]([^\'"]+)[\'"]#imsU',$value,$m))foreach($m[1] as $style)if(preg_replace('#text-align:[^;]+;#','',$style)!=='')$found['blocks']['Inline style="'.$short($style).'" in '.$name]=true;
        if(preg_match_all('#class=[\'"]([^\'"]+)[\'"]#imsU',$value,$m))foreach($m[1] as $class)if(!preg_match('/size-|wp-image|align/',$class))$found['blocks']['Inline class="'.$short($class).'" in '.$name]=true;
        if(preg_match_all('#(on\w+)=[\'"]([^\'"]+)[\'"]#imsU',$value,$m))foreach($m[1] as $event)$found['blocks']['Script event '.$short($event).' in '.$name]=true;
        if(preg_match('#<script[^>]*>#i',$value))$found['blocks']['Script in '.$name]=true;
        if(preg_match_all('/<(link|meta|div|span|table)[^>]*>/',$value,$m))foreach($m[1] as $tag)$found['blocks']['HTML tag <'.$tag.'> in '.$name]=true;
    }
    // The page order in the site's menus, dropdown items included.
    private static function menus() {
        $order=array();
        foreach(wp_get_nav_menus() as $menu){
            $assigned=in_array((int)$menu->term_id,array_map('intval',get_nav_menu_locations()),true);
            foreach((array)wp_get_nav_menu_items($menu->term_id) as $i=>$item){
                if(!$item||$item->type!=='post_type')continue;
                $rank=($assigned?0:10000)+(int)$i+1;
                $id=(int)$item->object_id;
                if(!isset($order[$id])||$rank<$order[$id])$order[$id]=$rank;
            }
        }
        return $order;
    }
    // Which kind of builder template this is, and whether the site shows it.
    private static function role($id,$type) {
        $sub='';$active=null;
        if($type==='jkit-header'||$type==='jkit-footer')$active=is_array(get_post_meta($id,'jkit-condition',true));
        elseif($type==='jkit-template')list($sub,$active)=array((string)get_post_meta($id,'jkit-template-type',true),is_array(get_post_meta($id,'jkit-condition',true)));
        elseif($type==='elementor-hf')list($sub,$active)=array((string)get_post_meta($id,'ehf_template_type',true),(bool)get_post_meta($id,'ehf_target_include_locations',true));
        elseif($type==='elementskit_template')list($sub,$active)=array((string)get_post_meta($id,'elementskit_template_type',true),get_post_meta($id,'elementskit_template_activation',true)==='yes');
        elseif($type==='elementor_library')list($sub,$active)=array((string)get_post_meta($id,'_elementor_template_type',true),(bool)get_post_meta($id,'_elementor_conditions',true));
        return array($sub,$active);
    }
    private static function copies() {
        $list=array();
        foreach(get_posts(array('post_type'=>self::COPY,'post_status'=>array('publish','draft','pending','private','future','trash'),'numberposts'=>1000,'orderby'=>'ID','order'=>'DESC','suppress_filters'=>true)) as $p){
            $list[$p->ID]=array('id'=>$p->ID,'name'=>$p->post_title,'status'=>$p->post_status,'source'=>(int)get_post_meta($p->ID,self::SOURCE,true),'written'=>(string)get_post_meta($p->ID,self::WRITTEN,true),
                'options'=>self::options($p->ID),'design'=>self::design($p->ID),'thumb'=>(int)get_post_thumbnail_id($p->ID));
        }
        return $list;
    }
    private static function describe($copy,$design=null) {
        $o=$copy['options'];$hash=self::hash($copy['design']);$differs=$design?self::differs($design,$copy['design']):array();
        return array('id'=>$copy['id'],'name'=>$copy['name'],'status'=>$copy['status'],'hash'=>$hash,'stale'=>$differs&&($copy['written']??'')===$hash,'type'=>(string)($o['template_type']??''),
            'include'=>!empty($o['include_in_zip']),'pro'=>!empty($o['elementor_pro_required']),'thumb'=>$copy['thumb'],'differs'=>$differs);
    }
    private static function sources() {
        global $wpdb;
        $rows=$wpdb->get_results("SELECT p.ID,p.post_type,p.post_title,p.post_name,p.post_status,p.menu_order FROM {$wpdb->posts} p WHERE p.post_status IN ('publish','private','draft','pending','future') AND EXISTS (SELECT 1 FROM {$wpdb->postmeta} m WHERE m.post_id=p.ID AND m.meta_key='_elementor_data' AND m.meta_value<>'') ORDER BY p.menu_order,p.ID LIMIT 1001",ARRAY_A);
        if($wpdb->last_error||!is_array($rows))self::stop('The site content could not be read.',503);
        if(count($rows)>1000)self::stop('More than 1,000 Elementor items. This site is too large to review here.',413);
        return $rows;
    }
    // A kit item is always an Elementor design of a public kind, never a blog article.
    private static function scan() {
        $env=self::environment();
        if($env['missing'])return array('env'=>$env,'items'=>array());
        $menu=self::menus();$items=array();$skipped=array();$articles=array();$design=array();
        $kit=(int)\Elementor\Plugin::$instance->kits_manager->get_active_id();
        foreach(self::sources() as $row){
            $id=(int)$row['ID'];$type=$row['post_type'];
            $title=html_entity_decode($row['post_title'],ENT_QUOTES,'UTF-8')?:'Untitled #'.$id;
            if($type==='post'){$articles[$id]=$title;continue;}
            if(self::excluded($type)||$id===$kit||!($object=get_post_type_object($type))||!current_user_can('edit_post',$id))continue;
            // Elementor's own records (kits, components, global classes) are not pages of the site.
            if(strpos($type,'e_')===0||strpos($type,'elementor_')===0&&!self::listed($type)||$type==='elementor_library'&&in_array(get_post_meta($id,'_elementor_template_type',true),array('kit','widget',''),true))continue;
            $d=self::design($id);
            $data=json_decode((string)$d['_elementor_data'],true);
            if(!is_array($data)){$skipped[]=array($title,'Its Elementor data cannot be read');continue;}
            if(!$data){$skipped[]=array($title,'Empty Elementor page');continue;}
            list($sub,$active)=self::role($id,$type);
            $design[$id]=self::ready($d);
            $items[$id]=array('id'=>$id,'title'=>$title,'slug'=>$row['post_name'],'type'=>$type,'kind'=>(string)$object->labels->singular_name,'sub'=>$sub,'active'=>$active,'status'=>$row['post_status'],
                'menu'=>$menu[$id]??0,'order'=>(int)$row['menu_order'],'front'=>get_option('show_on_front')==='page'&&(int)get_option('page_on_front')===$id,'listing'=>(int)get_option('page_for_posts')===$id,
                'url'=>(string)get_permalink($id),'hash'=>self::hash($d),'listed'=>self::listed($type),'copy'=>null)+self::look($data);
            if(self::listed($type)){
                $items[$id]['copy']=self::describe(array('id'=>$id,'name'=>$title,'status'=>$row['post_status'],'options'=>self::options($id),'design'=>$d,'thumb'=>(int)get_post_thumbnail_id($id)),$d);
            }
        }
        foreach(get_posts(array('post_type'=>'page','post_status'=>array('publish','private'),'numberposts'=>500,'exclude'=>array_keys($items))) as $p){
            if(!trim((string)get_post_meta($p->ID,'_elementor_data',true)))$skipped[]=array($p->post_title?:'Untitled #'.$p->ID,'Not made with Elementor');
        }
        // Copies are matched by a saved link first, then by an identical design, then by name.
        $copies=self::copies();$free=$copies;
        foreach(array('link','design','name') as $pass){
            foreach($items as $id=>$item){
                if($item['copy']||$item['listed'])continue;
                foreach($free as $cid=>$copy){
                    if($pass==='link')$hit=$copy['source']===$id;
                    elseif($copy['source']||$copy['status']==='trash')continue;
                    elseif($pass==='design')$hit=!in_array('design',self::differs($design[$id],$copy['design']),true);
                    else{
                        $kind=(string)($copy['options']['template_type']??'');
                        $hit=self::normal($copy['name'])===self::normal($item['title'])&&($kind===''||(strpos($kind,'section-')===0)===($item['type']!=='page'));
                    }
                    if(!$hit)continue;
                    $items[$id]['copy']=self::describe($copy,$design[$id]);
                    unset($free[$cid]);
                    break;
                }
            }
        }
        $extras=array();
        $names=array_map(array(__CLASS__,'normal'),$articles);
        foreach($free as $copy){
            if($copy['status']==='trash')continue;
            $extras[]=self::describe($copy)+array('article'=>in_array(self::normal($copy['name']),$names,true));
        }
        // Images that the exporter refuses, with the designs that use them.
        $heavy=array();
        foreach($items as $id=>$item){
            foreach($item['media'] as $image){
                if(!isset($heavy[$image])){
                    $file=wp_attachment_is_image($image)?get_attached_file($image):'';
                    $size=$file&&is_file($file)?(int)filesize($file):0;
                    $svg=$file&&strtolower(substr($file,-4))==='.svg';
                    $heavy[$image]=$size>self::HEAVY||$svg?array('file'=>wp_basename($file),'bytes'=>$size,'svg'=>$svg,'used'=>array()):false;
                }
                if($heavy[$image])$heavy[$image]['used'][]=$id;
            }
            unset($items[$id]['media']);
        }
        $global=null;
        if($kit>0){
            $o=self::options($kit);
            $global=array('id'=>$kit,'include'=>!empty($o['include_in_zip']),'thumb'=>(int)get_post_thumbnail_id($kit));
        }
        return array('env'=>$env,'types'=>self::types(),'items'=>array_values($items),'extras'=>$extras,'skipped'=>$skipped,'articles'=>count($articles),'global'=>$global,'heavy'=>array_values(array_filter($heavy)))+self::library();
    }
    private static function environment() {
        $o=get_option('envato_tk_settings',array());$o=is_array($o)?$o:array();
        return array('missing'=>self::missing(),'plugin'=>self::exporterState(),'name'=>html_entity_decode(get_bloginfo('name'),ENT_QUOTES,'UTF-8'),'wp'=>get_bloginfo('version'),'php'=>PHP_VERSION,'theme'=>(string)wp_get_theme()->get('Name'),'hello'=>get_template()==='hello-elementor',
            'elementor'=>defined('ELEMENTOR_VERSION')?ELEMENTOR_VERSION:'','pro'=>defined('ELEMENTOR_PRO_VERSION')?ELEMENTOR_PRO_VERSION:'','exporter'=>defined('TEMPLATE_KIT_EXPORT_VERSION')?TEMPLATE_KIT_EXPORT_VERSION:'',
            'export'=>(string)($o['export_type']??''),'builder'=>(string)($o['page_builder']??''),'kitName'=>(string)($o['kit_name']??''),'admin'=>admin_url('admin.php?page=envato-export-template-kit'));
    }
    // Images that could be a screenshot. The exporter itself accepts PNG and JPG only.
    private static function library() {
        $images=array();
        $posts=get_posts(array('post_type'=>'attachment','post_status'=>'inherit','post_mime_type'=>array('image/png','image/jpeg','image/webp'),'numberposts'=>2001,'orderby'=>'ID','order'=>'DESC'));
        foreach(array_slice($posts,0,2000) as $p){
            $meta=wp_get_attachment_metadata($p->ID);
            $images[]=array('id'=>$p->ID,'title'=>$p->post_title,'file'=>wp_basename((string)get_post_meta($p->ID,'_wp_attached_file',true)),'type'=>$p->post_mime_type,
                'width'=>(int)($meta['width']??0),'height'=>(int)($meta['height']??0),'preview'=>!empty($meta['sizes']['tk_preview']),'url'=>(string)wp_get_attachment_url($p->ID),'small'=>(string)wp_get_attachment_image_url($p->ID,'medium'));
        }
        return array('images'=>$images,'more'=>count($posts)>2000);
    }
    private static function number($body,$key) {
        $n=$body[$key]??0;
        if(!is_int($n)||$n<0)self::stop('The request was not complete.',400);
        return $n;
    }
    private static function screenshot($id) {
        if(!$id)return;
        $file=get_attached_file($id);
        if(!in_array(get_post_mime_type($id),array('image/png','image/jpeg'),true)||!$file||!is_file($file))self::stop('Choose a PNG or JPG screenshot that still exists.',400);
    }
    // update_post_meta() answers false when the value is already stored, so every write is read back.
    private static function put($id,$key,$value) {
        update_post_meta($id,$key,wp_slash($value));
        if(get_post_meta($id,$key,true)!=$value)self::stop('A template could not be saved completely.',503);
    }
    private static function configure($id,$type,$pro,$include,$thumb) {
        $o=self::options($id);
        if($type!==null)$o['template_type']=$type;
        if($pro!==null)$o['elementor_pro_required']=$pro?'1':null;
        $o['include_in_zip']=$include?'1':null;
        self::put($id,self::OPTIONS,$o);
        if($thumb){self::put($id,'_thumbnail_id',$thumb);self::preview($thumb);}
    }
    // The exporter makes this size when you press Next Step in its Step 3. Without it, the ZIP gets the full screenshot.
    private static function preview($thumb) {
        if(!defined('TEMPLATE_KIT_EXPORT_THUMBNAIL_WIDTH')||image_get_intermediate_size($thumb,'tk_preview'))return;
        try{
            wp_raise_memory_limit('image');
            $made=image_make_intermediate_size(get_attached_file($thumb),TEMPLATE_KIT_EXPORT_THUMBNAIL_WIDTH,0,true);
            $meta=wp_get_attachment_metadata($thumb);
            if(!$made||!is_array($meta))return;
            $meta['sizes']['tk_preview']=$made;
            wp_update_attachment_metadata($thumb,$meta);
        }catch(Throwable $ex){}
    }
    // The exporter reads the newest template first and sorts by menu order in a way that fails above 16 templates,
    // unless the list already arrives in order. The dates make sure that it does.
    private static function place($id,$order,$fields=array()) {
        $time=time()-$order*MINUTE_IN_SECONDS;
        $fields+=array('ID'=>$id,'menu_order'=>$order,'edit_date'=>true,'post_date'=>wp_date('Y-m-d H:i:s',$time),'post_date_gmt'=>gmdate('Y-m-d H:i:s',$time));
        if(is_wp_error(wp_update_post(wp_slash($fields),true)))self::stop('The export copy could not be saved.',503);
    }
    private static function write($id,$source) {
        $ready=self::ready(self::design($source));
        foreach(array_merge(self::DESIGN,self::DETAILS) as $key){
            $value=$key==='_elementor_data'?$ready[$key]:get_post_meta($source,$key,true);
            if($value===''||$value===array()||($key==='_wp_page_template'&&$value==='default')){delete_post_meta($id,$key);continue;}
            update_post_meta($id,$key,wp_slash($value));
            if(get_post_meta($id,$key,true)!==$value)self::stop('A design could not be copied exactly, so it was not used.',503);
        }
        update_post_meta($id,'_elementor_template_type','wp-post');
        foreach(array('_elementor_css','_elementor_element_cache','_elementor_page_assets') as $key)delete_post_meta($id,$key);
    }
    // For the AI connection: which export copies are behind their page, and taking the pages again. The type, name, order and screenshot of a copy stay.
    public static function again($ids,$confirmed) {
        self::exporter();
        $rows=array();$found=array();
        foreach(self::copies() as $copy){
            $page=$copy['source'];
            if($copy['status']==='trash'||!$page||!get_post($page)||($ids&&!in_array($page,$ids,true)))continue;
            $c=self::describe($copy,self::ready(self::design($page)));
            $found[$page]=true;
            $rows[]=array('page'=>$page,'template'=>$copy['id'],'name'=>$copy['name'],'in_zip'=>$c['include'],'state'=>!$c['differs']?'same as the page':($c['stale']?'the page changed':'different, may hold a change made by hand'));
        }
        if(!$ids)return array('templates'=>$rows,'next'=>$rows?'Send the page IDs of those that should be taken from the page again.':'There are no export copies yet. The user makes them in Raddito Flow → Template export.');
        if($none=array_values(array_diff($ids,array_keys($found))))self::stop('No template was made from ID '.implode(', ',$none).'. Send page IDs, not template IDs. The user makes a first copy with Prepare in Raddito Flow → Template export. Nothing was changed.');
        $hand=array_filter($rows,static function($r){return strpos($r['state'],'different')===0;});
        if($hand&&!$confirmed)self::stop('Ask the user first. These templates are different from their page and may hold a change that somebody made in the template itself, which would be lost: '.implode(', ',array_column($hand,'name')).'. After a yes, send the same ids with confirmed. Nothing was changed.');
        foreach($rows as $i=>$r){
            if(!current_user_can('edit_post',$r['template'])||!current_user_can('edit_post',$r['page']))self::stop('Your login cannot edit "'.$r['name'].'".');
            if($r['state']==='same as the page')continue;
            $before=self::fingerprint($r['page']);
            self::write($r['template'],$r['page']);
            $now=self::design($r['template']);
            if(self::differs(self::ready(self::design($r['page'])),$now)||self::fingerprint($r['page'])!==$before)self::stop('"'.$r['name'].'" does not match its page after copying. Try again.');
            self::put($r['template'],self::WRITTEN,self::hash($now));
            clean_post_cache($r['template']);
            $rows[$i]['state']='taken from the page again';
        }
        $errors=array();
        try{foreach(self::exporter()->detect_any_errors_with_template_kit() as $group=>$lines)foreach((array)$lines as $line)$errors[$group][]=(string)$line;}catch(Throwable $ex){$errors=null;}
        return array('templates'=>$rows,'exporter_says'=>$errors===null?'The check of the exporter did not finish.':($errors?:'no problems'));
    }
    private static function item($body) {
        self::exporter();
        $op=$body['op']??'';
        $thumb=self::number($body,'thumb');
        self::screenshot($thumb);
        if($op==='global'){
            $id=(int)\Elementor\Plugin::$instance->kits_manager->get_active_id();
            if(!$id||$id!==self::number($body,'id')||!current_user_can('edit_post',$id))self::stop('The active Global Kit changed. Scan again.');
            self::configure($id,null,null,($body['include']??false)===true,$thumb);
            return array('id'=>$id);
        }
        // Templates without a page here: keep them in the ZIP after the others, or leave them out.
        if($op==='exclude'||$op==='keep'){
            $id=self::number($body,'id');
            if(!$id||!(get_post_type($id)===self::COPY||self::listed(get_post_type($id)))||!current_user_can('edit_post',$id))self::stop('This template is not available. Scan again.');
            self::configure($id,null,null,$op==='keep',0);
            if(get_post_type($id)===self::COPY)self::place($id,self::number($body,'order'));
            return array('id'=>$id);
        }
        if($op!=='prepare')self::stop('Unknown request.',400);
        $source=self::number($body,'source');$copy=self::number($body,'copy');
        $post=$source?get_post($source):null;
        $name=trim(sanitize_text_field((string)($body['name']??'')));
        $type=(string)($body['type']??'');$pro=($body['pro']??false)===true;
        if(!$post||self::excluded($post->post_type)||!in_array($post->post_status,array('publish','private','draft','pending','future'),true)||!current_user_can('edit_post',$source))self::stop('This design cannot be exported.');
        if(!hash_equals(self::hash(self::design($source)),(string)($body['hash']??'')))self::stop('"'.$post->post_title.'" changed after the scan. Scan again.');
        if($name==='')self::stop('Every template needs a name.',400);
        $known=array();
        foreach(self::types() as $group)foreach($group['options'] as $option)$known[]=$option[0];
        if(!in_array($type,$known,true))self::stop('Choose a template type that the exporter supports.',400);
        if($post->post_type==='metform-form'&&$type!=='section-other')self::stop('A form must use the type Other.',400);
        $before=self::fingerprint($source);
        if(self::listed($post->post_type)){
            // Listed by the exporter without a copy. Only its export settings are stored.
            self::configure($source,$type,$pro,true,$thumb);
            return array('id'=>$source,'done'=>'listed','original'=>true);
        }
        $order=self::number($body,'order');
        $done='updated';
        if($copy){
            $old=get_post($copy);
            if(!$old||$old->post_type!==self::COPY||$old->post_status==='trash'||!current_user_can('edit_post',$copy)||!hash_equals(self::hash(self::design($copy)),(string)($body['copyHash']??'')))self::stop('The export copy of "'.$post->post_title.'" changed. Scan again.');
            $linked=(int)get_post_meta($copy,self::SOURCE,true);
            if($linked&&$linked!==$source)self::stop('This export copy belongs to another page. Scan again.');
            if(self::differs(self::ready(self::design($source)),self::design($copy))){
                if(($body['replace']??false)===true){
                    // Elementor stores the old design in this revision, so it can be restored from its History panel.
                    if(wp_revisions_enabled($old))_wp_put_post_revision($copy);
                    self::write($copy,$source);
                    $done='replaced';
                }else $done='kept';
            }
            self::place($copy,$order,array('post_title'=>$name,'post_status'=>'publish'));
        }else{
            $twin=get_posts(array('post_type'=>self::COPY,'post_status'=>array('publish','draft','pending','private','future'),'numberposts'=>1,'fields'=>'ids','meta_key'=>self::SOURCE,'meta_value'=>(string)$source));
            if($twin)self::stop('"'.$post->post_title.'" already has an export copy. Scan again.');
            $copy=wp_insert_post(wp_slash(array('post_type'=>self::COPY,'post_status'=>'draft','post_title'=>$name,'post_content'=>$post->post_content)),true);
            if(is_wp_error($copy)||!$copy)self::stop('The export copy could not be created.',503);
            try{
                self::write($copy,$source);
                self::place($copy,$order,array('post_status'=>'publish'));
            }catch(Throwable $ex){
                // An incomplete copy made a moment ago is of no use and must not reach the exporter.
                wp_delete_post($copy,true);
                throw $ex;
            }
            $done='created';
        }
        self::put($copy,self::SOURCE,(string)$source);
        $now=self::design($copy);$match=!self::differs(self::ready(self::design($source)),$now);
        if($match)self::put($copy,self::WRITTEN,self::hash($now));
        self::configure($copy,$type,$pro,true,$thumb);
        clean_post_cache($copy);clean_post_cache($source);
        return array('id'=>$copy,'done'=>$done,'match'=>$match,'original'=>self::fingerprint($source)===$before);
    }
    // Reads the result back through the exporter itself: its list, its own checks and its own image list.
    private static function check() {
        $exporter=self::exporter();
        $all=$exporter->get_all_templates_in_kit();
        $list=array();$included=array();
        foreach($all as $t){
            $shot=null;
            try{$shot=(bool)$exporter->get_template_screenshot($t['id']);}catch(Throwable $ex){$shot=false;}
            $list[]=array('id'=>(int)$t['id'],'name'=>(string)$t['name'],'include'=>!empty($t['include_in_zip']),'type'=>(string)($t['metadata']['template_type']??''),'file'=>(string)$t['zip_filename'],'screenshot'=>$shot);
            if(!empty($t['include_in_zip']))$included[(int)$t['id']]=true;
        }
        $errors=null;
        try{
            $errors=array();
            foreach($exporter->detect_any_errors_with_template_kit() as $group=>$lines){
                $errors[$group]=array_values(array_unique(array_map(static function($line){return html_entity_decode((string)$line,ENT_QUOTES,'UTF-8');},$lines)));
            }
        }catch(Throwable $ex){$errors=null;}
        $images=array();
        foreach($exporter->find_all_images() as $image){
            $used=array_intersect_key($image['used_on_templates'],$included);
            if(!$used)continue;
            $images[]=array('id'=>(int)$image['image_id'],'file'=>(string)$image['filename'],'small'=>(string)$image['thumbnail_url'],'bytes'=>(int)$image['filesize'],
                'source'=>(string)($image['user_data']['image_source']??''),'urls'=>(string)($image['user_data']['image_urls']??''),'used'=>array_values($used));
        }
        return array('list'=>$list,'errors'=>(object)($errors??array()),'checked'=>$errors!==null,'images'=>$images,'admin'=>admin_url('admin.php?page=envato-export-template-kit'));
    }
    // Fills Steps 1 and 2 of the exporter. What you chose there yourself stays as it is.
    private static function setup($body) {
        self::exporter();
        if(!class_exists('Template_Kit_Export_Options')||!defined('TEMPLATE_KIT_EXPORT_TYPE_ENVATO'))self::stop('This version of the exporter has other settings. Fill in its Steps 1 and 2 yourself.');
        $o=get_option('envato_tk_settings',array());$o=is_array($o)?$o:array();
        $done=array();
        $save=static function($key,$value) use (&$done){Template_Kit_Export_Options::save($key,$value);$done[]=$key;};
        if(empty($o['export_type']))$save('export_type',TEMPLATE_KIT_EXPORT_TYPE_ENVATO);
        if(empty($o['kit_name'])){
            $name=trim(html_entity_decode(get_bloginfo('name'),ENT_QUOTES,'UTF-8'));
            $save('kit_name',strlen($name)<5?trim($name.' Template Kit'):$name);
        }
        if(empty($o['page_builder']))$save('page_builder','elementor');
        $names=array();$refused=array();
        if(!json_decode((string)($o['required_plugins']??''),true)){
            $uses=array('elementor'=>true);
            foreach(self::copies() as $copy){
                if($copy['status']==='trash'||empty($copy['options']['include_in_zip']))continue;
                $data=json_decode((string)$copy['design']['_elementor_data'],true);
                if(!is_array($data))continue;
                foreach(self::look($data)['uses'] as $folder)$uses[$folder]=true;
                if(($type=get_post_type($copy['source']))&&strpos($type,'jkit-')===0)$uses['jeg-elementor-kit']=true;
                if($type==='elementskit_template')$uses['elementskit-lite']=true;
                if($type==='metform-form')$uses['metform']=true;
            }
            unset($uses['template-kit-export'],$uses[Raddito_Flow_Guard_Updates::SLUG]);
            require_once ABSPATH.'wp-admin/includes/plugin.php';
            // The exporter keeps what WordPress.org answered about each plugin. A plugin from elsewhere is not allowed.
            $known=json_decode((string)($o['plugins_api_status_cache']??''),true);
            $list=array();
            foreach(get_plugins() as $file=>$p){
                $folder=strtok($file,'/');
                if(!isset($uses[$folder])||!is_plugin_active($file))continue;
                if(is_array($known)&&($known[$folder]??null)===false){$refused[]=$p['Name'];continue;}
                $list[$file]=array('required'=>'1','name'=>wp_strip_all_tags($p['Name']),'version'=>$p['Version'],'file'=>$file,'author'=>wp_strip_all_tags($p['Author']));
                $names[]=$list[$file]['name'];
            }
            if($list)$save('required_plugins',wp_json_encode($list));
        }
        return array('saved'=>$done,'plugins'=>$names,'refused'=>$refused);
    }
    // Fills empty image source fields only. A saved source or a real link always stays as it is.
    private static function images($body) {
        $ids=$body['ids']??null;
        if(!is_array($ids)||!$ids||count($ids)>2000||($body['licensed']??false)!==true)self::stop('Choose the images that you licensed from Envato Elements.',400);
        $sources=array();
        foreach(self::exporter()->get_image_meta_fields() as $field)if($field['name']==='image_source')$sources=$field['options'];
        if(!isset($sources['envato_elements']))self::stop('The installed exporter has no Envato Elements option.');
        $known=array_column(self::check()['images'],null,'id');
        $changed=array();
        foreach($ids as $id){
            if(!is_int($id)||!isset($known[$id])||!current_user_can('edit_post',$id))self::stop('The image list changed. Scan again.');
        }
        foreach($ids as $id){
            $data=get_post_meta($id,self::LICENSE,true);
            $data=is_array($data)?$data:array();
            if(!empty($data['image_source'])&&$data['image_source']!=='envato_elements')continue;
            $data['image_source']='envato_elements';
            if(empty($data['image_urls']))$data['image_urls']='#';
            self::put($id,self::LICENSE,$data);
            $changed[]=$id;
        }
        return array('changed'=>$changed);
    }
}

// One button above the image list in Step 4 of the exporter. It only fills in the form, and the exporter saves it.
final class Raddito_Flow_Kit_Media {
    public static function bar() {
        if(($_GET['page']??'')!=='envato-export-template-kit'||($_GET['step']??'')!=='4'||!current_user_can('manage_options'))return;
        readfile(__DIR__.'/kit-media.html');
    }
}

// The app itself. It opens in its own frame under Raddito Flow in the admin menu, so WordPress styles cannot affect it.
final class Raddito_Flow_Screen {
    const SLUG = 'raddito-flow';

    public static function menu() {
        $hook=add_menu_page('Raddito Flow','Raddito Flow','manage_options',self::SLUG,array(__CLASS__,'page'),'dashicons-images-alt2',58);
        // Notices from other plugins would push the app down the page. They still show on every other screen.
        add_action('load-'.$hook,static function(){
            add_action('in_admin_header',static function(){remove_all_actions('admin_notices');remove_all_actions('all_admin_notices');},1000);
        });
    }
    public static function link($links) {
        array_unshift($links,'<a href="'.esc_url(admin_url('admin.php?page='.self::SLUG)).'">Open</a>');
        return $links;
    }
    public static function page() {
        echo '<style>#wpcontent{padding-left:0}#wpbody-content{padding-bottom:0}#wpfooter{display:none}#raddito-flow{display:block;border:0;width:100%;height:calc(100vh - 32px)}@media(max-width:782px){#wpbody{padding-top:46px}#raddito-flow{height:calc(100vh - 46px)}}</style>';
        echo '<iframe id="raddito-flow" title="Raddito Flow" allow="clipboard-write" src="'.esc_url(admin_url('admin-post.php?action='.self::SLUG.(isset($_GET['open'])&&is_string($_GET['open'])?'&open='.sanitize_key($_GET['open']):''))).'"></iframe>';
    }
    public static function app() {
        if(!current_user_can('manage_options'))wp_die('This needs an administrator login.','',array('response'=>403));
        $html=file_get_contents(__DIR__.'/app.html');
        if(!$html)wp_die('Raddito Flow is not installed completely. Install the plugin ZIP again.');
        $nonce=base64_encode(random_bytes(18));
        $data=get_file_data(__FILE__,array('version'=>'Version'));
        $boot=wp_json_encode(array('site'=>home_url('/'),'rest'=>rest_url(),'nonce'=>wp_create_nonce('wp_rest'),'version'=>$data['version'],'exporter'=>Raddito_Flow_Kit_Prep::exporterState(),'open'=>isset($_GET['open'])&&is_string($_GET['open'])?sanitize_key($_GET['open']):''),JSON_HEX_TAG|JSON_HEX_AMP);
        nocache_headers();
        header('Content-Type: text/html; charset=utf-8');
        header("Content-Security-Policy: default-src 'none'; script-src 'nonce-$nonce'; worker-src blob:; style-src 'unsafe-inline'; font-src data:; img-src 'self' data: blob: https:; connect-src 'self'; object-src 'none'; base-uri 'none'; form-action 'none'; frame-ancestors 'self'");
        header('X-Content-Type-Options: nosniff');
        echo strtr($html,array('{{BOOT}}'=>$boot,'{{NONCE}}'=>$nonce));
        exit;
    }
}

// Offers new versions through the normal WordPress update screens. WordPress decides when to check and install.
final class Raddito_Flow_Guard_Updates {
    const HOST = 'armandevelops.github.io';
    const BASE = 'https://armandevelops.github.io/raddito-flow/plugin/';
    const SLUG = 'raddito-flow-guard';

    // A fixed user agent, because the WordPress default would send this site's address.
    private static function get($url,$limit) {
        $res=wp_safe_remote_get($url,array('timeout'=>15,'redirection'=>0,'limit_response_size'=>$limit,'user-agent'=>'Raddito-Flow-Guard'));
        if(is_wp_error($res)||wp_remote_retrieve_response_code($res)!==200)return null;
        return wp_remote_retrieve_body($res);
    }
    private static function manifest() {
        $m=json_decode((string)self::get(self::BASE.'update.json',65536),true);
        if(!is_array($m))return null;
        foreach(array('version','sha256','requires','requires_php','tested','changes') as $key){
            if(!isset($m[$key])||!is_string($m[$key]))return null;
        }
        if(!preg_match('/^[0-9]+\.[0-9]+\.[0-9]+$/D',$m['version'])||!preg_match('/^[a-f0-9]{64}$/D',$m['sha256']))return null;
        // The address is built here, so the manifest cannot point to another place.
        $m['package']=self::BASE.self::SLUG.'-'.$m['version'].'.zip';
        return $m;
    }
    public static function check($update,$data,$file) {
        if($file!==plugin_basename(__FILE__))return $update;
        $m=self::manifest();
        if(!$m)return $update;
        return array('slug'=>self::SLUG,'version'=>$m['version'],'url'=>'https://github.com/armandevelops/raddito-flow',
            'package'=>$m['package'],'sha256'=>$m['sha256'],'requires'=>$m['requires'],'requires_php'=>$m['requires_php'],'tested'=>$m['tested']);
    }
    // Downloads the ZIP and refuses it unless it matches the checksum that came with the update notice.
    public static function download($reply,$package) {
        if(false!==$reply||!is_string($package)||strpos($package,self::BASE)!==0)return $reply;
        $updates=get_site_transient('update_plugins');
        $item=$updates->response[plugin_basename(__FILE__)]??null;
        $body=self::get($package,5242880);
        if(null===$body)return new WP_Error('flow_update','The Raddito Flow update could not be downloaded. Try again later.');
        if(!$item||($item->package??'')!==$package||!is_string($item->sha256??null)||!hash_equals($item->sha256,hash('sha256',$body))){
            return new WP_Error('flow_update','The Raddito Flow update did not match its checksum, so it was not installed.');
        }
        require_once ABSPATH.'wp-admin/includes/file.php';
        $tmp=wp_tempnam(self::SLUG.'.zip');
        if(!$tmp||file_put_contents($tmp,$body)!==strlen($body))return new WP_Error('flow_update','The Raddito Flow update could not be saved.');
        return $tmp;
    }
    // Fills the "View details" window.
    public static function details($result,$action,$args) {
        if($action!=='plugin_information'||($args->slug??'')!==self::SLUG)return $result;
        $m=self::manifest();
        if(!$m)return new WP_Error('flow_update','Update details are not available right now.');
        return (object)array('name'=>'Raddito Flow','slug'=>self::SLUG,'version'=>$m['version'],'author'=>'<a href="https://github.com/armandevelops">Arman Ahmed</a>',
            'homepage'=>'https://github.com/armandevelops/raddito-flow','requires'=>$m['requires'],'requires_php'=>$m['requires_php'],'tested'=>$m['tested'],
            'download_link'=>$m['package'],'sections'=>array('changelog'=>'<p>'.nl2br(esc_html($m['changes'])).'</p>'));
    }
}
add_filter('update_plugins_'.Raddito_Flow_Guard_Updates::HOST,array('Raddito_Flow_Guard_Updates','check'),10,3);
add_filter('upgrader_pre_download',array('Raddito_Flow_Guard_Updates','download'),10,2);
add_filter('plugins_api',array('Raddito_Flow_Guard_Updates','details'),10,3);
add_action('rest_api_init',array('Raddito_Flow_Media_Guard_15','routes'));
add_action('untrashed_post',array('Raddito_Flow_Media_Guard_15','unmarked'));
add_action('rest_api_init',array('Raddito_Flow_Kit_Prep','routes'));
add_action('admin_menu',array('Raddito_Flow_Screen','menu'));
add_action('admin_footer',array('Raddito_Flow_Kit_Media','bar'));
add_action('admin_post_'.Raddito_Flow_Screen::SLUG,array('Raddito_Flow_Screen','app'));
add_filter('plugin_action_links_'.plugin_basename(__FILE__),array('Raddito_Flow_Screen','link'));

require_once __DIR__.'/project-screen.php';

// The AI connection. It stays off until an administrator turns it on.
foreach(array('connect','tools','screen') as $part)require_once __DIR__.'/ai-'.$part.'.php';
unset($part);
require_once __DIR__.'/storage.php';
