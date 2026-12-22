<?php
/** @license GPL-3.0-or-later */
// Synthetic article fragments. Included by regression.php.
defined('_JEXEC') or die;

$around='<p>{bbform contact}{menuleafsitemap}{pdf-viewer images/example.pdf}{pdf-viewer-q images/example.pdf}</p>'
    .'<p>{pdf-link images/Plan Ä.pdf}Read{/pdf-link} {pdf-link=images/Plan Ä.pdf}PDF{/pdf-link}</p>'
    .'{new-widget any text}{unknown}{widget id="3" /}{other=42}<strong>Label</strong>{/other}';
foreach ([$popup,$galleryTag,$legacyImage,$legacyGallery,$jce,$html] as $idx=>$piece) {
    $expectedUrl=$run($piece,[])[1];
    foreach ([0,1] as $reader) foreach ([0,1,2] as $choice) {
        $flags=['clean'=>$reader,'remove'=>$choice];
        foreach ([$piece.$around,$around.$piece,'{slider=News}'.$piece.'{/slider}'] as $side=>$input) {
            [$outHtml,$outUrl,$outCount]=$run($input,$flags);
            $case="$idx/$reader/$choice/$side";
            check($outUrl===$expectedUrl && $outCount===1.0,'Source, cleanup, mode, position '.$case);
            if ($choice===2) check(str_contains($outHtml,'src="'.$expectedUrl.'"'),'Plain image '.$case);
            if (!$choice && !$reader) check($outHtml===$input,'Unchanged markup '.$case);
        }
    }
    foreach (['opengraph_text','opengraph_pic','private','access','source','foreign-widget','custom:scope','membersOnly'] as $scopeName) {
        $wrapped='<p>{'.strtoupper($scopeName).' id="1"}</p>{slider=Topic}'.$piece.'{/slider}<p>{/'.$scopeName.'}</p>';
        check($scan($wrapped)===[],'Skip entire enclosed source '.$idx.' '.$scopeName);
        check($select($wrapped.$legacyImage,$wrapped.$legacyImage)['url']===$webpUrl,'Resume after '.$idx.' '.$scopeName);
        check($select($wrapped,$piece)===null && $select($piece,$wrapped)===null,'Both render stages '.$idx.' '.$scopeName);
    }
    foreach (['pre','code','kbd','samp'] as $example) {
        check($scan('<'.$example.'>'.$piece.'</'.$example.'>')===[],'Ignore HTML example '.$example.' '.$idx);
    }
    foreach ([1,2] as $choice) {
        $inner='{opaque}'.$piece.'{/opaque}';
        $result=$run($inner.'<p>Outside</p>'.$piece,['remove'=>$choice]);
        check(str_starts_with($result[0],$inner.'<p>Outside</p>') && $result[1]===$expectedUrl
            && !str_ends_with($result[0],$piece),'Only eligible occurrence '.$idx.' mode '.$choice);
    }
}
$inside='{image-popup image="images/sample.gif" alt="Skip"}';
$outside='{image-popup image="images/sample.jpg" alt="Public"}';
foreach ([
    '{a}{b}'.$inside.'{/b}'.$inside.'{/a}',
    '{a}{a}'.$inside.'{/a}'.$inside.'{/a}',
    '{a}{b}'.$inside.'{/a}'.$inside.'{/b}',
    '{a}{solo}'.$inside.'{/a}',
    '{a}{b /}'.$inside.'{/a}',
    '{access group="staff"}'.$inside.'{/access}',
    '&#123;access&#125;'.$inside.'&#123;/access&#125;',
    'Öl &amp; Ä {OpenGraph_Pic}'.$inside.'{/opengraph_pic}',
    '{slider=Title}{widget}<span>'.$inside.'</span>{/widget}{/slider}',
    '{private}<code>{/private}</code>'.$inside.'{/private}',
    '{private}<i hidden>{/private}</i>'.$inside.'{/private}',
    '<div>{private}</div><p>{foo}'.$inside.'{/foo}</p><p>{/private}</p>',
    '<p>{modal image="images/sample.gif"}<em>'.$inside.'</em>{/modal}</p>',
    '{custom}'.$inside.'{/custom}{unpaired}',
    '{access /}{/orphan}{opaque}'.$inside.'{/opaque}'
] as $i=>$fragment) {
    check($scan($fragment)===[],'No eligible source in block '.$i);
    check($run($fragment.$outside,[])[1]===$correct,'Next same-type source '.$i);
    check($run($fragment.$html,[])[1]===$correct,'Next lower priority source '.$i);
}
check($scan('&#123;access&#125;'.$inside)===[],'Encoded unclosed restriction suppresses remainder');
check($scan('{access group="staff"}'.$outside.'{/access}')===[],'Protected inline pair');
check($run($outside.'{private}'.$inside,[])[1]===$correct,'Keep preceding source for incomplete restriction');
check($run('{foo}'.$outside.'{/other}',[])[1]===$correct,'Unpaired unknown markers');
check($run('{slider=Title}'.$outside.'{/slider}',[])[1]===$correct,'Visible slider');
check($run('{opengraph_pic}'.$outside.'{/opengraph_pic}',['clean'=>1,'keep_tags'=>'opengraph_pic'])[2]===0.0,'Reader settings cannot weaken exclusions');
check($run('{custom}'.$inside.'{/custom}'.$outside,['clean'=>1,'keep_tags'=>'custom'])[1]===$correct,'Reader overrides do not enable unknown image scopes');
check($run('{widget}'.$outside.'{/widget}',[],['image_intro'=>'images/sample.gif'])[1]===$origin.$base.'/images/sample.gif','Intro independent of scopes');
check($run($around,['full'=>2],$fields)[1]===$webpUrl,'Full article field independent of scopes');
check($run('{a}'.$inside.'{/a}'.$around.$popup.$jce,['detect_popup'=>0])[1]===$origin.$base.'/images/sample.gif','Disabled source with directives');
check($run($around.$html.$popup.$legacyImage,[])[1]===$correct,'Preserve source priority');
check($run('{a}'.$inside.'{/a}{image-popup image="images/missing.jpg"}'.$outside,[])[1]===$correct,'Skip missing source after excluded block');
check($scan(str_repeat('{widget}',1025).$outside)===null,'Directive budget');
check($scan(str_repeat('{widget}',1023).$outside)[0]['path']==='images/sample.jpg','Directive budget boundary');
check($scan(str_repeat($outside,257))===null,'Candidate budget');
$dup='{private}'.str_replace('sample.gif','sample.jpg',$inside).'{/private}'.$outside;
check($plainMatch($plain($dup,[],['clean'=>1]),$correct,'Public'),'No alternative text from protected duplicate');
$examplePdf='<p>{pdf-link images/Plan Ä.pdf}Report{/pdf-link}</p>';
$pdfResult=$plain($legacyImage.$examplePdf,[],['clean'=>1]);
check($plainMatch($pdfResult,$webpUrl) && str_ends_with($pdfResult,'<p><a href="'.$pdfTarget.'">Report</a></p>'),'Modal and a later inline PDF link');
$nestedTitle='<p>{widget}{slider=Inside}'.$inside.'{/slider}{/widget}</p>';
check($clean($nestedTitle)==='<h3>Inside</h3>','An outer marker remains connected while splitting a slider paragraph');
check($clean('<p>{outer}Lead {slider=Title}Text{/slider}{/outer}</p>')==='<p>Lead </p><h3>Title</h3><p>Text</p>','Preserve visible text before a nested slider');
check($clean('<p>{outer}{slider=First}{slider=Second}Body{/slider}{/slider}{/outer}</p>')==='<h3>First</h3><h3>Second</h3><p>Body</p>','Consecutive nested heading splits');
$combo=$run($nestedTitle.$legacyImage.$examplePdf,['clean'=>1,'remove'=>2]);
check($combo[1]===$webpUrl && $plainMatch($combo[0],$webpUrl) && str_contains($combo[0],$pdfTarget)
    && str_starts_with($combo[0],'<h3>Inside</h3>'),'Nested slider, eligible image and following PDF link');
