<?php
/** @license GPL-3.0-or-later */
// Synthetic integration cases for the two independent description passes.
defined('_JEXEC') or die;
use BlackBrix\Plugin\System\RssEnclosures\Service\RssProcessor;

$insert=['remove'=>2];
foreach ([['0',0],['1',1],['2',2],[true,1],[9,0],['2x',0],[[],0]] as $i=>[$raw,$mode]) {
    check(settings(['remove'=>$raw])->descriptionImage===$mode,'Stored mode '.$i);
}
$docOf=static fn($value)=>Dom\HTMLDocument::createFromString('<!doctype html><html><body>'.$value.'</body></html>',0,'UTF-8');
$plainMatch=static function($h,$url,$alt='')use($docOf) {
    $items=$docOf($h)->querySelectorAll('img');
    $img=$items->item(0);
    return $items->length===1 && $img->attributes->length===2 && $img->getAttribute('alt')===$alt
        && $img->getAttribute('src')===$url && !$img->closest('a,picture');
};
$plain=static fn($h,$fields=[],$cfg=[])=>$run($h,$insert+$cfg,$fields)[0];
$paragraph='<p><img src="'.$correct.'" alt=""></p>';
$variants=['popup'=>$popup,'gallery'=>$galleryTag,'legacy image'=>$legacyImage,
           'legacy gallery'=>$legacyGallery,'JCE'=>$jce,'HTML'=>$html,'quoted'=>$quoted,'Unicode'=>$amp];
foreach ($variants as $kind=>$piece) {
    $h='<p>Lead</p>'.$piece.$keep;
    $originalUrl=$run($h,[])[1];
    foreach ([0,1] as $cleanFlag) {
        $flags=$insert+['clean'=>$cleanFlag];
        $rss=$make($h,$h,[],$flags);
        [$fragment,$url,$count]=$itemValues($rss);
        $label=$kind.' clean='.$cleanFlag;
        check($url!=='' && $url===$originalUrl && $count===1.0 && $plainMatch($fragment,$url,$kind==='JCE'?'Preview':''),$label.' original with exactly two attributes');
        check(str_starts_with($fragment,'<p>Lead</p>') && str_ends_with($fragment,$keep)
            && !preg_match('~\{(?:modal|image-)|jcepopup|sample\.png~',$fragment),$label.' in place without popup');
        $processor=new RssProcessor(settings($flags),$paths,$origin,$base);
        $replay=$processor->process($rss,[$link=>['id'=>198,'title'=>'Test','description'=>$h]],
            [198=>(object)['title'=>'Test','images'=>'{}']],$report);
        check($replay===$rss,$label.' byte-stable on replay');
    }
}
foreach ([0,1,2] as $mode) foreach ([0,1] as $cleanFlag) {
    [$h,$url,$cnt]=$run($mixed,['remove'=>$mode,'clean'=>$cleanFlag]);
    check($cnt===1.0 && str_ends_with($url,'sample.gif') && str_contains($h,'sample.jpg')
        && str_contains($h,'sample.png')===($mode===0)
        && str_contains($h,'sample.gif')===($mode===2 || (!$mode && !$cleanFlag))
        && str_contains($h,'loadposition')===(!$cleanFlag)
        && str_contains($h,'jcepopup')===(!$mode && !$cleanFlag),'Six combinations '.$mode.'/'.$cleanFlag);
}
check($plain($keep,$introField)===$paragraph.$keep,'Missing position prepends an image paragraph');
check($plain('',$introField)===$paragraph,'Empty description');
check($plain($keep,[])===$keep,'No suitable enclosure');
check($plain($popup,[],['generate'=>0])===$popup,'No second image lookup when generation is disabled');
check($plain($popup,[],['detect_popup'=>0])===$popup,'Disabled source');
check($plain($popup,[],['generate'=>0,'clean'=>1])==='','Reader pass independent of insertion');
check($runFeatured($keep,$keep,$introField,$insert)[0]===$featured($paragraph.$keep),'Prepend inside Featured wrapper');
check($run($bad,$insert+['fix'=>0],$introField,$pre)[0]===$paragraph.'<p>Text</p>','Proven duplicate prefix with repair disabled');
check($plain($fixed,$introField+['image_intro_alt'=>'Brücke & See'])==='<p><img src="'.$correct.'" alt="Brücke &amp; See"></p><p>Text</p>','Intro field alt');
$fields=$introField+['image_intro_alt'=>'Intro','image_fulltext'=>'images/sample.webp','image_fulltext_alt'=>'Full'];
check($plain($fixed,$fields,['full'=>2])==='<p><img src="'.$webpUrl.'" alt="Full"></p>'.$fixed,'Preferred full image keeps other intro');
check($plain($keep,$fields,['full'=>1])==='<p><img src="'.$correct.'" alt="Intro"></p>'.$keep,'Intro wins in fallback mode');
check($plain($keep,$fields,['full'=>1,'intro'=>0])==='<p><img src="'.$webpUrl.'" alt="Full"></p>'.$keep,'Fallback uses own alt');
check($plain($keep,$introField+['image_intro_alt'=>['bad']])===$paragraph.$keep,'Unexpected alt type');
check($plain($keep,$introField+['image_intro_alt'=>'{loadposition foo}'])===$paragraph.$keep,'No directives in new attributes');
$unsafe='Grüße " & <tag> onerror="x';
check($plainMatch($plain($keep,$introField+['image_intro_alt'=>$unsafe]),$correct,$unsafe),'DOM escapes alt as data');
$inline='<p>Ä &amp; B {image-popup image="images/sample.jpg" alt="Weg &amp; Wiese" width="120" lazy="yes"} Ende</p>';
check($plain($inline)==='<p>Ä &amp; B <img src="'.$correct.'" alt="Weg &amp; Wiese"> Ende</p>','Inline position, entities and popup alt');
check($plain('<p>Vor {modal image="images/sample.jpg"}Text{/modal} Nach</p>')==='<p>Vor <img src="'.$correct.'" alt="">Text Nach</p>','Preserve modal label');
check($plainMatch($plain($html.$popup.$popup),$correct),'Repeated copies across sources');
check($plainMatch($plain('<img src="images/sample.jpg" alt="A"><img src="images/sample.jpg" alt="B">'),$correct),'Conflicting alternatives yield empty alt');
check($plainMatch($plain('<a href="info"><img src="images/sample.jpg" class="pic" width="100" style="float:left" data-a="x" loading="lazy" srcset="a 2x" onclick="x" alt="Text"></a>'),$correct,'Text'),'Drops all formatting and behavior');
check($plain('<a href="page"><img src="images/sample.jpg">Article</a>')===$paragraph.'<a href="page">Article</a>','Link text stays linked');
check($plain('<figure><picture><source srcset="a 2x"><img src="images/sample.jpg"></picture><figcaption>Caption</figcaption></figure>')==='<figure><img src="'.$correct.'" alt=""><figcaption>Caption</figcaption></figure>','Responsive source replaced and caption retained');
check($plain($galleryTag.$other)==='<div><img src="'.$origin.$base.'/images/gallery/Foto_2.png" alt=""></div>'.$other,'Second gallery in same directory stays');
check($plain($galleryTag.$popup)===$galleryTag.'<div><img src="'.$correct.'" alt=""></div>','Unrelated gallery stays');
check($plain($galleryTag,['image_intro'=>'images/gallery/Foto_2.png'])==='<p><img src="'.$origin.$base.'/images/gallery/Foto_2.png" alt=""></p>'.$galleryTag,'Field has no gallery ownership');
check($plain('<p><img src="images/sample.jpg#joomlaImage://local-images/sample.jpg?width=1"></p>',$introField)===$paragraph,'Drop Joomla metadata');
check($plainMatch($plain($jce,[],['detect_jce'=>0]),$origin.$base.'/images/sample.png','Preview'),'HTML fallback uses actual enclosure');
$ambiguous=str_replace('</a>','<img src="images/sample.jpg"></a>',$jce);
check($plain($ambiguous)===$ambiguous,'Multiple JCE previews leave first pass unchanged');
check($plain('<div>{access}'.$html.'{/access}</div>',$introField)==='<div>{access}'.$html.'{/access}</div>','No movement from a restricted section');
check($plainMatch($plain('<div hidden><img src="images/sample.jpg" alt="private"></div>',$introField,['clean'=>1]),$correct),'No alternate text from hidden content');
$external=static fn($tag,$content,$enabled=true)=>$itemValues($enclosed($content,['generate'=>0,'remove'=>2],$tag,null,$enabled))[0];
check($external($verified,$popup)==='<div><img src="'.$correct.'" alt=""></div>','Existing verified enclosure, generation off');
check($external($verified,$keep)===$paragraph.$keep,'Existing verified image absent from text');
check($external($verified,$galleryTag)===$paragraph.$galleryTag,'Existing enclosure does not claim a gallery');
check($external($verified,$popup,false)===$popup,'No access');
foreach (['audio'=>str_replace('image/jpeg','audio/mpeg',$verified),'video'=>str_replace('image/jpeg','video/mp4',$verified),
          'length'=>str_replace('length="','length="9',$verified),'MIME'=>str_replace('image/jpeg','image/webp',$verified),
          'duplicate'=>$verified.$verified,'external'=>str_replace('example.org','example.net',$verified),
          'denied'=>str_replace('/images/','/administrator/',$verified)] as $why=>$invalidTag) {
    check($external($invalidTag,$popup)===$popup,'No replacement for '.$why);
}
$spelling=str_replace('sample.jpg','%73ample.jpg',$verified);
check($plainMatch($external($spelling,$popup),str_replace('sample.jpg','%73ample.jpg',$correct)),'Exact validated existing URL spelling');
$p4=new RssProcessor(settings($insert),$paths,$origin,$base);
$alter=static fn($replacement)=>$p4->process(str_replace('<description><![CDATA['.$bad.']]></description>',$replacement,$xml),$mapping,$articles,$report);
check($itemValues($alter(''))[0]===$paragraph,'Missing description on title-only item');
check($itemValues($alter('<description>&lt;p&gt;Text&lt;/p&gt;</description>'))[0]===$paragraph.'<p>Text</p>','Escaped RSS text');
check(str_contains($alter('<description><x:t>Keep</x:t></description>'),'<description><x:t>Keep</x:t></description>'),'Nested XML stays intact');
check(str_contains($alter('<description>A</description><description>B</description>'),'<description>A</description><description>B</description>'),'Ambiguous description stays intact');
check($plain('{youtube}clip{/youtube}'.$keep,$introField)===$paragraph.'{youtube}clip{/youtube}'.$keep,'Unrelated media directive does not block insertion');
check($plainMatch($plain('{youtube}clip{/youtube}'.$keep,$introField,['clean'=>1]),$correct),'Reader pass can remove a media directive after insertion');
check($plain('<div>{access}<img src="images/sample.jpg" alt="restricted">{/access}</div>'.$keep,$introField,['clean'=>1])===$keep,'Reader cleanup still applies after unsafe placement');
check($plain('<a class="jcepopup" href="images/sample.gif"><img hidden src="images/sample.png" alt="hidden"></a>')==='<a class="jcepopup" href="images/sample.gif"><img hidden src="images/sample.png" alt="hidden"></a>','Hidden JCE preview cannot supply alternate text');

// Release candidate: a token in a class list is still the Joomla Featured wrapper.
foreach (['outer feed-description extra',"  feed-description\t",'feed-description left'] as $i=>$classes) {
    $frame=static fn($value)=>'<div class="'.$classes.'">'.$value.'</div>';
    check($clean($frame($localImg))===$featured($cleanImg),'Protect Featured frame with additional whitespace or classes '.$i);
    check($runFeatured($frame($localImg),$frame($localImg),[],$second)[0]===$featured($featured($cleanImg)),'Nested wrapper stays intact '.$i);
    check($itemValues($make($frame($keep),$frame($keep),$introField,$insert,true))[0]===$frame($paragraph.$keep),'Prepend inside the existing Featured frame '.$i);
    check($only($frame($localImg))===$frame(''),'Retain emptied Featured frame '.$i);
}
check($clean('<div class="feed-description-large">'.$localImg.'</div>')===$para,'Do not match a class prefix');
check($clean('<div class="hidden feed-description">'.$localImg.'</div>')==='','Hidden content is still removed');
check($clean('<span class="feed-description">Caption</span>')==='<span>Caption</span>','Marker applies to div only');
check($run($fixed,['fix'=>0],$introField)[1]===$correct,'Validate intro even with repair disabled');
check($run($fixed,['full'=>2],$introField+['image_fulltext'=>'images/missing.jpg'])[1]===$correct,'Prefer full and reuse verified intro on fallback');
check($run($fixed,['full'=>1],$introField+['image_fulltext'=>'images/sample.gif'])[1]===$correct,'Reused valid intro precedes fallback');
check($run($emptyPost,['full'=>1],$absentField+['image_fulltext'=>'images/sample.gif'],$emptyPre)[1]===$origin.$base.'/images/sample.gif','Missing intro still allows full image');
check($run($fixed,['intro'=>0],$introField)[1]==='','A prior repair never authorizes a disabled source');
