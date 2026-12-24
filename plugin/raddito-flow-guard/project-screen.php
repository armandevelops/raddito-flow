<?php
defined('ABSPATH') || exit;

// Raddito Flow → Project steps: where the project stands, who does the next step, and a button to the right place.
final class Raddito_Flow_Project_Screen {
    const SLUG = 'raddito-flow-steps';
    const WHO = array(
        'setup'=>array('Plugin'=>'Starter content, theme, plugins, settings, and the check.','AI or plugin'=>'Colors, fonts, pages and menus from your design.','You'=>'Give the Figma link and approve each change.'),
        'header'=>array('AI or you'=>'The AI asks you first: should it build this part, or guide you while you build it?'),
        'footer'=>array('AI or you'=>'The AI asks you first: should it build this part, or guide you while you build it?'),
        'home'=>array('AI or you'=>'The AI asks you first: should it build this part, or guide you while you build it?'),
        'inner'=>array('AI or you'=>'One page at a time. You can switch between building and guiding at any page.'),
        'check'=>array('Plugin'=>'Finds wrong spacing, colors, links and headings, and missing alt text.','AI'=>'Fixes what the plugin found.','You'=>'Look at every page on a computer, a tablet and a phone, and send each form once.'),
        'export'=>array('Plugin'=>'Finds unused images. Copies the templates and sets type, order, screenshots and image sources.','You'=>'Take the screenshots, check image licenses and source links, export the ZIP and import it on a clean site.'),
        'delivery'=>array('AI'=>'Writes the title, description, tags and buyer guide.','You'=>'Make the thumbnail, set the price and submit.')
    );

    public static function menu() {
        $hook=add_submenu_page(Raddito_Flow_Screen::SLUG,'Project steps','Project steps','manage_options',self::SLUG,array(__CLASS__,'page'));
        add_action('load-'.$hook,static function(){
            add_action('in_admin_header',static function(){remove_all_actions('admin_notices');remove_all_actions('all_admin_notices');},1000);
        });
    }
    public static function save() {
        if(!Raddito_Flow_Media_Guard_15::allowed())wp_die('This needs an administrator login.','',array('response'=>403));
        check_admin_referer(self::SLUG);
        $get=static function($key){return isset($_POST[$key])&&is_string($_POST[$key])?sanitize_key($_POST[$key]):'';};
        $note='';
        if($get('answer')==='again')Raddito_Flow_Project::forget();
        else $note=Raddito_Flow_Project::answer($get('part'),$get('answer'),(int)$get('design'));
        if($note!=='')set_transient('rf_project_note_'.get_current_user_id(),$note,60);
        wp_safe_redirect(admin_url('admin.php?page='.self::SLUG));
        exit;
    }
    private static function form($part,$answer,$label,$class='',$design=0) {
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="'.esc_attr(self::SLUG).'"><input type="hidden" name="part" value="'.esc_attr($part).'"><input type="hidden" name="answer" value="'.esc_attr($answer).'">';
        if($design)echo '<input type="hidden" name="design" value="'.(int)$design.'">';
        wp_nonce_field(self::SLUG,'_wpnonce',false);
        echo '<button class="rf-btn '.esc_attr($class).'">'.esc_html($label).'</button></form>';
    }
    private static function go($url,$label,$class='') {
        echo '<a class="rf-btn '.esc_attr($class).'" href="'.esc_url($url).'">'.esc_html($label).'</a>';
    }
    private static function open($page) {
        return admin_url('admin.php?page='.Raddito_Flow_Screen::SLUG.'&open='.$page);
    }
    private static function edit($design) {
        self::go(admin_url('post.php?post='.(int)$design['id'].'&action=elementor'),'Edit in Elementor');
    }
    private static function found($list) {
        echo '<ul>';
        foreach($list as $x){
            echo '<li>'.esc_html($x['what'].($x['count']>1?' ('.$x['count'].')':'')).'<br><small>'.esc_html(implode(', ',$x['where']).($x['count']>count($x['where'])?' and '.($x['count']-count($x['where'])).' more':'')).'</small></li>';
        }
        echo '</ul>';
    }
    private static function report() {
        $all=Raddito_Flow_Design_Check::site();
        echo '<div id="design-check">';
        if(!$all['designs'])echo '<p>There is no published design to check yet.</p>';
        foreach($all['designs'] as $d){
            $fix=count($d['fix']);$look=count($d['look']);
            $text=!empty($d['empty'])?'Empty':($fix?$fix.' to fix':'').($fix&&$look?', ':'').($look?$look.' to look at':'');
            echo '<details><summary><b>'.esc_html($d['title']?:'Untitled').'</b><span class="rf-state'.($fix||!empty($d['empty'])?' bad':'').'">'.esc_html($text?:'All good').'</span></summary>';
            if($fix){echo '<h3>To fix</h3>';self::found($d['fix']);}
            if($look){echo '<h3>To look at</h3>';self::found($d['look']);}
            if(empty($d['empty'])&&!$fix&&!$look)echo '<p>Nothing found.</p>';
            echo '</details>';
        }
        echo '<p class="rf-hint">The check reads the saved designs. It cannot see how a page looks, so open every page on a computer, a tablet and a phone too.</p></div>';
    }
    private static function body($part,$p,$now,$missing,$look,$checked) {
        echo '<dl>';
        foreach(self::WHO[$part] as $who=>$what)echo '<dt>'.esc_html($who).'</dt><dd>'.esc_html($what).'</dd>';
        echo '</dl>';
        if($part==='setup'){
            if($missing){
                echo '<ul>';
                foreach(array_slice($missing,0,8) as $m)echo '<li>'.esc_html($m['what']).'<br><small>'.esc_html($m['detail']).'</small></li>';
                echo '</ul>';
                if(count($missing)>8)echo '<p class="rf-hint">'.(count($missing)-8).' more in the setup check.</p>';
            }
            echo '<div class="rf-acts">';
            self::go(self::open('setup'),'Open Site setup',$missing?'main':'');
            if($now==='setup')self::form('setup','skip','Start the design anyway');
            echo '</div>';
            return;
        }
        if($part==='inner'){
            if(!$p['pages'])echo '<p>There are no inner pages yet. Make them in Site setup → 3 Pages.</p>';
            else{
                echo '<table><tbody>';
                foreach($p['pages'] as $d){
                    echo '<tr><td><b>'.esc_html($d['title']?:'Untitled').'</b></td><td>'.($d['finished']?'Finished':($d['elements']?'Has a design':'Empty')).'</td><td><div class="rf-acts">';
                    self::edit($d);
                    if($d['finished'])self::form('inner','reopen','Work on it again','',$d['id']);
                    elseif($d['elements']&&$now==='inner')self::form('inner','finished','Finished','',$d['id']);
                    echo '</div></td></tr>';
                }
                echo '</tbody></table>';
            }
        }
        if($part==='check'&&$checked)self::report();
        echo '<div class="rf-acts">';
        if(!empty($p['design']))self::edit($p['design']);
        elseif(in_array($part,array('header','footer','home'),true)&&$p['state']==='open')self::go(self::open('setup'),$part==='home'?'Choose the homepage in Site setup':'Make the template in Site setup');
        if($part==='check')self::go(admin_url('admin.php?page='.self::SLUG.'&check=1#design-check'),$checked?'Check again':'Check the designs',$now==='check'&&!$checked?'main':'');
        if($part==='export'){
            self::go(self::open('cleanup'),'Open Media cleanup');
            self::go(self::open('kit'),'Open Template export',$now==='export'?'main':'');
        }
        if($p['state']!=='open')self::form($part,'reopen','Work on it again');
        elseif($part===$now){
            if($part!=='inner')self::form($part,'finished',$part==='delivery'?'Submitted':'Finished');
            self::form($part,'skip',$part==='export'?'Not a template kit':'Leave out');
        }
        echo '</div>';
    }
    public static function page() {
        list($now,$missing,$look,$parts,$skipped)=Raddito_Flow_Project::rows();
        $checked=isset($_GET['check'])&&class_exists('\Elementor\Plugin');
        $key='rf_project_note_'.get_current_user_id();$note=get_transient($key);
        Raddito_Flow_AI_Screen::style();
        echo '<div class="rf-ai"><h1>Project steps</h1><p>The way from the empty site to the finished kit, and who does each step. Your AI app reads the same list, so it knows where you are.</p>';
        if(is_string($note)&&$note!==''){delete_transient($key);echo '<div class="rf-note bad" role="alert">'.esc_html($note).'</div>';}
        Raddito_Flow_AI_Screen::prompt();
        echo '<div class="rf-steps">';
        $n=0;
        foreach(Raddito_Flow_Project::PARTS as $part=>$name){
            $n++;$p=$parts[$part]??array('state'=>'open','who'=>null);
            if($part==='setup')$text=$missing?count($missing).(count($missing)===1?' thing':' things').' to fix'.($skipped?', left for later':''):'Complete';
            elseif($p['state']!=='open')$text=$p['state']==='done'?'Finished':'Left out';
            else{
                $text=$part!==$now?'Later':(array('ai'=>'Now: the AI builds it','guide'=>'Now: you build it, the AI guides')[(string)$p['who']]??'Next');
                if($part==='inner'&&$p['pages']&&$part===$now)$text.=', '.count(array_filter(array_column($p['pages'],'finished'))).' of '.count($p['pages']).' finished';
            }
            $good=$part==='setup'?!$missing:$p['state']==='done';
            $open=$part===$now||$part==='check'&&$checked;
            echo '<details class="rf-box'.($part===$now?' now':'').'"'.($open?' open':'').'><summary><b>'.$n.'. '.esc_html($name).'</b><span class="rf-state'.($good?' good':($part===$now?' now':'')).'">'.esc_html($text).'</span></summary>';
            self::body($part,$p,$now,$missing,$look,$checked);
            echo '</details>';
        }
        echo '</div>';
        if(Raddito_Flow_Project::started()){
            echo '<div class="rf-row" style="margin-top:18px"><div><p class="rf-hint">Starting again clears the answers on this list only. Pages and templates stay as they are.</p></div>';
            self::form('','again','Start the list again');
            echo '</div>';
        }
        echo '</div>';
        Raddito_Flow_AI_Screen::copying();
    }
}
add_action('admin_menu',array('Raddito_Flow_Project_Screen','menu'));
add_action('admin_post_'.Raddito_Flow_Project_Screen::SLUG,array('Raddito_Flow_Project_Screen','save'));
