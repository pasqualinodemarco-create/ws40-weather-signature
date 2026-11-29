<?php
/**
 * 500 x 100 compact banner, shared by every design.
 *
 * Every design describes its look as a "skin" (colours, panels, labels,
 * background). One layout turns the skin and the readings into a list of
 * drawing operations, and two emitters draw that list: GD for PNG and SVG for
 * hosts without GD. PNG and SVG therefore always have the same geometry.
 */
if (!defined('ABSPATH')) { exit; }
if (!class_exists('WS40_Signature_Banner', false)) {
final class WS40_Signature_Banner {
    const W = 500;
    const H = 100;
    const RADIUS = 10;

    private static function asset($name) {
        return dirname(__DIR__) . '/assets/' . $name;
    }
    private static function theme_asset($name) {
        return self::asset('themes/' . $name . '.png');
    }

    /** Built-in designs. */
    private static function skin($style) {
        $logo_light = self::asset('ws40-meteotemplate-logo.png');
        $logo_dark  = self::asset('ws40-logo-footer.png');
        $labels = array('temp'=>'', 'humidity'=>'HUMIDITY', 'wind'=>'WIND', 'gust'=>'MAX WIND / GUST');
        if ($style === 'minimal') {
            $x0 = 100; $x1 = 492;
            return array(
                'background' => array('segments', 'forest-banner', array(array(0,158,0,150), array(158,740,150,500))),
                'x0'=>$x0, 'x1'=>$x1, 'temp_w'=>120,
                'panels' => array(
                    array('rect',$x0,4,$x1-$x0,22,8,'#152817',0.80),
                    array('rect',$x0,29,$x1-$x0,46,9,'#f8f5e9',0.94),
                    array('rect',$x0,78,$x1-$x0,19,8,'#152d16',0.92),
                ),
                'location_icon'=>true, 'site'=>'#ffffff', 'domain'=>'#e7f0d7', 'separator'=>null,
                'divider'=>'#c7bfa8', 'temp'=>'#19311e', 'temp_label'=>'#637052',
                'title'=>'#637052', 'values'=>array('humidity'=>'#137cc9','wind'=>'#238f59','gust'=>'#ce7611'),
                'labels'=>array('temp'=>'TEMP', 'humidity'=>'HUMIDITY', 'wind'=>'WIND', 'gust'=>'MAX GUST'),
                'footer'=>'#ffffff', 'status'=>array('#37d46a','#f4c25f','#fa7776'),
                'pill'=>null, 'powered'=>'#fffcef', 'logo'=>$logo_dark,
            );
        }
        if ($style === 'christmas') {
            return array(
                'background' => array('segments', 'christmas-banner', array(array(0,168,0,160), array(168,732,160,340), array(732,900,340,500))),
                'x0'=>10, 'x1'=>490, 'temp_w'=>126,
                'panels' => array(), 'location_icon'=>false,
                'site'=>'#fff8e8', 'domain'=>'#ffdb94', 'separator'=>'#669482', 'divider'=>null,
                'temp'=>'#fff8e8', 'temp_label'=>null, 'title'=>'#e3eee8',
                'values'=>array('humidity'=>'#bce9f4','wind'=>'#bcefc9','gust'=>'#ffcf83'),
                'labels'=>$labels, 'footer'=>'#e3eee8', 'status'=>array('#95edb5','#eab856','#ed6c76'),
                'pill'=>array('#123a31',1.0), 'powered'=>'#e3eee8', 'logo'=>$logo_dark,
            );
        }
        if ($style === 'dark') {
            return array(
                'background' => array('cover', 'dark'),
                'x0'=>10, 'x1'=>490, 'temp_w'=>126,
                'panels' => array(array('rect',6,79,488,18,7,'#04223f',0.72)), 'column_boxes' => array('#04274d','#043b39','#553616', 0.62),
                'location_icon'=>true,
                'site'=>'#f4f9ff', 'domain'=>'#56bafc', 'separator'=>'#396da0', 'divider'=>null,
                'temp'=>'#f4f9ff', 'temp_label'=>null, 'title'=>'#9ebbd5',
                'values'=>array('humidity'=>'#47b7ff','wind'=>'#43e1b8','gust'=>'#ffc14c'),
                'labels'=>$labels, 'footer'=>'#9ebbd5', 'status'=>array('#55ee9c','#eab856','#ed6c76'),
                'pill'=>array('#082e59',0.78), 'powered'=>'#9ebbd5', 'logo'=>$logo_dark,
            );
        }
        // Light Breeze (default).
        return array(
            'background' => array('cover', 'light'),
            'x0'=>10, 'x1'=>490, 'temp_w'=>126,
            'panels' => array(array('rect',6,79,488,18,7,'#eff7fc',0.83)),
            'location_icon'=>false,
            'site'=>'#082a55', 'domain'=>'#1269bd', 'separator'=>'#c9e0f1', 'divider'=>'#c9e0f1',
            'temp'=>'#082a55', 'temp_label'=>null, 'title'=>'#5d7897',
            'values'=>array('humidity'=>'#1878ce','wind'=>'#19966a','gust'=>'#df9218'),
            'labels'=>$labels, 'footer'=>'#5d7897', 'status'=>array('#128550','#eab856','#ed6c76'),
            'pill'=>array('#ffffff',0.83), 'powered'=>'#5d7897', 'logo'=>$logo_light,
        );
    }

    /** Readings shared by every design. */
    public static function content($o,$d,$temp,$wind,$gust,$footer) {
        $units_t = isset($o['temp_units']) ? $o['temp_units'] : 'C';
        $units_w = isset($o['wind_units']) ? $o['wind_units'] : 'km/h';
        return array(
            'site'=>isset($o['site_name']) ? (string)$o['site_name'] : '',
            'domain'=>isset($o['domain']) ? (string)$o['domain'] : '',
            'temp'=>(string)$temp.'°'.$units_t,
            'humidity'=>(!isset($d['humidity']) || $d['humidity']===null ? '--' : (string)round($d['humidity'])).'%',
            'wind'=>(!empty($o['show_direction']) && !empty($d['direction']) ? $d['direction'].' ' : '').(string)$wind.' '.$units_w,
            'gust'=>(string)$gust.' '.$units_w,
            'footer'=>(string)$footer,
            'state'=>isset($d['status']) ? $d['status'] : 'offline',
        );
    }

    /** The layout: one list of drawing operations for both emitters. Sizes are in pixels. */
    public static function ops($k,$o,$c) {
        $x0 = (int)$k['x0']; $x1 = (int)$k['x1'];
        $ops = $k['panels'];

        // Header: station name left, domain right.
        $sx = $x0 + 8;
        if (!empty($k['location_icon'])) { $ops[] = array('icon','location',$sx-2,7,13,13); $sx += 14; }
        $domain_max = 150;
        $ops[] = array('text',$x1-8,18,9,$c['domain'],$k['domain'],false,$domain_max,'end');
        $ops[] = array('text',$sx,18,12,$c['site'],$k['site'],true,($x1-8-$domain_max-10)-$sx,'start');
        if (!empty($k['separator'])) $ops[] = array('line',$x0+4,25,$x1-4,25,$k['separator']);

        // Readings.
        $tw = (int)$k['temp_w'];
        $ops[] = array('icon','suncloud',$x0+4,34,28,28);
        $has_label = !empty($k['temp_label']) && $k['labels']['temp'] !== '';
        $ops[] = array('text',$x0+36,$has_label ? 55 : 58,18,$c['temp'],$k['temp'],true,$tw-44,'start',14);
        if ($has_label) $ops[] = array('text',$x0+37,68,7,$k['labels']['temp'],$k['temp_label'],true,$tw-44,'start');

        $groups = array(
            array('show_humidity','humidity','drop'),
            array('show_wind','wind','wind'),
            array('show_gust','gust','gust'),
        );
        $col = (int)floor(($x1 - $x0 - $tw) / 3);
        $i = 0;
        foreach ($groups as $g) {
            $gx = $x0 + $tw + $i * $col;
            if (!empty($k['column_boxes'])) {
                $ops[] = array('rect',$gx-4,29,$col-4,44,7,$k['column_boxes'][$i],$k['column_boxes'][3]);
            }
            if (!empty($k['divider'])) $ops[] = array('line',$gx-6,32,$gx-6,70,$k['divider']);
            $i++;
            if (empty($o[$g[0]])) continue;
            $title_hex = isset($k['titles'][$g[1]]) ? $k['titles'][$g[1]] : $k['title'];
            $ops[] = array('icon',$g[2],$gx,32,17,17);
            $ops[] = array('text',$gx+21,44,7,$k['labels'][$g[1]],$title_hex,true,$col-30,'start');
            $ops[] = array('text',$gx,66,13,$c[$g[1]],$k['values'][$g[1]],true,$col-10,'start',9.5);
        }

        // Footer: status, update text, "Powered by" + logo.
        $state = ($c['state']==='online') ? $k['status'][0] : ($c['state']==='stale' ? $k['status'][1] : $k['status'][2]);
        $ops[] = array('dot',$x0+10,88,3.5,$state);
        $pill_x = $x1 - 122;
        $ops[] = array('text',$x0+18,91,8,$c['footer'],$k['footer'],false,$pill_x-6-($x0+18),'start');
        if (!empty($k['pill'])) $ops[] = array('rect',$pill_x,79,120,18,9,$k['pill'][0],$k['pill'][1]);
        $ops[] = array('text',$pill_x+8,91,7.5,'Powered by',$k['powered'],false,0,'start');
        if (!empty($k['logo']) && is_readable($k['logo'])) $ops[] = array('logo',$k['logo'],$x1-56,80,47,16);
        else $ops[] = array('text',$x1-50,92,10,'WS40',$k['powered'],true,0,'start');
        return $ops;
    }

    /* ---------- GD emitter ---------- */

    private static function gd_color($im,$hex,$opacity=1.0) {
        $hex = ltrim((string)$hex,'#');
        $alpha = (int)round(127 * (1 - max(0, min(1, (float)$opacity))));
        return imagecolorallocatealpha($im,hexdec(substr($hex,0,2)),hexdec(substr($hex,2,2)),hexdec(substr($hex,4,2)),$alpha);
    }
    /** GD sizes are points at 96 dpi: px * 0.75 gives the same height as the SVG. */
    private static function pt($px) { return $px * 0.75; }
    private static function gd_width($text,$px,$bold) {
        $font = WS40_Signature_Themes::font($bold);
        if ($font && function_exists('imagettfbbox')) {
            $bb = @imagettfbbox(self::pt($px),0,$font,(string)$text);
            if (is_array($bb)) return abs($bb[2]-$bb[0]);
        }
        return strlen((string)$text) * imagefontwidth($px >= 12 ? 3 : 2);
    }
    private static function gd_fit($text,$px,$bold,$max) {
        $text = (string)$text;
        if ($max <= 0 || self::gd_width($text,$px,$bold) <= $max) return $text;
        $len = function_exists('mb_strlen') ? mb_strlen($text,'UTF-8') : strlen($text);
        while ($len > 1) {
            $len--;
            $short = function_exists('mb_substr') ? mb_substr($text,0,$len,'UTF-8') : substr($text,0,$len);
            if (self::gd_width($short.'…',$px,$bold) <= $max) return $short.'…';
        }
        return '';
    }
    private static function gd_rect($im,$x,$y,$w,$h,$r,$col) {
        imagefilledrectangle($im,$x+$r,$y,$x+$w-$r,$y+$h,$col);
        imagefilledrectangle($im,$x,$y+$r,$x+$r-1,$y+$h-$r,$col);
        imagefilledrectangle($im,$x+$w-$r+1,$y+$r,$x+$w,$y+$h-$r,$col);
        // Corner quarters drawn once each, so translucent panels have no darker seams.
        imagefilledarc($im,$x+$r,$y+$r,2*$r,2*$r,180,270,$col,IMG_ARC_PIE);
        imagefilledarc($im,$x+$w-$r,$y+$r,2*$r,2*$r,270,360,$col,IMG_ARC_PIE);
        imagefilledarc($im,$x+$r,$y+$h-$r,2*$r,2*$r,90,180,$col,IMG_ARC_PIE);
        imagefilledarc($im,$x+$w-$r,$y+$h-$r,2*$r,2*$r,0,90,$col,IMG_ARC_PIE);
    }
    private static function gd_png($im,$path,$x,$y,$w,$h) {
        if (!is_readable($path) || !function_exists('imagecreatefrompng')) return;
        $src = @imagecreatefrompng($path);
        if (!$src) return;
        imagecopyresampled($im,$src,(int)$x,(int)$y,0,0,(int)$w,(int)$h,imagesx($src),imagesy($src));
        imagedestroy($src);
    }
    public static function gd_draw($im,$ops) {
        imagealphablending($im,true);
        foreach ($ops as $op) {
            switch ($op[0]) {
                case 'rect':
                    self::gd_rect($im,$op[1],$op[2],$op[3],$op[4],$op[5],self::gd_color($im,$op[6],$op[7]));
                    break;
                case 'line':
                    imageline($im,$op[1],$op[2],$op[3],$op[4],self::gd_color($im,$op[5]));
                    break;
                case 'icon':
                    self::gd_png($im,self::theme_asset($op[1]),$op[2],$op[3],$op[4],$op[5]);
                    break;
                case 'logo':
                    self::gd_png($im,$op[1],$op[2],$op[3],$op[4],$op[5]);
                    break;
                case 'dot':
                    imagefilledellipse($im,(int)$op[1],(int)$op[2],(int)(2*$op[3]),(int)(2*$op[3]),self::gd_color($im,$op[4]));
                    break;
                case 'text':
                    list(,$x,$base,$px,$text,$hex,$bold,$max,$anchor) = $op;
                    // Long readings shrink a little before they are shortened.
                    $min = isset($op[9]) ? $op[9] : $px;
                    while ($max > 0 && $px > $min && self::gd_width($text,$px,$bold) > $max) $px -= 0.5;
                    $text = self::gd_fit($text,$px,$bold,$max);
                    if ($text === '') break;
                    if ($anchor === 'end') $x -= self::gd_width($text,$px,$bold);
                    $col = self::gd_color($im,$hex);
                    $font = WS40_Signature_Themes::font($bold);
                    if ($font && function_exists('imagettftext')) {
                        @imagettftext($im,self::pt($px),0,(int)$x,(int)$base,$col,$font,$text);
                    } else {
                        $ascii = preg_replace('/[^\x20-\x7E]/','',$text);
                        $f = $px >= 12 ? 3 : 2;
                        imagestring($im,$f,(int)$x,max(0,(int)$base-imagefontheight($f)+2),$ascii,$col);
                    }
                    break;
            }
        }
    }
    /** Built-in background art, without stretching the scenery. */
    private static function gd_background($im,$bg) {
        $path = self::theme_asset($bg[1]);
        if (!is_readable($path) || !function_exists('imagecreatefrompng')) return;
        $src = @imagecreatefrompng($path);
        if (!$src) return;
        $sw = imagesx($src); $sh = imagesy($src);
        if ($bg[0] === 'segments') {
            // Art kept at its own proportions at the edges; only the plain middle is resized.
            foreach ($bg[2] as $s) {
                imagecopyresampled($im,$src,$s[2],0,$s[0],0,$s[3]-$s[2],self::H,$s[1]-$s[0],$sh);
            }
        } else {
            $scale = max(self::W/$sw, self::H/$sh);
            $cw = max(1,(int)round(self::W/$scale)); $ch = max(1,(int)round(self::H/$scale));
            imagecopyresampled($im,$src,0,0,max(0,(int)(($sw-$cw)/2)),max(0,(int)(($sh-$ch)*0.45)),self::W,self::H,$cw,$ch);
        }
        imagedestroy($src);
    }
    public static function gd_canvas() {
        $im = imagecreatetruecolor(self::W,self::H);
        imagealphablending($im,false); imagesavealpha($im,true);
        imagefill($im,0,0,imagecolorallocatealpha($im,0,0,0,127));
        imagealphablending($im,true);
        return $im;
    }
    public static function gd_finish($im) {
        $r = self::RADIUS;
        imagealphablending($im,false);
        $clear = imagecolorallocatealpha($im,0,0,0,127);
        for ($y=0;$y<$r;$y++) for ($x=0;$x<$r;$x++) {
            $dx=$r-1-$x; $dy=$r-1-$y;
            if ($dx*$dx+$dy*$dy >= $r*$r) {
                imagesetpixel($im,$x,$y,$clear); imagesetpixel($im,self::W-1-$x,$y,$clear);
                imagesetpixel($im,$x,self::H-1-$y,$clear); imagesetpixel($im,self::W-1-$x,self::H-1-$y,$clear);
            }
        }
        imagepng($im);
        imagedestroy($im);
    }

    /* ---------- SVG emitter ---------- */

    private static function esc($v) { return htmlspecialchars((string)$v, ENT_QUOTES|ENT_XML1, 'UTF-8'); }
    private static function data_uri($path) {
        return is_readable($path) ? 'data:image/png;base64,'.base64_encode(file_get_contents($path)) : '';
    }
    /** Rough text width for trimming in SVG (no font metrics available). */
    private static function svg_fit($text,$px,$bold,$max) {
        $text = (string)$text;
        if ($max <= 0) return $text;
        $per = $px * ($bold ? 0.62 : 0.56);
        $len = function_exists('mb_strlen') ? mb_strlen($text,'UTF-8') : strlen($text);
        if ($len * $per <= $max) return $text;
        $keep = max(1, (int)floor($max / $per) - 1);
        return (function_exists('mb_substr') ? mb_substr($text,0,$keep,'UTF-8') : substr($text,0,$keep)).'…';
    }
    public static function svg_draw($ops) {
        $s = '';
        $icons = array();
        foreach ($ops as $op) {
            switch ($op[0]) {
                case 'rect':
                    $s .= '<rect x="'.$op[1].'" y="'.$op[2].'" width="'.$op[3].'" height="'.$op[4].'" rx="'.$op[5].'" fill="'.self::esc($op[6]).'" fill-opacity="'.round($op[7],2).'"/>';
                    break;
                case 'line':
                    $s .= '<line x1="'.$op[1].'" y1="'.($op[2]+0.5).'" x2="'.$op[3].'" y2="'.($op[4]+0.5).'" stroke="'.self::esc($op[5]).'"/>';
                    break;
                case 'icon':
                case 'logo':
                    $path = $op[0] === 'icon' ? self::theme_asset($op[1]) : $op[1];
                    if (!isset($icons[$path])) $icons[$path] = self::data_uri($path);
                    if ($icons[$path] !== '') $s .= '<image x="'.$op[2].'" y="'.$op[3].'" width="'.$op[4].'" height="'.$op[5].'" href="'.$icons[$path].'"/>';
                    break;
                case 'dot':
                    $s .= '<circle cx="'.$op[1].'" cy="'.$op[2].'" r="'.$op[3].'" fill="'.self::esc($op[4]).'"/>';
                    break;
                case 'text':
                    list(,$x,$base,$px,$text,$hex,$bold,$max,$anchor) = $op;
                    $min = isset($op[9]) ? $op[9] : $px;
                    $len = function_exists('mb_strlen') ? mb_strlen((string)$text,'UTF-8') : strlen((string)$text);
                    while ($max > 0 && $px > $min && $len * $px * ($bold ? 0.62 : 0.56) > $max) $px -= 0.5;
                    $text = self::svg_fit($text,$px,$bold,$max);
                    if ($text === '') break;
                    $s .= '<text x="'.$x.'" y="'.$base.'" font-family="DejaVu Sans,Arial,Helvetica,sans-serif" font-size="'.$px.'" font-weight="'.($bold?'700':'400').'" fill="'.self::esc($hex).'"'.($anchor==='end' ? ' text-anchor="end"' : '').'>'.self::esc($text).'</text>';
                    break;
            }
        }
        return $s;
    }
    private static function svg_background($bg) {
        $path = self::theme_asset($bg[1]);
        if (!is_readable($path) || !function_exists('getimagesize')) return '';
        $info = @getimagesize($path);
        if (!$info) return '';
        $uri = self::data_uri($path);
        $sw = $info[0]; $sh = $info[1];
        if ($bg[0] === 'segments') {
            $s = '';
            foreach ($bg[2] as $seg) {
                $s .= '<svg x="'.$seg[2].'" y="0" width="'.($seg[3]-$seg[2]).'" height="'.self::H.'" viewBox="'.$seg[0].' 0 '.($seg[1]-$seg[0]).' '.$sh.'" preserveAspectRatio="none"><image width="'.$sw.'" height="'.$sh.'" href="'.$uri.'"/></svg>';
            }
            return $s;
        }
        return '<image x="0" y="0" width="'.self::W.'" height="'.self::H.'" preserveAspectRatio="xMidYMid slice" href="'.$uri.'"/>';
    }
    public static function svg_open($id) {
        return '<svg xmlns="http://www.w3.org/2000/svg" width="'.self::W.'" height="'.self::H.'" viewBox="0 0 '.self::W.' '.self::H.'"><defs><clipPath id="'.$id.'"><rect width="'.self::W.'" height="'.self::H.'" rx="'.self::RADIUS.'"/></clipPath></defs><g clip-path="url(#'.$id.')">';
    }

    /* ---------- Built-in designs ---------- */

    public static function render_png($style,$o,$d,$temp,$wind,$gust,$footer) {
        $k = self::skin($style);
        $im = self::gd_canvas();
        self::gd_background($im,$k['background']);
        self::gd_draw($im,self::ops($k,$o,self::content($o,$d,$temp,$wind,$gust,$footer)));
        self::gd_finish($im);
    }
    public static function render_svg($style,$o,$d,$temp,$wind,$gust,$footer) {
        $k = self::skin($style);
        return self::svg_open('ws40-banner-round').self::svg_background($k['background'])
            .self::svg_draw(self::ops($k,$o,self::content($o,$d,$temp,$wind,$gust,$footer))).'</g></svg>';
    }
}
}
