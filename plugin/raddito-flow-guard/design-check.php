<?php
defined('ABSPATH') || exit;

// Reads finished Elementor designs and lists what a person would otherwise look for by hand:
// spacing in px, colors and fonts outside the global styles, dead links, missing alt text and leftovers. It changes nothing.
final class Raddito_Flow_Design_Check {
    // The space around a standard section, as top and bottom, left and right, in rem.
    const SECTION = array(''=>array(5,2.5),'_tablet'=>array(3,1.25),'_mobile'=>array(2.5,1.25));
    const LEFTOVER = '/lorem ipsum|add your heading text here|click edit button to change this text|^(?:list item|item|tab|accordion|toggle) #\d+$/i';
    // Such as [Heading: 5 words], which older versions left in a layout to be filled in.
    const MARKER = '/^\[[^\[\]]{1,40}: \d+ words?\]$/u';
    const DEFAULTS = array('heading'=>'title','text-editor'=>'editor','button'=>'text');
    const MENUS = array('ekit-nav-menu'=>'elementskit_nav_menu','jkit_nav_menu'=>'sg_menu_choose');
    // 'fix' is wrong in every kit. 'look' can be meant that way, so a person decides.
    const RULES = array(
        'draft'=>array('fix','Not published, so visitors do not see it.'),
        'v4'=>array('fix','Elementor V4 elements. Use the classic ones.'),
        'absent'=>array('fix','Widgets of a plugin that is not active, so nothing shows there.'),
        'pro'=>array('fix','Needs Elementor Pro.'),
        'code'=>array('fix','HTML, shortcode or custom CSS. Use normal widgets and settings.'),
        'menu'=>array('fix','A menu widget without a menu, or with a menu that does not exist, so nothing shows there.'),
        'form'=>array('fix','The form that is chosen here does not exist or is not published.'),
        'image'=>array('fix','Images that are not in the media library.'),
        'text'=>array('fix','Placeholder text of Elementor.'),
        'marker'=>array('fix','Text that still has to be written.'),
        'link'=>array('fix','Links to a page of this site that does not exist or is not published.'),
        'h1'=>array('fix','A page needs exactly one H1 heading.'),
        'px'=>array('fix','Space set in px. Use rem.'),
        'same'=>array('fix','Colors typed in although the same Global Color exists. Link the Global Color.'),
        'color'=>array('look','Colors outside the Global Colors.'),
        'font'=>array('look','Font settings outside the Global Fonts.'),
        'section'=>array('look','Sections without the standard space: 5rem top and bottom and 2.5rem at the sides, 3rem and 1.25rem on tablet, 2.5rem and 1.25rem on mobile. Fine for a hero, banner or call to action.'),
        'alt'=>array('look','Images without alt text. Fine for decoration only.'),
        'hash'=>array('look','Links that go nowhere (# or empty).'),
        'empty'=>array('look','Empty containers.'),
        'name'=>array('look','Sections without a name in the Elementor structure.'),
        'layout'=>array('look','The page layout is not Elementor Full Width.')
    );

    private static function label($el) {
        $s=is_array($el['settings']??null)?$el['settings']:array();
        $name=is_string($s['_title']??null)?$s['_title']:'';
        foreach(array('title','text','heading','editor') as $key)if($name===''&&is_string($s[$key]??null))$name=trim(wp_strip_all_tags($s[$key]));
        $kind=($el['elType']??'')==='widget'?(string)($el['widgetType']??'widget'):(string)($el['elType']??'element');
        return $kind.($name!==''?' "'.mb_substr($name,0,40).'"':'').' ('.($el['id']??'?').')';
    }
    private static function hex($value) {
        $v=strtoupper(ltrim((string)$value,'#'));
        if(strlen($v)===3||strlen($v)===4)$v=preg_replace('/(.)/','$1$1',$v);
        return strlen($v)===8&&substr($v,6)==='FF'?substr($v,0,6):$v;
    }
    private static function palette() {
        static $list=null;
        if($list===null){
            $list=array();
            $kit=\Elementor\Plugin::$instance->kits_manager->get_active_kit();
            foreach(array('system_colors','custom_colors') as $key)foreach((array)$kit->get_settings($key) as $row)if(!empty($row['color']))$list[self::hex($row['color'])]=true;
        }
        return $list;
    }
    // '' when the link is fine, else 'link' or 'hash'.
    private static function link($url,$button) {
        $url=trim((string)$url);
        if($url==='#'||$url===''&&$button)return 'hash';
        if($url===''||$url[0]==='#'||preg_match('/^(?:mailto|tel|sms|whatsapp):/i',$url))return '';
        if($url[0]==='/'&&substr($url,0,2)!=='//')$url=preg_replace('~^(https?://[^/]+).*$~','$1',home_url('/')).$url;
        $bare=static function($u){return untrailingslashit(preg_replace(array('~^https?://(?:www\.)?~i','~[?#].*$~'),'',$u));};
        $home=$bare(home_url('/'));$here=$bare($url);
        if($here===$home||strpos($here.'/',$home.'/')!==0||strpos($here,'/wp-content/')!==false)return '';
        // The same few pages are linked again and again.
        static $known=array();
        if(!isset($known[$here])){
            $id=url_to_postid($url);
            $known[$here]=$id?get_post_status($id)==='publish':(bool)preg_match('~/(?:category|tag|author|feed)/~',$here.'/');
        }
        return $known[$here]?'':'link';
    }
    private static function widgetFile($object) {
        try{$file=wp_normalize_path((string)(new ReflectionClass($object))->getFileName());}catch(ReflectionException $ex){return '';}
        $root=trailingslashit(wp_normalize_path(WP_PLUGIN_DIR));
        return strpos($file,$root)===0?strtok(substr($file,strlen($root)),'/'):'';
    }
    private static function space($settings,$suffix) {
        $p=$settings['padding'.$suffix]??null;
        if(!is_array($p)||($p['unit']??'')!=='rem')return null;
        return array((float)($p['top']??0),(float)($p['right']??0),(float)($p['bottom']??0),(float)($p['left']??0));
    }
    private static function standard($el) {
        foreach(self::SECTION as $suffix=>$want)if(self::space($el['settings']??array(),$suffix)!==array((float)$want[0],(float)$want[1],(float)$want[0],(float)$want[1]))return false;
        return true;
    }

    // Everything found in one design.
    public static function review($post) {
        $data=json_decode((string)get_post_meta($post->ID,'_elementor_data',true),true);
        $found=array();$uses=array();$h1=0;
        $row=array('id'=>(int)$post->ID,'title'=>$post->post_title,'type'=>$post->post_type,'status'=>Raddito_Flow_Setup::status($post));$part=Raddito_Flow_Setup::part($post);
        if(!is_array($data)||!$data)return $row+array('empty'=>true,'fix'=>array(),'look'=>array(),'plugins'=>array());
        $hit=static function($rule,$el) use (&$found){$found[$rule][is_array($el)?self::label($el):$el]=true;};
        // Elementor leaves style settings out of its lists on normal pages. They are needed here.
        if(class_exists('\Elementor\Core\Frontend\Performance'))\Elementor\Core\Frontend\Performance::set_use_style_controls(true);
        $plugin=\Elementor\Plugin::$instance;$palette=self::palette();
        $values=static function($value,$key,$el,$button) use (&$values,$hit){
            if(is_string($value)){
                $bare=trim(wp_strip_all_tags($value));
                if(preg_match(self::LEFTOVER,$bare))$hit('text',$el);
                elseif(preg_match(self::MARKER,$bare))$hit('marker',$el);
                return;
            }
            if(!is_array($value))return;
            if(array_key_exists('url',$value)){
                $url=is_string($value['url'])?$value['url']:'';
                if(array_key_exists('is_external',$value)||array_key_exists('nofollow',$value)||preg_match('/(?:^|_)(?:link|url)$/',(string)$key)){
                    $bad=self::link($url,$button&&$key==='link');
                    if($bad)$hit($bad,$el);
                }elseif(preg_match('/\.(?:jpe?g|png|webp|gif|svg|avif)(?:\?|$)/i',$url)||!empty($value['id'])){
                    $id=(int)($value['id']??0);
                    if(strpos($url,'/elementor/assets/images/placeholder')!==false||!$id||get_post_type($id)!=='attachment'){
                        if($url!=='')$hit('image',$el);
                    }elseif(strpos((string)$key,'background')===false&&strpos((string)$key,'icon')===false&&trim((string)get_post_meta($id,'_wp_attachment_image_alt',true))==='')$hit('alt',wp_basename((string)get_attached_file($id)).' (image '.$id.')');
                }
                return;
            }
            foreach($value as $k=>$v)if($k!=='__globals__'&&$k!=='__dynamic__')$values($v,is_int($k)?$key:$k,$el,$button);
        };
        $walk=static function($list,$depth) use (&$walk,&$h1,&$uses,$hit,$values,$plugin,$palette,$post){
            foreach($list as $n=>$el){
                if(!is_array($el))continue;
                $kind=(string)($el['elType']??'');$widget=$kind==='widget'?(string)($el['widgetType']??''):'';
                $s=is_array($el['settings']??null)?$el['settings']:array();
                $kids=is_array($el['elements']??null)?$el['elements']:array();
                $object=$widget!==''?$plugin->widgets_manager->get_widget_types($widget):$plugin->elements_manager->get_element_types($kind);
                if(strpos($widget?:$kind,'e-')===0)$hit('v4',$el);
                elseif(!$object)$hit('absent',$el);
                elseif(strpos(get_class($object),'ElementorPro\\')===0)$hit('pro',$el);
                if($object&&$widget!==''&&($from=self::widgetFile($object)))$uses[$from]=true;
                if(in_array($widget,array('html','shortcode'),true))$hit('code',$el);
                if(isset(self::DEFAULTS[$widget])&&!isset($s[self::DEFAULTS[$widget]])&&empty($s['__dynamic__'][self::DEFAULTS[$widget]]))$hit('text',$el);
                if(!empty($s['mf_form_id'])&&is_scalar($s['mf_form_id'])&&get_post_status((int)$s['mf_form_id'])!=='publish')$hit('form',$el);
                if(isset(self::MENUS[$widget])&&!wp_get_nav_menu_object(is_scalar($s[self::MENUS[$widget]]??null)?$s[self::MENUS[$widget]]:''))$hit('menu',$el);
                $controls=$object?$object->get_controls():array();
                $globals=is_array($s['__globals__']??null)?$s['__globals__']:array();
                foreach($s as $key=>$value){
                    $key=(string)$key;
                    if($key==='__globals__'||$key==='__dynamic__')continue;
                    if($value==='h1'&&preg_match('/tag|size/',$key))$h1++;
                    if(preg_match('/custom_css|css_custom/',$key)&&is_string($value)&&trim($value)!=='')$hit('code',$el);
                    if(is_string($value)&&$value!==''&&$value[0]==='#'&&empty($globals[$key])&&($controls[$key]['type']??'')==='color')$hit(isset($palette[self::hex($value)])?'same':'color',$el);
                    if($value==='custom'&&substr($key,-11)==='_typography'&&empty($globals[$key]))$hit('font',$el);
                    if(is_array($value)&&($value['unit']??'')==='px'&&preg_match('/padding|margin|gap|space|spacing/',$key)&&!preg_match('/letter|word|border/',$key)){
                        $base=preg_replace('/_(?:widescreen|laptop|tablet_extra|tablet|mobile_extra|mobile)$/','',$key);
                        $numbers=array_filter(array_intersect_key($value,array_flip(array('top','right','bottom','left','size','row','column'))),static function($v){return is_numeric($v)&&(float)$v!==0.0;});
                        if($numbers&&in_array('rem',(array)($controls[$base]['size_units']??array()),true))$hit('px',$el);
                    }
                    $values($value,$key,$el,$widget==='button');
                }
                if($kind==='container'){
                    if(!$kids&&empty($s['background_background'])&&empty($globals['background_color']))$hit('empty',$el);
                    if($depth===0){
                        if(trim((string)($s['_title']??''))==='')$hit('name',$el);
                        // The first section of a page is its hero, and that follows the design.
                        if($post->post_type==='page'&&$n>0&&$kids&&!self::standard($el)&&!(count($kids)===1&&self::standard($kids[0])))$hit('section',$el);
                    }
                }
                $walk($kids,$depth+1);
            }
        };
        $walk($data,0);
        if($part!==''){
            if(!Raddito_Flow_Setup::live($post))$hit('draft','Status: '.Raddito_Flow_Setup::status($post));
            // The plugin that shows the template, also when no widget in it comes from there.
            $uses[$post->post_type===Raddito_Flow_Setup::EKIT?'elementskit-lite':'jeg-elementor-kit']=true;
        }
        if($post->post_type==='page'){
            if($h1!==1)$hit('h1',$h1?$h1.' H1 headings':'No H1 heading');
            if(get_post_meta($post->ID,'_wp_page_template',true)!=='elementor_header_footer')$hit('layout','Page Settings → Page Layout');
        }
        $out=array('fix'=>array(),'look'=>array());
        foreach(self::RULES as $rule=>$r)if(isset($found[$rule])){
            $where=array_keys($found[$rule]);
            $out[$r[0]][]=array('what'=>$r[1],'count'=>count($where),'where'=>array_slice($where,0,12));
        }
        return $row+$out+array('plugins'=>array_keys($uses));
    }
    // The designs that visitors see: header, footer, pages and the forms on them.
    public static function site() {
        $posts=array_filter(array(Raddito_Flow_Setup::shell('header'),Raddito_Flow_Setup::shell('footer')));
        foreach(get_posts(array('post_type'=>array('page','metform-form'),'post_status'=>'publish','numberposts'=>200,'orderby'=>array('post_type'=>'DESC','menu_order'=>'ASC','ID'=>'ASC'),'suppress_filters'=>true)) as $p)$posts[]=$p;
        $list=array();$plugins=array();
        foreach($posts as $p){
            // A page without an Elementor design, such as a shop page, has nothing to check.
            if($p->post_type==='page'&&!get_post_meta($p->ID,'_elementor_edit_mode',true))continue;
            $r=self::review($p);
            // An empty draft of the header or footer is not in use.
            if(!empty($r['empty'])&&$p->post_status!=='publish')continue;
            $plugins=array_merge($plugins,$r['plugins']);unset($r['plugins']);
            $list[]=$r;
        }
        return array('designs'=>$list,'plugins'=>self::named(array_unique($plugins)));
    }
    // The plugins that these designs really use, for the list that a buyer gets.
    private static function named($folders) {
        if(!function_exists('get_plugins'))require_once ABSPATH.'wp-admin/includes/plugin.php';
        $out=array();
        foreach(get_plugins() as $file=>$p)if(in_array(strtok($file,'/'),$folders,true)||strtok($file,'/')==='elementor')$out[]=$p['Name'].' '.$p['Version'];
        return $out;
    }
}
