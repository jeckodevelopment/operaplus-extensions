<?php
declare(strict_types=1);

namespace OperaPlus\Plugin\System\EditorialFeed\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Document\FeedDocument;
use Joomla\CMS\Event\Model\AfterSaveEvent;
use Joomla\CMS\Event\Model\BeforeSaveEvent;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Log\Log;
use Joomla\Registry\Registry;
use OperaPlus\EditorialBox\Setup;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Event\SubscriberInterface;
use OperaPlus\EditorialBox\Renderer;

final class EditorialFeedPlugin extends CMSPlugin implements SubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return ['onAfterDispatch' => 'cleanFeed', 'onExtensionBeforeSave' => 'authorizeConfiguration', 'onExtensionAfterSave' => 'configureBoxes'];
    }

    public function authorizeConfiguration(BeforeSaveEvent $event): void
    {
        $app = $this->getApplication();
        $item = $event->getItem();
        if ($app->isClient('administrator') && $event->getContext() === 'com_plugins.plugin'
            && ($item->type ?? '') === 'plugin' && ($item->folder ?? '') === 'system'
            && ($item->element ?? '') === 'operaplus_editorialfeed'
            && !$app->getIdentity()->authorise('core.admin')) {
            $app->getLanguage()->load('plg_system_operaplus_editorialfeed', JPATH_ADMINISTRATOR);
            throw new \RuntimeException(Text::_('PLG_SYSTEM_OPEDITORIALFEED_SETUP_DENIED'));
        }
    }

    public function configureBoxes(AfterSaveEvent $event): void
    {
        $app = $this->getApplication();
        $item = $event->getItem();
        if (!$app->isClient('administrator') || $event->getContext() !== 'com_plugins.plugin'
            || ($item->type ?? '') !== 'plugin' || ($item->folder ?? '') !== 'system'
            || ($item->element ?? '') !== 'operaplus_editorialfeed') {
            return;
        }
        // The native plugin controller validates the session token and edit
        // permission. Scope changes additionally require global administration.
        $app->getLanguage()->load('plg_system_operaplus_editorialfeed', JPATH_ADMINISTRATOR);
        if (!$app->getIdentity()->authorise('core.admin')) {
            $app->enqueueMessage(Text::_('PLG_SYSTEM_OPEDITORIALFEED_SETUP_DENIED'), 'warning');
            return;
        }
        try {
            require_once JPATH_LIBRARIES . '/operaplus/src/EditorialBoxSetup.php';
            $id = max(0, (int) (new Registry((string) $item->params))->get('magazine_category', 0));
            if (!Setup::install($id, true)) {
                $app->enqueueMessage(Text::_('PLG_SYSTEM_OPEDITORIALFEED_SETUP_MISSING'), 'warning');
                return;
            }
            $app->enqueueMessage(Text::_($id ? 'PLG_SYSTEM_OPEDITORIALFEED_SETUP_OK' : 'PLG_SYSTEM_OPEDITORIALFEED_SETUP_AUTO_OK'), 'message');
        } catch (\Throwable $e) {
            Log::add('Opera+ Editorial Box configuration failed [OP-SETUP-02]. Check field configuration and database availability.', Log::ERROR, 'jerror');
            $app->enqueueMessage(Text::_('PLG_SYSTEM_OPEDITORIALFEED_SETUP_ERROR'), 'error');
        }
    }

    public function cleanFeed(): void
    {
        $app = $this->getApplication();
        if (!$app->isClient('site') || $app->getInput()->getCmd('option') !== 'com_content'
            || !PluginHelper::isEnabled('content', 'operaplus_editorialbox')) {
            return;
        }
        $doc = $app->getDocument();
        if (!$doc instanceof FeedDocument) {
            return;
        }
        require_once JPATH_LIBRARIES . '/operaplus/src/EditorialBoxRenderer.php';
        foreach ($doc->items as $item) {
            if (is_string($item->description ?? null) && str_contains($item->description, '{operabox:')) {
                $item->description = Renderer::stripReferences($item->description);
            }
        }
    }
}
