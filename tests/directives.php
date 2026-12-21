<?php
/** @license GPL-3.0-or-later */
defined('_JEXEC') or die;
use BlackBrix\Plugin\System\RssEnclosures\Service\Directives;

$rules=static fn($h,$keep='',$drop='')=>$run($h,['clean'=>1,'keep_tags'=>$keep,'drop_tags'=>$drop])[0];
$unchanged=static fn($h)=>$run($h,['clean'=>0,'keep_tags'=>'label','drop_tags'=>'box'])[0];
$cases=[
    ['{pdf-viewer images/example.pdf}',''],
    ['<p>{pdf-viewer-q images/example.pdf}</p><p>After</p>','<p>After</p>'],
    ['{menuleafsitemap}',''],
    ['{opengraph_text}Summary{/opengraph_text}<p>Article</p>','<p>Article</p>'],
    ['{opengraph_pic}images/sample.jpg{/opengraph_pic}',''],
    ['<p>{OpenGraph_Text}<strong>Metadata</strong>{/opengraph_TEXT}</p>',''],
    ['{slider=Topic 1}<p>Article</p>{/slider}','<h3>Topic 1</h3><p>Article</p>'],
    ['<p>{slide = Öl &amp; Gas}</p><p>Text</p><p>{/slide}</p>','<h3>Öl &amp; Gas</h3><p>Text</p>'],
    ['<p>Before{slider=A}After{/slider}</p>','<p>Before</p><h3>A</h3><p>After</p>'],
    ['{slider=A}X{/slider}{slider=B}Y{/slider}','<h3>A</h3>X<h3>B</h3>Y'],
    ['{slider=&lt;b&gt;X&lt;/b&gt;}Text{/slider}','<h3>&lt;b&gt;X&lt;/b&gt;</h3>Text'],
    ['{slider=X}<a href="info">Link</a><em>Body</em>{/slider}','<h3>X</h3><a href="https://example.org/cms/info">Link</a><em>Body</em>'],
    ['{my-plugin=123}Text{/my-plugin}','Text'],
    ['{custom}Text{/custom}','Text'],
    ['{custom}<p>{wrap option="a"}<b>Text</b>{/wrap}</p>{/custom}','<p><b>Text</b></p>'],
    ['{placeholder} {1, 2} {"key":"value"}','{placeholder} {1, 2} {"key":"value"}'],
    ['{mytag}nothing','{mytag}nothing'],
    ['{a}{b}Text{/a}{/b}','{a}{b}Text{/a}{/b}'],
    ['{private}{slider=Secret}x{/slider}{/private}Public','Public'],
    ['<code>{pdf-link=x.pdf}Example{/pdf-link}</code><pre>{slider=A}B{/slider}</pre>','<code>{pdf-link=x.pdf}Example{/pdf-link}</code><pre>{slider=A}B{/slider}</pre>'],
    ['{widget}Sample<code>{/widget}</code>','{widget}Sample<code>{/widget}</code>'],
    ['<p>{label}Hello</p>','<p>Hello</p>',"other\r\n  LABEL \nLaBel"],
    ['{label}Hello','{label}Hello',"{label}\nlabel=bad\nl.*"],
    ['{box}Hidden{/box}Hello','Hello','BOX','box'],
    ['{box}Hidden{box}X{/box}{/box}Hello','Hello','','box'],
    ['{box}Hello','Hello','','box'],
    ['{news}<b>Hide</b>{/news}Hello','Hello','',"unused\nNeWs"],
    ['{access}Private{/access}Hello','Hello','access'],
    ['{opengraph_text}Private{/opengraph_text}Hello','Hello','opengraph_text'],
    ['{my-restricted}Private{/my-restricted}Hello','Hello','my-restricted'],
    ['{slider=Title}<b>Body</b>{/slider}Hello','Hello','','slider'],
    ['{pdf-link=images/absent.pdf}Info{/pdf-link}','Info'],
];
foreach ($cases as $i=>$c) {
    $out2=$rules($c[0],$c[2]??'',$c[3]??'');
    check($out2===$c[1],'Reader directive '.($i+1).' expected '.$c[1].' got '.$out2);
    check($unchanged($c[0])===$c[0],'Reader disabled '.($i+1));
}
check($run('{opengraph_pic}images/sample.jpg{/opengraph_pic}',['clean'=>1])[2]===0.0,'Metadata never supplies an enclosure');
check(Directives::names("Two\nTWO\nOne")===[ 'two'=>true,'one'=>true ],'Unique folded keys');
check(!array_intersect(...array_values(Directives::builtins())),'Disjoint built-in lists');
$samplePdf="%PDF-1.4\n%%EOF\n";
file_put_contents($root.'/cms/images/Plan Ä.pdf',$samplePdf);
file_put_contents($root.'/cms/images/invalid.pdf','text only');
file_put_contents($root.'/cms/administrator/denied.pdf',$samplePdf);
file_put_contents($root.'/photos/sibling.pdf',$samplePdf);
mkdir($root.'/cms/unlisted');
file_put_contents($root.'/cms/unlisted/doc.pdf',$samplePdf);
$pdfTarget='https://example.org/cms/images/Plan%20%C3%84.pdf';
foreach (['=',' '] as $sep) {
    $input2='<p>View {pdf-link'.$sep.'images/Plan Ä.pdf#page=2&amp;zoom=page-width}<strong>PDF</strong>{/pdf-link} now</p>';
    $expected2='<p>View <a href="'.$pdfTarget.'#page=2&amp;zoom=page-width"><strong>PDF</strong></a> now</p>';
    check($clean($input2)===$expected2,'Direct PDF with inline label and fragment '.$sep);
    check($clean($expected2)===$expected2,'Stable PDF link '.$sep);
    check($rules($input2,'pdf-link','pdf-link')==='<p>View  now</p>','PDF removal wins '.$sep);
}
check($clean('{pdf-link ../photos/sibling.pdf}PDF{/pdf-link}')==='<a href="https://example.org/photos/sibling.pdf">PDF</a>','Approved sibling PDF');
check($clean('{pdf-link images/Plan%20%C3%84.pdf}PDF{/pdf-link}')==='<a href="'.$pdfTarget.'">PDF</a>','Encoded PDF name');
check($clean('<a href="info">{pdf-link images/Plan Ä.pdf}PDF{/pdf-link}</a>')==='<a href="https://example.org/cms/info">PDF</a>','Avoid nested links');
check($clean('{pdf-link images/Plan Ä.pdf}<a href="info">PDF</a>{/pdf-link}')==='<a href="https://example.org/cms/info">PDF</a>','Do not wrap existing link');
foreach (['images/invalid.pdf','images/missing.pdf','unlisted/doc.pdf','administrator/denied.pdf','images/sample.jpg','https://example.net/info.pdf','//example.org/file.pdf','images/Plan Ä.pdf?token=abc','images/Plan Ä.pdf#page="2"','images/%2e%2e/unlisted/doc.pdf','../../photos/sibling.pdf'] as $candidate) {
    check($clean('{pdf-link='.$candidate.'}Report{/pdf-link}')==='Report','Only label for unverified target '.$candidate);
}
$meta='{opengraph_pic}images/sample.gif{/opengraph_pic}';
$match2='<p><img src="images/sample.jpg" width="32"></p>';
foreach ([0,1] as $cleanFlag) {
    $out2=$run($meta.$match2,['clean'=>$cleanFlag,'remove'=>2],['image_intro'=>'images/sample.jpg'])[0];
    check(str_contains($out2,'alt=""') && !str_contains($out2,'width=') && str_contains($out2,$meta)===!$cleanFlag,'Metadata independent of image insertion '.$cleanFlag);
}
check($rules('{foo-paywall}Members{/foo-paywall}Public','foo-paywall')==='Public','Reader overrides cannot expose a gated block');

// RC3: standalone Forms markers and whitespace left by removed elements.
check(in_array('bbform',Directives::builtins()['KEEP'],true),'Forms marker is listed as standalone');
$layout="<p>Before</p>\n<p>{bbform contact}</p>\n<p>After</p>";
$joined="<p>Before</p>\n<p>After</p>";
check($clean($layout)===$joined,'Remove form marker and its empty paragraph');
check($rules($layout,'','bbform')===$joined,'Previous custom removal rule remains compatible');
check($rules($layout,'BbForm')===$joined,'Custom keep rule does not override form removal');
check($unchanged($layout)===$layout,'No cleanup leaves forms and line breaks untouched');
check($clean('<p>{BBFORM test-1_2}</p>')==='','Mixed case form and valid identifier');
check($clean('<p>Before {bbform test} after</p>')==='<p>Before  after</p>','Preserve surrounding inline text and spaces');
check($clean('{bbform contact}After')==='After','Standalone tag never consumes following content');
check($clean('{bbform-extra contact}')==='{bbform-extra contact}','Different marker name remains untouched');
check($clean('<p>{bbform first}</p><p>{bbform second}</p><p>Body</p>')==='<p>Body</p>','Consecutive standalone markers');
$removed="<p>A</p>\n<p>{pdf-viewer images/example.pdf}</p>\n<p>{menuleafsitemap}</p>\n<p>{opengraph_text}Meta{/opengraph_text}</p>\n<p>{opengraph_pic}images/sample.jpg{/opengraph_pic}</p>\n<p>B</p>\n<p>{bbform contact}</p>\n";
$compact="<p>A</p>\n<p>B</p>";
check($clean($removed)===$compact,'Consecutive removed paragraphs produce one block separator');
check($clean($clean($removed))===$compact,'Repeating the reader pass is stable');
check($clean($featured("\n".$removed))===$featured($compact),'Featured description edges');
check($clean("\n \n<p>A</p>\n \t\n\n<p>B</p>\n \n")===$compact,'Indentation and blank lines at both edges');
check($clean("<div><p>A</p>\n\n<p>B</p></div>")==='<div>'.$compact.'</div>','Nested blocks');
check($clean("<h3>Section</h3>\r\n\r\n<p>Body</p>")==="<h3>Section</h3>\n<p>Body</p>",'CRLF between heading and paragraph');
check($clean("<p>A</p>\n  <p>B</p>")==="<p>A</p>\n  <p>B</p>",'One existing indented break is enough');
check($clean("<p>Left</p><p>Right</p>")==='<p>Left</p><p>Right</p>','No forced line breaks');
check($clean("\n  Text  with  spaces  \n\n")==='  Text  with  spaces  ','Trim blank lines only');
check($clean("\n\nPlain\n\nbody\n\n")==="Plain\n\nbody",'Internal plain text lines remain intact');
check($clean("\n\n{bbform test}\n\n")==='','No whitespace-only description after removal');
check($clean("<p>First</p>\n\n<p></p>\n\n<p>Third<br><br>line</p>")==="<p>First</p>\n<p></p>\n<p>Third<br><br>line</p>",'Preserve explicit empty paragraphs and breaks');
foreach (['pre','code','kbd','samp'] as $literal) {
    $inside="<$literal>Example\n\n  {bbform contact}\n\nEnd</$literal>";
    check($clean($inside)===$inside,'Preserve marker and line breaks in '.$literal);
}
foreach (["<p>A  <em>B</em>\n\n<strong>C</strong>  D</p>","<p>A</p>\n\n<span>B</span>","<p>A</p>\n&nbsp;\n<p>B</p>","<p>A\n\nB</p>","<p>A</p>\n\n<br>\n\n<p>B</p>"] as $i=>$fragment3) {
    check($clean($fragment3)===$fragment3,'Preserve inline and intentional spacing '.$i);
}
foreach ([0,1,2] as $choice) {
    $opts=['clean'=>1,'remove'=>$choice];
    $item3=$run($layout,$opts,['image_intro'=>'images/sample.jpg']);
    check($item3===$run($joined,$opts,['image_intro'=>'images/sample.jpg']),'Image mode preserved '.$choice);
    check($run($layout,['clean'=>0,'remove'=>$choice],[])[0]===$layout,'Image handling alone does not compact '.$choice);
}
