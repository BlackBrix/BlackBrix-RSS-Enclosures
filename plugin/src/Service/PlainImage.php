<?php
/** @copyright Copyright (C) 2026 BlackBrix @license GPL-3.0-or-later */
namespace BlackBrix\Plugin\System\RssEnclosures\Service;
defined('_JEXEC') or die;

/** One replacement per verified item. Never resolve a second candidate or copy presentation attributes. */
final class PlainImage
{
    private ?\Dom\Element $image=null;
    private string $alt='';
    private bool $conflict=false;

    public function __construct(private readonly string $url, private readonly string $fieldAlt)
    {
        // Existing enclosures retain their exact URL spelling. Reject unsafe raw URL characters.
        if (!Url::origin($url) || preg_match('~[\x00-\x20\x7f<>"{}\\\\]~',$url)) {
            throw new \UnexpectedValueException();
        }
    }

    public function observe(string $alt): void
    {
        if (trim($alt)==='') return;
        if ($this->alt!=='' && $alt!==$this->alt) $this->conflict=true;
        $this->alt=$alt;
    }

    /** Put the image outside an ordinary link or responsive picture, keeping any link text. */
    public function place(\Dom\Node $at, string $prefix=''): void
    {
        if ($this->image) return;
        $anchor=$at;
        for ($p=$at->parentNode;$p instanceof \Dom\Element;$p=$p->parentNode) {
            if (in_array($p->localName,['a','picture'],true)) $anchor=$p;
            if (in_array($p->localName,['button','form','canvas','audio','video','map'],true)) {
                throw new \UnexpectedValueException();
            }
        }
        if ($prefix!=='') $at->before($at->ownerDocument->createTextNode($prefix));
        $img=$this->create($at->ownerDocument);
        if ($anchor->parentNode->localName==='body') {
            $paragraph=$at->ownerDocument->createElement('p');
            $paragraph->append($img);
            $anchor->before($paragraph);
        } else {
            $anchor->before($img);
        }
    }

    public function placed(): bool
    {
        return $this->image!==null;
    }

    private function create(\Dom\HTMLDocument $doc): \Dom\Element
    {
        $this->image=$doc->createElement('img');
        $this->image->setAttribute('src',$this->url);
        return $this->image;
    }

    public function finish(\Dom\HTMLElement $body, bool $featured): void
    {
        if (!$this->image) {
            $container=$body;
            $first=$body->firstChild;
            if ($featured && $first instanceof \Dom\Element && $first===$body->lastChild
                && ReaderMarkup::feedWrapper($first)) {
                $container=$first;
            }
            $paragraph=$body->ownerDocument->createElement('p');
            $paragraph->append($this->create($body->ownerDocument));
            $container->prepend($paragraph);
        }
        if (!$this->image->isConnected) throw new \UnexpectedValueException();
        $alt=trim($this->fieldAlt)!=='' ? $this->fieldAlt : ($this->conflict ? '' : $this->alt);
        if (strlen($alt)>4096 || preg_match('~[\x00-\x1f\x7f{}]~',$alt)) $alt='';
        $this->image->setAttribute('alt',$alt);
    }
}
