<?php
/** @license GPL-3.0-or-later */
// Synthetic, no network. Run through tests/regression.php.
defined('_JEXEC') or die;
use BlackBrix\Plugin\System\RssEnclosures\Service\{RssProcessor,FeedCleanup};

check(!settings()->clean && !settings()->descriptionImage,'Both cleanup options default to off');
$first=['remove'=>1]; $second=['clean'=>1]; $both=$first+$second;
$run=static fn($h,$o,$f=[],$capture=null)=>$itemValues($make($h,$capture??$h,$f,$o));
$clean=static fn($h)=>$run($h,['generate'=>0,'fix'=>0,'clean'=>1])[0];
$only=static fn($h,$f=[])=>$run($h,['remove'=>1],$f)[0];
$keep='<p>Caption &amp; text</p>';
foreach (['popup'=>$popup,'gallery'=>$galleryTag,'legacy single'=>$legacyImage,
          'legacy gallery'=>$legacyGallery,'JCE preview'=>$jce,'HTML'=>$html] as $kind=>$piece) {
    $source=$piece.$keep;
    $baseItem=$run($source,[]);
    check($baseItem[0]===$source && $baseItem[2]===1.0,$kind.' unchanged by default');
    $expected=($kind==='HTML'?'<p>Text</p>':'').$keep;
    check($run($source,$first)===[$expected,$baseItem[1],1.0],$kind.' removes its enclosure construction');
    check($run($source,$both)===[$expected,$baseItem[1],1.0],$kind.' first then second, stable enclosure');
    $simple=$run($source,$second);
    check($simple[1]===$baseItem[1] && $simple[2]===1.0 && str_ends_with($simple[0],$keep)
        && match($kind) {
            'HTML'=>str_contains($simple[0],'<img ') && str_contains($simple[0],'sample.jpg'),
            'JCE preview'=>str_contains($simple[0],'sample.png') && !str_contains($simple[0],'<a'),
            default=>$simple[0]===$keep
        },$kind.' reader cleanup alone');
}
$mixed='<p>Lead</p><div class="wrap">'.$jce.'</div>{loadposition news}'.$html;
foreach ([['remove'=>0,'clean'=>0],$first,$second,$both] as $i=>$configuration) {
    [$value,$chosen,$count]=$run($mixed,$configuration);
    check($count===1.0 && str_ends_with($chosen,'sample.gif') && str_contains($value,'sample.jpg')
        && str_contains($value,'sample.png')===empty($configuration['remove'])
        && str_contains($value,'loadposition')===empty($configuration['clean'])
        && str_contains($value,'jcepopup')===($i===0),'Independent mixed settings '.$i);
}
check($only($galleryTag.$legacyGallery.$keep)===$legacyGallery.$keep,'Gallery ownership independent of equal directory');
$other=str_replace('group="g"','group="other"',$galleryTag);
check($only($galleryTag.$other)===$other,'Only contributing gallery occurrence with same path');
check($only($galleryTag.$galleryTag)===$galleryTag,'Duplicate tag removes one occurrence');
check($only($other.$galleryTag)===$galleryTag,'Occurrence follows source order');
check($only($legacyGallery.$galleryTag)===$legacyGallery,'Gallery priority despite earlier legacy gallery');
$invalid=str_replace('images/gallery','images/empty',$galleryTag);
check($only($invalid.$galleryTag)===$invalid,'Unselected empty gallery remains');
check($only('<pre>'.$other.'</pre>'.$galleryTag)==='<pre>'.$other.'</pre>','Gallery in pre ignored for positions');
check($only('<div hidden="">'.$other.'</div>'.$galleryTag)==='<div hidden="">'.$other.'</div>','Hidden gallery ignored for positions');
check($run($other.$galleryTag,$first+['full'=>2],['image_fulltext'=>'images/gallery/Foto_2.png'])[0]===$other.$galleryTag,'Field source does not own gallery');
check($only($galleryTag.$popup.$keep)===$galleryTag.$keep,'Popup preferred, unrelated gallery retained');
check($only($html.$popup.$keep)==='<p>Text</p>'.$keep,'Repeated image removed across types');
check($only($popup.$popup.$keep)===$keep,'All matching single tags removed');
check($only($popup.$html,['image_intro'=>'images/sample.jpg'])==='<p>Text</p>','Field removes repeated image outside automatic paragraph');
check($run($fixed.$jce,$first+['full'=>2],['image_intro'=>'images/sample.jpg','image_fulltext'=>'images/sample.gif'])[0]===$fixed,'Full image in JCE, other intro remains');
check($run($bad,$first+['fix'=>0],$introField,$pre)[0]==='<p>Text</p>','Matching intro removal with URL repair off');
check($only('<p>Before {modal image="images/sample.jpg"}Caption{/modal} After</p>')==='<p>Before Caption After</p>','Modal preserves text label');
check($only('<p>One {image-popup image="images/sample.jpg"} Two {image-popup image="images/sample.png"}</p>')==='<p>One  Two {image-popup image="images/sample.png"}</p>','Adjacent single-image tags are distinct');
check($only($quoted.$keep)===$keep,'Quote in file name removed correctly');
check($only($amp.$keep)===$keep,'Unicode entity path removed correctly');
check($only('<div>{image-popup image=&quot;images/sample.jpg&quot;}</div>'.$keep)===$keep,'Encoded delimiters');
check($only('<div class="wrap"><p> <a href="other"><img src="images/sample.jpg"></a> </p></div>'.$keep)===$keep,'Only newly empty containers pruned');
check($only('<a href="page"><img src="images/sample.jpg">Article</a>')==='<a href="page">Article</a>','Ordinary link text retained');
check($only('<figure><picture><source srcset="images/other.webp"><img src="images/sample.jpg" srcset="x 2x"></picture><figcaption>Title</figcaption></figure>')==='<figure><figcaption>Title</figcaption></figure>','Responsive unit removed, caption retained');
check($only('<p></p>'.$jce.'<p>Text</p>')==='<p></p><p>Text</p>','Previously empty element unchanged');
check($only(str_replace('</a>','View</a>',$jce))==='View','JCE link label survives');
check($only($jce.$html)===$html,'Distinct JCE preview removed with original');
check($run($jce,$first+['detect_jce'=>0])[0]==='','Preview chosen as ordinary HTML');
check($only($popup.'<img src="images/other/sample.jpg">')==='<img src="images/other/sample.jpg">','Same basename elsewhere retained');
check($only('<div>{image-popup image="images/bad.jpg"}</div>')==='<div>{image-popup image="images/bad.jpg"}</div>','No verified enclosure leaves tag');
check($clean('<div>{image-popup image="images/bad.jpg"}</div>')==='','Reader pass requires no verified file');
check($clean('<p>A{loadposition news}B{loadmoduleid 10}C{loadmodule mod_menu}D</p>')==='<p>ABCD</p>','Module directives');
check($clean('<p>{example-widget mode="small"}Public</p>')==='<p>Public</p>','Parameterized third-party directive');
check($clean('<p>{tabs}A{tab Title}B{/tabs}</p>')==='<p>AB</p>','Visible tab text retained');
check($clean('<p>{youtube}identifier{/youtube}Text{gallery}folder{/gallery}</p>')==='<p>Text</p>','Plugin-only media identifiers removed');
check($clean('<p>Left{access group="staff"}Sensitive <b>inside</b>{/access}Right</p>')==='<p>LeftRight</p>','No restricted block unwrapping');
check($clean('<div>{source}private</div><p><img src="images/sample.jpg">{/source}Public</p>')==='Public','Protected block across elements');
check($clean('<p>{access}{source}Hidden{/source}{/access}OK</p>')==='<p>OK</p>','Nested protected blocks');
check($clean('<p>Set {1, 2, 3} and {x} and {"k":42}</p>')==='<p>Set {1, 2, 3} and {x} and {"k":42}</p>','Sets and JSON unchanged');
check($clean('<pre>{loadposition news}</pre><code>{image-gallery}</code>')==='<pre>{loadposition news}</pre><code>{image-gallery}</code>','Code samples preserve directives');
check($clean('<unknown-box><b>Text</b> <i>still here</i></unknown-box>')==='<b>Text</b> <i>still here</i>','Unwrap foreign HTML without losing text');
check($clean('<p onclick="x" style="color:red" class="theme">Hi<!--ignore--></p>')==='<p>Hi</p>','Discard event and presentation attributes and comments');
check($clean('<style>.a{color:red}</style><script>hidden</script><div hidden>secret</div><p>Public</p>')==='<p>Public</p>','Script, style and hidden HTML removed');
check($clean('<p style="display:none">X</p><div aria-hidden="true">Y</div><span class="d-none">Z</span>')==='','Do not reveal hidden text');
check($clean('<form><input value="private"><button>Send</button></form><canvas>xx</canvas><object>hide</object><embed src="x">')==='','Interactive elements removed');
check($clean('<a href="jav&#97;script:void(0)">Text</a><img src="data:image/gif,x" alt="Alt">')==='TextAlt','Non-display URL protocols stripped');
check($clean('<a href="https://example.net/page?x=1&amp;y=2">Next</a>')==='<a href="https://example.net/page?x=1&amp;y=2">Next</a>','External normal link retained');
check($clean('<picture><source srcset="x"><img src="images/sample.png" width="12" onerror="x"></picture>')==='<img width="12" src="https://example.org/cms/images/sample.png">','Picture uses static fallback');
check($clean('<iframe src="https://example.org/view" title="Watch"></iframe>')==='<a href="https://example.org/view">Watch</a>','Frame becomes link');
check($clean('<video><source src="images/movie.mp4"></video>')==='<a href="https://example.org/cms/images/movie.mp4">https://example.org/cms/images/movie.mp4</a>','Video becomes link');
check($clean('<audio src="https://example.net/song.mp3"></audio>')==='<a href="https://example.net/song.mp3">https://example.net/song.mp3</a>','Audio becomes link');
check($clean('<p><br></p><ol><li>X</li></ol><table><tbody><tr><td>Y</td></tr></tbody></table>')==='<p><br></p><ol><li>X</li></ol><table><tbody><tr><td>Y</td></tr></tbody></table>','Structural HTML retained');
check($clean($featured($popup.$keep))===$featured($keep),'Featured outer wrapper remains');
check($clean($clean($mixed))===$clean($mixed),'Reader pass idempotent');
check($clean('<div>{access}Ambiguous</div>')==='<div>{access}Ambiguous</div>','Unclosed restricted syntax preserved without unwrapping');
check($clean(str_repeat('<div>',130).'Hello'.str_repeat('</div>',130))===str_repeat('<div>',130).'Hello'.str_repeat('</div>',130),'Excessive nesting skipped');

$enclosed=static function($h,$options,$tag,$before=null,$allow=true)use($link,$xml,$paths,$origin,$base,$report) {
    $input=str_replace('</item>',$tag.'</item>',preg_replace('~<!\[CDATA\[.*?\]\]>~s','<![CDATA['.$h.']]>',$xml,1));
    $map=[$link=>['id'=>198,'title'=>'Test','description'=>$before??$h]];
    $art=[198=>(object)['title'=>'Test','images'=>'{}']];
    return (new RssProcessor(settings($options),$paths,$origin,$base))->process($input,$map,$allow?$art:[],$report);
};
$verified='<enclosure url="'.$correct.'" type="image/jpeg" length="'.filesize($root.'/cms/images/sample.jpg').'"/>';
check($itemValues($enclosed($popup.$keep,$first+['generate'=>0],$verified))[0]===$keep,'Existing verified image works without generation');
check($itemValues($enclosed($popup,$first,str_replace('image/jpeg','audio/mpeg',$verified)))[0]===$popup,'Audio enclosure cannot remove a matching image');
check($itemValues($enclosed($popup,$first,str_replace('image/jpeg','video/mp4',$verified)))[0]===$popup,'Video enclosure cannot remove a matching image');
check($itemValues($enclosed($popup,$first,str_replace('length="','length="9',$verified)))[0]===$popup,'Wrong length cannot authorize removal');
check($itemValues($enclosed($popup,$first,$verified.$verified))[0]===$popup,'Multiple existing enclosures ambiguous');
check($itemValues($enclosed($popup,$both,$verified,null,false))[0]===$popup,'Excluded article untouched by both passes');
check($itemValues($enclosed($popup,$second,str_replace('image/jpeg','audio/mpeg',$verified)))[0]==='','Reader cleanup works for audio items');
$again=$make($galleryTag.$other.$keep,$galleryTag.$other.$keep,[],$first);
$rerun=new RssProcessor(settings($first),$paths,$origin,$base);
check($again===$rerun->process($again,[$link=>['id'=>198,'title'=>'Test','description'=>$galleryTag.$other.$keep]],[198=>(object)['title'=>'Test','images'=>'{}']],$report),'Reprocessing does not remove a second gallery');
$again=$make($mixed,$mixed,[],$both);
check(substr_count($again,'<enclosure ')===1 && !str_contains($again,'position=') && str_contains($again,'<x:extra>Keep</x:extra>'),'No internal provenance in XML, namespace untouched');
check($again===(new RssProcessor(settings($both),$paths,$origin,$base))->process($again,[$link=>['id'=>198,'title'=>'Test','description'=>$mixed]],[198=>(object)['title'=>'Test','images'=>'{}']],$report),'Both passes stable on repeated RSS');
check($clean('<p>{x=1} + {y} = {x+y}</p>')==='<p>{x=1} + {y} = {x+y}</p>','Math assignments are ordinary text');
check($clean('<p>{foreign option="x"}<em>Text</em>{/foreign}</p>')==='<p><em>Text</em></p>','Remove paired extension delimiters across inline formatting');
check($clean('<p>{load<!-- note -->position top}OK</p>')==='<p>OK</p>','Adjacent text normalized after comment removal');
check($only('<p><a class="jcepopup" href="images/sample.jpg">Zoom</a></p>')==='<p>Zoom</p>','JCE text preserved without preview');
check($only('<p><img src="images/sample.jpg#joomlaImage://local-images/sample.jpg?width=1"></p>',['image_fulltext'=>'images/sample.jpg','image_intro'=>'images/sample.jpg'])==='','Joomla media metadata in matching description image');
check($only('<p><img src="images/sample.jpg?other=1"></p>',['image_intro'=>'images/sample.jpg'])==='<p><img src="images/sample.jpg?other=1"></p>','Arbitrary endpoint is not a match');
check($only('<figure><img src="images/sample.jpg"><figcaption>Separate caption</figcaption></figure>')==='<figure><figcaption>Separate caption</figcaption></figure>','Caption survives standalone image removal');
check($only('<div><img src="images/sample.jpg"><img src="images/sample.webp"></div>')==='<div><img src="images/sample.webp"></div>','A different image survives in the same wrapper');
check($run($jce.$popup,['generate'=>0,'clean'=>1,'fix'=>0,'detect_popup'=>0,'detect_jce'=>0])[0]==='<img alt="Preview" src="https://example.org/cms/images/sample.png">','Cleanup ignores detection switches');
check($run($legacyGallery.$galleryTag,$first+['detect_gallery'=>0])[0]===$galleryTag,'Legacy gallery selected independently of disabled gallery');
check($run($html.'<p>{loadposition sidebar}</p>',$first)[0]==='<p>Text</p><p>{loadposition sidebar}</p>','Standalone module directive does not hide HTML image');
check($only('<a href="https://example.org/cms/images/sample.jpg" class="jcepopup"><img src="images/sample.jpg"></a>')==='','Identical JCE original and thumbnail removed once');
check($run('<p>Before</p><div><img src="https://example.org/cms/../photos/Frühling &amp; Sommer.jpg"></div>',$first,[],'<p>Before</p><div><img src="../photos/Frühling &amp; Sommer.jpg"></div>')[0]==='<p>Before</p>','Exact parent-relative renderer transformation');
check($clean('<p>Plain</p><div class="x"><span>{loadposition news}</span></div>')==='<p>Plain</p>','Remove empty nested reader containers');
check($clean('<div><p title="A">Umlaut ü &amp; Öl</p><a href="mailto:test@example.org">Mail</a></div>')==='<div><p title="A">Umlaut ü &amp; Öl</p><a href="mailto:test@example.org">Mail</a></div>','Unicode text, entities and mail link preserved');
check($clean('<p>Shown{protected}Not shown{/protected}</p>')==='<p>Shown</p>','Known protected content suppressed');
check($clean('<a href="images/sample.jpg" class="jcepopup"><img src="images/sample.png"></a>')==='<img src="https://example.org/cms/images/sample.png">','JCE reader option retains only preview');
check($clean('<img src="https://example.net/photo.jpg" alt="Photo">')==='<img alt="Photo" src="https://example.net/photo.jpg">','External display image retained without becoming an enclosure');

// A plain image wrapper becomes a paragraph only at the end of reader cleanup.
$localImg='<img src="images/sample.jpg" alt="Müller &amp; Sohn" width="32">';
$cleanImg='<img alt="Müller &amp; Sohn" width="32" src="'.$correct.'">';
$box='<div>'.$localImg.'</div>';
$para='<p>'.$cleanImg.'</p>';
check($clean($box)===$para,'Image-only div becomes a paragraph without changing the filtered image');
check($clean("<div> \n\t".$localImg." &nbsp; </div>")===$para,'Ignore surrounding layout whitespace');
check($clean('<div class="left" style="float:left">'.$localImg.'</div>')===$para,'Removed formatting does not block conversion');
check($clean($box.$box)===$para.$para,'Adjacent containers both converted');
check($clean($para)===$para,'Existing paragraph retained');
check($clean('<p>'.$localImg.'Article</p>')==='<p>'.$cleanImg.'Article</p>','Inline image and text stay together');
check($clean('<div>'.$localImg.'Caption</div>')==='<div>'.$cleanImg.'Caption</div>','Text following image blocks conversion');
check($clean('<div>0'.$localImg.'</div>')==='<div>0'.$cleanImg.'</div>','Leading zero is visible text');
check($clean('<div>'.$localImg.$localImg.'</div>')==='<div>'.$cleanImg.$cleanImg.'</div>','Two direct images stay grouped');
check($clean('<div>'.$localImg.'<br></div>')==='<div>'.$cleanImg.'<br></div>','Additional line break blocks conversion');
check($clean('<div><span>'.$localImg.'</span></div>')==='<div><span>'.$cleanImg.'</span></div>','Nested image is not a direct child');
check($clean('<div><a href="#photo">'.$localImg.'</a></div>')==='<div><a href="#photo">'.$cleanImg.'</a></div>','Ordinary linked image stays linked');
check($clean('<div></div>')==='<div></div>','No image means no paragraph');
check($clean('<div>'.$box.'</div>')==='<div>'.$para.'</div>','Only innermost matching div changes');
check($clean('<figure>'.$localImg.'</figure>')==='<figure>'.$cleanImg.'</figure>','Figure stays a figure');
check($clean($featured($localImg))===$featured($cleanImg),'Featured wrapper with a single image stays a div');
check($clean($featured($box))===$featured($para),'Featured wrapper may contain converted paragraphs');
foreach (['id="media"','lang="de"','dir="ltr"','title="Photo"'] as $attr) {
    check($clean('<div '.$attr.'>'.$localImg.'</div>')==='<div '.$attr.'>'.$cleanImg.'</div>','Retain div with '.$attr);
}
check($clean('<div>'.$localImg.'{loadposition news}</div>')===$para,'Inspect after directive cleanup');
check($clean('<div>'.$localImg.'<span>{loadposition news}</span></div>')===$para,'Inspect after pruning newly empty wrappers');
check($clean('<div><img src="data:image/gif,x" alt="Fallback"></div>')==='<div>Fallback</div>','Rejected image leaves no image paragraph');
check($run($box,[])[0]===$box,'Reader cleanup off preserves markup');
check($run($box,['remove'=>2])[0]==='<div><img src="'.$correct.'" alt="Müller &amp; Sohn"></div>','HTML mode alone keeps div');
check($run($box,['remove'=>2,'clean'=>1])[0]==='<p><img alt="Müller &amp; Sohn" src="'.$correct.'"></p>','HTML mode then reader cleanup');
check($run($box,['remove'=>1,'clean'=>1])[0]==='','Removal still leaves no empty paragraph');
foreach ([$popup,$galleryTag,$legacyImage,$legacyGallery,'<div>'.$jce.'</div>'] as $i=>$piece) {
    [$beforeBox,$beforeUrl,$beforeCount]=$run($piece.$keep,['remove'=>2]);
    [$afterBox,$afterUrl,$afterCount]=$run($piece.$keep,['remove'=>2,'clean'=>1]);
    check($beforeUrl===$afterUrl && $beforeCount===1.0 && $afterCount===1.0
        && str_starts_with($beforeBox,'<div>') && str_starts_with($afterBox,'<p><img ')
        && str_contains($afterBox,'src="'.$afterUrl.'"') && str_ends_with($afterBox,'</p>'.$keep)
        && $clean($afterBox)===$afterBox,'Image paragraph, stable enclosure and text for source '.$i);
}
