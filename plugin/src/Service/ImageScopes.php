<?php
/** @copyright Copyright (C) 2026 BlackBrix @license GPL-3.0-or-later */
namespace BlackBrix\Plugin\System\RssEnclosures\Service;
defined('_JEXEC') or die;

/**
 * Index the visible fragment before looking up files or modifying the DOM.
 * Positions use decoded UTF-8 bytes plus one separator per visited node.
 * A marker on its own cannot establish an unknown content boundary.
 */
final class ImageScopes
{
    private const VISIBLE=['slider','slide','sliders','tab','tabs','accordion','accordions','bbslider','bbtabs','pdf-link'];
    private \SplObjectStorage $positions;
    private array $starts=[], $ends=[];

    public function __construct(\Dom\Element $body)
    {
        $this->positions=new \SplObjectStorage();
        $open=$ranges=[];
        $cursor=$count=$tokens=0;
        $stack=[$body];
        while ($stack) {
            $node=array_pop($stack);
            if (++$count>50000) throw new \LengthException();
            ++$cursor;
            if ($node->nodeType===XML_ELEMENT_NODE) {
                if (in_array($node->localName,ImageCandidates::BLOCK,true) || ImageCandidates::hidden($node)) continue;
                if ($node->localName==='a' || $node->localName==='img') $this->positions[$node]=$cursor;
                for ($child=$node->lastChild;$child;$child=$child->previousSibling) {
                    if ($count+count($stack)>=50000) throw new \LengthException();
                    $stack[]=$child;
                }
                continue;
            }
            if ($node->nodeType!==XML_TEXT_NODE || !str_contains($node->nodeValue,'{')) continue;
            $this->positions[$node]=$cursor;
            $text=$node->nodeValue;
            $offset=0;
            while (($found=preg_match(Directives::TOKEN,$text,$m,PREG_OFFSET_CAPTURE,$offset))===1) {
                if (++$tokens>1024) throw new \LengthException();
                [$whole,$at]=$m[0];
                $offset=$at+strlen($whole);
                $name=strtolower($m[2][0]);
                $params=trim($m[3][0]);
                if (in_array($name,self::VISIBLE,true)) continue;
                // Separate stacks keep an isolated inner marker from breaking the
                // outer pair. Crossed pairs exclude the union of their ranges.
                if ($m[1][0]==='/') {
                    if ($params==='' && !empty($open[$name])) {
                        $ranges[array_pop($open[$name])]=$cursor+$offset;
                    }
                } elseif (!str_ends_with($params,'/')) {
                    // The opening token itself can be a supported Modal image.
                    $open[$name][]=$cursor+$offset;
                }
            }
            if ($found===false) throw new \UnexpectedValueException();
            $cursor+=strlen($text);
        }
        foreach ($open as $name=>$pending) {
            if ($pending && Directives::protectedBlock($name)) {
                $ranges[$pending[0]]=PHP_INT_MAX;
            }
        }
        ksort($ranges,SORT_NUMERIC);
        foreach ($ranges as $from=>$to) {
            $last=count($this->ends)-1;
            if ($last>=0 && $this->ends[$last]>=$from) {
                $this->ends[$last]=max($to,$this->ends[$last]);
            } else {
                $this->starts[]=$from;
                $this->ends[]=$to;
            }
        }
    }

    public function allows(\Dom\Node $node,int $offset=0): bool
    {
        if (!isset($this->positions[$node])) return false;
        $point=$this->positions[$node]+$offset;
        $lo=0;
        $hi=count($this->starts);
        while ($lo<$hi) {
            $mid=($lo+$hi)>>1;
            if ($this->starts[$mid]<=$point) $lo=$mid+1;
            else $hi=$mid;
        }
        return $lo===0 || $point>=$this->ends[$lo-1];
    }
}
