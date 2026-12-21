<?php
/** @license GPL-3.0-or-later */
// Standalone synthetic regression tests. No Joomla installation or production data required.
define('_JEXEC',1);
foreach (glob(__DIR__.'/../plugin/src/Service/*.php') as $f) require_once $f;
use BlackBrix\Plugin\System\RssEnclosures\Service\{Description,ImageCandidates,ImageTags,ImagePaths,RouteObserver,RssProcessor,Settings,Url};
$n=0;
function check(bool $ok,string $label): void { global $n; if (!$ok) throw new RuntimeException('FAIL: '.$label); echo 'PASS: '.$label.PHP_EOL; ++$n; }
function settings(array $p=[]): Settings { return new Settings(new class($p) { public function __construct(private array $p){} public function get($k,$d){return $this->p[$k]??$d;} }); }
$origin='https://example.org'; $base='/cms';
$root=sys_get_temp_dir().'/bbrss-'.bin2hex(random_bytes(6));
mkdir($root.'/cms/images',0777,true); mkdir($root.'/photos'); mkdir($root.'/cms/images/_resized'); mkdir($root.'/cms/administrator');
register_shutdown_function(static function() use($root){ if (!is_dir($root)) return; $it=new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root,FilesystemIterator::SKIP_DOTS),RecursiveIteratorIterator::CHILD_FIRST); foreach($it as $e){if($e->isLink()||$e->isFile())unlink($e->getPathname());else rmdir($e->getPathname());}rmdir($root); });
foreach (glob(__DIR__.'/fixtures/sample.*') as $f) copy($f,$root.'/cms/images/'.basename($f));
copy(__DIR__.'/fixtures/sample.jpg',$root.'/photos/Frühling & Sommer.jpg');
copy(__DIR__.'/fixtures/sample.jpg',$root.'/cms/images/_resized/sample.jpg');
copy(__DIR__.'/fixtures/sample.jpg',$root.'/cms/administrator/sample.jpg');
file_put_contents($root.'/cms/images/bad.jpg','not an image');
copy(__DIR__.'/fixtures/sample.png',$root.'/cms/images/wrong.jpg');
file_put_contents($root.'/cms/images/empty.jpg','');
$paths=new ImagePaths($root.'/cms',$origin,$base,"images\n../photos\n../\nadministrator");
check(array_column($paths->statuses(),'ok')===[true,true,false,false],'directory allowlist and denied system directories');
foreach (['jpg'=>'image/jpeg','png'=>'image/png','gif'=>'image/gif','webp'=>'image/webp'] as $ext=>$mime) {
 $img=$paths->image('images/sample.'.$ext);
 check($img!==null && $img['type']===$mime && $img['length']===filesize($root.'/cms/images/sample.'.$ext),'real bytes and MIME '.$ext);
}
check($paths->image('../photos/Frühling & Sommer.jpg')['url']===$origin.'/photos/Fr%C3%BChling%20%26%20Sommer.jpg','sibling Unicode URL encoding');
check($paths->image($origin.'/photos/Fr%C3%BChling%20%26%20Sommer.jpg')!==null,'absolute same-origin image');
check($paths->image('/cms/images/sample.jpg')!==null,'domain-root image URL');
$restricted=new ImagePaths($root.'/cms',$origin,$base,'images');
check($restricted->image('../photos/Frühling & Sommer.jpg')===null,'unapproved sibling');
foreach (['images/bad.jpg','images/wrong.jpg','images/empty.jpg','images/missing.jpg','images/_resized/sample.jpg','administrator/sample.jpg','images/%2e%2e/administrator/sample.jpg','images/%252e%252e/sample.jpg','images%2fsample.jpg','../../photos/sample.jpg','https://outside.example/images/sample.jpg','//example.org/cms/images/sample.jpg','images/sample.jpg?x=1','data:image/png;base64,abc'] as $path) check($paths->image($path)===null,'deny '.$path);
if (@symlink($root.'/photos/Frühling & Sommer.jpg',$root.'/cms/images/link.jpg')) check($paths->image('images/link.jpg')===null,'reject symlink');
$main=new ImagePaths($root.'/cms',$origin,'','images');check($main->image('images/sample.jpg')['url']===$origin.'/images/sample.jpg','domain root deployment');
$im=['image_intro'=>'i','image_fulltext'=>'f'];
check(settings()->candidates($im)===['i',''],'default never');
check(settings(['full'=>1])->candidates($im)===['i','f'],'fallback');
check(settings(['full'=>2])->candidates($im)===['f','i'],'preferred');
check(settings(['full'=>99])->full===0,'unknown mode fails closed');
check(settings(['full'=>1,'intro'=>0])->candidates($im)===['','f'],'disabled intro unavailable');
check(RssProcessor::cleanField('images/sample.jpg#joomlaImage://local-images/sample.jpg?width=16&height=12')==='images/sample.jpg','Joomla media metadata');
check(RssProcessor::cleanField('images/sample.jpg#joomlaImage://local-images/sample.jpg')==='images/sample.jpg','metadata without dimensions');
check(RssProcessor::cleanField('images/sample.jpg?foo=bar')==='','reject arbitrary query');
check(Url::internalId('198:9-sommerfest')===198 && Url::internalId('9-sommerfest')===null,'only explicit internal ID');
class FakeUri { public function __construct(public array $vars,public string $path=''){} public function getVar($k,$d=null){return $this->vars[$k]??$d;} public function toString($p){return $this->path;} }
$router=null; $observer=new RouteObserver($origin,$base);
$record=static function($id,$path) use($observer,&$router){$u=new FakeUri(['option'=>'com_content','view'=>'article','id'=>$id]);$observer->before($router,$u);$u->vars=[];$u->path=$path;$observer->after($router,$u);};
$record('198:9-sommerfest','/cms/9-sommerfest');
check($observer->resolve('/cms/9-sommerfest')===198,'alias-only route maps to true ID');
$record(199,'/cms/index.php?option=com_content&view=article&id=199');
check($observer->resolve('/cms/index.php?option=com_content&amp;view=article&amp;id=199')===199,'non-SEF HTML escaping');
check($observer->resolve('/cms/not-observed')===null,'cache miss fails closed');
$record(200,'/cms/9-sommerfest');check($observer->resolve('/cms/9-sommerfest')===null,'collision fails closed');
check($observer->resolve('https://outside.example/cms/index.php?option=com_content&view=article&id=199')===null,'foreign URL rejected');
$correct=$origin.'/cms/images/sample.jpg';$pre='<p><img src="/cms/images/sample.jpg" alt="" width="16"></p><p>Text</p>';
$bad=str_replace('/cms/images/',$origin.'/cms/cms/images/',$pre);
$fixed=str_replace('/cms/images/',$origin.'/cms/images/',$pre);
check(Description::fixIntro($bad,$pre,$correct,$base,$origin)===$fixed,'targeted duplicated prefix repair');
check(Description::fixIntro($fixed,$pre,$correct,$base,$origin)===$fixed,'already correct URL unchanged');
check(Description::fixIntro($bad,'<p>Not the intro</p>',$correct,$base,$origin)===$bad,'unproven prefix unchanged');
check(Description::fixIntro($bad,$pre,$origin.'/cms/images/other.jpg',$base,$origin)===$bad,'different image unchanged');
// alpha2: independent parser, paths, priorities and exact core-prefix tests.
$report=static function($code){};
check(count(array_filter(settings()->textSources))===6,'new sources default enabled');
check(!settings(['detect_modal'=>0])->textSources['modal_image'] && !settings(['detect_modal'=>0])->textSources['modal_gallery'],'legacy switch controls both sources');
check(ImageTags::scan("{image-popup width='160' image=\"images/Frühling &amp; Sommer.jpg\"}")[0]['path']==='images/Frühling & Sommer.jpg','popup parameter order and entities');
check(ImageTags::scan('{image-popup image=&quot;images/sample.jpg&quot;}')[0]['path']==='images/sample.jpg','encoded delimiters');
check(ImageTags::scan('{image-popup&nbsp;image="images/a&quot;b.jpg"}')[0]['path']==='images/a"b.jpg','encoded quote within filename');
check(ImageTags::scan('{image-popup image="images/sample.jpg" image="images/sample.png"}')===[],'duplicate tag parameters rejected');
check(ImageTags::scan('{image-popup image="images/sample.jpg" nonsense="1"}')===[],'unknown new tag parameter rejected');
check(ImageTags::scan('{image-gallery path="images"}')===[],'gallery requires group');
check(ImageTags::scan('{image-gallery path="images" group="g" output="bad"}')===[],'invalid gallery output rejected');
check(ImageTags::scan('{modal image="images/sample.jpg" width="90"}label{/modal}')[0]['kind']==='modal_image','legacy modal image with plain text body');
check(ImageTags::scan('{modal gallery="images" thumbnails="random"}{/modal}')[0]['kind']==='modal_gallery','legacy modal gallery');
check(ImageTags::scan('{modal image="images/sample.jpg" gallery="images"}{/modal}')===[],'ambiguous legacy tag rejected');
check(ImageTags::scan('{access group="x"}{image-popup image="images/sample.jpg"}{/access}')===null,'unknown restriction directive fails closed');
check(ImageTags::scan('&#123;access&#125;')===null,'encoded unknown directive fails closed');
check(ImageTags::scan('{image-popup image="https://example.org/cms/images/sample.jpg"}')===[],'new tags require literal relative paths');
$gallery=$root.'/cms/images/gallery';mkdir($gallery);mkdir($gallery.'/nested');mkdir($gallery.'/_resized');
file_put_contents($gallery.'/Foto_1.jpg','invalid');
copy(__DIR__.'/fixtures/sample.jpg',$gallery.'/Foto_10.jpg');copy(__DIR__.'/fixtures/sample.png',$gallery.'/Foto_2.png');
copy(__DIR__.'/fixtures/sample.gif',$gallery.'/nested/Foto_0.gif');copy(__DIR__.'/fixtures/sample.webp',$gallery.'/_resized/Foto_0.webp');
mkdir($root.'/cms/images/empty');mkdir($root.'/cms/images/empty/nested');copy(__DIR__.'/fixtures/sample.jpg',$root.'/cms/images/empty/nested/a.jpg');
$g=$paths->gallery('images/gallery',false,$report);
check($g!==null && $g['url']===$origin.'/cms/images/gallery/Foto_2.png','gallery natural order, invalid first and no recursion');
check($paths->gallery('images/gallery',false,$report)===$g,'gallery deterministic cached result');
check($paths->gallery('images/empty',false,$report)===null,'empty nonrecursive gallery');
check($paths->gallery('images/_resized',false,$report)===null,'thumbnail gallery denied');
check($restricted->gallery('../photos',false,$report)===null,'unapproved gallery denied');
check($paths->gallery('images/%2e%2e',true,$report)===null,'encoded traversal gallery denied');
if (@symlink($gallery,$root.'/cms/images/gallery-link')) check($paths->gallery('images/gallery-link',false,$report)===null,'symlink gallery denied');
$stat=new ImagePaths($root.'/cms',$origin,$base,"images\nimages/no-dir\nimages/sample.jpg\nadministrator");
check(array_column($stat->statuses(),'reason')===['OK','DIRECTORY_MISSING','DIRECTORY_INVALID','DIRECTORY_INVALID'],'distinct directory diagnostics');
check($paths->missing('images/no-such.jpg') && !$paths->missing('images/sample.jpg') && !$restricted->missing('../photos/missing.jpg'),'missing file proof requires approved physical parent');
check(RssProcessor::cleanField('images/sample.jpg?joomla_image_width=16&joomla_image_height=12')==='images/sample.jpg','legacy Joomla dimension query');
check(RssProcessor::cleanField('images/sample.jpg?joomla_image_height=12&token=secret')==='','legacy query rejects arbitrary parameter');
$emptyPre='<p><img src="" alt=""></p><p>Keep</p>';
$emptyPost='<p><img src="'.$origin.$base.'/" alt=""></p><p>Keep</p>';
check(Description::removeBrokenIntro($emptyPost,$emptyPre,$origin,$base)==='<p>Keep</p>','remove proven empty core image paragraph');
check(Description::removeBrokenIntro($emptyPost,'<p>Not the intro</p>',$origin,$base)===$emptyPost,'unproven empty image remains');
check(Description::removeBrokenIntro(str_replace('alt=""','alt="changed"',$emptyPost),$emptyPre,$origin,$base)!=='<p>Keep</p>','changed attributes prevent empty intro removal');
check(Description::articleText($pre,$bad,true,$origin,$base)===['<p>Text</p>','<p>Text</p>'],'exclude automatically inserted intro from text candidates');
check(Description::articleText($pre,'<p>Different</p>',true,$origin,$base)===null,'unproven intro prefix skips text search');
$c=static fn($kind,$path,$urlInput=true)=>['kind'=>$kind,'path'=>$path,'urlInput'=>$urlInput];
$all=[$c('html','images/sample.jpg'),$c('jce','images/sample.gif'),$c('modal_gallery','images/gallery'),$c('modal_image','images/sample.webp'),$c('gallery','images/gallery',false),$c('popup','images/sample.png',false)];
$pick=static fn($pre,$post,$config=[])=>ImageCandidates::selectCandidates($pre,$post,settings($config),$paths,$report,$origin,$base);
check($pick($all,$all)['type']==='image/png','source type priority independent of position');
check($pick($all,$all,['detect_popup'=>0])['url']===$g['url'],'gallery after disabled popup');
check($pick($all,$all,['detect_popup'=>0,'detect_gallery'=>0])['type']==='image/webp','legacy image before legacy gallery');
check($pick($all,$all,['detect_popup'=>0,'detect_gallery'=>0,'detect_modal'=>0])['type']==='image/gif','JCE before normal HTML');
check($pick($all,$all,['detect_popup'=>0,'detect_gallery'=>0,'detect_modal'=>0,'detect_jce'=>0])['type']==='image/jpeg','HTML lowest source');
check($pick([$c('popup','images/missing.jpg',false),$c('popup','images/sample.gif',false),$c('popup','images/sample.png',false)],[$c('popup','images/missing.jpg',false),$c('popup','images/sample.gif',false),$c('popup','images/sample.png',false)])['type']==='image/gif','first eligible within priority');
check($pick([$c('html','images/sample.jpg')],[$c('html','images/sample.png')])===null,'post-only candidate not trusted');
check($pick([$c('html','images/sample.jpg')],[$c('html',$correct)])['url']===$correct,'normal renderer URL provenance');
check($pick([$c('html','../photos/Frühling & Sommer.jpg')],[$c('html',$origin.$base.'/../photos/Frühling & Sommer.jpg')])['url']===$origin.'/photos/Fr%C3%BChling%20%26%20Sommer.jpg','proven parent-relative renderer rewrite');
check($pick([$c('html','/cms/images/sample.jpg'),$c('html','/cms/cms/images/sample.jpg')],[$c('html',$origin.'/cms/cms/images/sample.jpg')])===null,'ambiguous rendered URL skipped');
check($pick($all,$all,['detect_popup'=>0,'detect_gallery'=>0,'detect_modal'=>0,'detect_jce'=>0,'detect_html'=>0])===null,'all text sources disabled');
if (!class_exists(DOMDocument::class)) { echo "SKIP: XML/HTML integration (PHP DOM extension unavailable)\n"; }
else {
 $link=$origin.'/cms/article';$mapping=[$link=>['id'=>198,'title'=>'Test','description'=>$pre]];
 $articles=[198=>(object)['title'=>'Test','images'=>json_encode(['image_intro'=>'images/sample.jpg','image_fulltext'=>'images/sample.png'])]];
 $xml='<?xml version="1.0"?><rss version="2.0" xmlns:x="urn:test"><channel><title>Channel</title><link>https://example.org/cms/</link><description>Channel</description><item><title>Test</title><link>'.$link.'</link><guid isPermaLink="true">'.$link.'</guid><description><![CDATA['.$bad.']]></description><x:extra>Keep</x:extra></item></channel></rss>';
 $report=static function($code){};
 $proc=new RssProcessor(settings(),$paths,$origin,$base);$out=$proc->process($xml,$mapping,$articles,$report);
 $d=new DOMDocument();$d->loadXML($out);$xp=new DOMXPath($d);$xp->registerNamespace('x','urn:test');
 check($xp->evaluate('string(/rss/channel/item/enclosure/@url)')===$correct,'XML adds enclosure');
 check($xp->evaluate('string(/rss/channel/item/description)')===$fixed,'XML fixes description');
 check($xp->evaluate('string(/rss/channel/item/x:extra)')==='Keep','foreign namespace preserved');
 check($proc->process($out,$mapping,$articles,$report)===$out,'XML idempotent');
 $preferred=(new RssProcessor(settings(['full'=>2]),$paths,$origin,$base))->process($xml,$mapping,$articles,$report);
 check(str_contains($preferred,'type="image/png"'),'preferred full image');
 $existing=str_replace('</item>','<enclosure url="https://example.org/song.mp3" length="10" type="audio/mpeg"/></item>',$xml);
 $existingOut=$proc->process($existing,$mapping,$articles,$report);
 check(substr_count($existingOut,'<enclosure ')===1 && str_contains($existingOut,'audio/mpeg'),'existing audio preserved');
 check($proc->process($xml,$mapping,[],$report)===$xml,'no authorized article no change');
 check($proc->process($xml,[],$articles,$report)===$xml,'no mapping no change');
 check($proc->process('<rss>',$mapping,$articles,$report)==='<rss>','malformed XML untouched');
 $dtd='<!DOCTYPE rss [<!ENTITY x SYSTEM "file:///not-accessed">]>'.$xml;
 check($proc->process($dtd,$mapping,$articles,$report)===$dtd,'DTD rejected');
 $rm=(new RssProcessor(settings(['remove'=>1]),$paths,$origin,$base))->process($xml,$mapping,$articles,$report);
 $d->loadXML($rm);$xp=new DOMXPath($d);
 check(!str_contains($xp->evaluate('string(/rss/channel/item/description)'),'<img'),'optional matching image removed');
 check(str_contains($xp->evaluate('string(/rss/channel/item/description)'),'<p>Text</p>'),'other description content retained');
 // alpha2 HTML and XML integration: exercise real HTML5 parser and whole RSS processor.
 $scan=static fn($h)=>ImageCandidates::scan($h);
 $select=static fn($a,$b,$cfg=[])=>ImageCandidates::select($a,$b,settings($cfg),$paths,$report,$origin,$base);
 $popup='<div>{image-popup image="images/sample.jpg"}</div>';
 $galleryTag='<div>{image-gallery path="images/gallery" group="g" output="random_all"}</div>';
 $legacyImage='<div>{modal image="images/sample.webp"}{/modal}</div>';
 $legacyGallery='<div>{modal gallery="images/gallery" thumbnails="random"}{/modal}</div>';
 $jce='<a class="other jcepopup" href="images/sample.gif"><img src="images/sample.png" alt="Preview"></a>';
 $html='<p><img src="images/sample.jpg" alt="">Text</p>';
 foreach ([$popup=>'image/jpeg',$galleryTag=>'image/png',$legacyImage=>'image/webp',$legacyGallery=>'image/png',$jce=>'image/gif',$html=>'image/jpeg'] as $fragment=>$type) {
     check($select($fragment,$fragment)['type']===$type,'HTML fragment source '.$type.' '.substr($fragment,0,24));
 }
 check($select($jce,$jce,['detect_jce'=>0])['type']==='image/png','disabled JCE may fall back to HTML img');
 check($select($popup.$html,$popup.$html,['detect_popup'=>0])['type']==='image/jpeg','disabled popup falls through to HTML');
 $priorities=$html.$jce.$legacyGallery.$legacyImage.$galleryTag.'<p>{image-popup image="images/sample.webp"}</p>';
 check($select($priorities,$priorities)['type']==='image/webp','mixed HTML source priorities');
 check($select('<pre>'.$popup.'</pre>','<pre>'.$popup.'</pre>')===null,'code sample ignored');
 check($select('<!--'.$popup.'-->','<!--'.$popup.'-->')===null,'comment ignored');
 check($select('<div hidden>'.$html.'</div>','<div hidden>'.$html.'</div>')===null,'hidden HTML ignored');
 check($select('<div style="display:none">'.$popup.'</div>','<div style="display:none">'.$popup.'</div>')===null,'hidden tag ignored');
 check($select('<div aria-hidden="true">'.$html.'</div>','<div aria-hidden="true">'.$html.'</div>')===null,'aria-hidden ignored');
 check($select('<p>{source}'.$popup.'{/source}</p>','<p>{source}'.$popup.'{/source}</p>')===null,'unknown source directive not executed or interpreted');
 check($select('<div data-example="{image-popup image=&quot;images/sample.jpg&quot;}">Text</div>','<div data-example="{image-popup image=&quot;images/sample.jpg&quot;}">Text</div>')===null,'tag inside attribute ignored');
 check($select('<p>Only intro</p>',$popup)===null,'image injected after capture not selected');
 check($select($popup,'<p>Only intro</p>')===null,'removed text not selected');
 copy(__DIR__.'/fixtures/sample.jpg',$root.'/cms/images/a"b.jpg');
 $quoted='<p>{image-popup image="images/a&quot;b.jpg"}</p>';
 check($select($quoted,$quoted)['url']===$origin.'/cms/images/a%22b.jpg','entity quote in literal tag path');
 $amp='<p><img src="../photos/Frühling &amp; Sommer.jpg" alt=""></p>';
 check($select($amp,$amp)['url']===$origin.'/photos/Fr%C3%BChling%20%26%20Sommer.jpg','HTML entity and Unicode path');
 $make=static function($fragment,$before,$fields,$options=[],$isFeatured=false) use($link,$xml,$paths,$origin,$base,$report) {
     $input=preg_replace('~<!\[CDATA\[.*?\]\]>~s','<![CDATA['.$fragment.']]>' ,$xml,1);
     $map=[$link=>['id'=>198,'title'=>'Test','description'=>$before,'featured'=>$isFeatured]];
     $art=[198=>(object)['title'=>'Test','images'=>json_encode($fields)]];
     return (new RssProcessor(settings($options),$paths,$origin,$base))->process($input,$map,$art,$report);
 };
 $textOut=$make($popup,$popup,[]);
 check(str_contains($textOut,'type="image/jpeg"') && str_contains($textOut,$popup),'XML text image added without tag cleanup');
 check(!str_contains($make('<p>Only intro</p>','<p>Only intro</p>',[]),'<enclosure '),'no additional text fetched from database');
 check(!str_contains($make($bad,$pre,['image_intro'=>'images/sample.jpg'],['intro'=>0]),'<enclosure '),'disabled Intro Image not rediscovered as HTML');
 $broken=$make($emptyPost,$emptyPre,['image_intro'=>'images/no-such.jpg']);
 check(!str_contains($broken,'<img') && !str_contains($broken,'<enclosure ') && str_contains($broken,'<p>Keep</p>'),'XML removes proven missing intro only');
 check(str_contains($make($emptyPost,$emptyPre,['image_intro'=>'images/no-such.jpg'],['fix'=>0]),'<img'),'empty intro repair disabled');
 check(str_contains($make($emptyPost,$emptyPre,['image_intro'=>'administrator/no-such.jpg']),'<img'),'not allowed is not missing');
 check(str_contains($make($emptyPost,$emptyPre,['image_intro'=>'images/sample.jpg']),'<img'),'existing file not treated as missing');
 check(str_contains($make($emptyPost.$popup,$emptyPre.$popup,['image_intro'=>'images/no-such.jpg']),'type="image/jpeg"'),'missing intro falls through to article text');
 foreach (['video/mp4','image/jpeg'] as $type) {
     $ex=str_replace('</item>','<enclosure url="https://example.org/existing" length="10" type="'.$type.'"/></item>',$xml);
     $exout=$proc->process($ex,$mapping,$articles,$report);
     check(substr_count($exout,'<enclosure ')===1 && str_contains($exout,'type="'.$type.'"'),'existing '.$type.' preserved');
 }
 // The Featured feed frames its description even when the automatic Intro Image is missing.
 $featured = static fn(string $s): string => '<div class="feed-description">'.$s.'</div>';
 $itemValues = static function(string $rss): array {
     $doc = new DOMDocument();
     if (!$doc->loadXML($rss, LIBXML_NONET)) throw new RuntimeException('Invalid RSS test result');
     $xpath = new DOMXPath($doc);
     return [
         $xpath->evaluate('string(/rss/channel/item/description)'),
         $xpath->evaluate('string(/rss/channel/item/enclosure/@url)'),
         $xpath->evaluate('count(/rss/channel/item/enclosure)'),
     ];
 };
 $introField = ['image_intro'=>'images/sample.jpg'];
 $absentField = ['image_intro'=>'images/missing.jpg'];
 $webpTag = '<p>{image-popup image="images/sample.webp"}</p>';
 $webpUrl = $origin.'/cms/images/sample.webp';
 $runFeatured = static fn($after,$before,$fields,$options=[]) => $itemValues($make($featured($after),$featured($before),$fields,$options,true));
 check($runFeatured($bad,$pre,$introField)===[$featured($fixed),$correct,1.0], 'Featured repairs exact intro URL and keeps wrapper');
 check($runFeatured($bad,$pre,$introField,['fix'=>0])===[$featured($bad),$correct,1.0], 'Featured respects disabled repair');
 check($runFeatured($fixed,$pre,$introField)===[$featured($fixed),$correct,1.0], 'Featured correct intro URL stays unchanged');
 check($runFeatured($bad,$pre,$introField,['remove'=>1])===[$featured('<p>Text</p>'),$correct,1.0], 'Featured removes only matched image');
 check($runFeatured($bad,$pre,$introField,['intro'=>0])===[$featured($fixed),'',0.0], 'Featured keeps automatic intro out of HTML search');
 check($runFeatured($bad.$webpTag,$pre.$webpTag,$introField,['intro'=>0])===[$featured($fixed.$webpTag),$webpUrl,1.0], 'Featured disabled intro allows different text image');
 check($runFeatured($emptyPost,$emptyPre,$absentField)===[$featured('<p>Keep</p>'),'',0.0], 'Featured removes only proven missing intro');
 check($runFeatured($emptyPost.$webpTag,$emptyPre.$webpTag,$absentField)===[$featured('<p>Keep</p>'.$webpTag),$webpUrl,1.0], 'Featured missing intro allows fallback');
 check($runFeatured($emptyPost.$webpTag,$emptyPre.$webpTag,$absentField,['generate'=>0])===[$featured('<p>Keep</p>'.$webpTag),'',0.0], 'Featured repairs even when generation disabled');
 check($runFeatured($emptyPost,$emptyPre,['image_intro'=>'administrator/no.jpg'])===[$featured($emptyPost),'',0.0], 'Featured denied path not treated as missing');
 check($itemValues($make($featured($bad),$featured($pre),$introField))[0]===$featured($bad), 'Category does not unwrap user-authored div');
 check($itemValues($make($featured($bad),$pre,$introField,[],true))[0]===$featured($bad), 'Featured wrapper must match at both stages');
 $different = str_replace('feed-description','other',$featured($bad));
 check($itemValues($make($different,$featured($pre),$introField,[],true))[0]===$different, 'Other wrapper unchanged');
 $unclosed = substr($featured($bad),0,-6);
 check($itemValues($make($unclosed,$featured($pre),$introField,[],true))[0]===$unclosed, 'Unclosed wrapper unchanged');
 check($runFeatured($featured($bad),$featured($pre),$introField)[0]===$featured($featured($bad)), 'No recursive Featured wrapper removal');
 $extra = '<img alt="placeholder"><img src="" alt="empty">';
 $messages=[];
 set_error_handler(static function(int $type,string $msg) use (&$messages): bool { $messages[]=[$type,$msg]; return true; }, E_ALL);
 try {
     $cleaned = Description::removeImage($fixed.$extra,$correct,$origin,$base);
 } finally {
     restore_error_handler();
 }
 check($messages===[], 'Removing another image with missing or empty src emits no PHP diagnostic');
 check($cleaned==='<p>Text</p>'.$extra, 'Missing and empty src remain unchanged');

 require __DIR__.'/cleanup.php';
 require __DIR__.'/plain.php';
 require __DIR__."/directives.php";
}
echo "$n checks passed.\n";
