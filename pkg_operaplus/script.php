<?php
declare(strict_types=1);

defined('_JEXEC') or die;

use Joomla\CMS\Installer\InstallerAdapter;
use Joomla\CMS\Installer\InstallerScriptInterface;
use Joomla\CMS\Log\Log;

return new class implements InstallerScriptInterface {
    public function preflight(string $type, InstallerAdapter $adapter): bool { return true; }
    public function install(InstallerAdapter $adapter): bool { return true; }
    public function update(InstallerAdapter $adapter): bool { return true; }
    public function uninstall(InstallerAdapter $adapter): bool { return true; }

    public function postflight(string $type, InstallerAdapter $adapter): bool
    {
        // Rebuild Joomla's generated extension namespace map after all package
        // children are installed. Use the core API, not a hand-edited map.
        if (!in_array(strtolower($type), ['install', 'update', 'discover_install'], true)) {
            return true;
        }
        try {
            require_once JPATH_LIBRARIES . '/namespacemap.php';
            $map = new \JNamespacePsr4Map();
            $map->create();
            $map->load();
            require_once JPATH_LIBRARIES . '/operaplus/src/EditorialBoxSetup.php';
            try {
                require_once JPATH_LIBRARIES . '/operaplus/src/OperaTvSetup.php';
                if (!\OperaPlus\OperaTv\Setup::install()) {
                    $message = 'Opera+ TV: no category is configured in the Opera+ template style; the YouTube article field was not created.';
                    Log::add($message, Log::NOTICE, 'jerror');
                    $app = \Joomla\CMS\Factory::getApplication();
                    if ($app->isClient('administrator')) $app->enqueueMessage($message, 'notice');
                }
            } catch (\Throwable $setupError) {
                $diagnostic = \OperaPlus\OperaTv\Setup::diagnosticSummary($setupError);
                Log::add(
                    'Opera+ TV field setup failed [OP-TV-SETUP-01]; ' . $diagnostic . '.',
                    Log::ERROR,
                    'jerror'
                );
                $app = \Joomla\CMS\Factory::getApplication();
                if ($app->isClient('administrator')) {
                    $app->enqueueMessage('Opera+ TV: setup incomplete; diagnostic: ' . $diagnostic . '.', 'warning');
                } elseif ($app->isClient('cli')) {
                    fwrite(STDERR, 'Opera+ TV field setup failed [OP-TV-SETUP-01]; ' . $diagnostic . '.' . PHP_EOL);
                }
            }
            try {
                if (!\OperaPlus\EditorialBox\Setup::install()) {
                    $message = 'Opera+ Editorial Box: Magazine category not found or ambiguous; select the root category in System - Opera+ Editorial Box Configuration and Feed, then save the plugin.';
                    Log::add($message, Log::NOTICE, 'jerror');
                    $app = \Joomla\CMS\Factory::getApplication();
                    if ($app->isClient('administrator')) {
                        $app->enqueueMessage($message, 'notice');
                    }
                }
            } catch (\Throwable $setupError) {
                Log::add('Opera+ Editorial Box setup failed [OP-SETUP-01]. Check field configuration and database availability.', Log::ERROR, 'jerror');
                $app = \Joomla\CMS\Factory::getApplication();
                if ($app->isClient('administrator')) {
                    $app->enqueueMessage('Opera+ Editorial Box: field setup incomplete; review the Joomla error log and save the configuration plugin to retry.', 'warning');
                }
            }
            return true;
        } catch (\Throwable $e) {
            Log::add('Opera+ Extensions: namespace map refresh failed. Regenerate the Joomla namespace cache before enabling new plugins.', Log::WARNING, 'jerror');
            return false;
        }
    }
};
