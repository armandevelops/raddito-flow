<?php
/**
 * Plugin Name: Raddito Flow Media Guard
 * Plugin URI: https://github.com/armandevelops/raddito-flow
 * Description: Checks this site's image references for Raddito Flow. Only authorized administrators can review, trash and restore images, or permanently delete images already in Flow Trash. Updates come from the armandevelops/raddito-flow repository on GitHub.
 * Version: 1.3.0
 * Author: Arman Ahmed
 * Author URI: https://github.com/armandevelops
 * Update URI: https://armandevelops.github.io/raddito-flow/guard/
 * Requires PHP: 7.4
 * Requires at least: 6.2
 * License: GPL-2.0-or-later
 */
defined('ABSPATH') || exit;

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
    private $size = 0;
    private $started;
    // A number stored under one of these names is a measurement or a setting, never a Media ID.
    const MEASURE = '/(?:^|[_-])(?:width|height|size|sizes|count|columns?|cols|gap|spacing|space|padding|margin|radius|opacity|duration|delay|speed|position|indent|rotate|angle|zoom|version|limit|quality|weight|offset|interval|timeout|timestamp|per_page|per_row)$/';
    // Stops "18px" or "1.8em" from being read as Media ID 18 or 1.
    const NOT_UNIT = '(?![0-9]|\.[0-9]|(?:px|r?em|%|v[hw]|vmin|vmax|pt|pc|cm|mm|ms|s|deg|fr|ch|ex)(?![a-z0-9]))';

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
        return is_ssl() && get_current_user_id() && current_user_can('manage_options') && current_user_can('upload_files');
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
        if (isset($this->rows[$id]) && $this->rows[$id]['state']==='candidate') {
            $this->rows[$id]['state']='protected';
            $this->rows[$id]['reason']=$reason;
        }
    }
    private static function norm($s) {
        $s=rawurldecode(html_entity_decode((string)$s, ENT_QUOTES|ENT_HTML5, 'UTF-8'));
        $s=str_ireplace(array('\\u002f','\\u002e','\\u002d','\\u005f','\\/'),array('/','.','-','_','/'),$s);
        $s=str_ireplace(array('\\u0022','\\u0027','\\u003a','\\u003d'),array('"',"'",':','='),$s);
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
            if (preg_match('/logo|favicon|site[-_ ]?icon|apple[-_ ]?touch|brand[-_ ]?mark|logotype|site[-_ ]?identity|app[-_ ]?icon/i',$n)) $this->keep($id,'Brand or site icon filename');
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
            if (preg_match('/logo|favicon|site[-_ ]?icon|brand[-_ ]?mark|app[-_ ]?icon/i',$a['post_title'].' '.$a['post_name'])) $this->keep($id,'Brand or icon name');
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
        $this->walk($wpdb->posts,'ID','post_type,post_content,post_excerpt,post_content_filtered,post_title,post_parent',function($r,$id){
            $type=$r['post_type'];unset($r['post_type']);
            $why=preg_match('/elementor|envato|template|kit|metform|jeg/i',$type)?'Saved template #'.$id:'Content #'.$id;
            $this->keep((int)$r['post_parent'],'Parent of another record');unset($r['post_parent']);
            if ($type==='attachment') unset($r['post_title']);
            foreach($r as $s)$this->inspect($s,$why);
        });
        $this->walk($wpdb->postmeta,'meta_id','post_id,meta_key,meta_value',function($r){
            $key=$r['meta_key'];$owner=(int)$r['post_id'];
            if(in_array($key,array('_wp_attachment_metadata','_wp_attached_file','_wp_attachment_backup_sizes',self::MARK,'_edit_lock','_edit_last','_wp_trash_meta_time','_wp_trash_meta_status'),true))return;
            if (preg_match('/_wp_attachment_(is_|context)|favicon|custom_logo|site_icon/i',$key)) $this->keep($owner,'Branding metadata');
            if ($key==='_elementor_data' && trim((string)$r['meta_value'])!=='') {
                if(strlen($r['meta_value'])>16777216) self::stop('Elementor content is too large to verify.');
                $elements=json_decode($r['meta_value'],true,512);
                if(!is_array($elements)) self::stop('An Elementor document could not be read. Check saved templates and revisions.');
                unset($elements);
            }
            if ($key==='_thumbnail_id')$reason='Featured image for #'.$owner;
            elseif(preg_match('/elementor|envato|template|kit|metform|jeg/i',$key))$reason='Builder or kit #'.$owner;
            else $reason='Post settings #'.$owner;
            $this->inspect($r['meta_value'],$reason,$key);
        });
        $this->walk($wpdb->options,'option_id','option_name,option_value',function($r){
            $key=$r['option_name'];
            if(preg_match('/^(_site_)?_?transient_|^(_site_transient_|close_comments_days_old$|thread_comments_depth$|cron$|rewrite_rules$|posts_per_page$|posts_per_rss$|start_of_week$|gmt_offset$|comment_max_links$|initial_db_version$|db_version$|users_can_register$|blog_public$|comments_per_page$|thumbnail_size_|medium_size_|large_size_)/',$key)) return;
            if(preg_match('/(?:envato|elementor|template_kit|favicon|site_icon|logo)/i',$key))$this->inspect($key,'Site or kit identifier');
            $this->inspect($r['option_value'],'Site settings, widget or kit',$key);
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
    public function handle($action,$request) {
        try{
            $this->started=microtime(true);
            if(!self::allowed())self::stop('Requires an HTTPS administrator connection.',403);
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

// Offers new versions through the normal WordPress update screens. WordPress decides when to check and install.
final class Raddito_Flow_Guard_Updates {
    const HOST = 'armandevelops.github.io';
    const BASE = 'https://armandevelops.github.io/raddito-flow/guard/';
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
        if(null===$body)return new WP_Error('flow_update','The Media Guard update could not be downloaded. Try again later.');
        if(!$item||($item->package??'')!==$package||!is_string($item->sha256??null)||!hash_equals($item->sha256,hash('sha256',$body))){
            return new WP_Error('flow_update','The Media Guard update did not match its checksum, so it was not installed.');
        }
        require_once ABSPATH.'wp-admin/includes/file.php';
        $tmp=wp_tempnam(self::SLUG.'.zip');
        if(!$tmp||file_put_contents($tmp,$body)!==strlen($body))return new WP_Error('flow_update','The Media Guard update could not be saved.');
        return $tmp;
    }
    // Fills the "View details" window.
    public static function details($result,$action,$args) {
        if($action!=='plugin_information'||($args->slug??'')!==self::SLUG)return $result;
        $m=self::manifest();
        if(!$m)return new WP_Error('flow_update','Update details are not available right now.');
        return (object)array('name'=>'Raddito Flow Media Guard','slug'=>self::SLUG,'version'=>$m['version'],'author'=>'<a href="https://github.com/armandevelops">Arman Ahmed</a>',
            'homepage'=>'https://github.com/armandevelops/raddito-flow','requires'=>$m['requires'],'requires_php'=>$m['requires_php'],'tested'=>$m['tested'],
            'download_link'=>$m['package'],'sections'=>array('changelog'=>'<p>'.nl2br(esc_html($m['changes'])).'</p>'));
    }
}
add_filter('update_plugins_'.Raddito_Flow_Guard_Updates::HOST,array('Raddito_Flow_Guard_Updates','check'),10,3);
add_filter('upgrader_pre_download',array('Raddito_Flow_Guard_Updates','download'),10,2);
add_filter('plugins_api',array('Raddito_Flow_Guard_Updates','details'),10,3);
add_action('rest_api_init',array('Raddito_Flow_Media_Guard_15','routes'));
add_action('untrashed_post',array('Raddito_Flow_Media_Guard_15','unmarked'));
