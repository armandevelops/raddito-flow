<?php
defined('ABSPATH') || exit;

// Raddito Flow → AI connection: the switch, the steps for each AI app, and the list of connected apps.
final class Raddito_Flow_AI_Screen {
    const SLUG = 'raddito-flow-ai';

    public static function menu() {
        $hook=add_submenu_page(Raddito_Flow_Screen::SLUG,'AI connection','AI connection','manage_options',self::SLUG,array(__CLASS__,'page'));
        // As on the main screen: notices and banners of other plugins stay on their own screens.
        add_action('load-'.$hook,static function(){
            add_action('in_admin_header',static function(){remove_all_actions('admin_notices');remove_all_actions('all_admin_notices');},1000);
        });
    }
    public static function save() {
        if(!Raddito_Flow_Media_Guard_15::allowed())wp_die('This needs an administrator login.','',array('response'=>403));
        check_admin_referer(self::SLUG);
        $do=isset($_POST['do'])&&is_string($_POST['do'])?sanitize_key($_POST['do']):'';
        $done='';
        if($do==='on'&&!Raddito_Flow_AI::blocked()){update_option(Raddito_Flow_AI::SWITCH,'1');$done='on';}
        // Switching off also ends every connection, so nothing comes back when it is switched on again.
        if($do==='off'){update_option(Raddito_Flow_AI::SWITCH,'0');delete_option(Raddito_Flow_AI::ALWAYS);Raddito_Flow_AI::disconnect_user(0);$done='off';}
        if($do==='disconnect'&&isset($_POST['key'])&&is_string($_POST['key'])&&Raddito_Flow_AI::disconnect(wp_unslash($_POST['key'])))$done='gone';
        if($do==='widen'&&isset($_POST['key'])&&is_string($_POST['key'])&&Raddito_Flow_AI::widen(wp_unslash($_POST['key'])))$done='wide';
        if($do==='always'&&Raddito_Flow_AI::on()){update_option(Raddito_Flow_AI::ALWAYS,'1');$done='always';}
        if($do==='ask'){delete_option(Raddito_Flow_AI::ALWAYS);$done='ask';}
        if($do==='later'&&isset($_POST['key'])&&is_string($_POST['key'])){
            Raddito_Flow_AI::widen(wp_unslash($_POST['key']),false);
            wp_safe_redirect(wp_get_referer()?:admin_url());
            exit;
        }
        wp_safe_redirect(admin_url('admin.php?page='.self::SLUG.($done?'&done='.$done:'')));
        exit;
    }
    private static function form($do,$label,$class='',$key='') {
        echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="'.esc_attr(self::SLUG).'"><input type="hidden" name="do" value="'.esc_attr($do).'">';
        if($key!=='')echo '<input type="hidden" name="key" value="'.esc_attr($key).'">';
        wp_nonce_field(self::SLUG,'_wpnonce',false);
        echo '<button class="rf-btn '.esc_attr($class).'">'.esc_html($label).'</button></form>';
    }
    private static function copy($text,$label) {
        echo '<div class="rf-copy"><code>'.esc_html($text).'</code><button type="button" class="rf-btn" data-copy="'.esc_attr($text).'" aria-label="'.esc_attr('Copy '.$label).'">Copy</button></div>';
    }
    private static function steps($steps) {
        echo '<ol>';
        foreach($steps as $step)echo '<li>'.wp_kses($step,array('b'=>array(),'code'=>array())).'</li>';
        echo '</ol>';
    }
    private static function apps() {
        $url=Raddito_Flow_AI::url();
        // OpenCode uses the name as a key, so it holds plain letters only. The folder belongs to it, or two sites of one domain would share a key.
        // It also stands before the name of every action, and AI apps allow 64 characters for both.
        $home=(string)preg_replace('~^https?://~','',home_url());
        $name='flow-'.(trim(preg_replace('/[^a-z0-9]+/','-',strtolower($home)),'-')?:'site');
        if(strlen($name)>40)$name=rtrim(substr($name,0,35),'-').'-'.substr(md5($home),0,4);
        $tabs=array('claude'=>'Claude Desktop','chatgpt'=>'ChatGPT','muse'=>'Muse','opencode'=>'OpenCode');
        echo '<div class="rf-tabs" role="tablist" aria-label="AI app">';
        foreach($tabs as $key=>$label)echo '<button type="button" role="tab" id="rf-tab-'.$key.'" aria-controls="rf-'.$key.'" aria-selected="'.($key==='claude'?'true':'false').'"'.($key==='claude'?'':' tabindex="-1"').'>'.esc_html($label).'</button>';
        echo '</div>';
        $open=static function($key){echo '<div class="rf-panel" role="tabpanel" id="rf-'.$key.'" aria-labelledby="rf-tab-'.$key.'"'.($key==='claude'?'':' hidden').'>';};
        $allow='This site opens in your browser. Choose <b>View and edit</b> or <b>View only</b>, then <b>Allow</b>.';

        $open('claude');
        self::copy($url,'address');
        self::steps(array('In Claude, open <b>Customize → Connectors</b> and choose <b>Add custom connector</b>.','Paste the address above and click <b>Add</b>. If Claude asks for an OAuth client, choose <b>Register automatically</b>.','Click <b>Connect</b>. '.$allow,'In a chat, turn the connector on under <b>+ → Connectors</b>.'));
        echo '<p class="rf-hint">It then works in Claude Desktop, on the web and on your phone. The Free plan allows one custom connector.</p></div>';

        $open('chatgpt');
        self::copy($url,'address');
        echo '<h3>On the web</h3>';
        self::steps(array('On chatgpt.com, open <b>Plugins</b>, click <b>+</b> and choose <b>Add custom MCP server</b>.','Enter a name, paste the address above as the Server URL and choose <b>OAuth</b>.','Accept the warning, choose <b>Create as a plugin</b> and install it. '.$allow,'Start a new chat and mention the plugin with <b>@</b>.'));
        echo '<h3>In the desktop app</h3>';
        self::steps(array('Open <b>Settings → MCP servers</b> and click <b>Add server</b>.','Enter a name, choose <b>Streamable HTTP</b> and paste the address above. Save, then click <b>Restart</b>.','Click <b>Authenticate</b> next to the server. '.$allow));
        echo '<p class="rf-hint">Your ChatGPT plan decides what works on the web. Some plans have no custom servers, and some can only read. If you see that, use the desktop app.</p></div>';

        $open('muse');
        self::copy($url,'address');
        self::steps(array('On muse.ai, open <b>Settings → Connectors</b> and choose <b>Add custom connector</b>.','Paste the address above and sign in. '.$allow));
        echo '<p>If you do not see that button, send Muse this message instead:</p>';
        self::copy('Create a custom connector named "'.$name.'". Transport: remote Streamable HTTP. URL: '.$url.' Auth: OAuth 2.0 authorization code with PKCE (S256) and dynamic client registration.','message for Muse');
        echo '<p class="rf-hint">Muse is not offered in every country, and the button can differ between accounts.</p></div>';

        $open('opencode');
        echo '<p>Run these two commands in a terminal:</p>';
        self::copy('opencode mcp add '.$name.' --url '.$url,'first command');
        self::copy('opencode mcp auth '.$name,'second command');
        self::steps(array('The second command opens your browser. '.$allow,'Check the result with <code>opencode mcp list</code>.'));
        echo '<p class="rf-hint">On OpenCode 2, add <code>--global</code> to the first command, so that the site is available in every folder.</p>';
        echo '</div>';
    }
    // Shared with the project steps, like style().
    public static function copying() {
        ?><script>document.querySelector('.rf-ai').addEventListener('click',function(e){var b=e.target.closest('[data-copy]');if(!b)return;
var done=function(ok){b.textContent=ok?'Copied':'Select it';setTimeout(function(){b.textContent='Copy'},1800)};
if(navigator.clipboard)navigator.clipboard.writeText(b.dataset.copy).then(function(){done(true)},function(){done(false)});else done(false)})</script><?php
    }
    public static function style() {
        ?><style>
.rf-ai{max-width:860px;margin:24px 20px 40px 0;font-size:14px;line-height:1.6;color:#171927}.rf-ai h1{font-size:24px;font-weight:650;margin:0 0 4px}.rf-ai h2{font-size:17px;margin:0 0 12px}.rf-ai h3{font-size:14px;margin:18px 0 4px}
.rf-ai p{font-size:14px;margin:0 0 12px}.rf-ai .rf-box{background:#fff;border:1px solid #e2e5ed;border-radius:12px;padding:22px;margin-top:18px}.rf-ai ol{margin:14px 0 14px 20px}.rf-ai li{margin-bottom:7px}
.rf-row{display:flex;gap:16px;align-items:center;justify-content:space-between;flex-wrap:wrap}.rf-row>div{flex:1;min-width:240px}.rf-row p:last-child{margin:0}
.rf-btn{display:inline-block;box-sizing:border-box;text-decoration:none;white-space:nowrap;font:600 13px/1.3 sans-serif;font-family:inherit;padding:11px 15px;border:1px solid #d5d9e4;border-radius:8px;background:#fff;color:#171927;cursor:pointer}.rf-btn:hover{background:#f6f7fb}.rf-btn.main{background:#4f45f1;border-color:#4f45f1;color:#fff}.rf-btn.main:hover{background:#4037d8}.rf-btn.red{color:#b32d40}
.rf-ai button:focus-visible,.rf-ai a:focus-visible,.rf-ai summary:focus-visible{outline:3px solid #a9a4ff;outline-offset:2px}.rf-copy{display:flex;gap:8px;align-items:stretch;margin:0 0 10px}.rf-copy code{flex:1;min-width:0;overflow-wrap:anywhere;background:#f3f4fb;border-radius:8px;padding:10px 12px;font-size:12.5px;line-height:1.5}.rf-copy .rf-btn{flex:none;min-width:72px}
.rf-tabs{display:flex;gap:4px;flex-wrap:wrap;border-bottom:1px solid #e2e5ed;margin-bottom:18px}.rf-tabs button{border:0;background:none;padding:10px 14px;font:550 14px/1.2 inherit;font-family:inherit;color:#5d6579;cursor:pointer;border-bottom:2px solid transparent;margin-bottom:-1px}.rf-tabs [aria-selected=true]{color:#4f45f1;border-color:#4f45f1}
.rf-ai .rf-hint{color:#5d6579;font-size:13px}.rf-note{background:#f1f0ff;border-radius:10px;padding:12px 15px;margin-top:16px}.rf-note.bad{background:#fff1f2;color:#8c2333}.rf-ai table{width:100%;border-collapse:collapse}.rf-ai th{text-align:left;font-weight:600;color:#5d6579;font-size:12.5px;padding:0 10px 8px 0}.rf-ai td{border-top:1px solid #eceef4;padding:11px 10px 11px 0;vertical-align:middle;overflow-wrap:anywhere}.rf-ai td:last-child{padding-right:0}.rf-ai td.rf-more{border-top:0;padding-top:0}
@media(max-width:600px){.rf-ai{margin-right:10px}.rf-ai .rf-box{padding:16px}.rf-ai .rf-wide{display:none}.rf-copy{flex-direction:column}}
.rf-steps details.rf-box{padding:0;margin-top:10px}.rf-steps details.now{border-color:#4f45f1}.rf-ai summary{display:flex;gap:12px;align-items:center;justify-content:space-between;cursor:pointer;padding:15px 20px;border-radius:12px;list-style:none}.rf-ai summary::-webkit-details-marker{display:none}.rf-state{color:#5d6579;font-size:13px;text-align:right}.rf-state.good{color:#14734a}.rf-state.bad{color:#b32d40}.rf-state.now{color:#4f45f1;font-weight:600}
.rf-steps .rf-box>:not(summary){margin-left:20px;margin-right:20px}.rf-steps .rf-box>:last-child{margin-bottom:20px}.rf-steps dl{display:grid;grid-template-columns:max-content 1fr;gap:6px 16px;margin-top:2px;margin-bottom:16px}.rf-steps dt{font-weight:600}.rf-steps dd{margin:0}.rf-steps ul{list-style:disc;padding-left:18px;margin-top:0;margin-bottom:14px}.rf-steps small{color:#5d6579;font-size:12.5px;overflow-wrap:anywhere}
.rf-acts{display:flex;gap:8px;flex-wrap:wrap}.rf-steps td .rf-acts{justify-content:flex-end}.rf-steps table{width:calc(100% - 40px);margin-bottom:16px}#design-check details{border-top:1px solid #eceef4}#design-check summary{padding:12px 0}#design-check{margin-bottom:16px}
@media(max-width:600px){.rf-steps dl{grid-template-columns:1fr;gap:2px}.rf-steps dd{margin-bottom:8px}.rf-steps td{display:block;border:0;padding:3px 0}.rf-steps tr{display:block;border-top:1px solid #eceef4;padding:10px 0}.rf-steps td .rf-acts{justify-content:flex-start}}
</style><?php
    }
    public static function prompt() {
        if(!Raddito_Flow_AI::on()||!Raddito_Flow_AI::connections()){
            echo '<div class="rf-note">No AI app is connected yet. You can follow the steps by hand, or <a href="'.esc_url(admin_url('admin.php?page='.self::SLUG)).'">connect an AI app</a>.</div>';
            return;
        }
        echo '<div class="rf-box"><h2>Tell your AI app</h2>';
        self::copy('Check my site with Raddito Flow and take me through the project step by step.','message for your AI app');
        echo '<p class="rf-hint" style="margin:0">It checks the whole site, says what is missing, and then goes through the steps with you.</p></div>';
    }
    // After an update, the question comes to the administrator, so that nobody has to look for it.
    public static function notice() {
        $screen=get_current_screen();
        if(!$screen||!in_array($screen->id,array('dashboard','plugins','update-core','update'),true)||!Raddito_Flow_Media_Guard_15::allowed()||!Raddito_Flow_AI::on()||Raddito_Flow_AI::blocked())return;
        foreach(Raddito_Flow_AI::connections() as $key=>$c){
            $more=Raddito_Flow_AI::lacks($c);
            if(!$more||!empty($c['later']))continue;
            echo '<div class="notice notice-info"><p><b>Raddito Flow: allow '.esc_html($c['app']).' to do more?</b><br>It could then also '.esc_html(implode(', and ',$more)).'. It cannot install anything else.</p><div style="display:flex;gap:8px;margin:0 0 10px">';
            foreach(array('widen'=>array('Allow these too','button-primary'),'always'=>array('Always allow, do not ask again',''),'later'=>array('Not now','')) as $do=>$b){
                echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="'.esc_attr(self::SLUG).'"><input type="hidden" name="do" value="'.esc_attr($do).'"><input type="hidden" name="key" value="'.esc_attr($key).'">';
                wp_nonce_field(self::SLUG,'_wpnonce',$do==='later');
                echo '<button class="button '.esc_attr($b[1]).'">'.esc_html($b[0]).'</button></form>';
            }
            echo '</div></div>';
        }
    }
    private static function ago($time) {
        return $time?human_time_diff($time).' ago':'Not used yet';
    }
    public static function page() {
        $on=Raddito_Flow_AI::on();$blocked=Raddito_Flow_AI::blocked();
        $done=isset($_GET['done'])&&is_string($_GET['done'])?$_GET['done']:'';
        $messages=array('on'=>'AI connection is on. Choose your AI app below.','off'=>'AI connection is off and every app is disconnected.','gone'=>'The app is disconnected.','wide'=>'Allowed. The app can now do everything that View and edit covers.','always'=>'Done. Raddito Flow does not ask for permission again on this site.','ask'=>'Raddito Flow asks again before an app gets something new.');
        self::style();
        ?><div class="rf-ai"><h1>AI connection</h1><p>Let an AI app build and change your Elementor pages. You approve each app, and you can disconnect it here at any time.</p><?php
        if(isset($messages[$done])&&($done!=='on'||$on))echo '<div class="rf-note" role="status">'.esc_html($messages[$done]).'</div>';
        echo '<div class="rf-box rf-row"><div><h2>'.($on?'AI connection is on':'AI connection is off').'</h2>';
        if($blocked)echo '<p>'.esc_html($blocked).'</p>';
        elseif($on)echo '<p class="rf-hint" id="rf-test" role="status">Checking whether AI apps can reach this site…</p>';
        else echo '<p>Turn it on to get the address and the steps for your app.</p>';
        echo '</div>';
        if($on)self::form('off','Turn off and disconnect all','red');
        elseif(!$blocked)self::form('on','Turn on','main');
        echo '</div>';
        if($on&&!$blocked){
            if(Raddito_Flow_AI::local())echo '<div class="rf-note">This site runs on your own computer. Only OpenCode and the ChatGPT desktop app can reach it. Claude, Muse and ChatGPT on the web need a site that is online.</div>';
            echo '<div class="rf-box"><h2>Connect an app</h2>';
            self::apps();
            echo '</div>';
        }
        if($on){
            echo '<div class="rf-box"><h2>Connected apps</h2>';
            $list=Raddito_Flow_AI::connections();
            if(!$list)echo '<p class="rf-hint">No app is connected yet.</p>';
            else{
                echo '<table><thead><tr><th>App</th><th>Access</th><th class="rf-wide">Approved by</th><th>Last used</th><th></th></tr></thead><tbody>';
                foreach($list as $key=>$c){
                    $user=get_userdata((int)$c['user']);
                    echo '<tr><td><b>'.esc_html($c['app']).'</b></td><td>'.($c['level']==='edit'?'View and edit':'View only').'</td><td class="rf-wide">'.esc_html($user?$user->display_name:'—').'</td><td>'.esc_html(self::ago((int)$c['used'])).'</td><td>';
                    self::form('disconnect','Disconnect','red',$key);
                    echo '</td></tr>';
                    if($more=Raddito_Flow_AI::lacks($c)){
                        echo '<tr><td colspan="5" class="rf-more"><div class="rf-row"><div><p>You approved this app before it could '.esc_html(implode(', and before it could ',$more)).'.</p></div>';
                        self::form('widen','Allow these too','main',$key);
                        echo '</div></td></tr>';
                    }
                }
                echo '</tbody></table>';
            }
            echo '</div>';
            $always=Raddito_Flow_AI::always();
            echo '<div class="rf-box rf-row"><div><h2>'.($always?'New permissions are allowed automatically':'Skip new permission questions').'</h2><p>'.($always?'Every app with View and edit also gets':'Click once, and every app with View and edit also gets').' what later versions of Raddito Flow add. Apps with View only stay as they are, and a new app still needs your approval. Before it deletes a page, an app still has to ask you in the chat.</p></div>';
            if($always)self::form('ask','Ask me again');
            else self::form('always','Always allow','main');
            echo '</div>';
            if($list)echo '<div class="rf-box rf-row"><div><h2>Project steps</h2><p>Let the AI app check the site and take you through the project: setup, header, footer, home page, inner pages, final check and export.</p></div><a class="rf-btn main" href="'.esc_url(admin_url('admin.php?page='.Raddito_Flow_Project_Screen::SLUG)).'">Open project steps</a></div>';
        }
        echo '<p class="rf-hint"><a href="'.esc_url(admin_url('admin.php?page='.Raddito_Flow_Storage::SLUG)).'">Storage and activity log settings</a> · '.(Raddito_Flow_Storage::log_limit()?'Showing up to 20 recent entries.':'Logging is paused.').'</p>';
        $log=Raddito_Flow_AI::history();
        if($log){
            echo '<div class="rf-box"><h2>Recent changes by AI</h2><table><tbody>';
            foreach(array_slice($log,0,20) as $row)echo '<tr><td>'.esc_html($row['what']).'</td><td class="rf-wide">'.esc_html($row['app']).'</td><td>'.esc_html(self::ago((int)$row['at'])).'</td></tr>';
            echo '</tbody></table><p class="rf-hint" style="margin-top:12px">To undo a change, ask the AI app to restore the earlier version, or open History in Elementor.</p></div>';
        }
        echo '<div class="rf-box"><h2>What an AI app can do</h2><p><b>View only:</b> read pages and blog posts (drafts too), templates, forms, menus, global styles and the image list.</p><p><b>View and edit:</b> also create and change pages, saved sections, forms, menus and the header and footer, publish them, move pages to Trash and restore them, write and publish blog posts with categories, tags and a featured image, change and design posts made with Raddito Flow in Elementor (including layout and title visibility), change global styles, the site title, tagline, homepage, logo and icon, add images, change their title and alt text, and move unused images to Trash. On a new site it can run step 1 of Site setup: Hello Elementor, Elementor, ElementsKit, Jeg Kit and MetForm from WordPress.org, starter content to Trash, unused themes deleted except one backup, Akismet and Hello Dolly deleted when not active, WordPress Importer deleted after you say yes, permalinks, timezone, search engine visibility, membership, new user role, start of the week, blog and feed settings and the basic Elementor settings. Every design change keeps an earlier version when the site keeps revisions.</p><p style="margin:0"><b>Never:</b> delete pages or images for good, install any other plugin or theme, change files or users, run code, or read form entries and passwords.</p></div></div>';
        if(!$on)return;
        self::copying();
        ?><script>(function(){
var root=document.querySelector('.rf-ai'),tabs=[].slice.call(root.querySelectorAll('[role=tab]'));
function show(tab,focus){tabs.forEach(function(t){var on=t===tab;t.setAttribute('aria-selected',on);t.tabIndex=on?0:-1;document.getElementById(t.getAttribute('aria-controls')).hidden=!on});if(focus)tab.focus()}
tabs.forEach(function(t,i){t.addEventListener('click',function(){show(t)});t.addEventListener('keydown',function(e){var d={ArrowRight:1,ArrowLeft:-1}[e.key];if(d){e.preventDefault();show(tabs[(i+d+tabs.length)%tabs.length],true)}})});
// Knocks without a login and with a made-up token, as an AI app would. A healthy site refuses both in its own words.
var test=document.getElementById('rf-test');if(!test)return;
// Some hosts block every address with .well-known in it, and AI apps read the sign-in details there.
function discover(){return fetch(<?php echo wp_json_encode(Raddito_Flow_AI::url('.well-known/openid-configuration'),JSON_HEX_TAG|JSON_HEX_AMP|JSON_UNESCAPED_SLASHES); ?>,{credentials:'omit',cache:'no-store'}).then(function(r){return r.json()}).then(function(j){if(!j.jwks_uri)throw 0;return 'The address works. AI apps can sign in.'}).catch(function(){return 'The host blocks the .well-known address, so AI apps cannot find the sign-in. Ask your host to allow it.'})}
fetch(<?php echo wp_json_encode(Raddito_Flow_AI::url(),JSON_HEX_TAG|JSON_HEX_AMP|JSON_UNESCAPED_SLASHES); ?>,{method:'POST',credentials:'omit',cache:'no-store',headers:{'Content-Type':'application/json',Authorization:'Bearer test'},body:'{}'}).then(function(r){return r.json().then(function(j){
if(r.status===401&&j.error==='invalid_token')return r.headers.get('WWW-Authenticate')?discover():'The server removes the WWW-Authenticate header, so AI apps cannot find the sign-in. Ask your host to let it through.';
if(r.status===401&&j.error==='unauthorized')return 'The server removes the sign-in header, so AI apps cannot stay connected. Ask your host to pass the Authorization header to PHP.';
return 'The address gives an unexpected answer ('+r.status+'). A security plugin or the host may block it.'})}).catch(function(){return 'The address does not answer correctly. A security plugin or the host may block it.'}).then(function(text){test.textContent=text});
})()</script><?php
    }
}
add_action('admin_menu',array('Raddito_Flow_AI_Screen','menu'));
add_action('admin_notices',array('Raddito_Flow_AI_Screen','notice'));
add_action('admin_post_'.Raddito_Flow_AI_Screen::SLUG,array('Raddito_Flow_AI_Screen','save'));
