<?php
defined('ABSPATH') || exit;

// Lets an AI app work on this site over MCP. Off until an administrator turns it on.
// This file holds the sign-in (OAuth 2.1 with PKCE) and the MCP endpoint. The actions themselves are in ai-tools.php.
final class Raddito_Flow_AI {
    const SWITCH = 'raddito_flow_ai';
    // Set by an administrator: apps with View and edit also get what later versions add.
    const ALWAYS = 'raddito_flow_ai_always';
    // What came after the first version. A new entry here also needs its line in lacks().
    const POWERS = array('site'=>1,'setup'=>1,'themes'=>1,'pages'=>1,'images'=>1,'basics'=>1,'posts'=>1,'importer'=>1);
    const CONNECTION = 'rf_ai_conn_';
    const CODE = 'rf_ai_code_';
    const UPLOAD = 'rf_ai_up_';
    const LOG = 'rf_ai_log';
    const CONSENT = 'raddito_flow_ai_consent';
    const HOUR = 3600;
    // A connection that is not used for this long has to be approved again.
    const IDLE = 5184000;
    const MODERN = '2026-07-28';
    const LEGACY = array('2025-11-25','2025-06-18','2025-03-26');
    // Where each AI app returns after sign-in. Any other address gets a warning on the approval screen.
    const APPS = array('claude.ai'=>'Claude','claude.com'=>'Claude','chatgpt.com'=>'ChatGPT','muse.ai'=>'Muse','meta.ai'=>'Muse');

    // ---- Switch and addresses ----

    public static function on() {
        return get_option(self::SWITCH)==='1';
    }
    public static function always() {
        return self::on()&&get_option(self::ALWAYS)==='1';
    }
    // Why this site cannot be connected yet. '' means that it can.
    public static function blocked() {
        if(!get_option('permalink_structure'))return 'Choose any structure except Plain in Settings → Permalinks first.';
        if(!self::secure())return 'This site must open with https:// first, so that the sign-in stays private.';
        return '';
    }
    private static function secure() {
        return wp_parse_url(self::url(),PHP_URL_SCHEME)==='https'||self::local();
    }
    public static function local() {
        return self::loopback((string)wp_parse_url(home_url(),PHP_URL_HOST));
    }
    private static function loopback($host) {
        return in_array(strtolower($host),array('localhost','127.0.0.1','[::1]'),true);
    }
    public static function url($path='mcp') {
        return rest_url(Raddito_Flow_Media_Guard_15::API.'/ai'.($path===''?'':'/'.$path));
    }
    private static function resource() {
        return array('resource'=>self::url(),'authorization_servers'=>array(self::url('')),'scopes_supported'=>array('read','edit'),
            'bearer_methods_supported'=>array('header'),'resource_name'=>html_entity_decode(get_bloginfo('name'),ENT_QUOTES,'UTF-8').' (Raddito Flow)');
    }
    private static function server() {
        return array('issuer'=>self::url(''),'authorization_endpoint'=>self::url('authorize'),'token_endpoint'=>self::url('token'),
            'registration_endpoint'=>self::url('register'),'revocation_endpoint'=>self::url('revoke'),'scopes_supported'=>array('read','edit'),
            'response_types_supported'=>array('code'),'response_modes_supported'=>array('query'),'grant_types_supported'=>array('authorization_code','refresh_token'),
            'token_endpoint_auth_methods_supported'=>array('none'),'revocation_endpoint_auth_methods_supported'=>array('none'),
            'code_challenge_methods_supported'=>array('S256'),'authorization_response_iss_parameter_supported'=>true);
    }

    // When WordPress sits in a subfolder, the root addresses below never reach it. Apps then read this answer under
    // the plugin's own path, and refuse it without these OpenID fields. No ID tokens are issued, so the key list is empty.
    private static function openid() {
        return self::server()+array('jwks_uri'=>self::url('jwks'),'subject_types_supported'=>array('public'),'id_token_signing_alg_values_supported'=>array('RS256'));
    }

    // ---- Routes ----

    public static function routes() {
        if(!self::on()||self::blocked())return;
        $routes=array(
            'mcp'=>array('GET, POST, DELETE','mcp'),'register'=>array('POST','register'),'authorize'=>array('GET','authorize'),
            'token'=>array('POST','token'),'revoke'=>array('POST','revoke'),'upload'=>array('POST','upload'),'resource'=>array('GET','metadata'),'jwks'=>array('GET','metadata'),
            '\.well-known/(?:oauth-authorization-server|openid-configuration)'=>array('GET','metadata')
        );
        foreach($routes as $path=>$route){
            // These addresses are open on purpose. Each one checks its own token, code or signed client.
            register_rest_route(Raddito_Flow_Media_Guard_15::API,'/ai/'.$path,array(
                'methods'=>$route[0],'permission_callback'=>'__return_true','show_in_index'=>false,'callback'=>array(__CLASS__,$route[1])
            ));
        }
    }
    private static function path($url) {
        return rtrim((string)wp_parse_url($url,PHP_URL_PATH),'/');
    }
    // The discovery addresses from RFC 8414 and RFC 9728 sit at the root of the domain, outside the REST API.
    // Only those that end in this plugin's own path are answered, so another plugin's sign-in is left alone.
    public static function discovery() {
        $path=self::path((string)($_SERVER['REQUEST_URI']??''));
        if(strpos($path,'/.well-known/')!==0||!self::on()||self::blocked())return;
        $answers=array(
            '/.well-known/oauth-protected-resource'.self::path(self::url())=>self::resource(),
            '/.well-known/oauth-authorization-server'.self::path(self::url(''))=>self::server(),
            '/.well-known/openid-configuration'.self::path(self::url(''))=>self::openid()
        );
        if(!isset($answers[$path]))return;
        nocache_headers();
        header('Access-Control-Allow-Origin: *');
        wp_send_json($answers[$path],200,JSON_UNESCAPED_SLASHES);
    }
    public static function metadata($request) {
        $route=basename($request->get_route());
        if($route==='resource')return self::reply(self::resource());
        if($route==='jwks')return self::reply(array('keys'=>array()));
        return self::reply($route==='openid-configuration'?self::openid():self::server());
    }
    // Some security plugins close the REST API to visitors. An AI app has no WordPress login, so this
    // plugin's own AI addresses stay open for it. They accept nothing without their own token.
    public static function open($result) {
        $route=isset($GLOBALS['wp'])?(string)($GLOBALS['wp']->query_vars['rest_route']??''):'';
        return strpos($route,'/'.Raddito_Flow_Media_Guard_15::API.'/ai/')===0&&self::on()?true:$result;
    }
    private static function reply($body,$status=200,$headers=array()) {
        $response=new WP_REST_Response($body,$status);
        $response->header('Cache-Control','no-store');
        foreach($headers as $name=>$value)$response->header($name,$value);
        return $response;
    }
    private static function refuse($error,$text,$status=400) {
        return self::reply(array('error'=>$error,'error_description'=>$text),$status);
    }

    // ---- Storage ----
    // Codes and connections are read and written directly, because a cached copy could bring a used code
    // or a removed connection back. Values are JSON, and secrets are kept as hashes only.

    private static function encode($record) {
        return wp_json_encode($record,JSON_UNESCAPED_SLASHES);
    }
    private static function read($name) {
        global $wpdb;
        $raw=$wpdb->get_var($wpdb->prepare("SELECT option_value FROM {$wpdb->options} WHERE option_name=%s",$name));
        $record=is_string($raw)?json_decode($raw,true):null;
        return is_array($record)?array($record,$raw):null;
    }
    private static function add($name,$record) {
        global $wpdb;
        return 1===$wpdb->insert($wpdb->options,array('option_name'=>$name,'option_value'=>self::encode($record),'autoload'=>'no'));
    }
    // Writes only if nothing else changed the record since it was read. A removed record therefore stays removed.
    private static function swap($name,$raw,$record) {
        global $wpdb;
        return 1===$wpdb->query($wpdb->prepare("UPDATE {$wpdb->options} SET option_value=%s WHERE option_name=%s AND option_value=%s",self::encode($record),$name,$raw));
    }
    private static function drop($name) {
        global $wpdb;
        return 1===$wpdb->delete($wpdb->options,array('option_name'=>$name));
    }
    private static function all($prefix) {
        global $wpdb;
        $list=array();
        foreach((array)$wpdb->get_results($wpdb->prepare("SELECT option_name,option_value FROM {$wpdb->options} WHERE option_name LIKE %s ORDER BY option_id DESC",$wpdb->esc_like($prefix).'%'),ARRAY_A) as $row){
            $record=json_decode($row['option_value'],true);
            if(is_array($record))$list[$row['option_name']]=$record;
        }
        return $list;
    }
    private static function sweep() {
        foreach(array(self::CODE,self::CONNECTION,self::UPLOAD) as $prefix){
            foreach(self::all($prefix) as $name=>$record)if($record['until']<time())self::drop($name);
        }
    }
    private static function secret($bytes=32) {
        return rtrim(strtr(base64_encode(random_bytes($bytes)),'+/','-_'),'=');
    }

    // ---- Connections, for the settings screen ----

    public static function connections() {
        $list=array();
        foreach(self::all(self::CONNECTION) as $name=>$record){
            if($record['until']>=time())$list[substr($name,strlen(self::CONNECTION))]=$record;
        }
        return $list;
    }
    public static function disconnect($key) {
        return preg_match('/^[a-f0-9]{16}$/D',$key)&&self::drop(self::CONNECTION.$key);
    }
    // What an older approval does not cover yet. Version 2.2.4 added the site itself, version 2.6.0 the basic setup, version 2.6.1 the extra themes, version 2.6.2 deleting pages, version 2.8.0 images that are already there and the rest of the basics, version 2.9.0 blog posts, version 2.9.1 deleting WordPress Importer.
    public static function lacks($record) {
        if(($record['level']??'')!=='edit'||self::always())return array();
        return array_merge(empty($record['site'])?array('change menus, the header and footer, and the site title, tagline, homepage and icon'):array(),
            empty($record['setup'])?array('install and activate Hello Elementor, Elementor, ElementsKit, Jeg Kit and MetForm, move the starter content of WordPress to Trash, and set permalinks, timezone, search engine visibility and the basic Elementor settings'):array(),
            empty($record['themes'])?array('delete unused themes, so that the active theme and one backup are left'):array(),
            empty($record['pages'])?array('move pages to Trash after you say yes, and restore them'):array(),
            empty($record['images'])?array('change the title and alt text of images, move unused images to Trash and restore them'):array(),
            empty($record['basics'])?array('delete Akismet and Hello Dolly when they are not active, install a backup theme, set the site logo, and set membership, new user role, start of the week, blog and feed settings'):array(),
            empty($record['posts'])?array('write and publish blog posts with categories, tags and a featured image, and change the posts that it wrote'):array(),
            empty($record['importer'])?array('switch off and delete the plugin WordPress Importer after you say yes'):array());
    }
    // An administrator adds the rest with one click, or says not now, which only ends the notice.
    public static function widen($key,$allow=true) {
        if(!preg_match('/^[a-f0-9]{16}$/D',$key))return false;
        for($try=0;$try<4;$try++){
            $found=self::read(self::CONNECTION.$key);
            if(!$found||$found[0]['level']!=='edit')return false;
            if(self::swap(self::CONNECTION.$key,$found[1],($allow?self::POWERS:array('later'=>1))+$found[0]))return true;
        }
        return false;
    }
    public static function disconnect_user($user) {
        foreach(array(self::CODE,self::CONNECTION,self::UPLOAD) as $prefix){
            foreach(self::all($prefix) as $name=>$record)if(!$user||(int)$record['user']===(int)$user)self::drop($name);
        }
    }
    // A new password means that old access should end, for AI apps as well.
    public static function password($user,$old) {
        $now=get_userdata($user);
        if($now&&$old&&$now->user_pass!==$old->user_pass)self::disconnect_user($user);
    }
    public static function log($connection,$what,$status) {
        $list=json_decode((string)get_option(self::LOG,''),true);
        $list=is_array($list)?$list:array();
        array_unshift($list,array('at'=>time(),'app'=>$connection['app'],'what'=>$what,'ok'=>$status));
        update_option(self::LOG,self::encode(array_slice($list,0,60)),false);
    }
    public static function history() {
        $list=json_decode((string)get_option(self::LOG,''),true);
        return is_array($list)?$list:array();
    }

    // ---- Client registration (RFC 7591) ----
    // The client ID is a signed copy of what the app registered. Nothing is stored,
    // so requests from strangers cannot fill the database.

    private static function sign($data) {
        return substr(hash_hmac('sha256','raddito-flow-ai|'.home_url('/').'|'.$data,wp_salt('auth')),0,40);
    }
    // https for online apps, and http only for an app on the user's own computer.
    private static function valid_redirect($uri) {
        if(!is_string($uri)||strlen($uri)>400||preg_match('/[\x00-\x20\x7f"<>\\\\]/',$uri))return false;
        $p=wp_parse_url($uri);
        if(!$p||empty($p['scheme'])||empty($p['host'])||isset($p['fragment'])||isset($p['user'])||isset($p['pass']))return false;
        return $p['scheme']==='https'||($p['scheme']==='http'&&self::loopback($p['host']));
    }
    public static function register($request) {
        $body=$request->get_json_params();
        $uris=is_array($body)?($body['redirect_uris']??null):null;
        if(!is_array($uris)||!$uris||count($uris)>5)return self::refuse('invalid_redirect_uri','Send one to five redirect_uris.');
        foreach($uris as $uri)if(!self::valid_redirect($uri))return self::refuse('invalid_redirect_uri','A redirect URI must use https, or http on this computer.');
        $name=is_string($body['client_name']??null)?mb_substr(sanitize_text_field($body['client_name']),0,40):'';
        $data=rtrim(strtr(base64_encode(self::encode(array('n'=>$name,'r'=>array_values($uris),'x'=>self::secret(6)))),'+/','-_'),'=');
        return self::reply(array('client_id'=>$data.'.'.self::sign($data),'client_id_issued_at'=>time(),'client_name'=>$name,'redirect_uris'=>array_values($uris),
            'grant_types'=>array('authorization_code','refresh_token'),'response_types'=>array('code'),'token_endpoint_auth_method'=>'none','scope'=>'read edit'),201);
    }
    private static function client($key) {
        $parts=explode('.',is_string($key)?$key:'');
        if(count($parts)!==2||!hash_equals(self::sign($parts[0]),$parts[1]))return null;
        $client=json_decode((string)base64_decode(strtr($parts[0],'-_','+/')),true);
        return is_array($client)?$client:null;
    }
    // An app on the user's computer listens on a different port each time, so there the port may differ (RFC 8252).
    private static function registered($uri,$client) {
        if(!self::valid_redirect($uri))return false;
        if(in_array($uri,$client['r'],true))return true;
        $plain=static function($u){
            $p=wp_parse_url($u);
            return $p['scheme']==='http'?strtolower($p['host']).($p['path']??'').'?'.($p['query']??''):null;
        };
        $wanted=$plain($uri);
        return $wanted!==null&&in_array($wanted,array_map($plain,$client['r']),true);
    }

    // ---- Approval by the administrator ----

    // The browser arrives here from the AI app. The approval itself is a normal admin page behind the WordPress login.
    public static function authorize($request) {
        $args=array('action'=>self::CONSENT);
        foreach(array('response_type','client_id','redirect_uri','state','scope','code_challenge','code_challenge_method','resource') as $key){
            $value=$request->get_param($key);
            if(is_string($value))$args[$key]=rawurlencode($value);
        }
        return self::reply(null,302,array('Location'=>add_query_arg($args,admin_url('admin-post.php'))));
    }
    private static function back($uri,$state,$args) {
        $args['iss']=self::url('');
        if($state!=='')$args['state']=$state;
        nocache_headers();
        header('Referrer-Policy: no-referrer');
        // The address was checked against the signed registration.
        wp_redirect($uri.(strpos($uri,'?')===false?'?':'&').http_build_query($args,'','&',PHP_QUERY_RFC3986),302,'Raddito Flow');
        exit;
    }
    private static function app($host) {
        foreach(self::APPS as $domain=>$name)if($host===$domain||substr($host,-strlen($domain)-1)==='.'.$domain)return $name;
        return '';
    }
    public static function consent() {
        if(!is_user_logged_in())auth_redirect();
        if(!self::on()||self::blocked())wp_die('AI connection is turned off on this site.','',array('response'=>403));
        if(!Raddito_Flow_Media_Guard_15::allowed())wp_die('Only an administrator can connect an AI app.','',array('response'=>403));
        $post=$_SERVER['REQUEST_METHOD']==='POST';
        $q=array();
        foreach(array('response_type','client_id','redirect_uri','state','scope','code_challenge','code_challenge_method','resource') as $key){
            $value=($post?$_POST:$_GET)[$key]??'';
            $q[$key]=is_string($value)?wp_unslash($value):'';
        }
        $client=self::client($q['client_id']);
        // Without a trusted return address the browser must not be sent anywhere.
        if(!$client||!self::registered($q['redirect_uri'],$client))wp_die('This sign-in request is not valid. Remove the connection in your AI app and add it again.','',array('response'=>400));
        if($q['response_type']!=='code')self::back($q['redirect_uri'],$q['state'],array('error'=>'unsupported_response_type'));
        if($q['code_challenge_method']!=='S256'||!preg_match('/^[A-Za-z0-9_-]{43}$/D',$q['code_challenge']))self::back($q['redirect_uri'],$q['state'],array('error'=>'invalid_request','error_description'=>'PKCE with S256 is required.'));
        if($q['resource']!==''&&!self::same($q['resource']))self::back($q['redirect_uri'],$q['state'],array('error'=>'invalid_target'));
        $host=strtolower((string)wp_parse_url($q['redirect_uri'],PHP_URL_HOST));
        $local=self::loopback($host);
        $app=self::app($host);
        $label=$app?:(($client['n']?:'Unnamed app').($local?' (this computer)':' ('.$host.')'));
        $scopes=array_filter(explode(' ',$q['scope']));
        $edit=!$scopes||in_array('edit',$scopes,true);
        $action=self::CONSENT.hash('sha256',self::encode($q));
        if(!$post)self::form($q,$action,$label,$host,$app!==''||$local,$local,$edit);
        check_admin_referer($action);
        if(($_POST['answer']??'')!=='allow')self::back($q['redirect_uri'],$q['state'],array('error'=>'access_denied'));
        if($app===''&&!$local&&($_POST['known']??'')!=='1')wp_die('Confirm that you know this address, or close this page.','',array('response'=>400,'back_link'=>true));
        self::sweep();
        $code=self::secret();
        if(!self::add(self::CODE.hash('sha256',$code),array('user'=>get_current_user_id(),'app'=>$label,'client'=>hash('sha256',$q['client_id']),'redirect'=>$q['redirect_uri'],
            'challenge'=>$q['code_challenge'],'level'=>$edit&&($_POST['level']??'')==='edit'?'edit':'read','until'=>time()+300)+self::POWERS))wp_die('The approval could not be saved. Try again.','',array('response'=>503));
        self::back($q['redirect_uri'],$q['state'],array('code'=>$code));
    }
    private static function same($resource) {
        return rtrim($resource,'/')===rtrim(self::url(),'/');
    }
    private static function form($q,$action,$label,$host,$known,$local,$edit) {
        nocache_headers();
        header('Content-Type: text/html; charset=utf-8');
        header("Content-Security-Policy: default-src 'none'; style-src 'unsafe-inline'; base-uri 'none'; frame-ancestors 'none'");
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: no-referrer');
        $user=wp_get_current_user();$site=wp_specialchars_decode(get_bloginfo('name'),ENT_QUOTES);
        $tile=static function($text){$first=preg_match('/[\p{L}\p{N}]/u',$text,$m)?$m[0]:'?';return '<i>'.esc_html(function_exists('mb_strtoupper')?mb_strtoupper($first):strtoupper($first)).'</i>';};
        $list=static function($lines){return '<span class="can">'.implode('',array_map(static function($l){return '<span>'.esc_html($l).'</span>';},$lines)).'</span>';};
        ?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Connect <?php echo esc_html($label); ?></title><style>
*{box-sizing:border-box}body{font:15px/1.5 Inter,'Segoe UI',system-ui,sans-serif;color:#171927;background:#eef0f7;margin:0;padding:24px;min-height:100vh;display:grid;align-items:center}
main{width:100%;max-width:920px;margin:auto;background:#fff;border-radius:20px;display:grid;grid-template-columns:320px minmax(0,1fr);overflow:hidden;box-shadow:0 1px 2px #1719270f,0 24px 60px -24px #17192733}
aside{background:#1d1a4b;color:#fff;padding:32px;display:flex;flex-direction:column}.brand{font-size:14px;font-weight:600;color:#c9c6ff}
.link{display:flex;align-items:center;margin:44px 0 22px}.link i{width:56px;height:56px;border-radius:16px;display:grid;place-items:center;font-size:24px;font-weight:700;font-style:normal;line-height:1;background:#fff;color:#1d1a4b;flex:none}.link i:last-child{background:#6a61ff;color:#fff}
.link i+i{margin-left:52px;position:relative}.link i+i::before{content:"";position:absolute;right:calc(100% + 8px);top:50%;width:36px;border-top:2px dashed #8d88d6}
h1{font-size:27px;line-height:1.22;letter-spacing:-.02em;margin:0;overflow-wrap:anywhere;text-wrap:balance}dl{margin:auto 0 0;padding-top:36px}dt{font-size:13px;color:#b4b0ee}dd{margin:1px 0 14px;font-weight:600;overflow-wrap:anywhere}dd:last-child{margin:1px 0 0}dd span{display:block;font-weight:400;font-size:14px;color:#dddbff}
form{padding:32px}fieldset{border:0;margin:0;padding:0;min-width:0}legend{padding:0;font-size:17px;font-weight:650;margin-bottom:14px;overflow-wrap:anywhere}
label{display:flex;gap:12px;border:1px solid #d5d9e4;border-radius:12px;padding:15px 16px;margin:0 0 10px;cursor:pointer}label:hover{border-color:#a9a4ff}label:has(:checked){border-color:#4f45f1;box-shadow:inset 0 0 0 1px #4f45f1;background:#f8f7ff}
input{width:18px;height:18px;margin:2px 0 0;flex:none;accent-color:#4f45f1}label>span{min-width:0}label b{display:block}.can span{display:block;position:relative;padding-left:21px;margin-top:5px;color:#454c60;font-size:14px;line-height:1.45}
.can span::before{content:"";position:absolute;left:3px;top:4px;width:5px;height:9px;border:solid #19815a;border-width:0 2px 2px 0;transform:rotate(42deg)}
.live,.none{display:block;margin-top:9px;font-size:14px;font-weight:600;color:#8a5200}.none{color:#454c60}.never{margin:16px 0 0;font-size:14px;color:#454c60}.never b{color:#171927}
.warn{border:1px solid #e4b9bf;background:#fff4f5;border-radius:12px;padding:14px 16px;margin-bottom:14px}.warn p{color:#8c2333;margin:0 0 10px}.warn label{background:#fff;margin:0;box-shadow:none}.note{margin:0 0 14px;color:#454c60}
.row{display:flex;gap:10px;margin-top:22px}button{font:inherit;font-weight:600;line-height:1;min-height:46px;padding:0 20px;border-radius:10px;border:1px solid #d5d9e4;background:#fff;color:#171927;cursor:pointer}button:hover{border-color:#a9a4ff}button.main{background:#4f45f1;border-color:#4f45f1;color:#fff;flex:1}button.main:hover{background:#4036dc}
button:focus-visible,input:focus-visible{outline:3px solid #a9a4ff;outline-offset:2px}
@media(max-width:760px){body{padding:0;background:#fff;align-items:start}main{grid-template-columns:minmax(0,1fr);margin:0;border-radius:0;box-shadow:none}aside{padding:22px 20px}.link{margin:20px 0 14px}.link i{width:46px;height:46px;border-radius:13px;font-size:19px}h1{font-size:23px}dl{padding-top:18px}dd{margin-bottom:9px}form{padding:22px 20px 28px}}
</style></head><body><main><aside>
<div class="brand">Raddito Flow</div><div class="link" aria-hidden="true"><?php echo $tile($site?:$host),$tile($label); ?></div>
<h1>Connect <?php echo esc_html($label); ?> to this site?</h1>
<dl><dt>Site</dt><dd><?php echo esc_html($site); ?><span><?php echo esc_html(preg_replace('~^https?://|/$~','',home_url('/'))); ?></span></dd>
<dt>Signed in as</dt><dd><?php echo esc_html($user->display_name); ?></dd>
<dt>After you allow it, the sign-in returns to</dt><dd><?php echo esc_html($local?'an app on this computer':$host); ?></dd></dl>
</aside><form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
<input type="hidden" name="action" value="<?php echo esc_attr(self::CONSENT); ?>"><?php
        wp_nonce_field($action,'_wpnonce',false);
        foreach($q as $key=>$value)echo '<input type="hidden" name="'.esc_attr($key).'" value="'.esc_attr($value).'">';
        if(!$known)echo '<div class="warn"><p>Raddito Flow does not know this address. Continue only if you started this connection yourself.</p><label><input type="checkbox" name="known" value="1" required><span>I started this and I know '.esc_html($host).'</span></label></div>';
        elseif($local)echo '<p class="note">Continue only if you just started this from an app on this computer.</p>';
        echo '<fieldset><legend>What may it do?</legend>';
        if($edit)echo '<label><input type="radio" name="level" value="edit" checked><span><b>View and edit</b>'.$list(array('Build, change and publish pages, sections, forms and menus','Move pages to Trash and restore them','Write and publish blog posts, and change the ones it wrote','Change the header, footer and global styles','Add images, change their title and alt text, and move unused images to Trash','Change the site title, tagline, homepage, logo and icon','Set up a new site: install Hello Elementor, Elementor, ElementsKit, Jeg Kit and MetForm, move the WordPress starter content to Trash, delete unused themes except one backup, delete Akismet and Hello Dolly when they are not active, delete WordPress Importer after you say yes, and set the WordPress basics')).'<span class="live">Changes to anything published go live at once.'.(self::always()?' This site also allows what later versions of Raddito Flow add.':'').'</span></span></label>';
        echo '<label><input type="radio" name="level" value="read"'.($edit?'':' checked').'><span><b>View only</b>'.$list(array('Read designs, blog posts, menus, styles and the image list, drafts included')).'<span class="none">Cannot change anything.</span></span></label></fieldset>';
        ?><p class="never"><b>Never:</b> delete pages or images for good, install any other plugin, edit files, run code or see passwords. You can disconnect it at any time in Raddito Flow → AI connection.</p>
<div class="row"><button name="answer" value="deny" formnovalidate>Cancel</button><button class="main" name="answer" value="allow">Allow</button></div></form>
</main></body></html><?php
        exit;
    }

    // ---- Tokens ----

    private static function tokens(&$record,$key) {
        $access=self::secret();$refresh=self::secret();
        // Requests that are already on their way may still carry the previous token until it runs out.
        $record['access']=array_slice(array_merge(array(array(hash('sha256',$access),time()+self::HOUR)),$record['access']??array()),0,3);
        $record['refresh']=hash('sha256',$refresh);
        $record['until']=time()+self::IDLE;
        return array('access_token'=>'rfa.'.$key.'.'.$access,'token_type'=>'Bearer','expires_in'=>self::HOUR,'refresh_token'=>'rfr.'.$key.'.'.$refresh,'scope'=>$record['level']==='edit'?'read edit':'read');
    }
    private static function split($token,$kind) {
        return is_string($token)&&preg_match('/^'.$kind.'\.([a-f0-9]{16})\.([A-Za-z0-9_-]{43})$/D',$token,$m)?array($m[1],hash('sha256',$m[2])):null;
    }
    public static function token($request) {
        $body=$request->get_body_params()?:(array)$request->get_json_params();
        $value=static function($key) use ($body){return is_string($body[$key]??null)?$body[$key]:'';};
        if($value('resource')!==''&&!self::same($value('resource')))return self::refuse('invalid_target','This server only protects '.self::url());
        $client=hash('sha256',$value('client_id'));
        if($value('grant_type')==='authorization_code'){
            $name=self::CODE.hash('sha256',$value('code'));
            $found=self::read($name);
            // Deleting comes first and succeeds only once, so a code can never be used twice.
            if(!$found||!self::drop($name))return self::refuse('invalid_grant','The code is not valid or was already used.');
            $code=$found[0];
            $proof=rtrim(strtr(base64_encode(hash('sha256',$value('code_verifier'),true)),'+/','-_'),'=');
            if($code['until']<time()||!hash_equals($code['client'],$client)||!hash_equals($code['redirect'],$value('redirect_uri'))||!hash_equals($code['challenge'],$proof))return self::refuse('invalid_grant','The code does not match this request.');
            $key=bin2hex(random_bytes(8));
            $record=array('user'=>$code['user'],'app'=>$code['app'],'client'=>$code['client'],'level'=>$code['level'],'made'=>time(),'used'=>0)+array_intersect_key($code,self::POWERS);
            $tokens=self::tokens($record,$key);
            if(!self::add(self::CONNECTION.$key,$record))return self::refuse('server_error','The connection could not be saved.',503);
            return self::reply($tokens);
        }
        if($value('grant_type')!=='refresh_token')return self::refuse('unsupported_grant_type','Use authorization_code or refresh_token.');
        $token=self::split($value('refresh_token'),'rfr');
        // Another request may update the record at the same moment. Then it is read again.
        for($try=0;$token&&$try<4;$try++){
            $name=self::CONNECTION.$token[0];
            $found=self::read($name);
            if(!$found)break;
            list($record,$raw)=$found;
            if($record['until']<time()||!hash_equals($record['client'],$client))break;
            if(!hash_equals($record['refresh'],$token[1])){
                $old=$record['old']??null;
                if(!$old||!hash_equals($old[0],$token[1]))break;
                // The app may repeat a request whose answer got lost. Later use of an old token means that it was copied.
                if($old[1]<time()-60){self::drop($name);break;}
            }else $record['old']=array($record['refresh'],time());
            $tokens=self::tokens($record,$token[0]);
            if(self::swap($name,$raw,$record))return self::reply($tokens);
        }
        return self::refuse('invalid_grant','This connection has ended. Connect again.');
    }
    public static function revoke($request) {
        $body=$request->get_body_params()?:(array)$request->get_json_params();
        foreach(array('rfa','rfr') as $kind){
            $token=self::split($body['token']??'',$kind);
            $found=$token?self::read(self::CONNECTION.$token[0]):null;
            if(!$found)continue;
            $known=$kind==='rfr'?array($found[0]['refresh']):array_column($found[0]['access'],0);
            foreach($known as $hash)if(hash_equals($hash,$token[1]))self::drop(self::CONNECTION.$token[0]);
        }
        // The standard asks for the same answer whether or not the token existed.
        return self::reply(new stdClass());
    }
    private static function authenticate($request) {
        if(!preg_match('/^Bearer\s+(\S+)$/iD',trim((string)$request->get_header('authorization')),$m))return array(null,false);
        $token=self::split($m[1],'rfa');
        $found=$token?self::read(self::CONNECTION.$token[0]):null;
        if(!$found)return array(null,true);
        list($record,$raw)=$found;
        $valid=false;
        foreach($record['access'] as $access)if(hash_equals($access[0],$token[1])&&$access[1]>=time())$valid=true;
        if(!$valid||$record['until']<time())return array(null,true);
        wp_set_current_user((int)$record['user']);
        // Someone who is no longer an administrator loses the connection too.
        if(!Raddito_Flow_Media_Guard_15::allowed()){
            wp_set_current_user(0);
            return array(null,true);
        }
        if($record['used']<time()-60){
            $record['used']=time();
            self::swap(self::CONNECTION.$token[0],$raw,$record);
        }
        // The record itself stays as it was approved, so switching the option off takes the rest back.
        if($record['level']==='edit'&&self::always())$record=self::POWERS+$record;
        return array($record+array('key'=>$token[0]),true);
    }

    // ---- Files from the AI app ----
    // A file is too large to pass through a chat. The app asks for a ticket with start_image_upload
    // and sends each file here itself. The ticket adds images and nothing else, and ends with its connection.

    public static function ticket($connection) {
        self::sweep();
        $key=bin2hex(random_bytes(8));$secret=self::secret();
        if(!self::add(self::UPLOAD.$key,array('user'=>$connection['user'],'connection'=>$connection['key'],'secret'=>hash('sha256',$secret),'left'=>100,'until'=>time()+1200)))return '';
        return 'rfu.'.$key.'.'.$secret;
    }
    public static function upload($request) {
        $token=preg_match('/^Bearer\s+(\S+)$/iD',trim((string)$request->get_header('authorization')),$m)?self::split($m[1],'rfu'):null;
        $ticket=null;
        // Several files can arrive at once, and each one uses up a place.
        for($try=0;$token&&$try<25;$try++){
            $found=self::read(self::UPLOAD.$token[0]);
            if(!$found||!hash_equals($found[0]['secret'],$token[1])||$found[0]['until']<time())break;
            if($found[0]['left']<1)return self::refuse('used_up','This upload address has taken all its files. Ask for a new one.',429);
            if(self::swap(self::UPLOAD.$token[0],$found[1],array('left'=>$found[0]['left']-1)+$found[0])){$ticket=$found[0];break;}
            usleep(random_int(5000,40000));
        }
        $found=$ticket?self::read(self::CONNECTION.$ticket['connection']):null;
        if(!$found||$found[0]['until']<time()||$found[0]['level']!=='edit')return self::refuse('invalid_token','This upload address is not valid any more. Ask for a new one.',401);
        wp_set_current_user((int)$found[0]['user']);
        if(!Raddito_Flow_Media_Guard_15::allowed()){
            wp_set_current_user(0);
            return self::refuse('invalid_token','The user who approved this connection is not an administrator any more.',401);
        }
        $file=$request->get_file_params()['file']??null;
        if(!is_array($file)||!is_string($file['tmp_name']??null)||(int)$file['error']!==UPLOAD_ERR_OK){
            $big=is_array($file)?in_array($file['error'],array(UPLOAD_ERR_INI_SIZE,UPLOAD_ERR_FORM_SIZE),true):!$request->get_body_params()&&(int)($_SERVER['CONTENT_LENGTH']??0)>wp_max_upload_size();
            return $big?self::refuse('too_large','This server takes files up to '.size_format(wp_max_upload_size()).'.',413):self::refuse('no_file','Send one file as multipart/form-data in the field "file".');
        }
        list($out,$ok)=Raddito_Flow_AI_Tools::receive($file,(array)$request->get_body_params(),$found[0]);
        return $ok?self::reply($out,201):self::refuse('not_added',$out,422);
    }

    // ---- MCP over Streamable HTTP ----
    // Every request stands alone: there are no sessions and no open streams. Both the older versions
    // with an initialize handshake and the 2026 version without one are answered.

    private static function fault($id,$code,$text,$status=200,$data=null) {
        $error=array('code'=>$code,'message'=>$text);
        if($data!==null)$error['data']=$data;
        return self::reply(array('jsonrpc'=>'2.0','id'=>$id,'error'=>$error),$status);
    }
    public static function mcp($request) {
        list($connection,$sent)=self::authenticate($request);
        if(!$connection){
            $how='Bearer resource_metadata="'.self::url('resource').'", scope="read edit"'.($sent?', error="invalid_token"':'');
            return self::reply(array('error'=>$sent?'invalid_token':'unauthorized','error_description'=>'Connect this site in your AI app first.'),401,array('WWW-Authenticate'=>$how));
        }
        if($request->get_method()!=='POST')return self::reply(array('error'=>'Use POST.'),405,array('Allow'=>'POST'));
        if(strlen($request->get_body())>8388608)return self::fault(null,-32600,'The request is too large.',413);
        $call=json_decode($request->get_body(),true);
        if(!is_array($call)||($call['jsonrpc']??'')!=='2.0')return self::fault(null,-32700,'Send one JSON-RPC 2.0 message.',400);
        // Notifications and answers need no reply.
        if(!isset($call['method'])||!array_key_exists('id',$call))return self::reply(null,202);
        $id=is_string($call['id'])||is_int($call['id'])?$call['id']:null;
        $method=is_string($call['method'])?$call['method']:'';
        $params=is_array($call['params']??null)?$call['params']:array();
        $header=(string)$request->get_header('mcp_protocol_version');
        $version=$params['_meta']['io.modelcontextprotocol/protocolVersion']??null;
        $modern=$version!==null||$header===self::MODERN;
        $asked=$version!==null?$version:$header;
        if($asked!==''&&$asked!==self::MODERN&&!in_array($asked,self::LEGACY,true)){
            return self::fault($id,-32022,'Unsupported protocol version',400,array('supported'=>array_merge(array(self::MODERN),self::LEGACY),'requested'=>$asked));
        }
        if($modern){
            $name=(string)$request->get_header('mcp_name');
            if(preg_match('/^=\?base64\?(.*)\?=$/D',$name,$m))$name=(string)base64_decode($m[1]);
            if($version!==$header||$request->get_header('mcp_method')!==$method||($method==='tools/call'&&$name!==($params['name']??null)))return self::fault($id,-32020,'The MCP headers do not match the request body.',400);
        }
        $about=array('name'=>'raddito-flow','title'=>'Raddito Flow','version'=>get_file_data(__DIR__.'/raddito-flow-guard.php',array('v'=>'Version'))['v']);
        $edit=$connection['level']==='edit';
        switch($method){
            case 'initialize':
                $wanted=$params['protocolVersion']??'';
                $result=array('protocolVersion'=>in_array($wanted,self::LEGACY,true)?$wanted:self::LEGACY[0],'capabilities'=>array('tools'=>new stdClass()),'serverInfo'=>$about,'instructions'=>Raddito_Flow_AI_Tools::GUIDE);
                break;
            case 'server/discover':
                $result=array('supportedVersions'=>array_merge(array(self::MODERN),self::LEGACY),'capabilities'=>array('tools'=>new stdClass()),'instructions'=>Raddito_Flow_AI_Tools::GUIDE,'ttlMs'=>300000,'cacheScope'=>'private');
                break;
            case 'ping':
                $result=array();
                break;
            case 'tools/list':
                $result=array('tools'=>Raddito_Flow_AI_Tools::listing($edit));
                if($modern)$result+=array('ttlMs'=>300000,'cacheScope'=>'private');
                break;
            case 'tools/call':
                $name=is_string($params['name']??null)?$params['name']:'';
                if(!Raddito_Flow_AI_Tools::known($name))return self::fault($id,-32602,'Unknown tool.');
                $result=Raddito_Flow_AI_Tools::call($name,is_array($params['arguments']??null)?$params['arguments']:array(),$connection);
                break;
            default:
                return self::fault($id,-32601,'Method not found',$modern?404:200);
        }
        if($modern)$result+=array('resultType'=>'complete','_meta'=>array('io.modelcontextprotocol/serverInfo'=>$about));
        return self::reply(array('jsonrpc'=>'2.0','id'=>$id,'result'=>$result?:new stdClass()));
    }
}
add_action('init',array('Raddito_Flow_AI','discovery'),0);
add_action('rest_api_init',array('Raddito_Flow_AI','routes'));
add_filter('rest_authentication_errors',array('Raddito_Flow_AI','open'),999);
add_action('admin_post_'.Raddito_Flow_AI::CONSENT,array('Raddito_Flow_AI','consent'));
add_action('admin_post_nopriv_'.Raddito_Flow_AI::CONSENT,array('Raddito_Flow_AI','consent'));
add_action('profile_update',array('Raddito_Flow_AI','password'),10,2);
add_action('after_password_reset',static function($user){Raddito_Flow_AI::disconnect_user($user->ID);});
add_action('deleted_user',static function($user){Raddito_Flow_AI::disconnect_user((int)$user);});
