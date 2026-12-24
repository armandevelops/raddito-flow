<?php
defined('ABSPATH') || exit;

// The whole way of a project, from the setup to the finished kit, and who does each step: the plugin, the AI app or the user.
// The answers live on the site, so every AI app and every new chat continues at the same place.
final class Raddito_Flow_Project {
    const PLAN = 'raddito_flow_project';
    const PARTS = array('setup'=>'Basic setup','header'=>'Header','footer'=>'Footer','home'=>'Home page','inner'=>'Inner pages','check'=>'Final check','export'=>'Envato export','delivery'=>'Listing and delivery');
    const DESIGN = array('header','footer','home','inner');
    const ANSWERS = array('ai','guide','finished','skip','reopen');
    // Where each group of the setup check is put right in Raddito Flow → Site setup.
    const PLACES = array('Global styles'=>'2 Global styles','Pages'=>'3 Pages','Menus'=>'4 Menus','Header and footer'=>'4 Menus');

    private static function read() {
        $plan=json_decode((string)get_option(self::PLAN,''),true);
        return is_array($plan)?$plan:array();
    }
    private static function write($plan) {
        update_option(self::PLAN,wp_json_encode($plan),false);
    }
    public static function started() {
        return (bool)self::read();
    }
    public static function forget() {
        delete_option(self::PLAN);
    }

    // ---- What is on the site ----

    private static function size($id) {
        $count=static function($list) use (&$count){
            $n=0;
            foreach((array)$list as $el)if(is_array($el))$n+=1+$count($el['elements']??array());
            return $n;
        };
        return $count(json_decode((string)get_post_meta($id,'_elementor_data',true),true));
    }
    private static function design($post) {
        if(!$post)return null;
        $out=array('id'=>(int)$post->ID,'title'=>$post->post_title,'status'=>Raddito_Flow_Setup::status($post),'elements'=>self::size($post->ID));
        return Raddito_Flow_Setup::part($post)!==''?$out+array('made_with'=>Raddito_Flow_Setup::maker($post)):$out;
    }
    private static function home() {
        return get_option('show_on_front')==='page'?get_post((int)get_option('page_on_front')):null;
    }
    private static function inner() {
        $skip=array(get_option('show_on_front')==='page'?(int)get_option('page_on_front'):0,(int)get_option('wp_page_for_privacy_policy'),(int)get_option('page_for_posts'));
        return array_values(array_filter(get_pages(array('sort_column'=>'menu_order,ID','post_status'=>'publish,draft,private')),static function($p) use ($skip){return !in_array((int)$p->ID,$skip,true);}));
    }
    // Every step after the setup: done, skipped or open, who builds it, and the design that is there now.
    private static function parts($plan) {
        $out=array();
        foreach(self::PARTS as $part=>$name){
            if($part==='setup')continue;
            $mine=$plan[$part]??array();
            $row=array('part'=>$part,'name'=>$name,'state'=>$mine['state']??'open','who'=>$mine['who']??null);
            if($part==='inner'){
                $done=$mine['pages']??array();$row['pages']=array();
                foreach(self::inner() as $p)$row['pages'][]=self::design($p)+array('finished'=>$row['state']==='done'||in_array((int)$p->ID,$done,true));
            }elseif(in_array($part,self::DESIGN,true))$row['design']=self::design($part==='home'?self::home():Raddito_Flow_Setup::shell($part));
            $out[$part]=$row;
        }
        return $out;
    }
    // The step that is worked on now. '' means that everything is finished.
    private static function now($plan,$parts,$missing) {
        // Once the design has started, a later slip in the setup is reported but does not stop the work.
        $begun=($plan['setup']['state']??'')!=='';
        foreach($parts as $p)if($p['who']||$p['state']!=='open')$begun=true;
        if($missing&&!$begun)return 'setup';
        foreach($parts as $part=>$p)if($p['state']==='open')return $part;
        return '';
    }
    private static function setup() {
        $missing=array();$look=array();
        foreach(Raddito_Flow_Setup::check() as $c){
            // The header and footer are steps of their own.
            if($c['ok']===true||$c['group']==='Header and footer')continue;
            $row=array('what'=>$c['label'],'detail'=>$c['detail'],'where'=>'Raddito Flow → Site setup → '.(self::PLACES[$c['group']]??'1 Basics'));
            if($c['ok']===false)$missing[]=$row;else $look[]=$row;
        }
        return array($missing,$look);
    }
    private static function exporter() {
        $on=post_type_exists('envato_tk_templates');
        $list=$on?get_posts(array('post_type'=>'envato_tk_templates','post_status'=>'publish','numberposts'=>200,'orderby'=>array('menu_order'=>'ASC','ID'=>'ASC'))):array();
        return array('envato_plugin_active'=>$on,'templates'=>wp_list_pluck($list,'post_title'));
    }

    // ---- What the AI app is told ----

    const BUILDING = array(
        'Follow the approved Figma design or picture exactly. Do not add, leave out or reword anything on your own. Ask for the design if you do not have it.',
        'Look first whether the same kind of section, card, button or form exists on this site already (list_content, read_design, find_elements). Copy it and change only the content.',
        'Use the global colors and fonts of the site. Do not type in a color or font that exists there.',
        'Set space in rem, on the section or widget itself. A standard section has 5rem top and bottom and 2.5rem at the sides, on tablet 3rem and 1.25rem, on mobile 2.5rem and 1.25rem, once on its outer container. Header, hero, footer, banner and call to action follow the design.',
        'Use classic containers and widgets of Elementor, ElementsKit, Jeg Kit and MetForm. No HTML, custom CSS or V4 elements, and as few wrappers and settings as the design needs.',
        'Give each section a short clear name, use one H1 on each page, add alt text to images that say something, and link to real pages.'
    );
    private static function rules($now,$p) {
        $rules=self::BUILDING;
        if($now==='header'||$now==='footer')$rules[]=$p['design']&&$p['design']['made_with']==='Jeg Kit'
            ?'This '.$now.' was made with Jeg Kit and works as it is. Keep it there, unless the user wants to move it to ElementsKit.'
            :'Make the '.$now.' as an ElementsKit template, not with Jeg Kit. For a menu use the ElementsKit Nav Menu widget (ekit-nav-menu). Its setting elementskit_nav_menu takes the slug of the menu, and it has its own mobile menu.';
        if($now!=='check')$rules[]='When the user names one of their JSON sections or files, find it with list_json_sections and follow read_json_section: only its layout counts. Do not use one unless the user asks for it.';
        return $rules;
    }
    private static function ask($now,$p,$save) {
        $name=strtolower($p['name']);
        $built=$now==='inner'?array_filter($p['pages'],static function($x){return $x['elements']&&!$x['finished'];}):($p['design']&&$p['design']['elements']);
        if(!$built)return 'Ask the user one question and wait for the answer: "Should I build the '.$name.', or guide you while you build it yourself?" Then '.$save($now,'ai or guide').'.';
        return ($now==='inner'?'Some inner pages already have a design. Ask the user whether those are finished. If yes, '.$save($now,'finished').' with the page ID of each one'
            :'The site already has a '.$name.' with a design. Ask the user whether it is finished. If yes, '.$save($now,'finished')).'. If not, ask: "Should I go on with it, or guide you while you do it yourself?" Then '.$save($now,'ai or guide').'.';
    }
    private static function say($now,$parts,$missing,$connection,$begun) {
        $edit=$connection['level']==='edit';
        $save=static function($part,$answer) use ($edit){return $edit?'save it with update_project_steps ('.$part.', '.$answer.')':'remember it in this chat, because this connection can only view';};
        if($now==='setup')return 'The basic setup is not complete, so the design does not start yet. Tell the user in a short list what is missing and who can do it. '
            .($edit?'Starter content, theme, plugins and WordPress settings: you, with check_site_setup and apply_site_setup. Tell the user in one line what you will set up, then do it. '
                .(empty($connection['setup'])?'Before that, the user has to open Raddito Flow → AI connection once and click "Allow these too" below this app. ':'')
                :'Starter content, theme, plugins and WordPress settings: the user, with the buttons in Raddito Flow → Site setup → 1 Basics. ')
            .($edit?'Global colors and fonts, pages, homepage, menus, title and tagline: you, with update_global_styles, create_design, update_site and update_menu, or the user in Site setup. '
                .'Take the values from the design. If you do not have it, ask for the Figma link and read the colors, fonts, menu and page list with your own Figma connection. Never guess a value; ask for the ones you cannot read. ':'')
            .'Then ask: fix these first, or go on to the design anyway? After the fixes, call project_steps again. If the user wants to go on, '.$save('setup','skip').'.';
        if($now==='')return 'Every step is finished. Tell the user so.';
        $p=$parts[$now];$name=strtolower($p['name']);$hf=in_array($now,array('header','footer'),true);
        if($now==='check')return 'The design is built. 1) Call check_design without an ID and tell the user in a short list what it found. '.($edit?'Offer to fix the "fix" items yourself, and ask about the "look" items. Call check_design again after the fixes. ':'')
            .'2) If you have a browser, look at every page at 1440, 768 and 390 pixels and compare it with the design. '
            .'3) Give the user the part that only a person can do: open every page on a computer, a tablet and a phone, try the menu and the links, and send each form once with made-up data. Do not send a form yourself without asking. '
            .'When the user says that all of this is fine, '.$save($now,'finished').'.';
        if($now==='export')return 'Ask the user first: "Is this a template kit for ThemeForest, or a website for a client?" For a client website, '.$save($now,'skip').'. For a kit, take the user through these steps, one at a time. '
            .'1) Raddito Flow → Media cleanup: move unused images to Trash. 2) Raddito Flow → Template export: it copies the designs into the Envato plugin and sets type, order, screenshots and image sources. The user needs one screenshot of each page, header, footer and form as PNG or JPG in the media library, plus a cover image. '
            .'3) The user replaces each # in the image sources with the real address. 4) The user exports the ZIP in the Template Kit Export plugin. 5) The user imports exactly this ZIP on a clean test site and checks every template there. If something is wrong, fix it here, export again and test again. '
            .'Check the current rules of Envato on their help pages before you state one. When the ZIP passed the test, '.$save($now,'finished').'.';
        if($now==='delivery'&&$parts['export']['state']==='skipped')return 'This is a website for a client. Write a short guide in the language of the client: how to log in, change texts, images, menus, colors and fonts, and where form entries arrive. '
            .'Remind the user to check before the handover: search engines may see the site, the forms send to the right address, and there is a backup. When the user says that it is delivered, '.$save($now,'finished').'.';
        if($now==='delivery')return 'Write these texts in simple English and give them to the user for review: the item title, a short summary, three key features, the full description, the templates in the kit, the plugins it needs, the tags, and the buyer guide (install, import order, homepage, menus, header and footer, forms, changing colors, fonts, logo and images). '
            .'Take the templates from this answer and the plugins from check_design, and claim only what was really tested. Check the current limits of ThemeForest for titles, tags and previews on their help pages. The user makes or approves the thumbnail and preview images, sets the price and submits the item. You never submit it. When the user says that it is submitted or delivered, '.$save($now,'finished').'.';

        $start=$begun?'':($missing?'The user chose to start the design although some of the basic setup is open. ':'Tell the user that you checked the whole site and the basic setup is complete, so the design can start. ');
        if($now==='home'&&!$p['design'])return $start.'The next step is the home page, but no page is set as the homepage yet. Ask the user to do it in Raddito Flow → Site setup → 3 Pages'.($edit?', or offer to do it with create_design and update_site':'').'. Then call project_steps again.';
        if($now==='inner'&&!$p['pages'])return $start.'The next step is the inner pages, but the site has none. Ask the user which pages it needs'.($edit?' and create them, or '.$save('inner','skip'):'').'.';
        $click=$edit&&$hf&&empty($connection['site'])?' Before you can create or publish it, the user has to open Raddito Flow → AI connection once and click "Allow these too" below this app.':'';
        if(!$p['who'])return $start.'The next step is the '.$name.'. '.self::ask($now,$p,$save).' Do not build or change anything before the answer, and do not start a later step.'.$click;
        $end=$now==='inner'
            ?'Work on one page at a time, in the order of the list, and start with the first one that is not finished. When the user says that a page is finished, '.$save('inner','finished').' with its page ID, then go to the next page. The user can switch between you building and you guiding at any page.'
            :'When the user says that it is finished, '.$save($now,'finished').' and go on with the next step in the answer. Do not start another step before that.';
        if($p['who']==='ai')return 'You build the '.$name.'. Follow building_rules. Build it with your actions, then call check_design with its ID and fix what it finds. Ask the user to look at it on desktop, tablet and phone, and change what they want.'
            .($hf?' Publish it with update_page after the user agrees, because visitors see it on every page.':'').$click.' '.$end;
        return 'The user builds the '.$name.' and you guide. Do not change it yourself unless the user asks. Follow building_rules in what you suggest. Show the structure of the section first as a small tree. Then give one small step at a time: what to open in Elementor, which container or widget to add or copy, which setting to change and to what value. Wait until the user says that the step is done, look at it with read_design, say what is right and what is not, then give the next step. Call check_design with its ID at the end. '
            .($hf?($p['design']?'The template is in WordPress under '.($p['design']['made_with']==='Jeg Kit'?'Jeg Kit':'ElementsKit → Header Footer').', and it has to be published at the end. ':'There is no template for it yet. The user makes one in Raddito Flow → Site setup → 4 Menus, and publishes it at the end. '):'').$end;
    }
    public static function show($connection) {
        $plan=self::read();$parts=self::parts($plan);
        list($missing,$look)=self::setup();
        $now=self::now($plan,$parts,$missing);
        $begun=!in_array($now,array('setup','header'),true)||!empty($parts['header']['who']);
        $answer=array('now'=>$now?:'finished','what_to_do'=>self::say($now,$parts,$missing,$connection,$begun).' Speak the language of the user, in short and simple sentences.');
        if(in_array($now,self::DESIGN,true))$answer['building_rules']=self::rules($now,$parts[$now]);
        if($now==='export'||$now==='delivery')$answer['kit']=self::exporter();
        $answer['basic_setup']=array('complete'=>!$missing,'missing'=>$missing,'your_choice'=>$look);
        foreach($parts as $part=>$p){
            $p['state']=$p['state']==='open'?($part===$now?'now':'waiting'):$p['state'];
            if(in_array($part,self::DESIGN,true))$p['who']=array('ai'=>'the AI builds it','guide'=>'the user builds it and the AI guides')[(string)$p['who']]??'not asked yet';
            else unset($p['who']);
            $answer['steps'][]=$p;
        }
        return $answer;
    }
    // One line for site_overview, so that an app finds the steps on its own.
    public static function hint() {
        $plan=self::read();$parts=self::parts($plan);
        // A site that was built before this existed is left in peace.
        if(!$plan&&$parts['header']['design']&&$parts['header']['design']['elements'])return '';
        foreach($parts as $p)if($p['state']==='open')return 'This project is not finished. When the user wants to start or continue it, call project_steps first and follow it.';
        return '';
    }

    // ---- The user's answers ----

    // Returns why an answer cannot be saved, or ''.
    public static function answer($part,$answer,$page=0) {
        if(!isset(self::PARTS[$part])||!in_array($answer,self::ANSWERS,true))return 'This answer is unknown.';
        $plan=self::read();$parts=self::parts($plan);
        if($part==='setup'){
            if($answer==='skip')$plan['setup']=array('state'=>'skipped');
            elseif($answer==='reopen')unset($plan['setup']);
            else return 'The setup is checked on the site itself. The answer for it is skip or reopen.';
            self::write($plan);
            return '';
        }
        $mine=$plan[$part]??array();$name=strtolower(self::PARTS[$part]);$design=in_array($part,self::DESIGN,true);
        if($answer!=='reopen'){
            foreach($parts as $other=>$p){
                if($other===$part)break;
                if($p['state']==='open')return 'The step "'.$p['name'].'" comes first and is not finished. Finish it, or save skip for it if the user wants to leave it out.';
            }
        }
        if($answer==='ai'||$answer==='guide'){
            if(!$design)return 'The answer for this step is finished, skip or reopen.';
            $mine['who']=$answer;unset($mine['state']);
        }
        if($answer==='skip')$mine['state']='skipped';
        if($answer==='reopen'){
            if($part==='inner'){
                $done=($mine['state']??'')==='done'?array_column($parts['inner']['pages'],'id'):($mine['pages']??array());
                $mine['pages']=$page?array_values(array_diff($done,array($page))):array();
            }
            unset($mine['state']);
        }
        if($answer==='finished'&&$part==='inner'){
            $left=0;$known=false;
            foreach($parts['inner']['pages'] as $p){
                if($p['id']===$page){
                    $known=true;
                    if(!$p['elements'])return 'The page "'.$p['title'].'" is still empty.';
                    $mine['pages']=array_values(array_unique(array_merge($mine['pages']??array(),array($page))));
                }elseif(!$p['finished'])$left++;
            }
            if(!$known)return 'Send the page ID of the inner page that is finished. It is in the list of project_steps.';
            if(!$left)$mine['state']='done';
        }elseif($answer==='finished'){
            if($design&&(!$parts[$part]['design']||!$parts[$part]['design']['elements']))return 'The '.$name.' has no design yet, so it cannot be finished. If the user wants to leave it out, save skip.';
            $mine['state']='done';
        }
        $plan[$part]=$mine;
        self::write($plan);
        return '';
    }
    // For the screen.
    public static function rows() {
        $plan=self::read();$parts=self::parts($plan);
        list($missing,$look)=self::setup();
        return array(self::now($plan,$parts,$missing),$missing,$look,$parts,($plan['setup']['state']??'')==='skipped');
    }
}
