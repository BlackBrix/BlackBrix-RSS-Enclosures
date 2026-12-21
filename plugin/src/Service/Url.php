<?php
/** @copyright Copyright (C) 2026 BlackBrix @license GPL-3.0-or-later */
namespace BlackBrix\Plugin\System\RssEnclosures\Service;
defined('_JEXEC') or die;

final class Url
{
    public static function origin(string $url): ?string
    {
        $p = parse_url($url);
        if (!$p || !isset($p['scheme'], $p['host']) || isset($p['user']) || isset($p['pass']) || !in_array(strtolower($p['scheme']), ['http','https'], true)) return null;
        return strtolower($p['scheme']) . '://' . strtolower($p['host']) . (isset($p['port']) ? ':' . $p['port'] : '');
    }
    // Strict route identity: never infer a numeric ID from a SEF segment.
    public static function routeKey(string $link, string $origin, string $base, bool $html = false): ?string
    {
        if ($html) $link = html_entity_decode($link, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (strlen($link) > 8192 || preg_match('~[\x00-\x1f\x7f\\\\]~', $link) || str_starts_with($link, '//')) return null;
        if (str_starts_with($link, '/')) $link = $origin . $link;
        if (self::origin($link) !== $origin) return null;
        $p = parse_url($link);
        if (!$p || isset($p['fragment'])) return null;
        $path = $p['path'] ?? '/';
        // Encode unescaped UTF-8/space without decoding reserved URL delimiters.
        $path = preg_replace_callback('/[\x80-\xff ]/', static fn($m) => rawurlencode($m[0]), $path);
        $path = preg_replace_callback('/%[0-9a-f]{2}/i', static fn($m) => strtoupper($m[0]), $path);
        if ($base !== '' && $path !== $base && !str_starts_with($path, $base . '/')) return null;
        return $origin . $path . (isset($p['query']) ? '?' . str_replace(' ', '%20', $p['query']) : '');
    }
    // Only internal query IDs from Joomla's build input are accepted.
    public static function internalId(mixed $value): ?int
    {
        if (!is_int($value) && !is_string($value)) return null;
        if (!preg_match('/^([1-9][0-9]{0,9})(?::[^\x00-\x1f]+)?$/D', (string) $value, $m)) return null;
        $id = (int) $m[1];
        return $id > 0 && $id <= 2147483647 ? $id : null;
    }
}
