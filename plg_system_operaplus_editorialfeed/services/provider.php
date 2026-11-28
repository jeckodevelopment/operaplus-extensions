<?php
defined('_JEXEC') or die;

use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use OperaPlus\Plugin\System\EditorialFeed\Extension\EditorialFeedPlugin;

require_once __DIR__ . '/../src/Extension/EditorialFeedPlugin.php';
return new class implements ServiceProviderInterface {
    public function register(Container $container)
    {
        $container->set(PluginInterface::class, static function (Container $container) {
            $plugin = new EditorialFeedPlugin((array) PluginHelper::getPlugin('system', 'operaplus_editorialfeed'));
            $plugin->setApplication(Factory::getApplication());
            return $plugin;
        });
    }
};
