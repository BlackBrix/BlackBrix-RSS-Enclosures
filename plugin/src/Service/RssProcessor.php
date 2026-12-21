<?php
/** @copyright Copyright (C) 2026 BlackBrix @license GPL-3.0-or-later */
namespace BlackBrix\Plugin\System\RssEnclosures\Service;
defined('_JEXEC') or die;

final class RssProcessor
{
    public function __construct(private readonly Settings $settings, private readonly ImagePaths $paths, private readonly string $origin, private readonly string $base) {}
    public static function cleanField(mixed $value): string
    {
        if (!is_string($value) || $value === '' || strlen($value)>2048) return '';
        // Only recognized Joomla metadata is stripped. Arbitrary query/fragment URLs are not accepted.
        $value = preg_replace('~#joomlaImage://[^\x00-\x1f]*$~i','',$value);
        if (str_contains($value,'?')) {
            $p = parse_url($value);
            if (!$p || !isset($p['query']) || isset($p['fragment'])) return '';
            $q=[];
            foreach (explode('&',$p['query']) as $part) {
                if (!preg_match('/^(joomla_image_height|joomla_image_width)=([0-9]+)$/D',$part,$m) || isset($q[$m[1]])) return '';
                $q[$m[1]]=$m[2];
            }
            if (!isset($q['joomla_image_height'])) return '';
            // Known legacy dimension-only query; no dependency on Joomla in service tests.
            $value = substr($value,0,strpos($value,'?'));
        }
        return strpbrk($value,'?#')===false ? $value : '';
    }
    private static function single(\DOMXPath $xp, \DOMElement $item, string $name): ?\DOMElement
    {
        $list = $xp->query('./'.$name,$item);
        return $list && $list->length===1 && $list->item(0) instanceof \DOMElement ? $list->item(0) : null;
    }
    private static function parse(string $xml): ?\DOMDocument
    {
        if ($xml==='' || strlen($xml)>16*1024*1024 || str_contains($xml,"\0") || preg_match('~<!\s*(?:DOCTYPE|ENTITY)\b~i',$xml)) return null;
        $d = new \DOMDocument();
        $d->preserveWhiteSpace=true;
        $d->resolveExternals=false;
        $d->substituteEntities=false;
        $d->validateOnParse=false;
        $prior=libxml_use_internal_errors(true);
        try {
            if (!$d->loadXML($xml, LIBXML_NONET | (defined('LIBXML_NO_XXE') ? LIBXML_NO_XXE : 0)) || $d->doctype || $d->documentElement?->nodeName!=='rss' || $d->documentElement->namespaceURI!==null || $d->documentElement->getAttribute('version')!=='2.0') return null;
            return $d;
        } finally { libxml_clear_errors(); libxml_use_internal_errors($prior); }
    }
    public function process(string $xml, array $mapping, array $articles, callable $report): string
    {
        $d=self::parse($xml);
        if (!$d) { $report('RSS_XML_INVALID'); return $xml; }
        $xp=new \DOMXPath($d);
        $items=$xp->query('/rss/channel/item');
        if (!$items || $items->length>1000) return $xml;
        // Duplicate links in the final XML are ambiguous, even if they refer to one ID.
        $counts=[];
        foreach ($items as $item) {
            $link=self::single($xp,$item,'link');
            $key=$link ? Url::routeKey($link->textContent,$this->origin,$this->base) : null;
            if ($key!==null) $counts[$key]=($counts[$key]??0)+1;
        }
        $cleanup=new FeedCleanup($this->origin,$this->base,$this->paths,$this->settings);
        $changed=false;
        foreach ($items as $item) {
            $link=self::single($xp,$item,'link');
            $key=$link ? Url::routeKey($link->textContent,$this->origin,$this->base) : null;
            if ($key===null || ($counts[$key]??0)!==1 || !isset($mapping[$key])) { $report('ARTICLE_MAPPING_FAILED'); continue; }
            $mapped=$mapping[$key];
            $article=$articles[$mapped['id']]??null;
            if (!$article) continue; // Missing or unauthorized. Do not log routine ACL denials.
            $title=self::single($xp,$item,'title');
            if (!$title || $title->textContent!==$mapped['title'] || strip_tags((string)$article->title)!==$mapped['title']) { $report('ARTICLE_MAPPING_FAILED'); continue; }
            $guid=self::single($xp,$item,'guid');
            if ($guid && $guid->getAttribute('isPermaLink')==='true' && Url::routeKey($guid->textContent,$this->origin,$this->base)!==$key) continue;
            $rawImages=(string)$article->images;
            $images=$rawImages==='' ? [] : json_decode($rawImages,true);
            $validFields=is_array($images);
            if (!$validFields) {
                if (!$this->settings->clean) continue;
                $images=[];
            }
            $intro=self::cleanField($images['image_intro']??'');
            $desc=self::single($xp,$item,'description');
            // Nested XML in a description is not an ordinary HTML fragment.
            if ($desc) foreach ($desc->childNodes as $child) if (!in_array($child->nodeType,[XML_TEXT_NODE,XML_CDATA_SECTION_NODE],true)) { $desc=null; break; }
            $original=$desc?->textContent??'';
            $hasIntro=!empty($images['image_intro']);
            [$before,$html,$open,$close]=Description::introContext(
                $mapped['description'], $original, $hasIntro && !empty($mapped['featured'])
            );
            $new=$html;
            $checkIntro=$this->settings->fix && $intro!=='' && $desc;
            $validated=$checkIntro ? $this->paths->image($intro) : null;
            if ($checkIntro) {
                if ($validated) $new=Description::fixIntro($new,$before,$validated['url'],$this->base,$this->origin);
                elseif ($this->paths->missing($intro)) $new=Description::removeBrokenIntro($new,$before,$this->origin,$this->base);
            }
            $enclosures=$xp->query('./enclosure',$item);
            $image=null;
            $source=null;
            $fieldAlt='';
            $displayUrl=null;
            if ($validFields && $enclosures && $enclosures->length===0 && $this->settings->generate) {
                foreach ($this->settings->imageFields($images) as $field=>$candidate) {
                    $path=self::cleanField($candidate);
                    if ($path==='') continue;
                    // The repair and selection passes can use the same local file check for this item.
                    $image=$checkIntro && $path===$intro ? $validated : $this->paths->image($path);
                    if ($image) {
                        $alt=$images[$field.'_alt']??'';
                        $fieldAlt=is_string($alt) ? $alt : '';
                        break;
                    }
                    $report('IMAGE_INVALID');
                }
                if (!$image && $desc) {
                    $text=Description::articleText($before,$html,$hasIntro,$this->origin,$this->base);
                    if ($text!==null) $image=ImageCandidates::select($text[0],$text[1],$this->settings,$this->paths,$report,$this->origin,$this->base,$source);
                }
                if ($image) {
                    $node=$d->createElement('enclosure');
                    foreach ($image as $name=>$value) $node->setAttribute($name,(string)$value);
                    $item->appendChild($node);
                    $changed=true;
                }
            } elseif ($enclosures && $enclosures->length===1) {
                $e=$enclosures->item(0);
                if (in_array($e->getAttribute('type'),['image/jpeg','image/png','image/gif','image/webp'],true) && ctype_digit($e->getAttribute('length')) && (int)$e->getAttribute('length')>0) {
                    $displayUrl=$e->getAttribute('url');
                    $url=Description::canonicalImage($displayUrl);
                    $verified=$url ? $this->paths->image($url) : null;
                    if ($verified && $verified['type']===$e->getAttribute('type') && $verified['length']===(int)$e->getAttribute('length')) $image=$verified;
                }
            }
            $new = $new === $html ? $original : $open . $new . $close;
            // RSS also permits a title-only item. Never replace ambiguous or structured descriptions.
            $createDescription=$image && $this->settings->descriptionImage===2 && !$desc
                && $xp->evaluate('count(./description)',$item)===0.0;
            if ($createDescription) $desc=$d->createElement('description');
            // Each pass commits independently. The reader pass sees only the first pass's result.
            if ($desc && $this->settings->descriptionImage && $image) {
                try {
                    $target=$image['url'];
                    // A proven duplicated intro prefix remains identifiable with URL repair off.
                    $proof=$intro!=='' && $this->paths->url($intro)===$target
                        ? $open.Description::fixIntro($html,$before,$target,$this->base,$this->origin).$close
                        : $original;
                    $input=($new===$original && $proof!==$original) ? $proof : $new;
                    if ($this->settings->descriptionImage===2) {
                        $plain=new PlainImage($displayUrl??$target,$fieldAlt);
                        $new=$cleanup->rewrite($input,$target,$source,$plain,!empty($mapped['featured']));
                    } else {
                        $removed=$cleanup->remove($input,$target,$source);
                        if ($removed!==$input) $new=$removed;
                    }
                } catch (\Throwable) { $report('CLEANUP_SKIPPED'); }
            }
            if ($desc && $this->settings->clean) {
                try {
                    $new=$cleanup->simplify($new);
                } catch (\Throwable) { $report('CLEANUP_SKIPPED'); }
            }
            if ($desc && $new!==$original) {
                // Only standard text/CDATA descriptions, not descriptions with nested XML extensions.
                foreach ($desc->childNodes as $child) if (!in_array($child->nodeType,[XML_TEXT_NODE,XML_CDATA_SECTION_NODE],true)) continue 2;
                if ($createDescription) $item->appendChild($desc);
                while ($desc->firstChild) $desc->removeChild($desc->firstChild);
                $desc->appendChild(str_contains($new,']]>') ? $d->createTextNode($new) : $d->createCDATASection($new));
                $changed=true;
            }
        }
        if (!$changed) return $xml;
        $out=$d->saveXML();
        if (!is_string($out) || !self::parse($out)) { $report('RSS_XML_INVALID'); return $xml; }
        return $out;
    }
}
