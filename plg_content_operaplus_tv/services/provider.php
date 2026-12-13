<?php
defined('_JEXEC') or die;
use Joomla\CMS\Extension\PluginInterface;
use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\DI\Container;
use Joomla\DI\ServiceProviderInterface;
use OperaPlus\Plugin\Content\OperaTv\Extension\OperaTvPlugin;
require_once __DIR__ . '/../src/Extension/OperaTvPlugin.php';
return new class implements ServiceProviderInterface {
    public function register(Container $container)
    {
        $container->set(PluginInterface::class, static function (Container $container) {
            $plugin = new OperaTvPlugin((array) PluginHelper::getPlugin('content', 'operaplus_tv'));
            $plugin->setApplication(Factory::getApplication());
            return $plugin;
        });
    }
};
