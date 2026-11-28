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
        if (!$app->isClient('site') || !isset($item->text) || !is_string($item->text)
            || !str_contains($item->text, '{operabox:')) {
            return;
        }
        require_once JPATH_LIBRARIES . '/operaplus/src/EditorialBoxRenderer.php';
        $render = static fn(string $id): string => '';
        if ($event->getContext() === 'com_content.article' && $app->getInput()->getCmd('view') === 'article'
            && !$event->getParams()->get('intro_only') && (int) ($item->id ?? 0) > 0
            && $app->getDocument()->getType() === 'html') {
            require_once JPATH_LIBRARIES . '/operaplus/src/EditorialBoxFields.php';
            $rows = Renderer::index(Fields::rows($item));
            $labels = [];
            foreach (Renderer::TYPES as $type) {
                $labels[$type] = Text::_('PLG_CONTENT_OPEBOX_' . strtoupper($type));
            }
            $render = static fn(string $id): string => isset($rows[$id]) ? Renderer::box($rows[$id], $labels) : '';
        }
        $item->text = Renderer::replace($item->text, $render);
    }
}
