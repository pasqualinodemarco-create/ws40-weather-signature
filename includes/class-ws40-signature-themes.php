<?php
/** Dynamic graphic themes for WS40. Independent of the data source. */
if (!defined('ABSPATH')) { exit; }
if (!class_exists('WS40_Signature_Themes', false)) {
final class WS40_Signature_Themes {
    public static function names() {
        return array('light'=>'Light Breeze', 'dark'=>'Midnight Weather', 'minimal'=>'Boletus Forest', 'custom'=>'Custom', 'christmas'=>'Christmas Glow');
    }
    public static function dimensions($layout) {
        return ($layout === 'card') ? array(560,280) : array(WS40_Signature_Banner::W,WS40_Signature_Banner::H);
    }
    private static function palette($style) {
        if ($style === 'christmas') {
            return array(
                'text' => '#fff8e8',
                'soft' => '#e3eee8',
                'accent' => '#ffdb94',
                'humidity' => '#bce9f4',
                'wind' => '#bcefc9',
                'gust' => '#ffcf83',
                'status' => '#95edb5',
                'border' => '#669482',
            );
        }
        if ($style === 'dark') return array('text'=>'#f4f9ff','soft'=>'#9ebbd5','accent'=>'#56bafc','humidity'=>'#47b7ff','wind'=>'#43e1b8','gust'=>'#ffc14c','status'=>'#55ee9c','border'=>'#396da0');
        return array('text'=>'#082a55','soft'=>'#5d7897','accent'=>'#1269bd','humidity'=>'#1878ce','wind'=>'#19966a','gust'=>'#df9218','status'=>'#128550','border'=>'#c9e0f1');
    }
    private static function background_asset($style, $layout) {
        return $style;
    }
    private static function theme_asset($name) {
        return dirname(__DIR__) . '/assets/themes/' . $name . '.png';
    }
    private static function rgb($hex) {
        return array(hexdec(substr($hex,1,2)),hexdec(substr($hex,3,2)),hexdec(substr($hex,5,2)));
    }
    private static function color($im,$hex,$alpha=0) {
        $c=self::rgb($hex);
        return imagecolorallocatealpha($im,$c[0],$c[1],$c[2],$alpha);
    }
    public static function font($bold=false) {
        static $cache = array();
        $key = $bold ? 'bold' : 'regular';
        if (array_key_exists($key,$cache)) return $cache[$key];
        $paths=$bold ? array(
            '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
            '/usr/share/fonts/truetype/liberation2/LiberationSans-Bold.ttf',
            '/usr/share/fonts/truetype/liberation/LiberationSans-Bold.ttf',
            '/usr/share/fonts/truetype/lato/Lato-Bold.ttf',
            '/usr/share/fonts/TTF/DejaVuSans-Bold.ttf',
            '/usr/share/fonts/DejaVuSans-Bold.ttf',
        ) : array(
            '/usr/share/fonts/truetype/dejavu/DejaVuSans.ttf',
            '/usr/share/fonts/truetype/liberation2/LiberationSans-Regular.ttf',
            '/usr/share/fonts/truetype/liberation/LiberationSans-Regular.ttf',
            '/usr/share/fonts/truetype/lato/Lato-Regular.ttf',
            '/usr/share/fonts/TTF/DejaVuSans.ttf',
            '/usr/share/fonts/DejaVuSans.ttf',
        );
        // Locate fonts already installed by the host or a WordPress theme.
        $paths=array_merge($paths,$bold ? array(
            '/usr/share/fonts/truetype/roboto/Roboto-Bold.ttf',
            '/usr/share/fonts/truetype/opensans/OpenSans-Bold.ttf',
            '/usr/local/share/fonts/DejaVuSans-Bold.ttf',
        ) : array(
            '/usr/share/fonts/truetype/roboto/Roboto-Regular.ttf',
            '/usr/share/fonts/truetype/opensans/OpenSans-Regular.ttf',
            '/usr/local/share/fonts/DejaVuSans.ttf',
        ));
        if (defined('WP_CONTENT_DIR') && function_exists('glob')) {
            foreach (array('/themes/*/assets/fonts/*.ttf','/themes/*/fonts/*.ttf',
                           '/themes/*/assets/fonts/*.otf','/themes/*/fonts/*.otf') as $pattern) {
                $matches=glob(WP_CONTENT_DIR.$pattern);
                if (!is_array($matches)) continue;
                foreach ($matches as $candidate) {
                    $is_bold=(bool)preg_match('/bold|semibold|heavy|black/i',basename($candidate));
                    if ($is_bold===(bool)$bold) $paths[]=$candidate;
                }
            }
        }
        foreach($paths as $path) if (is_readable($path)) return $cache[$key]=$path;
        $cache[$key]=false;
        return false;
    }
    private static function width($text,$size,$bold=false) {
        $font=self::font($bold);
        if ($font && function_exists('imagettfbbox')) {
            $bbox=@imagettfbbox($size,0,$font,(string)$text);
            if (is_array($bbox)) return abs($bbox[2]-$bbox[0]);
        }
        return strlen((string)$text)*imagefontwidth(4);
    }
    private static function trim_to_width($text,$size,$max,$bold=false) {
        $text=(string)$text;
        if (self::width($text,$size,$bold)<=$max) return $text;
        $len=function_exists('mb_strlen') ? mb_strlen($text,'UTF-8') : strlen($text);
        while ($len>1) {
            $len--;
            $short=function_exists('mb_substr') ? mb_substr($text,0,$len,'UTF-8') : substr($text,0,$len);
            if (self::width($short.'…',$size,$bold)<=$max) return $short.'…';
        }
        return '';
    }
    private static function txt($im,$text,$x,$baseline,$size,$hex,$bold=false,$max_width=0) {
        $font=self::font($bold);
        if ($max_width>0) $text=self::trim_to_width($text,$size,$max_width,$bold);
        $color=self::color($im,$hex);
        if ($font && function_exists('imagettftext')) {
            @imagettftext($im,$size,0,(int)$x,(int)$baseline,$color,$font,(string)$text);
            return;
        }
        // Fonts aren't distributed with this plugin. Basic GD fallback if host lacks system fonts.
        $ascii=preg_replace('/[^\x20-\x7E]/','',(string)$text);
        imagestring($im,$size>=25 ? 5 : ($size>=15 ? 4 : 3),(int)$x,max(0,(int)$baseline-($size>=25?16:12)),$ascii,$color);
    }
    private static function image($im,$asset,$x,$y,$w,$h) {
        $path=self::theme_asset($asset);
        if (!function_exists('imagecreatefrompng') || !is_readable($path)) return;
        $png=@imagecreatefrompng($path);
        if (!$png) return;
        imagealphablending($im,true);
        imagecopyresampled($im,$png,(int)$x,(int)$y,0,0,(int)$w,(int)$h,imagesx($png),imagesy($png));
        imagedestroy($png);
    }
    private static function rect($im,$x,$y,$w,$h,$radius,$color,$alpha) {
        $c=self::color($im,$color,$alpha);
        imagefilledrectangle($im,$x+$radius,$y,$x+$w-$radius,$y+$h,$c);
        imagefilledrectangle($im,$x,$y+$radius,$x+$w,$y+$h-$radius,$c);
        imagefilledellipse($im,$x+$radius,$y+$radius,$radius*2,$radius*2,$c);
        imagefilledellipse($im,$x+$w-$radius,$y+$radius,$radius*2,$radius*2,$c);
        imagefilledellipse($im,$x+$radius,$y+$h-$radius,$radius*2,$radius*2,$c);
        imagefilledellipse($im,$x+$w-$radius,$y+$h-$radius,$radius*2,$radius*2,$c);
    }
    private static function rounded_edges($im,$w,$h,$r=16) {
        imagealphablending($im,false);
        $clear=imagecolorallocatealpha($im,0,0,0,127);
        for ($y=0;$y<$r;$y++) for ($x=0;$x<$r;$x++) {
            $dx=$r-1-$x;$dy=$r-1-$y;
            if ($dx*$dx+$dy*$dy >= $r*$r) {
                imagesetpixel($im,$x,$y,$clear);imagesetpixel($im,$w-1-$x,$y,$clear);
                imagesetpixel($im,$x,$h-1-$y,$clear);imagesetpixel($im,$w-1-$x,$h-1-$y,$clear);
            }
        }
        imagealphablending($im,true);
    }
    private static function content($o,$d,$temp,$wind,$gust,$footer) {
        return array(
            'site'=>isset($o['site_name']) ? $o['site_name'] : 'Weather station',
            'domain'=>isset($o['domain']) ? $o['domain'] : '',
            'temp'=>(string)$temp.'°'.$o['temp_units'],
            'humidity'=>($d['humidity']===null ? '--' : (string)round($d['humidity'])).'%',
            'wind'=>(!empty($o['show_direction']) && !empty($d['direction']) ? $d['direction'].' ' : '').(string)$wind.' '.$o['wind_units'],
            'gust'=>(string)$gust.' '.$o['wind_units'],
            'footer'=>(string)$footer,
            'state'=>isset($d['status']) ? $d['status'] : 'offline',
        );
    }
    /** Boletus Forest: art at the edges, genuine live readings in a legible central panel. */
    private static function forest_asset($layout) {
        return dirname(__DIR__) . '/assets/themes/forest-card.png';
    }
    private static function forest_logo_path() {
        return dirname(__DIR__) . '/assets/ws40-logo-footer.png';
    }
    private static function forest_gd_logo($im, $x, $y, $w, $h) {
        $path = self::forest_logo_path();
        if (function_exists('imagecreatefrompng') && is_readable($path)) {
            $logo = @imagecreatefrompng($path);
            if ($logo) {
                imagealphablending($im, true);
                imagecopyresampled($im, $logo, (int)$x, (int)$y, 0, 0, (int)$w, (int)$h, imagesx($logo), imagesy($logo));
                imagedestroy($logo);
                return;
            }
        }
        self::txt($im,'WS40',$x,$y+$h-3,14,'#ffffff',true);
    }
    private static function forest_png($layout,$o,$d,$temp,$wind,$gust,$footer) {
        list($w,$h) = self::dimensions($layout);
        $im = imagecreatetruecolor($w,$h);
        imagealphablending($im,false); imagesavealpha($im,true);
        $transparent = imagecolorallocatealpha($im,0,0,0,127);
        imagefill($im,0,0,$transparent);
        imagealphablending($im,true);
        $asset = self::forest_asset($layout);
        if (is_readable($asset) && function_exists('imagecreatefrompng')) {
            $bg = @imagecreatefrompng($asset);
            if ($bg) {
                imagecopyresampled($im,$bg,0,0,0,0,$w,$h,imagesx($bg),imagesy($bg));
                imagedestroy($bg);
            }
        }
        $c = self::content($o,$d,$temp,$wind,$gust,$footer);
        $forest='#19311e'; $sage='#637052'; $cream='#f8f5e9'; $ivory='#fffbee';
        $status = $c['state'] === 'online' ? '#37d46a' : ($c['state'] === 'stale' ? '#f4c25f' : '#fa7776');
        if ($layout === 'card') {
            self::rect($im,20,11,520,50,13,'#1b3018',29);
            self::rect($im,20,72,520,159,18,$ivory,10);
            self::rect($im,20,239,520,36,12,'#152d16',13);
            self::txt($im,$c['site'],55,36,18,'#ffffff',true,350);
            self::txt($im,$c['domain'],55,51,10,'#e7f0d7',false,390);
            self::image($im,'location',27,17,24,24);
            self::image($im,'suncloud',38,90,61,61);
            self::txt($im,$c['temp'],113,135,39,$forest,true,183);
            self::txt($im,'TEMPERATURE',113,157,11,$sage,true,181);
            if (!empty($o['show_humidity'])) {
                self::image($im,'drop',310,92,48,48);
                self::txt($im,$c['humidity'],365,127,27,'#176dc1',true,152);
                self::txt($im,'HUMIDITY',365,149,11,$sage,true,160);
            }
            imageline($im,39,168,521,168,self::color($im,'#cbc7b7'));
            if (!empty($o['show_wind'])) {
                self::image($im,'wind',39,180,40,40);
                self::txt($im,$c['wind'],88,199,19,'#1f8e57',true,187);
                self::txt($im,'WIND',88,216,10,$sage,true,174);
            }
            if (!empty($o['show_gust'])) {
                self::image($im,'gust',285,180,40,40);
                self::txt($im,$c['gust'],331,199,19,'#d97f10',true,191);
                self::txt($im,'MAX WIND / GUST',331,216,10,$sage,true,188);
            }
            imagefilledellipse($im,40,257,10,10,self::color($im,$status));
            self::txt($im,$c['footer'],52,263,10,'#ffffff',false,273);
            self::txt($im,'Powered by',358,262,9,'#fffcef');
            self::forest_gd_logo($im,425,242,101,31);
        }
        self::rounded_edges($im,$w,$h);
        imagepng($im);
        imagedestroy($im);
    }
    /** Exact same theme geometry for no-GD WordPress hosts (SVG fallback). */
    private static function forest_svg($layout,$o,$d,$temp,$wind,$gust,$footer) {
        list($w,$h) = self::dimensions($layout);
        $c=self::content($o,$d,$temp,$wind,$gust,$footer);
        $e = static function($v) { return htmlspecialchars((string)$v, ENT_QUOTES|ENT_XML1,'UTF-8'); };
        $art = self::forest_asset($layout);
        $bg = is_readable($art) ? base64_encode(file_get_contents($art)) : '';
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" width="'.$w.'" height="'.$h.'" viewBox="0 0 '.$w.' '.$h.'">';
        $svg .= '<defs><clipPath id="ws40-forest-rounded"><rect width="'.$w.'" height="'.$h.'" rx="16"/></clipPath></defs><g clip-path="url(#ws40-forest-rounded)">';
        if ($bg) $svg .= '<image x="0" y="0" width="'.$w.'" height="'.$h.'" preserveAspectRatio="none" xlink:href="data:image/png;base64,'.$bg.'"/>';
        $t = static function($x,$y,$size,$value,$color,$weight='400',$anchor='start') use($e) { return '<text x="'.$x.'" y="'.$y.'" fill="'.$color.'" font-family="Arial,Helvetica,sans-serif" font-weight="'.$weight.'" font-size="'.$size.'" text-anchor="'.$anchor.'">'.$e($value).'</text>'; };
        $icon = static function($name,$x,$y,$iw,$ih) {
            $p=self::theme_asset($name);
            return is_readable($p) ? '<image x="'.$x.'" y="'.$y.'" width="'.$iw.'" height="'.$ih.'" xlink:href="data:image/png;base64,'.base64_encode(file_get_contents($p)).'"/>' : '';
        };
        $logo = static function($x,$y,$iw,$ih) {
            $p=self::forest_logo_path();
            return is_readable($p) ? '<image x="'.$x.'" y="'.$y.'" width="'.$iw.'" height="'.$ih.'" xlink:href="data:image/png;base64,'.base64_encode(file_get_contents($p)).'"/>' : '';
        };
        $status = $c['state']==='online' ? '#37d46a' : ($c['state']==='stale' ? '#f4c25f' : '#fa7776');
        if ($layout==='card') {
            $svg.='<rect x="20" y="11" width="520" height="50" rx="13" fill="#1b3018" fill-opacity=".82"/>';
            $svg.='<rect x="20" y="72" width="520" height="159" rx="18" fill="#fffbee" fill-opacity=".93"/>';
            $svg.='<rect x="20" y="239" width="520" height="36" rx="12" fill="#152d16" fill-opacity=".90"/>';
            $svg.=$icon('location',27,17,24,24).$t(55,36,18,$c['site'],'#ffffff','700').$t(55,51,10,$c['domain'],'#e7f0d7');
            $svg.=$icon('suncloud',38,90,61,61).$t(113,135,39,$c['temp'],'#19311e','700').$t(113,157,11,'TEMPERATURE','#637052','700');
            if(!empty($o['show_humidity'])) $svg.=$icon('drop',310,92,48,48).$t(365,127,27,$c['humidity'],'#176dc1','700').$t(365,149,11,'HUMIDITY','#637052','700');
            $svg.='<line x1="39" y1="168" x2="521" y2="168" stroke="#cbc7b7"/>';
            if(!empty($o['show_wind'])) $svg.=$icon('wind',39,180,40,40).$t(88,199,19,$c['wind'],'#1f8e57','700').$t(88,216,10,'WIND','#637052','700');
            if(!empty($o['show_gust'])) $svg.=$icon('gust',285,180,40,40).$t(331,199,19,$c['gust'],'#d97f10','700').$t(331,216,10,'MAX WIND / GUST','#637052','700');
            $svg.='<circle cx="40" cy="257" r="5" fill="'.$status.'"/>'.$t(52,263,10,$c['footer'],'#ffffff');
            $svg.=$t(358,262,9,'Powered by','#fffcef').$logo(425,242,101,31);
        }
        return $svg.'</g></svg>';
    }

    public static function render_png($style,$layout,$o,$d,$temp,$wind,$gust,$footer) {
        if ($style === 'custom') { WS40_Signature_Custom::render_png($layout,$o,$d,$temp,$wind,$gust,$footer); return; }
        if ($layout !== 'card') { WS40_Signature_Banner::render_png($style,$o,$d,$temp,$wind,$gust,$footer); return; }
        if ($style === 'minimal') { self::forest_png($layout,$o,$d,$temp,$wind,$gust,$footer); return; }
        list($w,$h)=self::dimensions($layout);
        $im=imagecreatetruecolor($w,$h);
        imagealphablending($im,false);imagesavealpha($im,true);
        $clear=imagecolorallocatealpha($im,0,0,0,127);imagefill($im,0,0,$clear);
        imagealphablending($im,true);
        self::image($im,self::background_asset($style,$layout),0,0,$w,$h);
        $p=self::palette($style);$c=self::content($o,$d,$temp,$wind,$gust,$footer);
        self::draw_card($im,$style,$p,$o,$c,$w,$h);
        self::rounded_edges($im,$w,$h);
        imagepng($im);imagedestroy($im);
    }
    private static function draw_card($im,$style,$p,$o,$c,$w,$h) {
        $dark=($style==='dark');
        if($dark) {
            self::rect($im,11,9,538,47,15,'#082b56',48);
            self::rect($im,14,69,532,178,18,'#063459',56);
            self::rect($im,14,250,532,25,10,'#072846',44);
        }
        self::txt($im,$c['site'],22,37,18,$p['text'],true,360);
        $domain=self::trim_to_width($c['domain'],11,178,false);
        self::txt($im,$domain,536-self::width($domain,11,false),38,11,$p['accent']);
        imageline($im,22,61,538,61,self::color($im,$p['border']));
        self::image($im,'suncloud',22,79,66,66);
        self::txt($im,$c['temp'],97,136,40,$p['text'],true,182);
        if (!empty($o['show_humidity'])) {
            self::image($im,'drop',310,93,40,40);
            self::txt($im,'HUMIDITY',352,103,11,$p['soft'],true);
            self::txt($im,$c['humidity'],352,133,25,$p['humidity'],true,169);
        }
        imageline($im,25,160,535,160,self::color($im,$p['border']));
        if (!empty($o['show_wind'])) {
            self::image($im,'wind',25,180,44,44);
            self::txt($im,'WIND',76,194,11,$p['soft'],true);
            self::txt($im,$c['wind'],76,224,20,$p['wind'],true,185);
        }
        if (!empty($o['show_gust'])) {
            self::image($im,'gust',285,180,43,43);
            self::txt($im,'MAX WIND / GUST',337,194,10,$p['soft'],true);
            self::txt($im,$c['gust'],337,224,20,$p['gust'],true,186);
        }
        $stateColor=($c['state']==='online')?$p['status']:($c['state']==='stale'?'#eab856':'#ed6c76');
        imagefilledellipse($im,28,264,9,9,self::color($im,$stateColor));
        self::txt($im,$c['footer'],39,267,10,$p['soft'],false,355);
        $logoPath = in_array($style, array('dark', 'christmas'), true) ? self::forest_logo_path() : dirname(__DIR__).'/assets/ws40-meteotemplate-logo.png';
        $logo = is_readable($logoPath) ? @imagecreatefrompng($logoPath) : false;
        if ($logo) {
            imagecopyresampled($im,$logo,468,245,0,0,70,22,imagesx($logo),imagesy($logo));
            imagedestroy($logo);
        } else self::txt($im,'WS40',491,267,13,$p['accent'],true);
    }
    public static function render_svg($style,$layout,$o,$d,$temp,$wind,$gust,$footer) {
        if ($style === 'custom') return WS40_Signature_Custom::render_svg($layout,$o,$d,$temp,$wind,$gust,$footer);
        if ($layout !== 'card') return WS40_Signature_Banner::render_svg($style,$o,$d,$temp,$wind,$gust,$footer);
        if ($style === 'minimal') return self::forest_svg($layout,$o,$d,$temp,$wind,$gust,$footer);
        // SVG fallback on servers without GD. Embed local art so the image is self-contained.
        list($w,$h)=self::dimensions($layout);$p=self::palette($style);
        $c=self::content($o,$d,$temp,$wind,$gust,$footer);
        $asset=self::theme_asset(self::background_asset($style,$layout));$data=is_readable($asset)?base64_encode(file_get_contents($asset)):'';
        $esc=static function($text) {return htmlspecialchars((string)$text,ENT_QUOTES|ENT_XML1,'UTF-8');};
        $s='<svg xmlns="http://www.w3.org/2000/svg" width="'.$w.'" height="'.$h.'" viewBox="0 0 '.$w.' '.$h.'">';
        $s.='<defs><clipPath id="rounded"><rect width="'.$w.'" height="'.$h.'" rx="16"/></clipPath></defs><g clip-path="url(#rounded)">';
        if ($data) $s.='<image x="0" y="0" width="'.$w.'" height="'.$h.'" preserveAspectRatio="xMidYMid slice" href="data:image/png;base64,'.$data.'"/>';

        $t=static function($x,$y,$size,$text,$color,$weight='400')use($esc){return '<text x="'.$x.'" y="'.$y.'" font-family="Arial,Helvetica,sans-serif" font-size="'.$size.'" font-weight="'.$weight.'" fill="'.$color.'">'.$esc($text).'</text>';};
        $icon=static function($name,$x,$y,$iw,$ih) {
            $path=self::theme_asset($name);
            if (!is_readable($path)) return '';
            return '<image x="'.$x.'" y="'.$y.'" width="'.$iw.'" height="'.$ih.'" href="data:image/png;base64,'.base64_encode(file_get_contents($path)).'"/>';
        };
        if ($layout==='card') {
            $s.=$t(23,35,20,$c['site'],$p['text'],'700');$s.=$t(23,57,12,$c['domain'],$p['accent']);
            $s.=$icon('suncloud',22,75,68,68).$t(99,135,42,$c['temp'],$p['text'],'700');
            if (!empty($o['show_humidity'])) $s.=$icon('drop',304,94,43,43).$t(351,104,12,'HUMIDITY',$p['soft']).$t(351,136,26,$c['humidity'],$p['humidity'],'700');
            if (!empty($o['show_wind'])) $s.=$icon('wind',26,178,44,44).$t(77,198,12,'WIND',$p['soft']).$t(77,230,22,$c['wind'],$p['wind'],'700');
            if (!empty($o['show_gust'])) $s.=$icon('gust',286,178,44,44).$t(337,198,12,'MAX WIND / GUST',$p['soft']).$t(337,230,22,$c['gust'],$p['gust'],'700');
            $s.=$t(23,268,11,$c['footer'],$p['soft']);
            $s.='<rect x="398" y="241" width="145" height="26" rx="12" fill="'.($style === 'christmas' ? '#123a31' : '#ffffff').'" fill-opacity=".55"/>';
            $s.=$t(410,260,10,'Powered by',$p['soft']);
            $logoPath=in_array($style, array('dark', 'christmas'), true) ? self::forest_logo_path() : dirname(__DIR__).'/assets/ws40-meteotemplate-logo.png';
            if (is_readable($logoPath)) { $s.='<image x="470" y="243" width="68" height="18" href="data:image/png;base64,'.base64_encode(file_get_contents($logoPath)).'"/>'; }
            else { $s.=$t(500,268,13,'WS40',$p['accent'],'700'); }
        }
        return $s.'</g></svg>';
    }
}
}
