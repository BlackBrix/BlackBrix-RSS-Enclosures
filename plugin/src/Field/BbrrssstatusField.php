<?php
/** @copyright Copyright (C) 2026 BlackBrix @license GPL-3.0-or-later */
namespace BlackBrix\Plugin\System\RssEnclosures\Field;
defined('_JEXEC') or die;

use Joomla\CMS\Form\FormField;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Uri\Uri;
use BlackBrix\Plugin\System\RssEnclosures\Service\{ImagePaths,Url};

final class BbrrssstatusField extends FormField
{
    protected $type='Bbrrssstatus';
    protected function getInput(): string
    {
        $prefix='PLG_SYSTEM_BLACKBRIXRSSENCLOSURES_';
        $esc=static fn($v)=>htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
        try {
            if (defined('JPATH_PUBLIC') && realpath(JPATH_PUBLIC)!==realpath(JPATH_ROOT)) throw new \RuntimeException('root');
            $paths=new ImagePaths(JPATH_ROOT,Url::origin(Uri::root())??'',rtrim(Uri::root(true),'/'),(string)$this->form->getValue('roots','params','images'));
            $out='';
            foreach ($paths->statuses() as $row) {
                // Only display the configured relative path, never a resolved server path.
                $name=$row['path'];
                if (str_starts_with($name,'/') || str_contains($name,':') || str_contains($name,'\\')) $name=Text::_($prefix.'STATUS_INVALID');
                $out.='<li>'.$esc($name).': <strong class="'.($row['ok']?'text-success':'text-danger').'">'.$esc(Text::_($prefix.($row['ok']?'STATUS_OK':$row['reason']))).'</strong></li>';
            }
            if ($out!=='') return '<ul class="list-unstyled mb-1">'.$out.'</ul><small>'.$esc(Text::_($prefix.'STATUS_SAVED')).'</small>';
        } catch (\Throwable) { /* Only display generic status. */ }
        return '<span class="text-danger">'.$esc(Text::_($prefix.'STATUS_INVALID')).'</span>';
    }
}
