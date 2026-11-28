<?php
declare(strict_types=1);

namespace OperaPlus\Plugin\EditorsXtd\EditorialBox\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Editor\Button\Button;
use Joomla\CMS\Event\Editor\EditorButtonsSetupEvent;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\Event\SubscriberInterface;
use OperaPlus\EditorialBox\Fields;

final class EditorialBoxPlugin extends CMSPlugin implements SubscriberInterface
{
    protected $autoloadLanguage = true;

    public static function getSubscribedEvents(): array
    {
        return ['onEditorButtonsSetup' => 'setupButtons'];
    }

    public function setupButtons(EditorButtonsSetupEvent $event): void
    {
        $app = $this->getApplication();
        $input = $app->getInput();
        $user = $app->getIdentity();
        if (!$app->isClient('administrator') || $user->guest || !$user->authorise('core.manage', 'com_content')
            || $input->getCmd('option') !== 'com_content' || $input->getCmd('view') !== 'article'
            || $input->getCmd('layout') !== 'edit' || in_array($this->_name, $event->getDisabledButtons(), true)) {
            return;
        }
        require_once JPATH_LIBRARIES . '/operaplus/src/EditorialBoxFields.php';
        $map = Fields::schema();
        if (!$map) {
            return;
        }
        $wa = $app->getDocument()->getWebAssetManager();
        $asset = 'editor-button.' . $this->_name;
        if (!$wa->assetExists('script', $asset)) {
            $wa->registerScript($asset, 'plg_editors-xtd_operaplus_editorialbox/box.js', [], ['type'=>'module'], ['editors']);
        }
        $wa->useScript($asset);
        $labels = [];
        foreach (['button','select','empty','insert','cancel','duplicate','missing','detail','opinion','note','context'] as $key) {
            $labels[$key] = Text::_('PLG_OPEBOX_' . strtoupper($key));
        }
        $app->getDocument()->addScriptOptions('operaplus.editorialBox', ['labels'=>$labels, 'map'=>$map, 'field'=>Fields::NAME]);
        $event->getButtonsRegistry()->add(new Button($this->_name, [
            'action'=>'operaplus-insert-editorial-box', 'text'=>$labels['button'], 'icon'=>'file-alt',
            'name'=>$this->_type . '_' . $this->_name,
        ], ['labels'=>$labels, 'map'=>$map, 'field'=>Fields::NAME]));
    }
}
