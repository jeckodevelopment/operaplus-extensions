<?php
namespace OperaPlus\Plugin\Fields\Atlas\Extension;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Form;
use Joomla\CMS\Language\Text;
use Joomla\Component\Fields\Administrator\Plugin\FieldsPlugin;
use Joomla\Event\SubscriberInterface;
use OperaPlus\Atlas\Index;

final class AtlasPlugin extends FieldsPlugin implements SubscriberInterface
{
    public function onCustomFieldsPrepareDom($field, \DOMElement $parent, Form $form)
    {
        $node = parent::onCustomFieldsPrepareDom($field, $parent, $form);
        if (!$node) { return null; }
        $node->setAttribute('type', 'list');
        $multiple = (bool) $field->fieldparams->get('multiple', 1);
        $node->setAttribute('multiple', $multiple ? 'true' : 'false');
        $node->setAttribute('layout', 'joomla.form.field.list-fancy-select');
        $node->setAttribute('filter', $multiple ? 'array' : 'string');
        $node->setAttribute('validate', 'options');

        // Enhance only the conventional editable article pair; all other fields retain
        // their native layout and the same server-side validation and persistence.
        $app = Factory::getApplication();
        if ($app->isClient('administrator') && $form->getName() === 'com_content.article'
            && (($field->name === 'atlas-entities' && $multiple)
                || ($field->name === 'atlas-primary' && !$multiple && !$field->required))) {
            $marker = $multiple ? 'op-atlas-associations' : 'op-atlas-primary';
            $node->setAttribute('class', trim($node->getAttribute('class') . ' ' . $marker));
            if ($app->getDocument()->getType() === 'html') {
                foreach (['SELECTED', 'PRIMARY', 'SET_PRIMARY', 'CLEAR_PRIMARY', 'REMOVE', 'HELP', 'UNAVAILABLE', 'LEGACY_PRIMARY'] as $key) {
                    Text::script('PLG_FIELDS_OPERAPLUSATLAS_EDITOR_' . $key);
                }
                $assets = $app->getDocument()->getWebAssetManager();
                $assets->registerAndUseScript(
                    'plg_fields_operaplusatlas.editor',
                    'plg_fields_operaplusatlas/editor.js',
                    ['version' => 'auto'],
                    ['defer' => true],
                    ['core', 'webcomponent.field-fancy-select']
                );
                $assets->registerAndUseStyle(
                    'plg_fields_operaplusatlas.editor',
                    'plg_fields_operaplusatlas/editor.css',
                    ['version' => 'auto']
                );
            }
        }
        if (!$field->required) {
            $option = $node->ownerDocument->createElement('option');
            $option->setAttribute('value', '');
            $option->appendChild($node->ownerDocument->createTextNode(\Joomla\CMS\Language\Text::_('JSELECT')));
            $node->appendChild($option);
        }
        $library = JPATH_LIBRARIES . '/operaplus/src/Index.php';
        $index = [];
        if (is_file($library)) {
            require_once $library;
            $index = Index::load(JPATH_CACHE . '/operaplus-atlas-v1.json');
        }
        $current = $field->rawvalue ?? $field->value ?? [];
        if (is_string($current)) {
            $decoded = json_decode($current, true);
            $current = is_array($decoded) ? $decoded : [$current];
        }
        // Preserve references unavailable during a temporary outage.
        foreach ((array) $current as $ref) {
            if (is_string($ref) && preg_match('/^(opera|composer|theatre|festival|production):[a-zA-Z0-9_-]{1,128}$/D', $ref) && !isset($index[$ref])) {
                $index[$ref] = ['title' => $ref, 'type' => 'unavailable', 'subtitle' => null];
            }
        }
        uasort($index, static fn ($a, $b) => strcasecmp($a['title'], $b['title']));
        foreach ($index as $ref => $entity) {
            $option = $node->ownerDocument->createElement('option');
            $option->setAttribute('value', $ref);
            $option->appendChild($node->ownerDocument->createTextNode($entity['title'] . ' — ' . $entity['type'] . ($entity['subtitle'] ? ' · ' . $entity['subtitle'] : '')));
            $node->appendChild($option);
        }
        return $node;
    }
}
