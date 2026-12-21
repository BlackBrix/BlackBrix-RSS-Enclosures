<?php
/** @copyright Copyright (C) 2026 BlackBrix @license GPL-3.0-or-later */
defined('_JEXEC') or die;

use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use BlackBrix\Plugin\System\RssEnclosures\Extension\RssEnclosures;

return new class implements ServiceProviderInterface {
    public function register(Container $container): void
    {
        $container->set(PluginInterface::class, static function (Container $container) {
            $plugin=new RssEnclosures((array) PluginHelper::getPlugin('system','blackbrixrssenclosures'));
            $app=Factory::getApplication();
            $plugin->setApplication($app);
            return $plugin;
        });
    }
};
