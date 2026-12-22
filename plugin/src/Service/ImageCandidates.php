<?php
/** @copyright Copyright (C) 2026 BlackBrix @license GPL-3.0-or-later */
namespace BlackBrix\Plugin\System\RssEnclosures\Service;
defined('_JEXEC') or die;

final class ImageCandidates
{
    public const BLOCK=['head','script','style','textarea','pre','code','kbd','samp','template','select','title','svg','math','noscript','iframe','xmp','object','embed','details','dialog'];
    private const LIMIT=256;

    /** Parse only a bounded HTML fragment. No serialization or evaluation of article content. */
    public static function scan(string $html): ?array
    {
        if ($html==='') return [];
        if (strlen($html)>2*1024*1024 || !class_exists(\Dom\HTMLDocument::class) || preg_match('~<\s*/?\s*(?:html|head|body|base)\b|<\?(?:php|=)~i',$html)) return null;
        $prior=libxml_use_internal_errors(true);
        libxml_clear_errors();
        try {
            $prefix='<!doctype html><html><head><meta charset="utf-8"></head><body>';
            $suffix='</body></html>';
            $doc=\Dom\HTMLDocument::createFromString($prefix.$html.$suffix,0,'UTF-8');
            if (libxml_get_errors()) return null;
            // Actual HTML attributes come from the normal HTML5 parser. A parallel
            // parse preserves entity spelling only for tag text and quoted values.
            $rawDoc=str_contains($html,'&') ? \Dom\HTMLDocument::createFromString($prefix.str_replace('&','&amp;',$html).$suffix,0,'UTF-8') : $doc;
            if (libxml_get_errors()) return null;
            $body=$doc->getElementsByTagName('body')->item(0);
            $rawBody=$rawDoc->getElementsByTagName('body')->item(0);
            if (!$body || !$rawBody) return null;
            $scopes=new ImageScopes($body);
            $out=[]; $nodes=0;
            // Iterative traversal avoids recursion on hostile deep markup.
            $stack=[[$body,$rawBody,false]];
            while ($stack) {
                [$node,$rawNode,$insideLink]=array_pop($stack);
                if (++$nodes>50000 || $node->nodeType!==$rawNode->nodeType || $node->nodeName!==$rawNode->nodeName) return null;
                if ($node->nodeType===XML_TEXT_NODE) {
                    // A second parse must not conceal encoded control delimiters.
                    $rawText=$rawNode->nodeValue??'';
                    if (strpbrk($node->nodeValue??'','{}')!==false && strpbrk(html_entity_decode($rawText,ENT_QUOTES|ENT_HTML5,'UTF-8'),'{}')===false) return null;
                    $tags=ImageTags::spans($rawText);
                    if ($tags===null) return null;
                    if (!$insideLink && $tags) {
                        if (html_entity_decode($rawText,ENT_QUOTES|ENT_HTML5,'UTF-8')!==$node->nodeValue) return null;
                        foreach ($tags as $tag) {
                            if ($scopes->allows($node,$tag['textOffset'])) $out[]=$tag;
                        }
                    }
                } elseif ($node->nodeType===XML_ELEMENT_NODE) {
                    $name=strtolower($node->localName);
                    if (in_array($name,self::BLOCK,true) || self::hidden($node)) continue;
                    if ($name==='a') {
                        $insideLink=true;
                        if ($scopes->allows($node) && ReaderMarkup::popup($node) && $node->hasAttribute('href')) $out[]=['kind'=>'jce','path'=>self::attr($node,'href'),'urlInput'=>true];
                    } elseif ($name==='img' && $scopes->allows($node) && $node->hasAttribute('src')) {
                        $out[]=['kind'=>'html','path'=>self::attr($node,'src'),'urlInput'=>true];
                    }
                    for ($child=$node->lastChild,$rawChild=$rawNode->lastChild;$child || $rawChild;$child=$child->previousSibling,$rawChild=$rawChild->previousSibling) {
                        if (!$child || !$rawChild) return null;
                        $stack[]=[$child,$rawChild,$insideLink];
                    }
                }
                if (count($out)>self::LIMIT || count($stack)>50000) return null;
            }
            return $out;
        } catch (\Throwable) { return null; }
        finally { libxml_clear_errors(); libxml_use_internal_errors($prior); }
    }
    private static function attr($node,string $name): string
    {
        return (string)$node->getAttribute($name);
    }
    public static function hidden($node): bool
    {
        return $node->hasAttribute('hidden') || $node->hasAttribute('inert') || strtolower(trim(self::attr($node,'aria-hidden')))==='true'
            || preg_match('/(?:^|\s)(?:hidden|d-none|visually-hidden|sr-only)(?:\s|$)/i',self::attr($node,'class'))
            || preg_match('/(?:^|;)\s*(?:display\s*:\s*none|visibility\s*:\s*(?:hidden|collapse)|content-visibility\s*:\s*hidden|opacity\s*:\s*0(?:\.0*)?)(?:\s*!important)?\s*(?:;|$)/i',self::attr($node,'style'));
    }
    /** Require matching candidates both before rendering and in the final description. */
    public static function select(string $before, string $after, Settings $settings, ImagePaths $paths, callable $report, string $origin='', string $base='', ?array &$source=null): ?array
    {
        $source=null;
        if (!in_array(true,$settings->textSources,true)) return null;
        $pre=self::scan($before); $post=self::scan($after);
        if ($pre===null || $post===null) return null;
        return self::selectCandidates($pre,$post,$settings,$paths,$report,$origin,$base,$source);
    }
    /** Kept separate from HTML parsing so selection and path provenance can be tested independently. */
    public static function selectCandidates(array $pre,array $post,Settings $settings,ImagePaths $paths,callable $report,string $origin='',string $base='', ?array &$source=null): ?array
    {
        $source=null;
        $known=[]; $rendered=[];
        foreach ($pre as $c) {
            if (!$settings->textSources[$c['kind']]) continue;
            $url=$paths->url($c['path'],$c['urlInput']);
            if ($url===null) continue;
            $known[$c['kind']][$url]=true;
            // Core _relToAbs() prefixes href/src even for root-relative paths.
            // A proven exact rewrite may identify the original source without
            // rewriting ordinary HTML or accepting arbitrary traversal URLs.
            if ($origin!=='' && in_array($c['kind'],['jce','html'],true) && !preg_match('~^(?:http|ftp|mailto|data|//)~',$c['path'])) {
                $rendered[$c['kind']][$origin.$base.'/'.ltrim($c['path'],'/')][$url]=true;
            }
        }
        foreach ($settings->textSources as $kind=>$enabled) {
            if (!$enabled) continue;
            $positions=[];
            foreach ($post as $c) {
                if ($c['kind']!==$kind) continue;
                $position=$positions[$c['path']]??0;
                $positions[$c['path']]=$position+1;
                $url=$paths->url($c['path'],$c['urlInput']);
                $matches=$rendered[$kind][$c['path']]??[];
                if ($url!==null && isset($known[$kind][$url])) $matches[$url]=true;
                if (count($matches)!==1) continue;
                $original=array_key_first($matches);
                $image=in_array($kind,['gallery','modal_gallery'],true) ? $paths->gallery($original,true,$report) : $paths->image($original);
                if ($image) {
                    // Keep the exact occurrence separate from the public enclosure attributes.
                    $source=['kind'=>$kind, 'path'=>$c['path'], 'position'=>$position, 'original'=>$original];
                    return $image;
                }
            }
        }
        return null;
    }
}
