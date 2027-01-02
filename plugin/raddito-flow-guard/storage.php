<?php
defined('ABSPATH') || exit;

// The AI can read totals. All settings and permanent actions stay in wp-admin.
final class Raddito_Flow_Storage {
    const SLUG='raddito-flow-storage';
    const KEEP=array(5,10,20);
    const LOG=array(0,10,20,60);
    const BATCH=50;
    // One ID per design, never a second copy of its contents.
    const UNDO='_rf_undo_revision';
    private static $pending=array();

    public static function log_limit() {
        $n=(int)get_option('rf_log_limit',60);
        return in_array($n,self::LOG,true)?$n:60;
    }
    private static function limit() {
        $n=(int)get_option('rf_revision_limit',0);
        return in_array($n,self::KEEP,true)?$n:0;
    }
    private static function design($post) {
        return $post&&!in_array($post->post_type,array('revision','attachment'),true)
            &&!in_array($post->post_status,array('trash','auto-draft'),true)
            &&(get_post_meta($post->ID,'_elementor_edit_mode',true)==='builder'
                ||get_post_meta($post->ID,'_elementor_template_type',true)==='kit'
                ||metadata_exists('post',$post->ID,'_elementor_data'));
    }
    // WordPress may write a new revision halfway through restoring an old one.
    // Wait until all restore hooks have copied the design. Keep core's own policy intact.
    public static function queue($revision) {
        if(!self::limit()||wp_is_post_autosave($revision))return;
        $blog=(int)get_current_blog_id();
        $id=(int)wp_is_post_revision($revision);
        if($id)self::$pending[$blog.':'.$id]=array('blog'=>$blog,'post'=>$id,'revision'=>(int)$revision);
    }
    public static function cancel($blog,$id) {
        unset(self::$pending[$blog.':'.$id]);
    }
    private static function context($blog) {
        global $wpdb;
        if((int)get_current_blog_id()!==$blog||$wpdb->prefix!==$wpdb->get_blog_prefix($blog))return false;
        if(!is_multisite())return true;
        $site=get_site($blog);
        if(!$site||$site->deleted||$site->archived||$site->spam)return false;
        $plugin=plugin_basename(__DIR__.'/raddito-flow-guard.php');
        return in_array($plugin,(array)get_option('active_plugins',array()),true)
            ||isset(get_network_option($site->network_id,'active_sitewide_plugins',array())[$plugin]);
    }
    public static function finish() {
        $pending=self::$pending;
        self::$pending=array();
        if(!$pending)return;
        $error=error_get_last();
        if($error&&in_array($error['type'],array(E_ERROR,E_PARSE,E_CORE_ERROR,E_COMPILE_ERROR,E_USER_ERROR),true))return;
        foreach($pending as $item){
            $blog=$item['blog'];$id=$item['post'];$revision=$item['revision'];
            $switch=$blog!==(int)get_current_blog_id();
            if($switch&&(!is_multisite()||!get_site($blog)))continue;
            try{
                if($switch)switch_to_blog($blog);
                if(!self::context($blog)||!self::limit())continue;
                Raddito_Flow_AI_Tools::locked($id,static function() use($blog,$id,$revision){
                    if(!self::context($blog)||(int)wp_is_post_revision($revision)!==$id||wp_is_post_autosave($revision))return;
                    $post=get_post($id);
                    if(!self::design($post)||!wp_revisions_enabled($post))return;
                    $plan=self::plan($id,self::limit());
                    // Leave another editor's newer save to its own request.
                    if($plan&&(int)$plan['protected'][0]===$revision)self::remove($id,$plan);
                });
            }catch(RuntimeException $e){
                // A busy design or missing permissions can wait for the next save.
                continue;
            }finally{
                if($switch)restore_current_blog();
            }
        }
    }
    // WordPress can also prune revisions during a save, before Flow runs its own cleanup.
    public static function protect_undo($rows,$id) {
        $undo=(int)get_post_meta($id,self::UNDO,true);
        if(!$undo||!self::context((int)get_current_blog_id()))return $rows;
        $keep=wp_revisions_to_keep(get_post($id));
        if($keep<1||count($rows)<=$keep)return $rows;
        // Excluding a revision already inside the retention window would inflate the limit.
        foreach(array_slice($rows,0,count($rows)-$keep,true) as $key=>$row){
            if((int)$row->ID===$undo)unset($rows[$key]);
        }
        return $rows;
    }
    // Count text and metadata once per revision. Never bring the design JSON into PHP.
    private static function bytes() {
        global $wpdb;
        return "OCTET_LENGTH(r.post_title)+OCTET_LENGTH(r.post_excerpt)+OCTET_LENGTH(r.post_content)
            +COALESCE((SELECT SUM(OCTET_LENGTH(m.meta_key)+OCTET_LENGTH(m.meta_value)) FROM {$wpdb->postmeta} m WHERE m.post_id=r.ID),0)";
    }
    private static function groups() {
        global $wpdb;
        $rows=$wpdb->get_results("SELECT r.post_parent AS id,COUNT(*) AS total,SUM(r.post_name LIKE '%-autosave-%') AS drafts,
            SUM(".self::bytes().") AS bytes FROM {$wpdb->posts} r JOIN {$wpdb->posts} p ON p.ID=r.post_parent
            WHERE r.post_type='revision' AND r.post_status='inherit' AND p.post_type NOT IN ('revision','attachment')
            AND p.post_status NOT IN ('trash','auto-draft') AND EXISTS (SELECT 1 FROM {$wpdb->postmeta} e WHERE e.post_id=p.ID
            AND (e.meta_key='_elementor_data' OR (e.meta_key='_elementor_edit_mode' AND e.meta_value='builder')
            OR (e.meta_key='_elementor_template_type' AND e.meta_value='kit')))
            GROUP BY r.post_parent ORDER BY bytes DESC,r.post_parent ASC",ARRAY_A);
        if($wpdb->last_error||!is_array($rows))throw new RuntimeException('Could not measure revisions. Try again later.');
        return $rows;
    }
    public static function report($rows=null) {
        if($rows===null)$rows=self::groups();
        $files=0;
        foreach(new DirectoryIterator(__DIR__) as $file)if($file->isFile()&&!$file->isLink())$files+=$file->getSize();
        return array('plugin_file_bytes'=>$files,'activity_log_bytes'=>strlen((string)get_option(Raddito_Flow_AI::LOG,'')),
            'activity_entries'=>count(Raddito_Flow_AI::history()),'activity_limit'=>self::log_limit(),
            'elementor_revision_bytes'=>(int)array_sum(array_column($rows,'bytes')),
            'revisions'=>(int)array_sum(array_column($rows,'total')),'included_autosaves'=>(int)array_sum(array_column($rows,'drafts')),
            'revision_limit'=>self::limit()?:'WordPress',
            'note'=>'Shared WordPress history, including manual edits. Text and metadata bytes exclude indexes and database overhead. Disk space freed may differ.');
    }
    private static function plan($id,$keep) {
        global $wpdb;
        if(!$id||!in_array($keep,self::KEEP,true)||!self::design(get_post($id))||!post_type_exists(get_post_type($id))||!current_user_can('edit_post',$id)||!current_user_can('delete_post',$id))
            throw new RuntimeException('Choose a design and a valid number of revisions to keep.');
        $where=$wpdb->prepare("r.post_parent=%d AND r.post_type='revision' AND r.post_status='inherit' AND r.post_name NOT LIKE %s",$id,'%-autosave-%');
        $protected=$wpdb->get_col("SELECT r.ID FROM {$wpdb->posts} r WHERE $where ORDER BY r.ID DESC LIMIT $keep");
        if($wpdb->last_error)throw new RuntimeException('Could not check the latest revisions. Try again later.');
        if(count($protected)<$keep)return array();
        $edge=(int)end($protected);
        $undo=(int)get_post_meta($id,self::UNDO,true);
        if($undo){
            $where.=$wpdb->prepare(' AND r.ID<>%d',$undo);
            $protected[]=$undo;
        }
        $rows=$wpdb->get_results("SELECT r.ID,r.post_date,".self::bytes()." AS bytes FROM {$wpdb->posts} r
            WHERE $where AND r.ID<$edge ORDER BY r.ID ASC LIMIT ".self::BATCH,ARRAY_A);
        if($wpdb->last_error)throw new RuntimeException('Could not check older revisions. Try again later.');
        if(!$rows)return array();
        return array('blog'=>(int)get_current_blog_id(),'protected'=>$protected,'rows'=>$rows,'bytes'=>(int)array_sum(array_column($rows,'bytes')));
    }
    private static function confirmation($id,$keep,$plan) {
        return self::SLUG.':'.$id.':'.$keep.':'.hash('sha256',wp_json_encode($plan));
    }
    private static function clean($id,$keep,$token) {
        return Raddito_Flow_AI_Tools::locked($id,static function() use($id,$keep,$token){
            $plan=self::plan($id,$keep);
            if(!$plan||!wp_verify_nonce($token,self::confirmation($id,$keep,$plan)))
                throw new RuntimeException('The preview changed or expired. Review it again before deleting anything.');
            $count=self::remove($id,$plan);
            if($count!==count($plan['rows']))throw new RuntimeException('Cleanup stopped after removing '.$count.' revisions. Review the remaining versions.');
            return $count;
        });
    }
    private static function remove($id,$plan) {
        $count=0;
        $protected=array_map('intval',$plan['protected']);
        foreach($plan['rows'] as $row){
            if(!self::context($plan['blog'])||in_array((int)$row['ID'],$protected,true))break;
            $r=wp_get_post_revision($row['ID']);
            // Permissions belong to the parent checked by plan(). Revisions are never standalone posts.
            if(!$r||(int)$r->post_parent!==$id||$r->post_status!=='inherit'||wp_is_post_autosave($r)||!current_user_can('delete_post',$id))break;
            if((int)get_post_meta($id,self::UNDO,true)===(int)$r->ID||!self::context($plan['blog']))break;
            $result=wp_delete_post_revision($r->ID);
            if(!$result||is_wp_error($result)||get_post($r->ID))break;
            ++$count;
        }
        return $count;
    }
    private static function choice($key,$allowed) {
        $value=$_POST[$key]??null;
        if(!is_string($value)||!in_array($value,array_map('strval',$allowed),true))throw new RuntimeException('Choose a value from the list.');
        return (int)$value;
    }
    private static function confirm() {
        if(($_POST['confirm']??'')!=='yes')throw new RuntimeException('Please confirm this action first.');
    }
    public static function save() {
        if(!Raddito_Flow_Media_Guard_15::allowed()||($_SERVER['REQUEST_METHOD']??'')!=='POST')wp_die('Administrator access required.','',array('response'=>403));
        check_admin_referer(self::SLUG.':'.get_current_blog_id());
        $do=$_POST['do']??'';
        $count=0;
        try{
            if($do==='limit'){
                $n=self::choice('keep',array_merge(array(0),self::KEEP));
                if($n)self::confirm();
                update_option('rf_revision_limit',$n,false);
                if(self::limit()!==$n)throw new RuntimeException('Could not save the revision limit.');
            }elseif($do==='log'){
                $n=self::choice('entries',self::LOG);
                $log=Raddito_Flow_AI::history();
                if($n&&count($log)>$n)self::confirm();
                update_option('rf_log_limit',$n,false);
                if(self::log_limit()!==$n)throw new RuntimeException('Could not save the log limit.');
                if($n&&count($log)>$n)update_option(Raddito_Flow_AI::LOG,wp_json_encode(array_slice($log,0,$n),JSON_UNESCAPED_SLASHES),false);
                if($n&&count(Raddito_Flow_AI::history())>$n)throw new RuntimeException('Limit saved. The existing log could not be shortened.');
            }elseif($do==='clear'){
                self::confirm();
                delete_option(Raddito_Flow_AI::LOG);
                if(Raddito_Flow_AI::history())throw new RuntimeException('Could not clear the log.');
            }elseif($do==='clean'){
                self::confirm();
                $id=isset($_POST['design'])&&is_string($_POST['design'])?absint($_POST['design']):0;
                $token=isset($_POST['preview'])&&is_string($_POST['preview'])?$_POST['preview']:'';
                $count=self::clean($id,self::choice('keep',self::KEEP),$token);
            }else throw new RuntimeException('Unknown storage action.');
        }catch(RuntimeException $e){
            wp_die(esc_html($e->getMessage()),'Storage',array('response'=>409,'back_link'=>true));
        }
        wp_safe_redirect(add_query_arg(array('done'=>$do,'removed'=>$count),self::url()));
        exit;
    }
    private static function url() {
        return admin_url('admin.php?page='.self::SLUG);
    }
    private static function form($do) {
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="'.self::SLUG.'"><input type="hidden" name="do" value="'.esc_attr($do).'">';
        echo '<input type="hidden" name="_wpnonce" value="'.esc_attr(wp_create_nonce(self::SLUG.':'.get_current_blog_id())).'">';
    }
    private static function select($name,$values,$current,$zero) {
        echo '<select name="'.esc_attr($name).'">';
        foreach($values as $n)echo '<option value="'.$n.'"'.selected($n,$current,false).'>'.esc_html($n?:$zero).'</option>';
        echo '</select>';
    }
    private static function size($bytes) {
        return $bytes<1024?$bytes.' B':size_format($bytes,2);
    }
    private static function preview($id,$keep) {
        $plan=self::plan($id,$keep);
        echo '<div class="rf-box"><h2>Cleanup preview · '.esc_html(get_the_title($id)).' (#'.$id.')</h2>';
        if(!$plan){echo '<p>No eligible revisions found. Nothing will be removed.</p></div>';return;}
        $n=count($plan['rows']);
        echo '<p>Keep the latest <b>'.$keep.'</b> regular revisions, the latest Flow Undo and all autosaves. Permanently remove the oldest <b>'.$n.'</b> eligible revisions (about <b>'.esc_html(self::size($plan['bytes'])).'</b> of data). This includes manual edits. Up to '.self::BATCH.' at a time.</p>';
        echo '<details><summary>Review revision IDs and dates</summary><ul>';
        foreach($plan['rows'] as $row)echo '<li>#'.(int)$row['ID'].' · '.esc_html($row['post_date']).' · '.esc_html(self::size((int)$row['bytes'])).'</li>';
        echo '</ul></details>';
        self::form('clean');
        echo '<input type="hidden" name="design" value="'.$id.'"><input type="hidden" name="keep" value="'.$keep.'"><input type="hidden" name="preview" value="'.esc_attr(wp_create_nonce(self::confirmation($id,$keep,$plan))).'">';
        echo '<p><label><input required type="checkbox" name="confirm" value="yes"> I have a backup and understand that these versions cannot be restored.</label></p><div class="rf-acts"><button class="rf-btn red">Delete '.$n.' revisions</button><a class="rf-btn" href="'.esc_url(self::url()).'">Cancel</a></div></form></div>';
    }
    public static function page() {
        if(!Raddito_Flow_Media_Guard_15::allowed())wp_die('Administrator access required.','',array('response'=>403));
        Raddito_Flow_AI_Screen::style();
        echo '<style>.rf-storage h2{overflow-wrap:anywhere}.rf-storage td b{white-space:nowrap}.rf-storage summary{color:#4338ca;text-decoration:underline}.rf-storage .rf-acts{align-items:center}
        @media(max-width:600px){.rf-storage .rf-designs thead{display:none}.rf-storage .rf-designs tr{display:flex;gap:4px 12px;flex-wrap:wrap;padding:12px 0;border-top:1px solid #eceef4}.rf-storage .rf-designs td{padding:0;border:none}.rf-storage .rf-designs td:first-child,.rf-storage .rf-designs td:last-child{width:100%}.rf-storage .rf-designs td:first-child{font-weight:600}.rf-storage .rf-designs td:nth-child(2):after{content:" versions"}}</style>';
        echo '<div class="rf-ai rf-storage"><h1>Storage</h1><p>Review usage and manage history for this site.</p>';
        $messages=array('limit'=>'Revision limit saved.','log'=>'Activity log setting saved.','clear'=>'Activity log cleared.','clean'=>'Revisions deleted: '.(int)($_GET['removed']??0).'.');
        $done=$_GET['done']??'';
        if(is_string($done)&&isset($messages[$done]))echo '<div class="rf-note" role="status">'.esc_html($messages[$done]).'</div>';
        try{
            if(isset($_GET['design']))self::preview((int)$_GET['design'],(int)($_GET['keep']??0));
            $rows=self::groups();
            $info=self::report($rows);
            echo '<div class="rf-box"><h2>Space used</h2><table><tbody>';
            foreach(array('Raddito Flow files'=>'plugin_file_bytes','Activity log · '.$info['activity_entries'].' entries'=>'activity_log_bytes',
                'Elementor history · '.$info['revisions'].' revisions including '.$info['included_autosaves'].' autosaves'=>'elementor_revision_bytes') as $label=>$key)
                echo '<tr><td>'.esc_html($label).'</td><td><b>'.esc_html(self::size($info[$key])).'</b></td></tr>';
            echo '</tbody></table><p class="rf-hint">'.esc_html($info['note']).'</p></div>';
            self::designs($rows);
        }catch(RuntimeException $e){echo '<div class="rf-note bad">'.esc_html($e->getMessage()).'</div>';}
        echo '<div class="rf-box"><h2>Revision limit</h2><p>WordPress keeps its current policy by default. A numeric limit lets Flow permanently remove up to 50 older versions after each new revision of an Elementor design, including manual edits and global styles. Stricter site limits and disabled revisions still apply.</p>';
        self::form('limit');
        echo '<p><label>Keep per design ';
        self::select('keep',array_merge(array(0),self::KEEP),self::limit(),'WordPress default');
        echo '</label></p><p><label><input type="checkbox" name="confirm" value="yes"> Allow automatic removal on future saves (required for a numeric limit).</label></p><button class="rf-btn">Save revision limit</button></form></div>';
        echo '<div class="rf-box"><h2>AI activity log</h2><p>Off pauses new entries. Existing entries stay until you clear the log or choose a smaller number. This setting does not affect Undo.</p>';
        self::form('log');
        echo '<p><label>Recent actions ';
        self::select('entries',self::LOG,self::log_limit(),'Off');
        echo '</label></p><p><label><input type="checkbox" name="confirm" value="yes"> Allow older entries to be removed if the new limit is smaller.</label></p><button class="rf-btn">Save log setting</button></form>';
        if(Raddito_Flow_AI::history()){
            self::form('clear');
            echo '<h3>Clear history</h3><p><label><input type="checkbox" required name="confirm" value="yes"> Permanently clear the activity log only.</label></p><button class="rf-btn red">Clear activity log</button></form>';
        }
        echo '</div></div>';
    }
    private static function designs($rows) {
        if(!$rows)return;
        $page=max(1,(int)($_GET['pg']??1));
        echo '<div class="rf-box"><h2>History by design</h2><p>Preview a one-time cleanup. Your current designs and autosaves stay in place.</p><table class="rf-designs"><thead><tr><th>Design</th><th>Versions</th><th>Size</th><th>Cleanup</th></tr></thead><tbody>';
        foreach(array_slice($rows,($page-1)*15,15) as $row){
            $id=(int)$row['id'];
            $count=(int)$row['total']-(int)$row['drafts'];
            echo '<tr><td>'.esc_html(get_the_title($id)).' (#'.$id.')</td><td>'.$count.'</td><td>'.esc_html(self::size((int)$row['bytes'])).'</td><td>';
            if($count>5&&post_type_exists(get_post_type($id))&&current_user_can('edit_post',$id)&&current_user_can('delete_post',$id)){
                echo '<form class="rf-acts" method="get" action="'.esc_url(admin_url('admin.php')).'"><input type="hidden" name="page" value="'.self::SLUG.'"><input type="hidden" name="design" value="'.$id.'"><label>Keep ';
                $options=array_filter(self::KEEP,static function($n) use($count){return $n<$count;});
                $default=self::limit()?:10;
                self::select('keep',$options,in_array($default,$options,true)?$default:max($options),'');
                echo '</label><button class="rf-btn">Preview</button></form>';
            }else echo '—';
            echo '</td></tr>';
        }
        echo '</tbody></table><p class="rf-hint">Versions exclude autosaves. Size includes them.</p><div class="rf-acts">';
        if($page>1)echo '<a href="'.esc_url(add_query_arg('pg',$page-1,self::url())).'">Previous</a>';
        if($page*15<count($rows))echo '<a href="'.esc_url(add_query_arg('pg',$page+1,self::url())).'">Next</a>';
        echo '</div></div>';
    }
    public static function menu() {
        add_submenu_page(Raddito_Flow_Screen::SLUG,'Storage','Storage','manage_options',self::SLUG,array(__CLASS__,'page'));
    }
}
add_action('admin_menu',array('Raddito_Flow_Storage','menu'));
add_action('admin_post_'.Raddito_Flow_Storage::SLUG,array('Raddito_Flow_Storage','save'));
add_action('_wp_put_post_revision',array('Raddito_Flow_Storage','queue'),100);
add_filter('wp_save_post_revision_revisions_before_deletion',array('Raddito_Flow_Storage','protect_undo'),90,2);
add_action('shutdown',array('Raddito_Flow_Storage','finish'),20);
