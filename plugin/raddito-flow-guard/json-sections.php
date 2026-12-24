<?php
defined('ABSPATH') || exit;

// A small library of Elementor JSON files that show the user's favourite layouts.
// Only the layout is taken from a file. Its text, images, links, IDs and custom code never reach the site:
// colors, fonts, side space and content width come from this site, and every text becomes a marker to fill in.
final class Raddito_Flow_Json {
    const TYPE = 'raddito_json';
    const DATA = '_raddito_json';
    // Widgets of plugins that this workflow does not install, and what does the same job.
    const INSTEAD = array(
        'jkit_nav_menu'=>array('ekit-nav-menu'),
        'ucaddon_logo_marquee'=>array('elementskit-client-logo','image-carousel'),
        'deensimc-smooth-text'=>array('heading'),
        'ucaddon_uc_before_after'=>array('elementskit-image-comparison','image'),
        'ucaddon_video_carousel'=>array('elementskit-video','video')
    );
    // Global colors that a V4 file names, which look the same everywhere.
    const NAMES = array('primary','secondary','text','accent');
    const PLAIN = array('v4-white'=>'#FFFFFF','v4-black'=>'#000000');
    const MARKER = '/^\[[^\[\]]{1,40}: \d+ words?\]$/u';
    // Settings that say something when they are empty: a text that was cleared, an icon or a switch that was turned off.
    const EMPTIED = '/^(?!_).*(?:title|heading|text|desc|description|editor|before|after|label|caption|prefix|suffix|icon|icons|enable|show|link)$/';
    const SUFFIX = '/_(?:widescreen|laptop|tablet_extra|tablet|mobile_extra|mobile)$/';

    private static function stop($text) {
        throw new RuntimeException($text);
    }
    public static function register() {
        register_post_type(self::TYPE,array('label'=>'JSON sections','public'=>false,'rewrite'=>false,'query_var'=>false,'can_export'=>false,'supports'=>array('title')));
    }

    // ---- The library ----

    private static function find($name) {
        $name=sanitize_title(preg_replace('/\.json$/i','',wp_basename((string)$name)));
        $found=$name===''?array():get_posts(array('post_type'=>self::TYPE,'name'=>$name,'post_status'=>'publish','numberposts'=>1));
        return $found?$found[0]:null;
    }
    private static function data($post) {
        $data=json_decode((string)get_post_meta($post->ID,self::DATA,true),true);
        if(!is_array($data)||empty($data['tree']))self::stop('This JSON section cannot be read any more. Add the file again.');
        return $data;
    }
    public static function all() {
        $list=array();
        foreach(get_posts(array('post_type'=>self::TYPE,'post_status'=>'publish','numberposts'=>1000,'orderby'=>'title','order'=>'ASC')) as $p){
            $d=json_decode((string)get_post_meta($p->ID,self::DATA,true),true);
            if(is_array($d))$list[]=array('id'=>(int)$p->ID,'name'=>$p->post_name,'type'=>$d['type'],'elements'=>$d['elements'],'v4'=>!empty($d['v4']));
        }
        // Header, hero and footer in the order of a page, the other sections between them.
        $rank=static function($t){return array('header'=>0,'hero'=>1,'footer'=>3)[$t]??2;};
        usort($list,static function($a,$b) use ($rank){return array($rank($a['type']),$a['type'],$a['name'])<=>array($rank($b['type']),$b['type'],$b['name']);});
        return $list;
    }
    public static function remove($id) {
        if(get_post_type($id)===self::TYPE)wp_delete_post($id,true);
    }
    // Adds a file, or replaces the one with the same name.
    public static function add($file,$type,$text) {
        $name=sanitize_title(preg_replace('/\.json$/i','',wp_basename(str_replace('\\','/',(string)$file))));
        if($name==='')self::stop('The file needs a name, such as carde-services.json.');
        if(strlen($text)>12582912)self::stop('This file is larger than 12 MB.');
        $json=json_decode($text,true);
        if(!is_array($json))self::stop('This is not a readable JSON file.');
        $list=$json['content']??($json['elements']??$json);
        if(!is_array($list)||!$list||!isset($list[0]['elType']))self::stop('This is not an Elementor JSON file. Export a section or page as JSON in Elementor.');
        $state=array('v4'=>false,'count'=>0,'form'=>array(),'left'=>array());$tree=array();
        foreach($list as $el){
            $one=self::slim($el,$state,0);
            if($one)$tree[]=$one;
        }
        if(!$tree)self::stop('This file has no section in it.');
        $type=sanitize_title((string)$type);
        $old=self::find($name);
        if($type===''||in_array($type,array('json','section','sections'),true)){
            $was=$old?json_decode((string)get_post_meta($old->ID,self::DATA,true),true):null;
            $type=$was['type']??self::guess($name);
        }
        $data=array('type'=>$type,'elements'=>$state['count'],'v4'=>$state['v4'],'form'=>array_values(array_unique($state['form'])),'left_out'=>array_values(array_unique($state['left'])),'tree'=>$tree);
        $id=wp_insert_post(array('ID'=>$old?$old->ID:0,'post_type'=>self::TYPE,'post_status'=>'publish','post_title'=>$name,'post_name'=>$name),true);
        if(is_wp_error($id)||!$id)self::stop('WordPress could not store this file.');
        update_post_meta($id,self::DATA,wp_slash(wp_json_encode($data,JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES)));
        return array('name'=>get_post_field('post_name',$id),'type'=>$type,'elements'=>$state['count'],'replaced'=>(bool)$old);
    }
    // carde-why-choose-us holds the type after the name of the template.
    private static function guess($name) {
        $at=strpos($name,'-');
        return $at===false?$name:(substr($name,$at+1)?:'other');
    }

    // ---- Reading a file: only what describes the design is kept ----

    private static function slim($el,&$state,$depth) {
        if(!is_array($el)||$depth>40)return null;
        if($state['count']>4000)self::stop('This file has more than 4,000 elements. Export single sections instead.');
        $kind=(string)($el['elType']??'');$widget=$kind==='widget'?(string)($el['widgetType']??''):'';
        $label=$widget?:$kind;
        // The fields of a MetForm form come along in some exports. The form is made in MetForm, not in the page.
        if(strpos($label,'mf-')===0){$state['form'][]=substr($label,3);return null;}
        $kids=array();
        $make=static function($list) use (&$state,$depth){
            $out=array();
            foreach(is_array($list)?$list:array() as $kid){$one=self::slim($kid,$state,$depth+1);if($one)$out[]=$one;}
            return $out;
        };
        if(strpos($label,'e-')===0)return self::classic($el,$label,$state,$make);
        if(!in_array($kind,array('container','section','column','widget'),true))return null;
        $form=count($state['form']);
        $kids=$make($el['elements']??array());
        // A container that only held form fields is a part of the form.
        if($kind!=='widget'&&!$kids&&count($state['form'])>$form)return null;
        if(in_array($widget,array('html','shortcode','wp-widget-custom_html'),true)){$state['left'][]=$widget;return null;}
        $state['count']++;
        $settings=array();$object=self::object($kind,$widget);$controls=$object?$object->get_controls():null;
        foreach(is_array($el['settings']??null)?$el['settings']:array() as $key=>$value){
            $key=(string)$key;
            if(preg_match('/custom_(?:css|js|code)|attributes|css_classes|_(?:class|id)$|^__dynamic__$|shortcode|^link_note$|_video_link$/i',$key))continue;
            $value=$key==='__globals__'?array_filter(is_array($value)?$value:array(),static function($x){return is_string($x)&&$x!=='';}):self::value($value);
            // Emptied on purpose. Without it, the default of the widget would come back, such as a sample text.
            if($value===null&&($controls!==null?isset($controls[$key])&&self::emptied($controls[$key])!==null:preg_match(self::EMPTIED,$key)))$value='';
            if($value!==null&&$value!==array())$settings[$key]=$value;
        }
        return array('kind'=>$kind,'widget'=>$widget,'settings'=>$settings,'kids'=>$kids);
    }
    private static function object($kind,$widget) {
        if(!class_exists('\Elementor\Plugin'))return null;
        $e=\Elementor\Plugin::$instance;
        return ($kind==='widget'?$e->widgets_manager->get_widget_types($widget):$e->elements_manager->get_element_types($kind))?:null;
    }
    // The empty value of a control that has a default, or null when empty is nothing special for it.
    private static function emptied($c) {
        $default=$c['default']??'';$type=(string)($c['type']??'');
        if(in_array($type,array('text','textarea','wysiwyg','switcher','select','choose'),true))return is_scalar($default)&&(string)$default!==''?'':null;
        if($type==='icons')return !empty($default['value'])?array('value'=>'','library'=>''):null;
        if($type==='url')return !empty($default['url'])?array('url'=>'','is_external'=>'','nofollow'=>''):null;
        return null;
    }
    // Null when there is nothing in it. Images, links and own SVG files are remembered only as such.
    private static function value($v,$depth=0) {
        if($v===null||$v===''||$depth>8)return null;
        if(is_string($v))return ($v=trim(preg_replace('/\s+/u',' ',str_replace("\xC2\xA0",' ',html_entity_decode(wp_strip_all_tags(preg_replace('/<(?:br|\/p|\/li|\/h\d)[^>]*>/i',' ',$v)),ENT_QUOTES,'UTF-8')))))===''?null:mb_substr($v,0,1200);
        if(!is_array($v))return is_scalar($v)?$v:null;
        if(array_key_exists('url',$v)){
            if(array_key_exists('is_external',$v)||array_key_exists('nofollow',$v)||array_key_exists('custom_attributes',$v))return !empty($v['url'])?array('rf'=>'link'):null;
            return !empty($v['url'])||!empty($v['id'])?array('rf'=>'image'):null;
        }
        if(array_key_exists('library',$v))return $v['library']==='svg'||is_array($v['value']??null)?array('rf'=>'icon'):(empty($v['value'])?null:array('value'=>(string)$v['value'],'library'=>(string)$v['library']));
        if(isset($v['unit'])||isset($v['isLinked'])){
            $has=array_filter(array_diff_key($v,array('unit'=>1,'isLinked'=>1,'sizes'=>1)),static function($x){return $x!==''&&$x!==null&&!is_array($x);});
            return $has?$has+array_intersect_key($v,array('unit'=>1,'isLinked'=>1)):null;
        }
        $out=array();$list=array_keys($v)===range(0,count($v)-1);
        foreach($v as $key=>$x){
            if($key==='_id'||preg_match('/custom_(?:css|js|code)|attributes/i',(string)$key))continue;
            $x=$key==='__globals__'&&is_array($x)?(array_filter($x,static function($y){return is_string($y)&&$y!=='';})?:null):self::value($x,$depth+1);
            if($x!==null)$out[$key]=$x;
            elseif($list)$out[$key]=array();
            elseif($depth>0&&preg_match(self::EMPTIED,(string)$key))$out[$key]='';
        }
        return $out?($list?array_values($out):$out):null;
    }

    // ---- V4 elements become classic ones ----

    private static function plain($v) {
        while(is_array($v)&&array_key_exists('$$type',$v))$v=$v['value']??null;
        return $v;
    }
    private static function classic($el,$label,&$state,$make) {
        $state['v4']=true;$state['count']++;
        $s=is_array($el['settings']??null)?$el['settings']:array();$get=static function($key) use ($s){return self::plain($s[$key]??null);};
        $name=self::value((string)($el['editor_settings']['title']??''));
        $box=in_array($label,array('e-flexbox','e-div-block','e-grid','e-tab-content','e-accordion-item-content'),true);
        $widget=array('e-heading'=>'heading','e-paragraph'=>'text-editor','e-button'=>'button','e-image'=>'image','e-svg'=>'icon','e-divider'=>'divider','e-youtube'=>'video','e-self-hosted-video'=>'video','e-tabs'=>'nested-tabs','e-accordion'=>'nested-accordion')[$label]??'';
        $out=array('kind'=>$box?'container':'widget','widget'=>$widget,'settings'=>self::styles($el,$label,$box),'kids'=>array());
        if($name)$out['settings']['_title']=$name;
        if($box){
            $out['settings']+=array('content_width'=>'full');
            $out['kids']=$make($el['elements']??array());
            return $out;
        }
        $text=static function($v){$v=self::plain($v);if(is_array($v))$v=self::plain($v['content']??null);return self::value(is_string($v)?$v:'');};
        if($label==='e-heading')$out['settings']+=array('title'=>$text($s['title']??null)?:'Heading','header_size'=>in_array($get('tag'),array('h1','h2','h3','h4','h5','h6','div','span','p'),true)?$get('tag'):'h2');
        elseif($label==='e-paragraph')$out['settings']['editor']=$text($s['paragraph']??null)?:'Text';
        elseif($label==='e-button')$out['settings']['text']=$text($s['text']??null)?:'Button';
        elseif($label==='e-image')$out['settings']['image']=array('rf'=>'image');
        elseif($label==='e-svg')$out['settings']+=array('selected_icon'=>array('rf'=>'icon'),'size'=>array('unit'=>'px','size'=>24));
        elseif($widget==='nested-tabs'||$widget==='nested-accordion'){
            // The titles and the contents stand in two lists, or one inside the other.
            $titles=array();$bodies=array();
            $walk=static function($list) use (&$walk,&$titles,&$bodies,&$state,$make,$text){
                foreach(is_array($list)?$list:array() as $kid){
                    $t=(string)($kid['widgetType']??'')?:(string)($kid['elType']??'');
                    if($t==='e-tab'||$t==='e-accordion-item-title'||$t==='e-accordion-item-header'){
                        $words='';
                        $read=static function($l) use (&$read,&$words,$text){foreach(is_array($l)?$l:array() as $x){foreach(array('title','paragraph','text') as $k)if($words==='')$words=(string)$text($x['settings'][$k]??null);$read($x['elements']??array());}};
                        $read(array($kid));$titles[]=$words?:'Title';
                    }elseif($t==='e-tab-content'||$t==='e-accordion-item-content'){
                        $one=self::slim($kid,$state,1);
                        if($one)$bodies[]=$one;
                    }else $walk($kid['elements']??array());
                }
            };
            $walk($el['elements']??array());
            $n=max(count($bodies),1);$rows=array();
            for($i=0;$i<$n;$i++){$rows[]=array($widget==='nested-tabs'?'tab_title':'item_title'=>$titles[$i]??'Title');if(!isset($bodies[$i]))$bodies[$i]=array('kind'=>'container','widget'=>'','settings'=>array(),'kids'=>array());}
            $out['settings'][$widget==='nested-tabs'?'tabs':'items']=$rows;$out['kids']=$bodies;
        }elseif($widget===''){$state['left'][]=$label;return null;}
        return $out;
    }
    // The local styles of a V4 element. Its global classes are not in the file, so a part of the layout can be missing.
    // Without that part, a negative margin would put elements on top of each other.
    private static function styles($el,$label,$box) {
        $out=$label==='e-grid'?array('container_type'=>'grid'):array();
        $size=static function($v){$v=self::plain($v);return is_array($v)&&isset($v['size'])&&$v['size']!==''&&is_scalar($v['size'])?array('unit'=>(string)($v['unit']??'px'),'size'=>$v['size']):null;};
        $sides=static function($v) use ($size){
            $one=$size($v);
            if($one)return array('unit'=>$one['unit'],'top'=>(string)$one['size'],'right'=>(string)$one['size'],'bottom'=>(string)$one['size'],'left'=>(string)$one['size'],'isLinked'=>true);
            $v=self::plain($v);$r=array('unit'=>'px','isLinked'=>false);$any=false;
            foreach(array('top'=>array('block-start','start-start'),'right'=>array('inline-end','start-end'),'bottom'=>array('block-end','end-end'),'left'=>array('inline-start','end-start')) as $side=>$names)foreach($names as $n){
                $x=is_array($v)?$size($v[$n]??null):null;
                if($x){$r[$side]=(string)$x['size'];$r['unit']=$x['unit'];$any=true;}
            }
            return $any?$r+array('top'=>'0','right'=>'0','bottom'=>'0','left'=>'0'):null;
        };
        foreach(is_array($el['styles']??null)?$el['styles']:array() as $style)foreach(is_array($style['variants']??null)?$style['variants']:array() as $v){
            if(!empty($v['meta']['state']))continue;
            $screen=(string)($v['meta']['breakpoint']??'desktop');$x=$screen==='desktop'?'':(in_array($screen,array('tablet','mobile'),true)?'_'.$screen:null);
            if($x===null)continue;
            foreach(is_array($v['props']??null)?$v['props']:array() as $p=>$raw){
                $word=self::plain($raw);$word=is_string($word)?$word:'';$n=$size($raw);
                if($box){
                    if($p==='flex-direction'&&$word)$out['flex_direction'.$x]=$word;
                    elseif($p==='justify-content'&&$word)$out['flex_justify_content'.$x]=$word;
                    elseif($p==='align-items'&&$word)$out['flex_align_items'.$x]=str_replace(array('start','end'),array('flex-start','flex-end'),str_replace('flex-','',$word));
                    elseif($p==='flex-wrap'&&$word)$out['flex_wrap'.$x]=$word;
                    elseif($p==='gap'){
                        $g=self::plain($raw);$row=$n?:(is_array($g)?$size($g['row']??null):null);$col=$n?:(is_array($g)?$size($g['column']??null):null);
                        if($row||$col)$out['flex_gap'.$x]=array('unit'=>($row?:$col)['unit'],'size'=>($col?:$row)['size'],'row'=>(string)($row?:$col)['size'],'column'=>(string)($col?:$row)['size'],'isLinked'=>$row==$col);
                    }
                    elseif($p==='width'&&$n)$out['width'.$x]=$n;
                    elseif($p==='min-height'&&$n)$out['min_height'.$x]=$n;
                    elseif($p==='grid-template-columns'&&$n){$out['container_type']='grid';$out['grid_columns_grid'.$x]=array('unit'=>'fr','size'=>$n['size']);}
                    elseif($p==='background'){
                        $bg=self::plain($raw);$c=is_array($bg)?self::color($bg['color']??null):null;
                        if($c!==null){$out['background_background']='classic';if($c!=='')$out['background_color'.$x]=$c;}
                        if(is_array($bg)&&strpos((string)wp_json_encode($bg),'image-src')!==false){$out['background_background']='classic';$out['background_image']=array('rf'=>'image');}
                    }
                }else{
                    if($p==='width'&&$n&&$label==='e-svg'){if($n['unit']!=='%')$out['size'.$x]=$n;}
                    elseif($p==='width'&&$n){$out['_element_width'.$x]='initial';$out['_element_custom_width'.$x]=$n;}
                    elseif($p==='color'&&($c=self::color($raw)))$out[$label==='e-heading'?'title_color':($label==='e-svg'?'primary_color':'text_color').$x]=$c;
                    elseif($p==='text-align'&&$word)$out['align'.$x]=str_replace(array('start','end'),array('left','right'),$word);
                    elseif($p==='font-size'&&$n&&$label!=='e-image'){$out['typography_typography']='custom';$out['typography_font_size'.$x]=$n;}
                    elseif($p==='height'&&$n&&$label==='e-image')$out['height'.$x]=$n;
                    elseif($p==='object-fit'&&$word&&$label==='e-image')$out['object-fit'.$x]=$word;
                }
                if($p==='padding'&&($d=$sides($raw)))$out[($box?'':'_').'padding'.$x]=$d;
                elseif($p==='margin'&&($d=$sides($raw))&&strpos(wp_json_encode($d),'"-')===false)$out[($box?'':'_').'margin'.$x]=$d;
                elseif($p==='border-radius'&&($d=$sides($raw)))$out[($box?'border_radius':($label==='e-image'?'image_border_radius':'_border_radius')).$x]=$d;
            }
        }
        return $out;
    }
    // A typed-in color, or '' for a variable whose value is not in the file.
    private static function color($raw) {
        $type=is_array($raw)?(string)($raw['$$type']??''):'';$v=self::plain($raw);
        return $raw===null?null:($type==='color'&&is_string($v)?$v:'');
    }

    // ---- The styles of this site ----

    private static function rgb($hex) {
        $hex=trim((string)$hex);
        if(preg_match('/^rgba?\(\s*([\d.]+)[\s,]+([\d.]+)[\s,]+([\d.]+)(?:[\s,\/]+([\d.]+)(%?))?\s*\)$/i',$hex,$m))return array((float)$m[1],(float)$m[2],(float)$m[3],isset($m[4])?(float)$m[4]/($m[5]?100:1):1.0);
        $h=ltrim($hex,'#');
        if(strlen($h)===3||strlen($h)===4)$h=preg_replace('/(.)/','$1$1',$h);
        if(!preg_match('/^(?:[0-9a-f]{6}|[0-9a-f]{8})$/iD',$h))return null;
        return array(hexdec(substr($h,0,2)),hexdec(substr($h,2,2)),hexdec(substr($h,4,2)),strlen($h)===8?hexdec(substr($h,6))/255:1.0);
    }
    private static function light($c) {
        return (0.299*$c[0]+0.587*$c[1]+0.114*$c[2])/255;
    }
    private static function vivid($c) {
        return max($c[0],$c[1],$c[2])-min($c[0],$c[1],$c[2])>60;
    }
    private static function px($v) {
        if(!is_array($v)||!isset($v['size'])||$v['size']==='')return 0;
        $unit=(string)($v['unit']??'px');
        if($unit==='custom'){
            // clamp() grows up to its last value.
            if(!preg_match_all('/([\d.]+)(rem|em|px)/',(string)$v['size'],$m,PREG_SET_ORDER))return 0;
            $last=end($m);
            return (float)$last[1]*($last[2]==='px'?1:16);
        }
        return is_numeric($v['size'])?(float)$v['size']*(in_array($unit,array('rem','em'),true)?16:($unit==='px'?1:0)):0;
    }
    private static function site() {
        $kit=\Elementor\Plugin::$instance->kits_manager->get_active_kit();
        $site=array('colors'=>array(),'fonts'=>array(),'brand'=>'accent','light'=>'');
        foreach(array('system_colors','custom_colors') as $key)foreach((array)$kit->get_settings($key) as $c){
            $rgb=is_array($c)?self::rgb($c['color']??''):null;
            if($rgb)$site['colors'][(string)$c['_id']]=array('title'=>(string)($c['title']??''),'color'=>strtoupper((string)$c['color']),'rgb'=>$rgb);
        }
        foreach(array('system_typography','custom_typography') as $key)foreach((array)$kit->get_settings($key) as $f){
            $px=is_array($f)?self::px($f['typography_font_size']??null):0;
            if($px)$site['fonts'][(string)$f['_id']]=array('title'=>(string)($f['title']??''),'px'=>$px,'weight'=>(int)($f['typography_font_weight']??400)?:400);
        }
        $most=0;
        foreach($site['colors'] as $id=>$c)if($c['rgb'][3]>.95&&self::light($c['rgb'])>max(.6,$most)){$most=self::light($c['rgb']);$site['light']=$id;}
        // The color of the buttons is the one that stands out on this site.
        $saved=get_post_meta($kit->get_main_id(),'_elementor_page_settings',true);
        if(is_array($saved)&&preg_match('/\?id=([\w-]+)$/D',(string)($saved['__globals__']['button_background_color']??''),$m)&&isset($site['colors'][$m[1]]))$site['brand']=$m[1];
        return $site;
    }
    // The global color that does the job of a color in the file. The app can choose another one.
    private static function match($color,$site,$wish) {
        foreach($wish as $was=>$now)if(strcasecmp((string)$was,(string)$color)===0){
            $now=preg_replace('~^globals/colors\?id=~','',(string)$now);
            if(!isset($site['colors'][$now]))self::stop('There is no global color "'.$now.'". Use one of: '.implode(', ',array_keys($site['colors'])).'.');
            return $now;
        }
        // The four names that every Elementor site has keep their meaning.
        if(in_array($color,self::NAMES,true))return isset($site['colors'][$color])?$color:'';
        $c=$color[0]==='#'||stripos($color,'rgb')===0?self::rgb($color):null;
        if(!$c||!$site['colors'])return '';
        $light=self::light($c);
        if(self::vivid($c)&&$c[3]>.6&&$light>.2&&$light<.88&&isset($site['colors'][$site['brand']]))return $site['brand'];
        $best='';$least=INF;
        foreach($site['colors'] as $id=>$g){
            // A quiet color is matched with a quiet one, by how light and how see-through it is.
            $far=abs(self::light($g['rgb'])-$light)+1.5*abs($g['rgb'][3]-$c[3])+(self::vivid($g['rgb'])&&!self::vivid($c)?.25:0);
            if($far<$least){$least=$far;$best=$id;}
        }
        return $best;
    }
    private static function font($px,$weight,$site) {
        $best='';$least=INF;
        foreach($site['fonts'] as $id=>$f){
            $far=abs(log($f['px']/$px))+abs($f['weight']-$weight)/4000;
            if($far<$least){$least=$far;$best=$id;}
        }
        return $best;
    }
    // The space around a normal section, as the finished sections of the homepage have it.
    private static function space() {
        $suffixes=array_keys(Raddito_Flow_Design_Check::SECTION);$seen=array();$count=array();
        $home=get_option('show_on_front')==='page'?(int)get_option('page_on_front'):0;
        $data=$home?json_decode((string)get_post_meta($home,'_elementor_data',true),true):array();
        foreach(array_slice(is_array($data)?$data:array(),1) as $el){
            $p=is_array($el['settings']??null)?$el['settings']:array();
            if(($p['padding']['unit']??'')!=='rem'||(float)($p['padding']['left']??0)<=0||(float)($p['padding']['top']??0)<=0||empty($el['elements']))continue;
            $own=array();
            foreach($suffixes as $x)if(is_array($p['padding'.$x]??null)&&($p['padding'.$x]['top']??'')!=='')$own['padding'.$x]=$p['padding'.$x];
            $key=md5(serialize($own));$seen[$key]=$own;$count[$key]=($count[$key]??0)+1;
        }
        if($count){arsort($count);return array($seen[key($count)],'the finished sections of the homepage');}
        $out=array();
        foreach(Raddito_Flow_Design_Check::SECTION as $x=>$v)$out['padding'.$x]=array('unit'=>'rem','top'=>(string)$v[0],'right'=>(string)$v[1],'bottom'=>(string)$v[0],'left'=>(string)$v[1],'isLinked'=>false);
        return array($out,'the standard of the project');
    }

    // ---- Making a section for this site ----

    // Returns the elements for edit_design, and what was changed and is left to fill in.
    public static function make($name,$wish=array(),$inside=false) {
        $post=self::find($name);
        if(!$post)self::stop('There is no JSON section "'.$name.'" in the library. Call list_json_sections, or send the file with start_json_upload.');
        $data=self::data($post);
        $run=(object)array('site'=>self::site(),'wish'=>$wish,'type'=>$data['type'],'colors'=>array(),'fonts'=>array(),'choose'=>array(),'fill'=>array(),'instead'=>array(),'form'=>$data['form'],'dark'=>false,'picture'=>false,'pale'=>false);
        $list=array();
        foreach($data['tree'] as $el){
            $one=self::element($el,$run);
            if($one)$list[]=$one;
        }
        if(!$list)self::stop('Nothing in this JSON section can be used on this site.');
        list($space,$from)=self::space();
        foreach($list as $i=>$el)$list[$i]=self::frame($el,$inside?array():$space,$data['type']);
        // Inside another container, that one has the space already.
        $about=array('type'=>$data['type'],'space'=>$inside?'None of its own, because it stands inside another container.':'Taken from '.$from.'.');
        foreach($run->colors as $was=>$x)$about['colors'][]=$was.' ('.$x[1].') → '.($x[0]!==''?$x[0].' '.$run->site['colors'][$x[0]]['color']:'left out');
        foreach($run->fonts as $was=>$x)$about['fonts'][]=$was.' → '.$x;
        if($run->pale)$about['light_text']='Some of the text is white or very light, but nothing dark lies behind it here. In the file it probably lies on a picture. Give it a dark background or set darker text colors.';
        if($run->choose)$about['choose_color']=$run->choose;
        if($run->instead)$about['build_yourself']=array_values(array_unique($run->instead));
        if($run->form)$about['form_fields']=$run->form;
        $about['fill']=$run->fill;
        return array($list,$about);
    }
    private static function id() {
        return substr(bin2hex(random_bytes(4)),0,7);
    }
    private static function element($el,$run) {
        $widget=$el['widget'];$plugin=\Elementor\Plugin::$instance;
        $menu=$widget==='jkit_nav_menu';
        if($menu&&$plugin->widgets_manager->get_widget_types('ekit-nav-menu')){$widget='ekit-nav-menu';$el['settings']=array_intersect_key($el['settings'],array('_title'=>1));}
        if($widget==='jkit_button'&&$plugin->widgets_manager->get_widget_types('button')){
            // One kind of button on the site: its look comes from the theme style.
            $b=$el['settings'];$own=array();$widget='button';
            foreach($b as $k=>$v)if($k[0]==='_'&&$k!=='__globals__')$own[$k]=$v;
            $own['text']=is_string($b['sg_content_label']??null)?$b['sg_content_label']:'Button';
            if(isset($b['sg_content_link']))$own['link']=$b['sg_content_link'];
            if(($b['sg_content_icon_enable']??'')==='yes'&&isset($b['sg_content_icon'])){$own['selected_icon']=$b['sg_content_icon'];$own['icon_align']=($b['sg_content_icon_position']??'before')==='after'?'row-reverse':'row';}
            $el['settings']=$own;
        }
        $object=self::object($el['kind'],$widget);
        $id=self::id();
        if(!$object){
            $use=array();
            foreach(self::INSTEAD[$widget]??array() as $w)if($plugin->widgets_manager->get_widget_types($w)&&!$use)$use[]=$w;
            $run->instead[]=$widget.($use?': use '.$use[0]:': use a matching widget from list_widgets').' in the empty container '.$id;
            return array('id'=>$id,'elType'=>'container','settings'=>array('_title'=>'Missing: '.$widget,'content_width'=>'full'),'elements'=>array());
        }
        $open=array();
        $settings=self::settings($el['settings'],$object->get_controls(),$run,$open,$widget,$object);
        // A background without a color, because the file only names a color of its own site.
        $named=isset($el['settings']['__globals__']['background_color']);
        if($named&&$el['kind']!=='widget'&&($settings['background_background']??'')==='classic'&&empty($settings['background_color'])&&empty($settings['background_image'])&&!isset($settings['__globals__']['background_color']))$run->choose[]=$id.' '.$el['kind'].': background_color';
        // One H1 on a page, and the hero has it.
        if($widget==='heading'&&($settings['header_size']??'')==='h1'&&$run->type!=='hero')unset($settings['header_size']);
        if($widget==='ekit-nav-menu'){unset($settings['elementskit_nav_menu']);$open[]='elementskit_nav_menu';}
        if($widget==='metform'){unset($settings['mf_form_id']);$open[]='mf_form_id';}
        if($open)$run->fill[]=$id.' '.($widget?:$el['kind']).': '.implode(', ',array_unique($open));
        $out=array('id'=>$id,'elType'=>$el['kind'],'settings'=>$settings,'elements'=>array());
        if($widget!=='')$out['widgetType']=$widget;
        $before=array($run->dark,$run->picture);
        if($el['kind']!=='widget'&&!empty($settings['background_background'])){
            $link=preg_match('/\?id=([\w-]+)$/D',(string)($settings['__globals__']['background_color']??''),$m)?($run->site['colors'][$m[1]]['rgb']??null):null;
            if($link?$link[3]>.5:$named)$run->dark=$link&&self::light($link)<.55;
            if($link)$run->picture=false;
            if(!empty($settings['background_image'])){$run->dark=false;$run->picture=true;}
        }
        foreach($el['kids'] as $kid){$one=self::element($kid,$run);if($one)$out['elements'][]=$one;}
        list($run->dark,$run->picture)=$before;
        return $out;
    }
    private static function words($text,$label) {
        $n=max(1,count(preg_split('/\s+/u',$text)));
        return '['.$label.': '.$n.($n===1?' word]':' words]');
    }
    // The settings that this site's own version of the element knows, with this site's colors and fonts.
    private static function settings($s,$controls,$run,&$open,$widget,$object) {
        $out=array();$globals=is_array($s['__globals__']??null)?$s['__globals__']:array();$links=array();
        $title=is_string($s['_title']??null)?$s['_title']:'';
        unset($s['__globals__'],$s['_title']);
        // All values as Elementor would see them, to know which settings are in use.
        $all=array();
        foreach($controls as $k=>$c)if(isset($c['default']))$all[$k]=$c['default'];
        foreach($s as $k=>$v)$all[$k]=is_array($v)&&isset($v['rf'])?array('url'=>'x','id'=>'1','value'=>'x','library'=>'x'):$v;
        foreach($globals as $k=>$v)if(empty($all[$k]))$all[$k]='x';
        // Font groups first: one global font takes the place of size, weight, family and the rest.
        $groups=array();
        foreach(array_merge(array_keys($s),array_keys($globals)) as $key)if(substr((string)$key,-11)==='_typography'&&isset($controls[$key]))$groups[substr((string)$key,0,-11)]=$key;
        foreach($groups as $prefix=>$key){
            $px=self::px($s[$prefix.'_font_size']??null);$weight=(int)($s[$prefix.'_font_weight']??400)?:400;
            foreach(array_keys($s) as $k)if($k===$key||preg_match('/^'.preg_quote($prefix,'/').'_(?:font_family|font_size|font_weight|font_style|text_transform|text_decoration|line_height|letter_spacing|word_spacing)/',(string)$k))unset($s[$k]);
            // A button looks like the other buttons of the site.
            if($widget==='button'||!$px)continue;
            $id=self::font($px,$weight,$run->site);
            if($id===''||!isset($controls[$key]))continue;
            $links[$key]='globals/typography?id='.$id;
            $run->fonts[self::trim($px/16).'rem '.$weight]=$run->site['fonts'][$id]['title'].' ('.self::trim($run->site['fonts'][$id]['px']/16).'rem)';
        }
        foreach($globals as $key=>$link){
            // Another site's color names mean nothing here, except the four that every site has.
            if(substr((string)$key,-11)==='_typography'||!preg_match('/\?id=([\w-]+)$/D',(string)$link,$m))continue;
            $s[$key]=self::PLAIN[$m[1]]??(isset($s[$key])&&!in_array($m[1],self::NAMES,true)?$s[$key]:'@'.$m[1]);
        }
        foreach($s as $key=>$value){
            $key=(string)$key;$base=preg_replace(self::SUFFIX,'',$key);$c=$controls[$key]??($controls[$base]??null);
            if(!$c||$value===null||!$object->is_control_visible($c,$all,$controls))continue;
            $type=(string)($c['type']??'');
            if($value===''){
                if($key===$base&&($none=self::emptied($c))!==null)$out[$key]=$none;
                continue;
            }
            if($widget==='button'&&preg_match('/color|background|border|shadow|^text_padding|^button_/',$key)&&$key[0]!=='_')continue;
            if($type==='color'){
                if(!is_string($value)||$value==='')continue;
                if(is_string($c['default']??null)&&strcasecmp($c['default'],$value)===0)continue;
                $was=$value[0]==='@'?substr($value,1):strtoupper($value);
                $now=self::match($was,$run->site,$run->wish);
                $run->colors[$was]=array($now,($run->colors[$was][1]??0)+1);
                // On a dark background the text has to be light, also when the file only names its color.
                if($now===''&&preg_match('/(?:border|divider)_color$/',$base))$now=self::match($run->dark?'#FFFFFF29':'#DDDDDD',$run->site,array());
                $words=preg_match('/^(?!.*(?:hover|active|background|border|shadow)).*(?:title|text|heading|desc|description|number|menu|item|icon)_color(?:_responsive)?$/',$base);
                if($words&&$run->dark&&$now!==$run->site['brand']&&($now===''||self::light($run->site['colors'][$now]['rgb'])<.45))$now=$run->site['light'];
                elseif($words&&!$run->dark&&!$run->picture&&$now!==''&&self::light($run->site['colors'][$now]['rgb'])>.8)$run->pale=true;
                if($now!=='')$links[$key]='globals/colors?id='.$now;
                continue;
            }
            $mark=is_array($value)?($value['rf']??''):'';
            if($mark==='image'){
                if($type==='gallery'){$open[]=$key;continue;}
                $value=array('id'=>'','url'=>\Elementor\Utils::get_placeholder_image_src());$open[]=$key;
            }elseif($mark==='link'){
                if($type!=='url')continue;
                $value=array('url'=>'#','is_external'=>'','nofollow'=>'');$open[]=$key;
            }elseif($mark==='icon'){
                $value=array('value'=>'fas fa-circle','library'=>'fa-solid');$open[]=$key;
            }elseif(in_array($type,array('text','textarea','wysiwyg','code'),true)){
                if(!is_scalar($value))continue;
                $value=(string)$value;
                // Grid lines, sizes, step numbers such as 01 and symbols such as + are layout, not text.
                if(!preg_match('/^(?:_|grid_)/',$key)&&!preg_match('/^(?:0\d\.?|[\d.]+(?:px|rem|em|vw|vh)|[^\d\p{L}]{1,3}|[^\d\p{L}]?\p{L}[^\d\p{L}]?)$/u',$value)){
                    // Counters calculate with their number, even where it is a text setting.
                    if(preg_match('/(?:^|_)number$/',$key)&&preg_match('/^[\d.,\s]+$/',$value)){$out[$key]='0';$open[]=$key;continue;}
                    $label=preg_match('/desc|editor|content|(?:text|prefix|suffix)$/',$key)&&$widget!=='button'?'Text':(preg_match('/title|heading/',$key)?'Heading':($widget==='button'?'Button':trim((string)($c['label']??''))));
                    $value=self::words($value,preg_replace('/[\[\]:]/','',mb_substr($label?:'Text',0,40)));
                    if($type==='wysiwyg')$value='<p>'.$value.'</p>';
                    $open[]=$key;
                }
            }elseif($key==='starting_number')continue;
            elseif($type==='number'&&preg_match('/(?:^|_)(?:number|price)$/',$key)){$value=0;$open[]=$key;}
            elseif(in_array($type,array('date_time','hidden','raw_html','button','heading'),true))continue;
            elseif($type==='gallery'){$open[]=$key;continue;}
            elseif(substr($type,-8)==='repeater'){
                if(!is_array($value))continue;
                $rows=array();
                foreach(array_values($value) as $i=>$row){
                    if(!is_array($row))continue;
                    $inner=array();$fields=(array)($c['fields']??array());
                    if(isset($fields[0]['name']))$fields=array_column($fields,null,'name');
                    $one=self::settings($row,$fields,$run,$inner,$widget,$object);
                    foreach($inner as $k)$open[]=$key.'['.$i.'].'.$k;
                    $rows[]=array('_id'=>self::id())+$one;
                }
                $value=$rows;
            }elseif(is_array($value)){
                if(isset($value['color'])){
                    // A shadow in the color of another brand does not belong here.
                    $rgb=self::rgb($value['color']);
                    if($rgb&&self::vivid($rgb))continue;
                }
                $value=self::rem($key,$value,$c);
            }
            if($key===$base&&isset($c['default'])&&$c['default']==$value)continue;
            $out[$key]=$value;
        }
        if($links)$out['__globals__']=$links;
        return ($title!==''?array('_title'=>mb_substr($title,0,60)):array())+$out;
    }
    private static function trim($n) {
        return rtrim(rtrim(number_format((float)$n,3,'.',''),'0'),'.');
    }
    private static function rem($key,$v,$control) {
        if(($v['unit']??'')!=='px'||!preg_match('/padding|margin|gap|space|spacing/',$key)||preg_match('/letter|word|border/',$key)||!in_array('rem',(array)($control['size_units']??array()),true))return $v;
        foreach(array('top','right','bottom','left','size','row','column') as $k)if(isset($v[$k])&&is_numeric($v[$k])){$n=self::trim($v[$k]/16);$v[$k]=$k==='size'?(float)$n:$n;}
        $v['unit']='rem';
        return $v;
    }
    // Side space and content width belong to the site, and stand once on the outer container.
    private static function frame($el,$space,$type) {
        if($el['elType']!=='container')return $el;
        $s=$el['settings'];$own=in_array($type,array('header','hero','footer','cta','slider'),true);
        $kid=count($el['elements'])===1&&$el['elements'][0]['elType']==='container'?$el['elements'][0]['settings']:null;
        // An inner box with its own background is a card, and keeps its space.
        $merge=$kid!==null&&empty($kid['background_background'])&&empty($kid['border_border']);
        $side=static function($s,$x,$k){return self::px(array('unit'=>$s['padding'.$x]['unit']??'px','size'=>$s['padding'.$x][$k]??''));};
        $wide=($s['content_width']??'boxed')==='full'&&!$side($s,'','left')&&!$side($s,'','right')&&!($merge&&(($kid['content_width']??'boxed')!=='full'||$side($kid,'','left')));
        $new=array();
        foreach($space as $key=>$p){
            $x=substr($key,7);
            if($own&&($x===''||isset($s[$key])||($merge&&isset($kid[$key]))))foreach(array('top','bottom') as $k)$p[$k]=self::trim(($side($s,$x,$k)+($merge?$side($kid,$x,$k):0))/16);
            elseif($own){unset($p['top'],$p['bottom']);$p+=array('top'=>$new['padding']['top'],'bottom'=>$new['padding']['bottom']);}
            // A section that runs from edge to edge on purpose stays that way.
            if($wide&&$own)$p['left']=$p['right']='0';
            $p['isLinked']=false;$new[$key]=$p;
        }
        if(!$space)$new['padding']=array('unit'=>'rem','top'=>'0','right'=>'0','bottom'=>'0','left'=>'0','isLinked'=>true);
        foreach(array_keys($s) as $key)if(preg_match('/^(?:padding|boxed_width)(?:_|$)/',$key))unset($s[$key]);
        $el['settings']=$s+$new;
        if($merge){
            foreach(array_keys($kid) as $key)if(preg_match('/^(?:padding|boxed_width)(?:_|$)/',$key))unset($kid[$key]);
            $el['elements'][0]['settings']=$kid+array('padding'=>array('unit'=>'rem','top'=>'0','right'=>'0','bottom'=>'0','left'=>'0','isLinked'=>true));
        }
        return $el;
    }

    // ---- What the AI app reads ----

    private static function amount($v) {
        if(!is_array($v))return is_scalar($v)?(string)$v:'';
        $u=(string)($v['unit']??'px');$u=$u==='custom'?'':$u;
        if(isset($v['top'])||isset($v['left'])){$l=array();foreach(array('top','right','bottom','left') as $k)$l[]=self::trim((float)($v[$k]??0));return (count(array_unique($l))===1?$l[0]:implode(' ',$l)).$u;}
        if(isset($v['row'])&&isset($v['column'])&&$v['row']!==$v['column'])return $v['row'].' '.$v['column'].$u;
        return ($v['size']??($v['row']??'')).$u;
    }
    private static function line($el) {
        $s=$el['settings'];$bits=array();
        $say=static function($key,$name) use ($s,&$bits){
            foreach(array('','_tablet','_mobile') as $x)if(isset($s[$key.$x])&&($t=self::amount($s[$key.$x]))!==''&&!preg_match('/^0(?:px|rem|%|em)?$/',$t))$bits[]=$name.($x?' on '.substr($x,1):'').' '.$t;
        };
        if($el['kind']!=='widget'){
            $grid=($s['container_type']??'')==='grid';
            $bits[]=$grid?'grid':(string)($s['flex_direction']??'column');
            if($grid)$say('grid_columns_grid','columns');
            foreach(array('_tablet','_mobile') as $x)if(isset($s['flex_direction'.$x]))$bits[]=$s['flex_direction'.$x].' on '.substr($x,1);
            $say('width','width');$say('flex_justify_content','justify');$say('flex_align_items','align');$say('flex_wrap','wrap');$say('flex_gap','gap');$say('grid_gaps','gap');$say('padding','padding');$say('min_height','min height');$say('border_radius','radius');
            if(!empty($s['background_image']))$bits[]='background image';
            elseif(!empty($s['background_background'])){
                $c=self::rgb(is_string($s['background_color']??null)?$s['background_color']:'');
                $bits[]=$c?(self::vivid($c)&&self::light($c)>.2&&self::light($c)<.88?'brand color':(self::light($c)<.4?'dark':'light')).' background':'background'.(preg_match('/\?id=([\w-]+)$/D',(string)($s['__globals__']['background_color']??''),$m)?' '.$m[1]:'');
            }
            if(!empty($s['border_border']))$bits[]='border';
        }else{
            foreach(array('typography','title_typography','heading_typography') as $p)if(isset($s[$p.'_font_size'])){$bits[]='font '.self::amount($s[$p.'_font_size']).(isset($s[$p.'_font_weight'])?' '.$s[$p.'_font_weight']:'');break;}
            $say('_element_custom_width','width');$say('align','align');$say('position','icon');$say('height','height');
            foreach($s as $key=>$v)if(is_array($v)&&isset($v[0])&&is_array($v[0])&&count($v)>1){$bits[]=count($v).' items';break;}
        }
        if(($s['position']??'')==='absolute'||($s['_position']??'')==='absolute')$bits[]='absolute';
        return ($el['widget']?:$el['kind']).($bits?' ('.implode(', ',$bits).')':'');
    }
    private static function text($s) {
        foreach(array('title','title_text','sg_title_text','sg_title_before','editor','description_text','text','sg_content_text') as $key)if(!empty($s[$key])&&is_string($s[$key]))return mb_substr($s[$key],0,60);
        return '';
    }
    private static function shape($el) {
        return self::line($el).'{'.implode(',',array_map(array(__CLASS__,'shape'),$el['kids'])).'}';
    }
    private static function outline($list,$depth=0) {
        $out='';$n=count($list);
        for($i=0;$i<$n;$i++){
            $el=$list[$i];$same=0;
            // Five equal cards are described once.
            while($el['kids']&&isset($list[$i+$same+1])&&self::shape($list[$i+$same+1])===self::shape($el))$same++;
            $name=is_string($el['settings']['_title']??null)?' "'.$el['settings']['_title'].'"':'';$text=self::text($el['settings']);
            $out.=str_repeat('  ',$depth).'- '.self::line($el).$name.($text!==''?': '.$text:'')."\n".self::outline($el['kids'],$depth+1);
            if($same)$out.=str_repeat('  ',$depth).'- '.$same.' more like this'."\n";
            $i+=$same;
        }
        return $out;
    }
    // Finished sections on the site that seem to be of the same type, by their name.
    private static function similar($type) {
        $word=rtrim(strtok($type,'-'),'s');$out=array();
        if(strlen($word)<3)return $out;
        $home=get_option('show_on_front')==='page'?(int)get_option('page_on_front'):0;
        $posts=get_posts(array('post_type'=>'page','post_status'=>array('publish','draft','private'),'numberposts'=>60,'meta_key'=>'_elementor_edit_mode','meta_value'=>'builder'));
        foreach(array('header','footer') as $part)if($type===$part&&($p=Raddito_Flow_Setup::shell($part))&&Raddito_Flow_Setup::designed($p))$out[]=array('design'=>(int)$p->ID,'in'=>$p->post_title,'element_id'=>null,'name'=>ucfirst($part));
        usort($posts,static function($a,$b) use ($home){return ($b->ID===$home)<=>($a->ID===$home);});
        foreach($posts as $p){
            $data=json_decode((string)get_post_meta($p->ID,'_elementor_data',true),true);
            foreach(is_array($data)?$data:array() as $el){
                $name=is_string($el['settings']['_title']??null)?$el['settings']['_title']:'';
                if($name!==''&&stripos($name,$word)!==false&&!empty($el['elements']))$out[]=array('design'=>(int)$p->ID,'in'=>$p->post_title,'element_id'=>(string)($el['id']??''),'name'=>$name);
                if(count($out)>7)return $out;
            }
        }
        return $out;
    }
    public static function read($name) {
        $post=self::find($name);
        if(!$post)self::stop('There is no JSON section "'.$name.'" in the library. Call list_json_sections. If the file is in the folder of the project, send it with start_json_upload.');
        $d=self::data($post);
        $out=array('name'=>$post->post_name,'type'=>$d['type'],'elements'=>$d['elements'],'how'=>self::HOW,'on_this_site'=>self::similar($d['type']));
        if($d['v4'])$out['v4']='This file was made with Elementor V4. It is turned into classic elements, but its global classes are not in the file, so columns, gaps and sizes can be missing. Compare it with the preview or ask the user for a picture.';
        if($d['form'])$out['form_fields']=$d['form'];
        if($d['left_out'])$out['left_out']=$d['left_out'];
        $text=self::outline($d['tree']);
        return array($out,strlen($text)>40000?substr($text,0,40000)."\n… cut":$text);
    }
    const HOW = array(
        '1. Look at on_this_site. If one of these has the same layout, copy it with the copy operation of edit_design and change only the content.',
        '2. Otherwise insert this layout with edit_design: {"op":"json_section","name":"…","position":…}. It arrives as classic elements with the space, width, colors and fonts of this site. Look at the colors in the answer: a color stands there as a value or as the name that it has in the file. Where it was left out, the default of this site is used. If one does not fit, or a background has no color yet (choose_color), set it, or undo the change and send "colors":{"#D00E00":"accent","80e9723":"primary"} with the ID of a global color of this site.',
        '3. Replace buttons, small labels and cards with the ones that the site already has (find_elements, then copy).',
        '4. Fill in everything under fill. The text comes from the approved design or the user, about as long as the marker says. Never use the text, logo, images, links or menu of the JSON; the outline shows its text only so that you know what stands where.',
        '5. Call check_design, which also finds markers that are still there. Tell the user in one line what you reused and what is new.',
        'If the design of the project shows another layout for this section, ask the user which one to follow.'
    );
}
add_action('init',array('Raddito_Flow_Json','register'));
