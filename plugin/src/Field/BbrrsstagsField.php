<?php
/** @copyright Copyright (C) 2026 BlackBrix @license GPL-3.0-or-later */
namespace BlackBrix\Plugin\System\RssEnclosures\Field;
defined('_JEXEC') or die;

use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;
use BlackBrix\Plugin\System\RssEnclosures\Service\Directives;

final class BbrrsstagsField extends FormField
{
    protected $type='bbrrsstags';

    protected function getInput(): string
    {
        $esc=static fn(string $text): string=>htmlspecialchars($text,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
        $out='';
        foreach (Directives::builtins() as $mode=>$names) {
            sort($names,SORT_STRING);
            $heading=Text::_('PLG_SYSTEM_BLACKBRIXRSSENCLOSURES_BUILTIN_'.$mode);
            $out.='<details class="mb-2"><summary class="fw-semibold">'.$esc($heading).' ('.count($names).')</summary>';
            $out.='<p class="mt-2"><code>'.implode('</code>, <code>',array_map($esc,$names)).'</code></p></details>';
        }
        return $out;
    }
}
