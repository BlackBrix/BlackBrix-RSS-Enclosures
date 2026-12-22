<?php
/** @copyright Copyright (C) 2026 BlackBrix @license GPL-3.0-or-later */
namespace BlackBrix\Plugin\System\RssEnclosures\Service;
defined('_JEXEC') or die;

/** Work on detached HTML fragments. Neither pass can change an XML sibling. */
final class FeedCleanup
{
    public function __construct(
        private readonly string $origin,
        private readonly string $base,
        private readonly ?ImagePaths $paths = null,
        private readonly ?Settings $settings = null
    ) {}

    private static function parse(string $html): \Dom\HTMLElement
    {
        if (strlen($html)>2097152 || str_contains($html,"\0")
            || preg_match('~<\s*/?\s*(?:html|head|body|base)\b|<!doctype~i',$html)) {
            throw new \UnexpectedValueException();
        }
        $old=libxml_use_internal_errors(true);
        libxml_clear_errors();
        try {
            $doc=\Dom\HTMLDocument::createFromString(
                '<!doctype html><html><head><meta charset="utf-8"></head><body>'.$html.'</body></html>',0,'UTF-8'
            );
            $body=$doc->getElementsByTagName('body')->item(0);
            if (!$body || libxml_get_errors()) throw new \UnexpectedValueException();
            return $body;
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($old);
        }
    }

    /** Snapshot before mutation. Store the original emptiness of disposable containers. */
    private static function nodes($body, array &$wrappers): array
    {
        $nodes=[];
        $stack=[[$body,0]];
        while ($stack) {
            [$node,$depth]=array_pop($stack);
            if ($depth>128 || count($nodes)+count($stack)>=50000) throw new \LengthException();
            $nodes[]=$node;
            if ($node->nodeType!==XML_ELEMENT_NODE) continue;
            if (in_array($node->localName,['p','div','a','span','figure','picture','strong','em','i','b'],true)
                && !$node->hasAttribute('id') && !$node->hasAttribute('name')
                && !ReaderMarkup::feedWrapper($node) && !self::blank($node)) {
                $wrappers[]=$node;
            }
            for ($child=$node->lastChild;$child;$child=$child->previousSibling) {
                if (count($stack)>=50000) throw new \LengthException();
                $stack[]=[$child,$depth+1];
            }
        }
        return $nodes;
    }

    private static function blank($element): bool
    {
        foreach ($element->childNodes as $child) {
            if ($child->nodeType!==XML_TEXT_NODE || !preg_match('/^[\s\x{00a0}]*$/u',$child->nodeValue)) return false;
        }
        return true;
    }

    /** Only the reader pass may change an image wrapper, after all other cleanup. */
    private static function imageParagraphs(\Dom\HTMLElement $body): void
    {
        foreach ($body->querySelectorAll('div') as $div) {
            // This also protects Joomla's div.feed-description and retained IDs.
            if ($div->hasAttributes() || $div->childElementCount!==1) continue;
            $image=$div->firstElementChild;
            if ($image->localName!=='img') continue;
            foreach ($div->childNodes as $child) {
                if ($child===$image) continue;
                if ($child->nodeType!==XML_TEXT_NODE || !preg_match('/^[\s\x{00a0}]*$/u',$child->nodeValue)) continue 2;
            }
            $paragraph=$body->ownerDocument->createElement('p');
            $paragraph->appendChild($image);
            $div->replaceWith($paragraph);
        }
    }

    private const BLOCKS = [
        'p','div','h1','h2','h3','h4','h5','h6','hr','pre','blockquote','figure','figcaption',
        'ul','ol','li','dl','dt','dd','table','caption','thead','tbody','tfoot','tr','th','td'
    ];

    /** Only compact layout text between blocks and blank lines at description edges. */
    private static function compactLines(\Dom\Element $parent): void
    {
        $edge=$parent->localName==='body' || ReaderMarkup::feedWrapper($parent);
        for ($node=$parent->firstChild;$node;$node=$next) {
            $next=$node->nextSibling;
            if ($node->nodeType===XML_ELEMENT_NODE) {
                if (!in_array($node->localName,['pre','code','kbd','samp'],true)) self::compactLines($node);
                continue;
            }
            if ($node->nodeType!==XML_TEXT_NODE || !str_contains($node->nodeValue,"\n")) continue;
            $value=$node->nodeValue;
            $prev=$node->previousSibling;
            if ($edge && (!$prev || !$next)) {
                if (trim($value," \t\r\n")==='') {
                    $node->remove();
                    continue;
                }
                // Preserve spaces on the first and last non-empty lines.
                if (!$prev) {
                    $prefix=substr($value,0,strspn($value," \t\r\n"));
                    $last=strrpos($prefix,"\n");
                    if ($last!==false) $value=substr($value,$last+1);
                }
                if (!$next) {
                    $end=strpos($value,"\n",strlen(rtrim($value," \t\r\n")));
                    if ($end!==false) $value=substr($value,0,$end);
                }
                $node->nodeValue=$value;
            } elseif ($prev instanceof \Dom\Element && $next instanceof \Dom\Element
                && in_array($prev->localName,self::BLOCKS,true) && in_array($next->localName,self::BLOCKS,true)
                && trim($value," \t\r\n")==='' && substr_count($value,"\n")>1) {
                $node->nodeValue="\n";
            }
        }
    }

    private static function render($body, array $wrappers, bool $imageParagraphs=false): string
    {
        foreach (array_reverse($wrappers) as $node) {
            if ($node->parentNode && self::blank($node)) $node->remove();
        }
        if ($imageParagraphs) {
            self::imageParagraphs($body);
            // Join text left adjacent by removal of directives and their wrappers.
            $body->normalize();
            self::compactLines($body);
        }
        $out='';
        foreach ($body->childNodes as $child) $out.=$body->ownerDocument->saveHtml($child);
        if (strlen($out)>2097152) throw new \LengthException();
        return $out;
    }

    private function matches(string $value, string $url, bool $urlInput=true): bool
    {
        if ($value==='') return false;
        if ($urlInput) $value=RssProcessor::cleanField($value);
        if ($value==='') return false;
        if ($this->paths) return $this->paths->url($value,$urlInput)===$url;
        if (str_starts_with($value,'/')) $value=$this->origin.$value;
        elseif (!preg_match('~^[a-z][a-z0-9+.-]*:~i',$value)) $value=$this->origin.$this->base.'/'.$value;
        return Description::canonicalImage($value)===$url;
    }

    /** First pass. The selected gallery is an occurrence, not a directory match. */
    public function remove(string $html, string $url, ?array $source): string
    {
        return $this->rewrite($html,$url,$source,null,false);
    }

    /** Share match rules between removal and insertion, including gallery occurrence tracking. */
    public function rewrite(string $html, string $url, ?array $source, ?PlainImage $plain, bool $featured): string
    {
        if ($html==='' && !$plain) return $html;
        $body=self::parse($html);
        $wrappers=$unused=[];
        $nodes=self::nodes($body,$wrappers);
        // A field or existing enclosure has no position proof from the text scanner.
        // An unrelated directive must not prevent prepending a verified, absent image.
        $restricted=$plain && !$source && Directives::hasProtectedSyntax($body->textContent,$this->settings?->dropTags ?? []);
        $raw=$nodes;
        if (str_contains($html,'&') && str_contains($html,'{')) {
            $raw=self::nodes(self::parse(str_replace('&','&amp;',$html)),$unused);
            if (count($raw)!==count($nodes)) throw new \UnexpectedValueException();
        }
        // Count only eligible gallery occurrences and never borrow a placement
        // or alternative text from an excluded copy of the selected source.
        $scopes=new ImageScopes($body);
        $excludedMatch=false;
        $positions=$remove=$unwrap=$blocked=[];
        $changed=false;
        foreach ($nodes as $i=>$node) {
            $parent=$node->parentNode;
            $id=spl_object_id($node);
            if ($parent && isset($blocked[spl_object_id($parent)])) {
                $blocked[$id]=true;
                continue;
            }
            if ($node->nodeType===XML_TEXT_NODE) {
                if (!str_contains($node->nodeValue,'{')) continue;
                if ($raw[$i]->nodeType!==XML_TEXT_NODE) throw new \UnexpectedValueException();
                $text=$raw[$i]->nodeValue;
                $tags=ImageTags::spans($text);
                if ($tags===null) throw new \LengthException();
                $insideLink=false;
                for ($p=$parent;$p && $p!==$body;$p=$p->parentNode) {
                    if ($p->localName==='a') { $insideLink=true; break; }
                }
                $decode=static fn($v)=>html_entity_decode($v,ENT_QUOTES|ENT_HTML5,'UTF-8');
                $out=''; $start=0;
                foreach ($tags as $tag) {
                    $kind=$tag['kind']; $path=$tag['path'];
                    if (!$scopes->allows($node,$tag['textOffset'])) {
                        if ($plain && $this->matches($path,$url,$tag['urlInput'])) $excludedMatch=true;
                        continue;
                    }
                    if (in_array($kind,['gallery','modal_gallery'],true)) {
                        if ($insideLink || ($source['kind']??null)!==$kind || $source['path']!==$path) continue;
                        $position=$positions[$kind]??0;
                        $positions[$kind]=$position+1;
                        if ($position!==$source['position']) continue;
                    } elseif (!$this->matches($path,$url,$tag['urlInput'])) {
                        continue;
                    }
                    $out.=substr($text,$start,$tag['offset']-$start);
                    if ($plain) {
                        $plain->observe($tag['alt']);
                        if (!$plain->placed()) {
                            $plain->place($node,$decode($out));
                            $out='';
                        }
                    }
                    $out.=$tag['label'];
                    $start=$tag['offset']+$tag['length'];
                }
                if ($start===0) continue;
                if ($decode($text)!==$node->nodeValue) throw new \UnexpectedValueException();
                $node->nodeValue=$decode($out.substr($text,$start));
                $changed=true;
                continue;
            }
            if ($node->nodeType!==XML_ELEMENT_NODE) continue;
            $name=$node->localName;
            if (in_array($name,ImageCandidates::BLOCK,true) || ImageCandidates::hidden($node)) {
                $blocked[$id]=true;
                continue;
            }
            $jce=$name==='a' && ReaderMarkup::popup($node);
            if (!$jce && $name!=='img') continue;
            $value=(string)$node->getAttribute($jce?'href':'src');
            $kind=$jce?'jce':'html';
            $proven=($source['kind']??null)===$kind && $source['path']===$value && $source['original']===$url;
            if (!$proven && !$this->matches($value,$url)) continue;
            if (!$scopes->allows($node)) {
                $excludedMatch=true;
                continue;
            }
            if ($jce) {
                $previews=$node->getElementsByTagName('img');
                if ($previews->length>1) {
                    if ($plain) throw new \UnexpectedValueException();
                    continue;
                }
                if ($previews->length && !$scopes->allows($previews->item(0))) throw new \UnexpectedValueException();
                $plain?->place($node);
                $unwrap[]=$node;
                if (!$previews->length) continue;
                $node=$previews->item(0);
                if ($plain) {
                    for ($child=$node;$child && $child!==$body;$child=$child->parentNode) {
                        if (ImageCandidates::hidden($child) || in_array($child->localName,ImageCandidates::BLOCK,true)) {
                            throw new \UnexpectedValueException();
                        }
                    }
                }
            }
            $picture=$node->parentNode;
            if ($picture && $picture->localName==='picture') {
                if ($picture->getElementsByTagName('img')->length!==1) {
                    if ($plain) throw new \UnexpectedValueException();
                    continue;
                }
                foreach ($picture->childNodes as $child) {
                    if ($child->nodeType===XML_ELEMENT_NODE && $child->localName==='source') $remove[]=$child;
                }
            }
            if ($plain) {
                $plain->observe((string)$node->getAttribute('alt'));
                $plain->place($node);
            }
            $remove[]=$node;
        }
        if ($plain && $excludedMatch && !$plain->placed()) return $html;
        if ($restricted && $plain->placed()) throw new \UnexpectedValueException();
        if (!$plain && !$remove && !$unwrap && !$changed) return $html;
        foreach ($remove as $node) if ($node->parentNode) $node->remove();
        foreach ($unwrap as $node) ReaderMarkup::unwrap($node);
        $plain?->finish($body,$featured);
        return self::render($body,$wrappers);
    }

    /** Second pass is independent of enclosure existence, generation and the image source switches. */
    public function simplify(string $html): string
    {
        if ($html==='') return $html;
        $body=self::parse($html);
        $wrappers=[];
        $nodes=self::nodes($body,$wrappers);
        $reader=new ReaderMarkup($this->origin,$this->base);
        $reader->filter($nodes);
        // Adjacent text can result from removing comments or foreign formatting.
        $body->normalize();
        Directives::clean($body,$this->settings,$this->paths);
        return self::render($body,$wrappers,imageParagraphs:true);
    }
}
