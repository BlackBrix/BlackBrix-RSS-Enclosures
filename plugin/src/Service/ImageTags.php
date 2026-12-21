<?php
/** @copyright Copyright (C) 2026 BlackBrix @license GPL-3.0-or-later */
namespace BlackBrix\Plugin\System\RssEnclosures\Service;
defined('_JEXEC') or die;

/** Read-only tag parser, based on BlackBrix Image-Popup / OpenGraph. */
final class ImageTags
{
    public static function attributes(string $text, string $kind): ?array
    {
        if (strlen($text)>4096) return null;
        // The HTML scanner preserves entity spelling in text nodes. Decode value
        // entities only after finding literal delimiters, so encoded quotes inside
        // file names remain part of the value. Entirely encoded delimiters are allowed.
        $text=preg_replace('~&(?:nbsp|#160|#x0*a0);~i',' ',$text);
        $text=str_replace("\u{00a0}",' ',$text);
        $encoded=!preg_match('~=\s*(?:"|\')~',$text);
        if ($encoded) $text=html_entity_decode($text,ENT_QUOTES|ENT_HTML5,'UTF-8');
        $allowed = $kind==='gallery' ? ['path','group','output','width','lazy'] : ['image','width','group','alt','caption','lazy'];
        $out=[]; $pos=0;
        while ($pos<strlen($text)) {
            if (trim(substr($text,$pos))==='') break;
            if (!preg_match('~\G\s+([a-z][a-z0-9_-]*)\s*=\s*(?:"([^"]*)"|\'([^\']*)\')~i',$text,$m,PREG_OFFSET_CAPTURE|PREG_UNMATCHED_AS_NULL,$pos)) return null;
            $key=strtolower($m[1][0]);
            if (array_key_exists($key,$out) || ($kind!=='modal' && !in_array($key,$allowed,true))) return null;
            $value=$m[2][0]??$m[3][0];
            $out[$key]=$encoded?$value:html_entity_decode($value,ENT_QUOTES|ENT_HTML5,'UTF-8');
            $pos+=strlen($m[0][0]);
        }
        if ($kind==='modal') {
            if (isset($out['image'])===isset($out['gallery'])) return null;
            if (trim($out['image']??$out['gallery']??'')==='') return null;
        } else {
            if ($kind==='gallery' ? (trim($out['path']??'')==='' || trim($out['group']??'')==='' || !in_array(strtolower($out['output']??'all'),['all','random','random_all'],true)) : trim($out['image']??'')==='') return null;
            if ((isset($out['width']) && !preg_match('/^[0-9]{1,5}$/D',$out['width'])) || (isset($out['lazy']) && !in_array(strtolower($out['lazy']),['yes','no'],true))) return null;
        }
        return $out;
    }
    /** null means an unknown directive or ambiguous syntax: do not infer text images. */
    public static function scan(string $text): ?array
    {
        $remaining=preg_replace(self::PATTERN,'',$text);
        // Joomla's three standalone module inserts do not open a content scope.
        // Leave the actual tags in place until the independent reader pass.
        if ($remaining!==null) {
            $remaining=preg_replace('~\{(?:loadposition|loadmodule|loadmoduleid)\s+[a-z0-9_., -]{1,256}\}~i','',$remaining);
        }
        // Do not guess whether unknown extension directives delimit protected content.
        if ($remaining===null || strpbrk(html_entity_decode($remaining,ENT_QUOTES|ENT_HTML5,'UTF-8'),'{}')!==false) return null;
        return self::spans($text);
    }

    // Quotes are part of the token; braces inside parameters are deliberately not accepted.
    private const PATTERN = '~\{image-(popup|gallery)(?=\s|\x{00a0}|&(?:nbsp|#160|#x0*a0);|\})([^{}]{0,4096})\}|\{(modal)(?=\s|\x{00a0}|&(?:nbsp|#160|#x0*a0);|\})([^{}]{0,4096})\}([^{}]{0,4096})\{/modal\s*\}~iu';

    /** Byte offsets refer to the unmodified text node, before entity decoding. */
    public static function spans(string $text): ?array
    {
        $n=preg_match_all(self::PATTERN,$text,$matches,PREG_SET_ORDER|PREG_UNMATCHED_AS_NULL|PREG_OFFSET_CAPTURE);
        if ($n===false || $n>256) return null;
        $out=[];
        foreach ($matches as $match) {
            $m=array_column($match,0);
            $kind=$m[1]??'modal'; $kind=strtolower($kind);
            $a=self::attributes($m[2]??$m[4]??'',$kind);
            if ($a===null) continue;
            if ($kind==='modal') {
                $kind=isset($a['image'])?'modal_image':'modal_gallery';
                $path=$a['image']??$a['gallery'];
            } else $path=$kind==='popup'?$a['image']:$a['path'];
            // BlackBrix tags are literal Joomla-relative paths, not URL inputs.
            // Legacy Modal accepts URL-form paths as well, subject to the same allowlist.
            $urlInput=str_starts_with($kind,'modal_');
            if (!$urlInput && (str_starts_with($path,'/') || str_contains($path,':'))) continue;
            $out[]=['kind'=>$kind,'path'=>$path,'urlInput'=>$urlInput,
                    'offset'=>$match[0][1],'length'=>strlen($m[0]),'label'=>$m[5]??'', 'alt'=>$a['alt']??''];
        }
        return $out;
    }
}
