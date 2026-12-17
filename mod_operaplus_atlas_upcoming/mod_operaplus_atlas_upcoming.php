<?php
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Helper\ModuleHelper;
use Joomla\CMS\Uri\Uri;
use OperaPlus\Atlas\Index;

require_once __DIR__ . '/helper.php';
$library = JPATH_LIBRARIES . '/operaplus/src/Index.php';
$items = [];
if (is_file($library)) {
    require_once $library;
    $index = Index::load(JPATH_CACHE . '/operaplus-atlas-v1.json');
    $items = OperaPlusAtlasUpcoming::select(
        $index,
        new DateTimeImmutable('today', new DateTimeZone('Europe/Rome')),
        (int) $params->get('days', 30),
        (int) $params->get('limit', 4),
        (string) $params->get('region', ''),
        (string) $params->get('city', ''),
        strtolower(Uri::getInstance()->getHost()) === 'opera.plus'
    );
}
$module->showtitle = 0;
if (!$items && $params->get('hide_empty', 1)) {
    $module->content = '';
    return;
}
$layout = $params->get('presentation', 'grid') === 'list' ? 'list' : 'grid';
$columns = max(2, min(4, (int) $params->get('columns', 4)));
Factory::getApplication()->getDocument()->getWebAssetManager()
    ->registerAndUseStyle('mod_operaplus_atlas_upcoming', 'mod_operaplus_atlas_upcoming/upcoming.css');
require ModuleHelper::getLayoutPath('mod_operaplus_atlas_upcoming', $params->get('layout', 'default'));
