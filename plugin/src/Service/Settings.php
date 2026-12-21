<?php
/** @copyright Copyright (C) 2026 BlackBrix @license GPL-3.0-or-later */
namespace BlackBrix\Plugin\System\RssEnclosures\Service;
defined('_JEXEC') or die;

final class Settings
{
    public readonly bool $generate, $intro, $fix, $clean, $log;
    public readonly int $full, $descriptionImage;
    public readonly array $textSources;
    public readonly string $roots;
    public readonly array $keepTags, $dropTags;
    public function __construct($params)
    {
        $this->generate = (int) $params->get('generate', 1) === 1;
        $this->intro = (int) $params->get('intro', 1) === 1;
        $this->fix = (int) $params->get('fix', 1) === 1;
        // Preserve the stored alpha3 parameter, including string values from the registry.
        $value = $params->get('remove', 0);
        $this->descriptionImage = match ($value) {
            1, '1', true => 1,
            2, '2' => 2,
            default => 0,
        };
        $this->clean = (int) $params->get('clean', 0) === 1;
        $this->keepTags = $this->clean ? Directives::names($params->get('keep_tags','')) : [];
        $this->dropTags = $this->clean ? Directives::names($params->get('drop_tags','')) : [];
        $this->log = (int) $params->get('log', 1) === 1;
        $mode = (string) $params->get('full', '0');
        $this->full = in_array($mode, ['0','1','2'], true) ? (int) $mode : 0;
        // Fixed source-type priority, independent of article position.
        $sources = ['popup'=>'detect_popup','gallery'=>'detect_gallery','modal_image'=>'detect_modal','modal_gallery'=>'detect_modal','jce'=>'detect_jce','html'=>'detect_html'];
        $this->textSources = array_map(static fn($key)=>(int)$params->get($key,1)===1,$sources);
        $this->roots = (string) $params->get('roots', 'images');
    }
    public function candidates(array $images): array
    {
        return array_values($this->imageFields($images));
    }
    public function imageFields(array $images): array
    {
        $intro = $this->intro ? ($images['image_intro'] ?? '') : '';
        $full = $this->full ? ($images['image_fulltext'] ?? '') : '';
        $fields = ['image_intro'=>$intro, 'image_fulltext'=>$full];
        return $this->full === 2 ? array_reverse($fields, true) : $fields;
    }
}
