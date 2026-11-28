<?php
declare(strict_types=1);

namespace OperaPlus\Plugin\System\EditorialFeed\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Document\FeedDocument;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Event\SubscriberInterface;
use OperaPlus\EditorialBox\Renderer;

final class EditorialFeedPlugin extends CMSPlugin implements SubscriberInterface
{
    public static function getSubscribedEvents(): array
    {
        return ['onAfterDispatch' => 'cleanFeed'];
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
