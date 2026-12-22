<?php
/** @copyright Copyright (C) 2026 BlackBrix @license GPL-3.0-or-later */
namespace BlackBrix\Plugin\System\RssEnclosures\Service;
defined('_JEXEC') or die;

/**
 * Process text nodes only. Never run content plugins, evaluate expressions or
 * interpret a bare word in braces as sufficient evidence of a plugin.
 */
final class Directives
{
    private const SINGLE=[
        'image-popup','image-gallery','loadposition','loadmodule','loadmoduleid',
        'loadmodules','loadmoduleposition','loadplugin','loadarticle','article',
        'component','module','position','lipsum','emailcloak','noemailcloak',
        'index','toc','pagebreak','readmore','slider','sliders','tab','tabs',
        'accordion','accordions','modal','modals','popup','bbslider','bbtabs',
        'slide','pdf-link','pdf-viewer','pdf-viewer-q','menuleafsitemap','bbform'
    ];
    // These are never unwrapped. Their body could be code, credentials or gated content.
    private const BLOCK=[
        'source','sourcerer','php','code','javascript','js','css','script','sql','html',
        'access','usergroup','usergroups','group','groups','guest','guests','registered',
        'private','loggedin','login','member','members','secret','hide','hidden','show',
        'conditional','if','unless','protect','restricted','restrict','contentrestriction',
        'youtube','youtube-nocookie','vimeo','video','audio','mp3','mp4','gallery','sigplus',
        'loadform','form','iframe','map','googlemaps','plugin'
    ];
    // Metadata is excluded from image lookup and optional reader output.
    private const METADATA=['opengraph_text','opengraph_pic'];
    public const TOKEN='~\{(/?)([a-z][a-z0-9._:-]{0,80})((?:[\s=|/][^{}]{0,4096})?)\}~iu';
    private const EXAMPLES=['pre','code','kbd','samp'];
    private const PROTECTED='/(?:access|restrict|protect|private|hidden|secret|permission|auth|loggedin|password|sourcerer)/';
    private array $blocked=[];
    private array $closing=[];
    private array $markers=[];
    private int $budget=1024;

    private function __construct(
        private readonly array $keep,
        private readonly array $drop,
        private readonly ?ImagePaths $paths
    ) {}

    /** Exact names only. None of the user input becomes an expression. */
    public static function names(mixed $value): array
    {
        $names=[];
        if (is_string($value)) {
            foreach (explode("\n",str_replace("\r","\n",$value)) as $line) {
                $name=strtolower(trim($line));
                if (preg_match('~^[a-z][a-z0-9._:-]{0,80}$~D',$name)) $names[$name]=true;
            }
        }
        return $names;
    }

    public static function builtins(): array
    {
        return ['KEEP'=>self::SINGLE,'DROP'=>array_merge(self::BLOCK,self::METADATA)];
    }

    private static function protectedName(string $name): bool
    {
        return in_array($name,self::BLOCK,true) || preg_match(self::PROTECTED,$name);
    }

    public static function protectedBlock(string $name): bool
    {
        return self::protectedName($name) || in_array($name,self::METADATA,true)
            || preg_match('/(?:usergroup|members?only|paywall|registered)/',$name);
    }

    public static function hasProtectedSyntax(string $text, array $drop=[]): bool
    {
        $offset=0;
        while (($found=preg_match(self::TOKEN,$text,$m,PREG_OFFSET_CAPTURE,$offset))===1) {
            $name=strtolower($m[2][0]);
            if (self::protectedName($name) || isset($drop[$name])) return true;
            $offset=$m[0][1]+strlen($m[0][0]);
        }
        return $found===false;
    }

    public static function clean($body, ?Settings $settings=null, ?ImagePaths $paths=null): void
    {
        $state=new self($settings?->keepTags ?? [],$settings?->dropTags ?? [],$paths);
        $state->findEnds($body);
        $state->visit($body);
        if ($state->blocked) throw new \UnexpectedValueException();
        $state->render();
    }

    private function findEnds($parent): void
    {
        foreach ($parent->childNodes as $node) {
            if ($node->nodeType===XML_ELEMENT_NODE && !in_array($node->localName,self::EXAMPLES,true)) {
                $this->findEnds($node);
            } elseif ($node->nodeType===XML_TEXT_NODE && str_contains($node->nodeValue,'{/')) {
                $n=preg_match_all('~\{/([a-z][a-z0-9._:-]{0,80})\s*\}~i',$node->nodeValue,$ends);
                if ($n===false || $n>1024) throw new \LengthException();
                foreach ($ends[1] as $end) $this->closing[strtolower($end)]=true;
            }
        }
    }

    private function visit($parent): void
    {
        for ($node=$parent->firstChild;$node;$node=$next) {
            $next=$node->nextSibling;
            if ($node->nodeType===XML_TEXT_NODE) {
                if ($this->blocked || str_contains($node->nodeValue,'{')) $this->text($node);
                continue;
            }
            if ($node->nodeType!==XML_ELEMENT_NODE) continue;
            if (in_array($node->localName,self::EXAMPLES,true)) {
                if ($this->blocked) $node->remove();
                continue;
            }
            $wasBlocked=(bool)$this->blocked;
            $this->visit($node);
            if ($wasBlocked) ReaderMarkup::unwrap($node);
        }
    }

    /** Remove protected scopes first. DOM markers never contain untrusted HTML. */
    private function text($node): void
    {
        $text=$node->nodeValue;
        $doc=$node->ownerDocument;
        $start=0;
        while (($found=preg_match(self::TOKEN,$text,$m,PREG_OFFSET_CAPTURE,$start))===1) {
            if (--$this->budget<0) throw new \LengthException();
            [$whole,$offset]=$m[0];
            $close=$m[1][0]==='/';
            $name=strtolower($m[2][0]);
            $params=trim($m[3][0]);
            if (!$this->blocked && $offset>$start) $node->before($doc->createTextNode(substr($text,$start,$offset-$start)));
            $start=$offset+strlen($whole);
            $single=str_ends_with($params,'/');
            $protected=self::protectedBlock($name);
            if ($protected || isset($this->drop[$name])) {
                if ($close) {
                    if ($params!=='' || end($this->blocked)!==$name) throw new \UnexpectedValueException();
                    array_pop($this->blocked);
                } elseif (!$single && ($protected || isset($this->closing[$name]))) {
                    $this->blocked[]=$name;
                }
                continue;
            }
            if ($this->blocked) continue;
            $known=in_array($name,self::SINGLE,true) || isset($this->keep[$name]);
            $paired=isset($this->closing[$name]);
            if ($known && (!$paired || !in_array($name,['slider','slide','pdf-link'],true))) continue;
            if (!$paired && !$close && ($params==='/' ||
                preg_match('~(?:^|\s)[a-z][\w.-]*\s*=\s*(?:"[^"]*"|\'[^\']*\')~i',$params) ||
                (str_contains($name,'-') && preg_match('~^=[^\s{}]+$~D',$params)))) continue;
            if (!$paired || $single || ($close && $params!=='')) {
                if (!$known) $node->before($doc->createTextNode($whole));
                continue;
            }
            $mark=$doc->createComment('');
            $node->before($mark);
            $this->markers[]=[$mark,$name,$close,$params,$whole,$known];
        }
        if ($found===false) throw new \UnexpectedValueException();
        if ($this->blocked || $start===strlen($text)) $node->remove();
        else $node->nodeValue=substr($text,$start);
    }

    /** Pair only matching delimiters in document order, across inline formatting. */
    private function render(): void
    {
        $open=$pairs=[];
        foreach ($this->markers as $i=>[$mark,$name,$close]) {
            if (!$close) {
                $open[]=$i;
            } elseif ($open && $this->markers[end($open)][1]===$name) {
                $pairs[array_pop($open)]=$i;
            } else {
                $open=[];
            }
        }
        $used=$split=[];
        foreach ($pairs as $i=>$j) {
            [$from,$name,,$params]=$this->markers[$i];
            $to=$this->markers[$j][0];
            if ($name==='pdf-link') {
                $this->link($from,$to,$params);
            } elseif (in_array($name,['slide','slider'],true) && str_starts_with($params,'=')) {
                self::heading($from,trim(substr($params,1)),$split);
            }
            $from->remove();
            $to->remove();
            $used[$i]=$used[$j]=true;
        }
        foreach ($this->markers as $i=>[$mark,,,,$whole,$known]) {
            if (isset($used[$i])) continue;
            if ($known) $mark->remove();
            else $mark->replaceWith($mark->ownerDocument->createTextNode($whole));
        }
        foreach ($split as $paragraph) {
            if (!$paragraph->childElementCount && trim($paragraph->textContent)==='') $paragraph->remove();
        }
    }

    /** Split an editor paragraph instead of nesting a heading inside it. */
    private static function heading($mark,string $title,array &$split): void
    {
        if ($title==='') return;
        $parent=$mark->parentNode;
        $container=$parent->localName==='p' ? $parent->parentNode : $parent;
        $flow=in_array($container->localName,['body','div','li','td','th','dd','blockquote','figure','figcaption'],true);
        $heading=$mark->ownerDocument->createElement($flow?'h3':'strong');
        $heading->textContent=$title;
        if ($flow && $parent->localName==='p') {
            $before=$mark->ownerDocument->createElement('p');
            while ($parent->firstChild!==$mark) $before->appendChild($parent->firstChild);
            // A seemingly empty prefix can still hold an outer pair's marker.
            // Keep it connected until all pairs have been processed.
            if ($before->firstChild) {
                $parent->before($before);
                $split[]=$before;
            }
            $parent->before($heading);
        } else {
            $mark->before($heading);
        }
    }

    /** Keep labels when a target or the inline range is ambiguous. */
    private function link($from,$to,string $params): void
    {
        if ($from->parentNode!==$to->parentNode || !$this->paths) return;
        for ($p=$from->parentNode;$p && $p->nodeType===XML_ELEMENT_NODE;$p=$p->parentNode) {
            if ($p->localName==='a') return;
        }
        $visible=false;
        for ($n=$from->nextSibling;$n && $n!==$to;$n=$n->nextSibling) {
            if ($n->nodeType===XML_ELEMENT_NODE) {
                if (!in_array($n->localName,['img','br','strong','em','b','i','u','s','span','small','sub','sup','code','abbr','mark'],true)
                    || $n->querySelector('a,p,div,h1,h2,h3,h4,h5,h6,ul,ol,table,blockquote,figure')) return;
                if ($n->localName==='img') $visible=true;
            }
            if (trim($n->textContent)!=='') $visible=true;
        }
        if (!$n || !$visible) return;
        $url=$this->paths->pdf(str_starts_with($params,'=')?substr($params,1):$params);
        if (!$url) return;
        $link=$from->ownerDocument->createElement('a');
        $link->setAttribute('href',$url);
        $from->before($link);
        while ($from->nextSibling!==$to) $link->appendChild($from->nextSibling);
    }
}
