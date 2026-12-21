<?php
/** @copyright Copyright (C) 2026 BlackBrix @license GPL-3.0-or-later */
namespace BlackBrix\Plugin\System\RssEnclosures\Service;
defined('_JEXEC') or die;

use Joomla\Database\DatabaseInterface;

final class ArticleRepository
{
    public function __construct(private readonly DatabaseInterface $db) {}
    public function load(array $ids, array $levels, ?string $language, string $now): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval',$ids), static fn($v)=>$v>0)));
        $levels = array_values(array_unique(array_filter(array_map('intval',$levels), static fn($v)=>$v>0)));
        if (!$ids || !$levels || count($ids)>1000) return [];
        $db = $this->db;
        $q = $db->createQuery()
            ->select($db->quoteName(['a.id','a.title','a.images','a.catid']))
            ->from($db->quoteName('#__content','a'))
            ->join('INNER',$db->quoteName('#__categories','c').' ON '.$db->quoteName('c.id').' = '.$db->quoteName('a.catid'))
            ->whereIn($db->quoteName('a.id'),$ids)
            ->whereIn($db->quoteName('a.access'),$levels)
            ->where($db->quoteName('a.state').' = 1')
            ->where($db->quoteName('c.extension').' = '.$db->quote('com_content'))
            ->where($db->quoteName('c.published').' = 1')
            ->whereIn($db->quoteName('c.access'),$levels)
            ->where('('.$db->quoteName('a.publish_up').' IS NULL OR '.$db->quoteName('a.publish_up').' <= :now1)')
            ->where('('.$db->quoteName('a.publish_down').' IS NULL OR '.$db->quoteName('a.publish_down').' >= :now2)')
            ->bind(':now1',$now)->bind(':now2',$now);
        // Reject any inaccessible ancestor, including nonstandard category trees. The synthetic root is exempt.
        $bad = $db->createQuery()->select('1')->from($db->quoteName('#__categories','p'))
            ->where($db->quoteName('p.lft').' <= '.$db->quoteName('c.lft'))
            ->where($db->quoteName('p.rgt').' >= '.$db->quoteName('c.rgt'))
            ->where($db->quoteName('p.id').' > 1');
        $badConditions = [$db->quoteName('p.published').' <> 1', $db->quoteName('p.access').' NOT IN ('.implode(',',$levels).')', $db->quoteName('p.extension').' <> '.$db->quote('com_content')];
        if ($language !== null) {
            $langs = '('.$db->quote('*').','.$db->quote($language).')';
            $q->where($db->quoteName('a.language').' IN '.$langs)->where($db->quoteName('c.language').' IN '.$langs);
            $badConditions[] = $db->quoteName('p.language').' NOT IN '.$langs;
        }
        $bad->where('('.implode(' OR ',$badConditions).')');
        $q->where('NOT EXISTS ('.$bad.')');
        $db->setQuery($q);
        return $db->loadObjectList('id') ?: [];
    }
}
