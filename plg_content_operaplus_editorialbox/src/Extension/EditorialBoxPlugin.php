<?php
declare(strict_types=1);

namespace OperaPlus\Plugin\Content\EditorialBox\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Event\Content\ContentPrepareEvent;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\SubscriberInterface;
use OperaPlus\EditorialBox\Fields;
use OperaPlus\EditorialBox\Renderer;

final class EditorialBoxPlugin extends CMSPlugin implements SubscriberInterface
{
    protected $autoloadLanguage = true;

    public static function getSubscribedEvents(): array
    {
        return ['onContentPrepare' => 'prepare'];
    }

    public function prepare(ContentPrepareEvent $event): void
    {
        $app = $this->getApplication();
        $item = $event->getItem();
        $context = $event->getContext();
        if ((!$app->isClient('site') && $context !== 'com_finder.indexer') || !isset($item->text) || !is_string($item->text)
            || !str_contains($item->text, '{operabox:')) {
            return;
        }
        require_once JPATH_LIBRARIES . '/operaplus/src/EditorialBoxRenderer.php';
        $render = static fn(string $id): string => '';
        $fullArticle = $app->isClient('site') && $context === 'com_content.article'
            && $app->getInput()->getCmd('option') === 'com_content'
            && $app->getInput()->getCmd('view') === 'article'
            && $event->getParams()->get('access-view', false)
            && !$event->getParams()->get('intro_only') && (int) ($item->id ?? 0) > 0
            && $app->getDocument()->getType() === 'html';
        if ($fullArticle) {
            require_once JPATH_LIBRARIES . '/operaplus/src/EditorialBoxFields.php';
            $levels = array_map('intval', $app->getIdentity()->getAuthorisedViewLevels());
            $rows = Renderer::index(Fields::rows($item, $levels));
            $labels = [];
            foreach (Renderer::TYPES as $type) {
                $labels[$type] = Text::_('PLG_CONTENT_OPEBOX_' . strtoupper($type));
            }
            $render = static fn(string $id): string => isset($rows[$id]) ? Renderer::box($rows[$id], $labels) : '';
        }
        $item->text = $fullArticle ? Renderer::replace($item->text, $render) : Renderer::stripReferences($item->text);
        if (isset($item->introtext) && is_string($item->introtext)) {
            $item->introtext = Renderer::stripReferences($item->introtext);
        }
    }
}
