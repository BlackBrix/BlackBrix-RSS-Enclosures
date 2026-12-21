<?php
/** @copyright Copyright (C) 2026 BlackBrix @license GPL-3.0-or-later */
namespace BlackBrix\Plugin\System\RssEnclosures\Service;
defined('_JEXEC') or die;

/** Static HTML for feed readers. No downloads, plugin execution or browser feature detection. */
final class ReaderMarkup
{
    private const KEEP=[
        'p','br','hr','h1','h2','h3','h4','h5','h6','strong','b','em','i','u','s','sub','sup',
        'ul','ol','li','dl','dt','dd','a','img','figure','figcaption','blockquote','q','cite',
        'table','thead','tbody','tfoot','tr','th','td','caption','pre','code','div','span',
        'abbr','time','mark','small','del','ins','kbd','samp','var','bdi','bdo','wbr'
    ];
    private const DROP=[
        'script','style','template','noscript','head','title','meta','link','object','embed','applet',
        'svg','math','input','button','select','option','textarea','datalist','output','form',
        'source','track','canvas','dialog','xmp','plaintext','noembed','noframes','map','area'
    ];

    public function __construct(private readonly string $origin, private readonly string $base) {}

    /** A template can add presentation classes to Joomla's Featured wrapper. */
    public static function feedWrapper(\Dom\Element $node): bool
    {
        return $node->localName==='div' && $node->classList->contains('feed-description');
    }

    public static function popup($element): bool
    {
        return (bool)preg_match('/(?:^|\s)jcepopup(?:\s|$)/i',(string)$element->getAttribute('class'));
    }

    public static function unwrap($node): void
    {
        $parent=$node->parentNode;
        if (!$parent) return;
        while ($node->firstChild) $parent->insertBefore($node->firstChild,$node);
        $node->remove();
    }

    private function url(string $value, bool $link): ?string
    {
        $value=trim($value);
        if ($value==='' || strlen($value)>8192 || preg_match('~[\x00-\x1f\x7f\\\\<>{}]~',$value)) return null;
        if ($link && preg_match('~^(?:mailto:|tel:|#)\S+$~iD',$value)) return $value;
        if (str_starts_with($value,'//')) $value=parse_url($this->origin,PHP_URL_SCHEME).':'.$value;
        if (!preg_match('~^[a-z][a-z0-9+.-]*:~i',$value)) {
            if (str_contains(explode('/',$value,2)[0],':')) return null;
            $value=$this->origin.(str_starts_with($value,'/')?'':$this->base.'/').$value;
        }
        if (!preg_match('~^https?://[^\s/?#]+(?:[/?#]|$)~i',$value) || !Url::origin($value)) return null;
        return str_replace(' ','%20',$value);
    }

    private function attributes($node, string $name): void
    {
        $values=[];
        foreach ($node->attributes as $attr) {
            $key=$attr->name;
            $value=$attr->value;
            if ($attr->namespaceURI!==null || strpbrk($value,'{}')!==false) continue;
            $keep=match ($key) {
                'title','lang','dir','id'=>true,
                'class'=>self::feedWrapper($node),
                'alt'=>$name==='img',
                'width','height'=>$name==='img' && preg_match('/^\d{1,5}$/D',$value),
                'colspan','rowspan'=>in_array($name,['th','td'],true) && preg_match('/^\d{1,4}$/D',$value),
                'start'=>$name==='ol' && preg_match('/^-?[0-9]{1,9}$/D',$value),
                'scope'=>$name==='th',
                'datetime'=>in_array($name,['time','del','ins'],true),
                default=>false
            };
            if ($keep) $values[$key]=$key==='class' ? 'feed-description' : $value;
        }
        if ($name==='img' || $name==='a') {
            $attr=$name==='img'?'src':'href';
            $url=$this->url((string)$node->getAttribute($attr),$name==='a');
            if ($url!==null) $values[$attr]=$url;
        }
        while ($node->attributes->length) $node->removeAttributeNode($node->attributes->item(0));
        foreach ($values as $key=>$value) $node->setAttribute($key,$value);
    }

    private function media($node): void
    {
        $src=(string)$node->getAttribute('src');
        if ($src==='') {
            foreach ($node->childNodes as $child) {
                if ($child->nodeType===XML_ELEMENT_NODE && $child->localName==='source') {
                    $src=(string)$child->getAttribute('src');
                    if ($src!=='') break;
                }
            }
        }
        $url=$this->url($src,false);
        if (!$url) { $node->remove(); return; }
        $doc=$node->ownerDocument;
        $label=trim((string)$node->getAttribute('title'));
        $text=$doc->createTextNode($label!=='' && strpbrk($label,'{}')===false ? $label : $url);
        for ($p=$node->parentNode;$p;$p=$p->parentNode) {
            if ($p->nodeType===XML_ELEMENT_NODE && $p->localName==='a') {
                $node->replaceWith($text);
                return;
            }
        }
        $link=$doc->createElement('a');
        $link->setAttribute('href',$url);
        $link->appendChild($text);
        $node->replaceWith($link);
    }

    /** Parents are handled first, so attributes cannot reveal a hidden subtree. */
    public function filter(array $nodes): void
    {
        $unwrap=[];
        foreach ($nodes as $node) {
            if ($node===$nodes[0] || !$node->isConnected || $node->nodeType===XML_TEXT_NODE) continue;
            if ($node->nodeType!==XML_ELEMENT_NODE) { $node->remove(); continue; }
            $name=$node->localName;
            if ($node->namespaceURI!=='http://www.w3.org/1999/xhtml' || in_array($name,self::DROP,true)
                || ImageCandidates::hidden($node) || ($name==='details' && !$node->hasAttribute('open'))) {
                $node->remove();
                continue;
            }
            if (in_array($name,['iframe','audio','video'],true)) {
                $this->media($node);
                continue;
            }
            if (!in_array($name,self::KEEP,true) || ($name==='a' && self::popup($node))) {
                $unwrap[]=$node;
                continue;
            }
            $this->attributes($node,$name);
            if ($name==='a' && !$node->hasAttribute('href') && !$node->hasAttribute('id')) $unwrap[]=$node;
            if ($name==='img' && !$node->hasAttribute('src')) {
                $alt=(string)$node->getAttribute('alt');
                if ($alt!=='') $node->replaceWith($node->ownerDocument->createTextNode($alt));
                else $node->remove();
            }
        }
        foreach (array_reverse($unwrap) as $node) self::unwrap($node);
    }
}
