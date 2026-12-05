<?php
declare(strict_types=1);

namespace OperaPlus\EditorialBox;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Registry\Registry;
use Joomla\Component\Fields\Administrator\Helper\FieldsHelper;

final class Setup
{
    public static function configuredCategory(): int
    {
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $params = $db->setQuery($db->getQuery(true)->select($db->quoteName('params'))
            ->from($db->quoteName('#__extensions'))
            ->where($db->quoteName('type') . ' = ' . $db->quote('plugin'))
            ->where($db->quoteName('folder') . ' = ' . $db->quote('system'))
            ->where($db->quoteName('element') . ' = ' . $db->quote('operaplus_editorialfeed')))->loadResult();
        return max(0, (int) (new Registry((string) $params))->get('magazine_category', 0));
    }

    // Explicit administrative saves may change scope; package upgrades never
    // silently replace an existing native category assignment.
    public static function install(?int $rootId = null, bool $syncScope = false): bool
    {
        $app = Factory::getApplication();
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $factory = $app->bootComponent('com_fields')->getMVCFactory();
        $context = 'com_content.article';
        $rootId ??= self::configuredCategory();
        $query = $db->getQuery(true)->select($db->quoteName(['id','lft','rgt']))
            ->from($db->quoteName('#__categories'))
            ->where($db->quoteName('extension') . ' = ' . $db->quote('com_content'))
            ->where($db->quoteName('published') . ' IN (0, 1)')
            ->where($rootId > 0 ? $db->quoteName('id') . ' = ' . $rootId
                : $db->quoteName('alias') . ' = ' . $db->quote('magazine'));
        $root = $db->setQuery($query)->loadObjectList();
        // Never assign the field to all categories when the Magazine is absent.
        if (count($root) !== 1) {
            return false;
        }
        $cats = $db->setQuery($db->getQuery(true)->select($db->quoteName('id'))
            ->from($db->quoteName('#__categories'))
            ->where($db->quoteName('extension') . ' = ' . $db->quote('com_content'))
            ->where($db->quoteName('published') . ' IN (0, 1)')
            ->where($db->quoteName('lft') . ' >= ' . (int) $root[0]->lft)
            ->where($db->quoteName('rgt') . ' <= ' . (int) $root[0]->rgt))->loadColumn();
        if (!$cats) {
            return false;
        }
        $groupTitle = 'Box editoriali';
        $group = (int) $db->setQuery($db->getQuery(true)->select($db->quoteName('id'))
            ->from($db->quoteName('#__fields_groups'))->where($db->quoteName('context') . ' = ' . $db->quote($context))
            ->where($db->quoteName('title') . ' = ' . $db->quote($groupTitle)))->loadResult();
        if (!$group) {
            $model = $factory->createModel('Group', 'Administrator', ['ignore_request'=>true]);
            if (!$model->save(['id'=>0,'context'=>$context,'title'=>$groupTitle,'state'=>1,'access'=>1,'language'=>'*','description'=>'','params'=>[]])) {
                throw new \RuntimeException('Could not create editorial box field group.');
            }
            $group = (int) $model->getState('group.id');
        }
        if (!$group) {
            throw new \RuntimeException('Missing editorial box field group ID.');
        }
        // Existing definitions retain their permissions, values and assignments.
        $ensure = static function (string $name, string $title, string $type, array $params, bool $required, bool $child) use ($db,$factory,$context,$group,$cats): int {
            $row = $db->setQuery($db->getQuery(true)->select($db->quoteName(['id','context','type','group_id','only_use_in_subform']))
                ->from($db->quoteName('#__fields'))->where($db->quoteName('name') . ' = ' . $db->quote($name)))->loadObject();
            if ($row) {
                if ($row->context !== $context || $row->type !== $type || (int) $row->group_id !== $group || (bool) $row->only_use_in_subform !== $child) {
                    throw new \RuntimeException('Conflicting editorial box custom field: ' . $name);
                }
                return (int) $row->id;
            }
            $model = $factory->createModel('Field', 'Administrator', ['ignore_request'=>true]);
            $data = ['id'=>0,'context'=>$context,'group_id'=>$group,'name'=>$name,'title'=>$title,'label'=>$title,
                'type'=>$type,'state'=>1,'access'=>1,'language'=>'*','required'=>(int) $required,'default_value'=>'',
                'description'=>'','only_use_in_subform'=>(int) $child,'assigned_cat_ids'=>$child?[-1]:$cats,
                'params'=>['display'=>0,'searchindex'=>0,'show_on'=>2,'form_layout'=>$child?'':'joomla.form.field.subform.repeatable'],
                'fieldparams'=>$params];
            if (!$model->save($data)) {
                throw new \RuntimeException('Could not create editorial box field: ' . $name);
            }
            $id = (int) $model->getState('field.id');
            if (!$id) {
                throw new \RuntimeException('Missing editorial box field ID.');
            }
            return $id;
        };
        $options = [];
        foreach (['detail'=>'Approfondimento','opinion'=>'Opinione','note'=>'Nota della redazione','context'=>'Contesto'] as $value=>$name) {
            $options[] = ['name'=>$name,'value'=>$value];
        }
        // Use the native media picker; hide other installed editor buttons.
        $hiddenButtons = $db->setQuery($db->getQuery(true)->select($db->quoteName('element'))
            ->from($db->quoteName('#__extensions'))
            ->where($db->quoteName('type') . ' = ' . $db->quote('plugin'))
            ->where($db->quoteName('folder') . ' = ' . $db->quote('editors-xtd'))
            ->where($db->quoteName('element') . ' <> ' . $db->quote('image')))->loadColumn();
        $mediaParams = ['buttons'=>1,'hide'=>array_values($hiddenButtons)];
        $children = [
            'type'=>['Tipologia','list',['multiple'=>0,'options'=>$options],true],
            'title'=>['Titolo','text',[],true],
            'body'=>['Testo','editor',$mediaParams,true],
            'signature'=>['Firma','text',[],false],
            'id'=>['Identificativo automatico','text',[],false],
        ];
        $subfields = [];
        foreach ($children as $key=>[$label,$type,$params,$required]) {
            $subfields[] = ['customfield'=>$ensure('operaplus-box-' . $key,$label,$type,$params,$required,true),'render_values'=>0];
        }
        $parent = $ensure('operaplus-editorial-boxes','Box editoriali','subform',['repeat'=>1,'max_rows'=>20,'options'=>$subfields],false,false);
        // Migrate only the original disabled-button setting, preserving IDs,
        // values, ACL, filters and every unrelated field parameter.
        $bodyId = (int) $subfields[2]['customfield'];
        $stored = $db->setQuery($db->getQuery(true)->select($db->quoteName('fieldparams'))
            ->from($db->quoteName('#__fields'))->where($db->quoteName('id') . ' = ' . $bodyId))->loadResult();
        $bodyParams = new Registry((string) $stored);
        if (in_array($bodyParams->get('buttons'), [0, '0', false], true)) {
            $bodyParams->set('buttons', 1);
            $bodyParams->set('hide', array_values(array_unique(array_merge(
                (array) $bodyParams->get('hide', []), $hiddenButtons
            ))));
            $db->setQuery($db->getQuery(true)->update($db->quoteName('#__fields'))
                ->set($db->quoteName('fieldparams') . ' = ' . $db->quote($bodyParams->toString()))
                ->where($db->quoteName('id') . ' = ' . $bodyId))->execute();
            FieldsHelper::clearFieldsCache();
        }
        if ($syncScope && $rootId > 0) {
            // Change only the native category association table. Do not re-save
            // field definitions, reset ACL, or touch #__fields_values.
            $db->transactionStart();
            try {
                $db->setQuery($db->getQuery(true)->delete($db->quoteName('#__fields_categories'))
                    ->where($db->quoteName('field_id') . ' = ' . $parent))->execute();
                foreach ($cats as $cat) {
                    $association = (object) ['field_id'=>$parent, 'category_id'=>(int) $cat];
                    $db->insertObject('#__fields_categories', $association);
                }
                $db->transactionCommit();
            } catch (\Throwable $e) {
                $db->transactionRollback();
                throw $e;
            }
            FieldsHelper::clearFieldsCache();
        }
        return true;
    }
}
