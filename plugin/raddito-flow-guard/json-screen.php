<?php
defined('ABSPATH') || exit;

// Raddito Flow → JSON sections: add the files once, pick one, copy the message for the AI app.
final class Raddito_Flow_Json_Screen {
    const SLUG = 'raddito-flow-json';

    public static function menu() {
        $hook=add_submenu_page(Raddito_Flow_Screen::SLUG,'JSON sections','JSON sections','manage_options',self::SLUG,array(__CLASS__,'page'));
        add_action('load-'.$hook,static function(){
            add_action('in_admin_header',static function(){remove_all_actions('admin_notices');remove_all_actions('all_admin_notices');},1000);
        });
    }
    // One file for each request. The browser sends it without the empty settings, which are most of a file.
    public static function add() {
        if(!Raddito_Flow_Media_Guard_15::allowed())wp_send_json_error('This needs an administrator login.',403);
        check_ajax_referer(self::SLUG);
        $get=static function($key){return isset($_POST[$key])&&is_string($_POST[$key])?wp_unslash($_POST[$key]):'';};
        try{
            wp_send_json_success(Raddito_Flow_Json::add(sanitize_file_name($get('name')),sanitize_title($get('type')),$get('json')));
        }catch(RuntimeException $ex){
            wp_send_json_error($ex->getMessage(),422);
        }
    }
    public static function remove() {
        if(!Raddito_Flow_Media_Guard_15::allowed())wp_die('This needs an administrator login.','',array('response'=>403));
        check_admin_referer(self::SLUG);
        Raddito_Flow_Json::remove(isset($_POST['id'])&&is_scalar($_POST['id'])?(int)$_POST['id']:0);
        wp_safe_redirect(admin_url('admin.php?page='.self::SLUG));
        exit;
    }
    // {page} stands for the page that is chosen on the screen.
    private static function prompt($x) {
        $type=str_replace('-',' ',$x['type']);
        $where=in_array($type,array('header','footer'),true)?'the '.$type.' of this site':'the '.$type.' section on the page "{page}"';
        return 'With Raddito Flow, use my JSON section "'.$x['name'].'" for '.$where.'. Read it with read_json_section and follow its steps: if the site already has a finished section with this layout, copy that one, otherwise build this layout. '
            .'Take only the layout from the JSON. Colors, fonts, buttons and spacing come from my site, and the text and images from my design. Tell me at the end what you reused and what is new.';
    }
    private static function type($type) {
        return ucfirst(str_replace('-',' ',$type));
    }
    public static function page() {
        $list=Raddito_Flow_Json::all();$groups=array();
        foreach($list as $x)$groups[$x['type']][]=$x;
        $pages=array_values(array_filter(get_pages(array('sort_column'=>'menu_order,post_title','post_status'=>'publish,draft,private')),static function($p){return (int)$p->ID!==(int)get_option('wp_page_for_privacy_policy');}));
        $home=get_option('show_on_front')==='page'?(int)get_option('page_on_front'):0;
        Raddito_Flow_AI_Screen::style();
        ?><style>
.rf-json .rf-drop{border:1.5px dashed #c9cede;border-radius:10px;padding:20px;text-align:center}.rf-json .rf-drop.over{border-color:#4f45f1;background:#f7f6ff}.rf-json .rf-drop p{margin-bottom:12px}.rf-json .rf-drop .rf-acts{justify-content:center}
.rf-json label{font-weight:600}.rf-json select,.rf-json input[type=search]{max-width:none;width:100%;min-height:40px;border:1px solid #d5d9e4;border-radius:8px;margin-top:6px;font-size:14px;font-weight:400}
.rf-json .rf-pick{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin-bottom:4px}.rf-json h3{margin:20px 0 6px}.rf-json td form{display:inline}.rf-json td:last-child{text-align:right;white-space:nowrap}.rf-json table .rf-btn{padding:8px 12px}.rf-json small{color:#5d6579}
.rf-json [hidden]{display:none!important}@media(max-width:600px){.rf-json .rf-pick{grid-template-columns:1fr}.rf-json td:last-child{white-space:normal}}
</style><div class="rf-ai rf-json"><h1>JSON sections</h1><p>Your favourite layouts as Elementor JSON files. Pick one, copy the message, and your AI app builds that layout with the colors, fonts and spacing of this site.</p>
<div class="rf-box"><h2>Add files</h2><div class="rf-drop" id="rf-drop"><p>Drop JSON files or your whole <b>json</b> folder here. A file with the same name is replaced.</p><div class="rf-acts"><button type="button" class="rf-btn<?php echo $list?'':' main'; ?>" id="rf-folder">Choose folder</button><button type="button" class="rf-btn" id="rf-files">Choose files</button></div></div>
<input type="file" id="rf-in-folder" webkitdirectory multiple hidden aria-label="JSON folder"><input type="file" id="rf-in-files" accept=".json,application/json" multiple hidden aria-label="JSON files">
<p class="rf-hint" id="rf-state" role="status" style="margin:12px 0 0">Only the layout is kept. Your AI app can also add a file by itself when it can read the folder on your computer.</p><ul id="rf-bad" hidden></ul></div><?php
        if($list){
            echo '<div class="rf-box"><h2>Copy the message</h2><div class="rf-pick"><label>JSON section<select id="rf-name">';
            foreach($groups as $type=>$items){
                echo '<optgroup label="'.esc_attr(self::type($type)).'">';
                foreach($items as $x)echo '<option value="'.esc_attr($x['name']).'" data-prompt="'.esc_attr(self::prompt($x)).'">'.esc_html($x['name']).'</option>';
                echo '</optgroup>';
            }
            echo '</select></label><label id="rf-where">Page<select id="rf-page">';
            foreach($pages as $p)echo '<option'.selected((int)$p->ID,$home,false).'>'.esc_html($p->post_title?:'Untitled').'</option>';
            if(!$pages)echo '<option>Home</option>';
            echo '</select></label></div><div class="rf-copy" style="margin-top:14px"><code id="rf-prompt"></code><button type="button" class="rf-btn main" id="rf-copy" data-copy="">Copy</button></div>';
            if(!Raddito_Flow_AI::on()||!Raddito_Flow_AI::connections())echo '<p class="rf-hint" style="margin:0">No AI app is connected yet. <a href="'.esc_url(admin_url('admin.php?page='.Raddito_Flow_AI_Screen::SLUG)).'">Connect one first</a>.</p>';
            echo '</div><div class="rf-box"><div class="rf-row"><div><h2>In the library: '.count($list).'</h2></div><input type="search" id="rf-find" placeholder="Search" aria-label="Search the JSON sections" style="flex:0 1 240px;margin:0"></div>';
            foreach($groups as $type=>$items){
                echo '<section><h3>'.esc_html(self::type($type)).'</h3><table><tbody>';
                foreach($items as $x){
                    echo '<tr data-find="'.esc_attr($x['name'].' '.str_replace('-',' ',$x['name'])).'"><td><b>'.esc_html($x['name']).'</b>'.($x['v4']?'<br><small>Made with Elementor V4, so parts of the layout can be missing</small>':'').'</td><td class="rf-wide"><small>'.(int)$x['elements'].' elements</small></td><td><button type="button" class="rf-btn" data-use="'.esc_attr($x['name']).'">Use this</button> ';
                    echo '<form method="post" action="'.esc_url(admin_url('admin-post.php')).'"><input type="hidden" name="action" value="'.esc_attr(self::SLUG).'"><input type="hidden" name="id" value="'.(int)$x['id'].'">';
                    wp_nonce_field(self::SLUG,'_wpnonce',false);
                    echo '<button class="rf-btn red" aria-label="Remove '.esc_attr($x['name']).'">Remove</button></form></td></tr>';
                }
                echo '</tbody></table></section>';
            }
            echo '<p id="rf-none" hidden>No JSON section has this name.</p></div>';
        }
        echo '</div>';
        Raddito_Flow_AI_Screen::copying();
        ?><script>(function(){
var ajax=<?php echo wp_json_encode(array('url'=>admin_url('admin-ajax.php'),'action'=>self::SLUG,'nonce'=>wp_create_nonce(self::SLUG)),JSON_HEX_TAG|JSON_HEX_AMP); ?>;
var $=function(id){return document.getElementById(id)},busy=false;
// Empty settings say nothing about a layout, and make a file up to twenty times larger.
var empty=function(v){if(v===''||v===null)return true;if(typeof v!=='object')return false;if(Array.isArray(v))return !v.length;var k=Object.keys(v).filter(function(k){return k!=='unit'&&k!=='isLinked'&&k!=='sizes'});return k.every(function(k){return v[k]===''||v[k]===null})};
// Emptied texts, icons and switches stay, or the defaults of the widget would come back.
var style=/^_|color|typography|shadow|_(?:widescreen|laptop|tablet_extra|tablet|mobile_extra|mobile)$|^(?:motion_fx|shape_|sticky|background|handle_)/;
var slim=function(e){if(!e||typeof e!=='object')return e;['htmlCache','editSettings','defaultEditSettings','interactions'].forEach(function(k){delete e[k]});
if(e.settings&&!Array.isArray(e.settings))Object.keys(e.settings).forEach(function(k){var v=e.settings[k];if(empty(v)&&(style.test(k)||v!==''&&!(v&&('library' in v||'url' in v))))delete e.settings[k]});if(Array.isArray(e.elements))e.elements=e.elements.map(slim);return e};
var send=function(f){return f.file.text().then(function(t){var j;try{j=JSON.parse(t)}catch(x){throw new Error('This is not a readable JSON file.')}
if(Array.isArray(j))j={content:j};var list=j&&(j.content||j.elements);if(!Array.isArray(list))throw new Error('This is not an Elementor JSON file.');
var b=new FormData();b.append('action',ajax.action);b.append('_ajax_nonce',ajax.nonce);b.append('name',f.file.name);b.append('type',f.type);b.append('json',JSON.stringify({content:list.map(slim)}));
return fetch(ajax.url,{method:'POST',credentials:'same-origin',body:b}).then(function(r){return r.json().catch(function(){throw new Error(r.status===413?'The server does not take a file of this size.':'The server gave no usable answer ('+r.status+').')})}).then(function(r){if(!r.success)throw new Error(r.data||'The site refused this file.')})})};
var run=async function(files){if(busy)return;files=files.filter(function(f){return /\.json$/i.test(f.file.name)});if(!files.length){$('rf-state').textContent='There is no JSON file in it.';return}
busy=true;var bad=[],done=0;$('rf-bad').hidden=true;
for(var i=0;i<files.length;i++){$('rf-state').textContent='Adding '+(i+1)+' of '+files.length+': '+files[i].file.name;try{await send(files[i]);done++}catch(x){bad.push(files[i].file.name+': '+x.message)}}
busy=false;if(!bad.length){location.reload();return}
$('rf-state').textContent=done+' added, '+bad.length+' not added. Reload the page to see the new ones.';$('rf-bad').hidden=false;$('rf-bad').textContent='';bad.forEach(function(t){var l=document.createElement('li');l.textContent=t;$('rf-bad').appendChild(l)})};
// The folder of a file says what type of section it is: section/services/carde-services.json.
var folder=function(path){var p=(path||'').split('/');return p.length>1?p[p.length-2]:''};
var picked=function(e){run([].slice.call(e.target.files).map(function(f){return {file:f,type:folder(f.webkitRelativePath)}}));e.target.value=''};
$('rf-folder').onclick=function(){$('rf-in-folder').click()};$('rf-files').onclick=function(){$('rf-in-files').click()};$('rf-in-folder').onchange=$('rf-in-files').onchange=picked;
var drop=$('rf-drop');['dragenter','dragover'].forEach(function(n){drop.addEventListener(n,function(e){e.preventDefault();drop.classList.add('over')})});drop.addEventListener('dragleave',function(){drop.classList.remove('over')});
var read=function(entry,path){return new Promise(function(ok){if(entry.isFile)return entry.file(function(f){ok([{file:f,type:folder(path+entry.name)}])},function(){ok([])});
var all=[],reader=entry.createReader(),more=function(){reader.readEntries(function(list){if(!list.length)return Promise.all(all).then(function(r){ok([].concat.apply([],r))});list.forEach(function(x){all.push(read(x,path+entry.name+'/'))});more()},function(){ok([])})};more()})};
drop.addEventListener('drop',function(e){e.preventDefault();drop.classList.remove('over');var items=[].slice.call(e.dataTransfer.items||[]).map(function(i){return i.webkitGetAsEntry&&i.webkitGetAsEntry()}).filter(Boolean);
if(items.length)Promise.all(items.map(function(x){return read(x,'')})).then(function(r){run([].concat.apply([],r))});else run([].slice.call(e.dataTransfer.files).map(function(f){return {file:f,type:''}}))});
if(!$('rf-name'))return;
var write=function(){var o=$('rf-name').selectedOptions[0],t=o.dataset.prompt;$('rf-where').hidden=t.indexOf('{page}')<0;t=t.replace('{page}',$('rf-page').value);$('rf-prompt').textContent=t;$('rf-copy').dataset.copy=t};
$('rf-name').onchange=$('rf-page').onchange=write;write();
document.querySelector('.rf-json').addEventListener('click',function(e){var b=e.target.closest('[data-use]');if(!b)return;$('rf-name').value=b.dataset.use;write();$('rf-copy').focus({preventScroll:true});$('rf-prompt').scrollIntoView({block:'center',behavior:'smooth'})});
$('rf-find').oninput=function(){var q=this.value.trim().toLowerCase(),n=0;document.querySelectorAll('.rf-json tr[data-find]').forEach(function(r){r.hidden=q!==''&&r.dataset.find.indexOf(q)<0;if(!r.hidden)n++});document.querySelectorAll('.rf-json section').forEach(function(s){s.hidden=!s.querySelector('tr:not([hidden])')});$('rf-none').hidden=n>0};
})()</script><?php
    }
}
add_action('admin_menu',array('Raddito_Flow_Json_Screen','menu'),11);
add_action('wp_ajax_'.Raddito_Flow_Json_Screen::SLUG,array('Raddito_Flow_Json_Screen','add'));
add_action('admin_post_'.Raddito_Flow_Json_Screen::SLUG,array('Raddito_Flow_Json_Screen','remove'));
