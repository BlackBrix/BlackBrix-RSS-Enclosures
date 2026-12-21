<?php
/** @copyright Copyright (C) 2026 BlackBrix @license GPL-3.0-or-later */
namespace BlackBrix\Plugin\System\RssEnclosures\Service;
defined('_JEXEC') or die;

final class RouteObserver
{
    private \WeakMap $pending;
    private array $routes = [];
    public function __construct(private readonly string $origin, private readonly string $base)
    {
        $this->pending = new \WeakMap();
    }
    public function before(&$router, &$uri): void
    {
        if ($uri->getVar('option') !== 'com_content' || $uri->getVar('view') !== 'article') return;
        if ($uri->getVar('task') || !in_array($uri->getVar('format', 'html'), ['html', null, ''], true)) return;
        $id = Url::internalId($uri->getVar('id'));
        if ($id !== null) $this->pending[$uri] = $id;
    }
    public function after(&$router, &$uri): void
    {
        if (!isset($this->pending[$uri])) return;
        $id = $this->pending[$uri];
        unset($this->pending[$uri]);
        $key = Url::routeKey($uri->toString(['path','query','fragment']), $this->origin, $this->base);
        if ($key === null) return;
        $this->routes[$key][$id] = true;
    }
    public function resolve(string $link): ?int
    {
        $key = Url::routeKey($link, $this->origin, $this->base, true);
        if ($key === null || count($this->routes[$key] ?? []) !== 1) return null;
        return (int) array_key_first($this->routes[$key]);
    }
    public function key(string $link, bool $html = false): ?string
    {
        return Url::routeKey($link, $this->origin, $this->base, $html);
    }
}
