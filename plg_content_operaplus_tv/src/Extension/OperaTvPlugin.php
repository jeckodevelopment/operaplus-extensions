<?php
declare(strict_types=1);
namespace OperaPlus\Plugin\Content\OperaTv\Extension;
defined('_JEXEC') or die;
use Joomla\CMS\Event\Content\ContentPrepareEvent;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\SubscriberInterface;
use Joomla\Component\Fields\Administrator\Helper\FieldsHelper;

final class OperaTvPlugin extends CMSPlugin implements SubscriberInterface
{
    protected $autoloadLanguage = true;
    private const MARKER = '{operaplus-tv-video}';

    public static function getSubscribedEvents(): array { return ['onContentPrepare' => 'prepare']; }

    public function prepare(ContentPrepareEvent $event): void
    {
        $item = $event->getItem();
        if (!isset($item->text) || !is_string($item->text) || !str_contains($item->text, self::MARKER)) return;
        $app = $this->getApplication();
        $fullArticle = $app->isClient('site') && $event->getContext() === 'com_content.article'
            && $app->getInput()->getCmd('option') === 'com_content' && $app->getInput()->getCmd('view') === 'article'
            && $event->getParams()->get('access-view', false) && !$event->getParams()->get('intro_only')
            && (int) ($item->id ?? 0) > 0 && $app->getDocument()->getType() === 'html';
        $styleParams = $app->getTemplate(true)->params;
        $categoryId = (int) $styleParams->get('operaTvCategory', 0);
        if (!$fullArticle || $styleParams->get('presentationMode', 'standard') !== 'standard'
            || $categoryId < 1 || (int) ($item->catid ?? 0) !== $categoryId) {
            $item->text = str_replace(self::MARKER, '', $item->text);
            if (isset($item->introtext) && is_string($item->introtext)) $item->introtext = str_replace(self::MARKER, '', $item->introtext);
            return;
        }
        $videoId = '';
        foreach (FieldsHelper::getFields('com_content.article', $item, false) as $field) {
            if (($field->name ?? '') === 'opera-tv-youtube') { $videoId = self::videoId((string) ($field->value ?? '')); break; }
        }
        $player = '';
        if ($videoId !== '') {
            $title = htmlspecialchars((string) ($item->title ?? 'Opera+ TV'), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
            $player = '<div class="op-tv-player"><iframe src="https://www.youtube-nocookie.com/embed/' . $videoId
                . '" title="' . $title . '" loading="lazy" referrerpolicy="strict-origin-when-cross-origin"'
                . ' allow="accelerometer; encrypted-media; gyroscope; picture-in-picture; web-share" allowfullscreen></iframe></div>';
        }
        $original = $item->text;
        $position = strpos($original, self::MARKER);
        if ($position !== false) {
            $item->text = substr($original, 0, $position) . $player
                . str_replace(self::MARKER, '', substr($original, $position + strlen(self::MARKER)));
        }
        if (isset($item->introtext) && is_string($item->introtext)) $item->introtext = str_replace(self::MARKER, '', $item->introtext);
    }

    private static function videoId(string $url): string
    {
        $parts = parse_url(trim($url));
        if (!is_array($parts) || strtolower((string) ($parts['scheme'] ?? '')) !== 'https' || isset($parts['user']) || isset($parts['pass'])) return '';
        $host = strtolower((string) ($parts['host'] ?? ''));
        $path = trim((string) ($parts['path'] ?? ''), '/');
        $id = '';
        if ($host === 'youtu.be') $id = explode('/', $path, 2)[0] ?? '';
        elseif (in_array($host, ['youtube.com','www.youtube.com','m.youtube.com'], true)) {
            if ($path === 'watch') { parse_str((string) ($parts['query'] ?? ''), $query); $id = (string) ($query['v'] ?? ''); }
            elseif (preg_match('~^(?:embed|shorts|live)/([A-Za-z0-9_-]{11})$~', $path, $match)) $id = $match[1];
        }
        return preg_match('/^[A-Za-z0-9_-]{11}$/', $id) ? $id : '';
    }
}
