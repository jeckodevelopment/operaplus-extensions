<?php
defined('_JEXEC') or die;

use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use OperaPlus\Plugin\EditorsXtd\EditorialBox\Extension\EditorialBoxPlugin;

// The installer can boot a plugin before the generated PSR-4 map is refreshed.
require_once __DIR__ . '/../src/Extension/EditorialBoxPlugin.php';
return new class implements ServiceProviderInterface {
    public function register(Container $container)
    {
        $container->set(PluginInterface::class, static function (Container $container) {
            $plugin = new EditorialBoxPlugin((array) PluginHelper::getPlugin('editors-xtd', 'operaplus_editorialbox'));
            $plugin->setApplication(Factory::getApplication());
            return $plugin;
        });
    }
};
