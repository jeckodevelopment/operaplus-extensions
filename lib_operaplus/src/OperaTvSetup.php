<?php
declare(strict_types=1);

namespace OperaPlus\OperaTv;

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use Joomla\Registry\Registry;

final class Setup
{
    private static function configuredCategories(): array
    {
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $styles = $db->setQuery($db->getQuery(true)->select($db->quoteName('params'))
            ->from($db->quoteName('#__template_styles'))
            ->where($db->quoteName('template') . ' = ' . $db->quote('operaplus'))
            ->where($db->quoteName('client_id') . ' = 0'))->loadColumn();
        $ids = [];
        foreach ($styles as $params) {
            $styleParams = new Registry((string) $params);
            $id = (int) $styleParams->get('operaTvCategory', 0);
            if ($id > 0 && $styleParams->get('presentationMode', 'standard') === 'standard') $ids[$id] = $id;
        }
        if (!$ids) return [];
        $valid = $db->setQuery($db->getQuery(true)->select($db->quoteName('id'))
            ->from($db->quoteName('#__categories'))
            ->where($db->quoteName('extension') . ' = ' . $db->quote('com_content'))
            ->where($db->quoteName('published') . ' IN (0,1)')
            ->where($db->quoteName('id') . ' IN (' . implode(',', array_map('intval', array_values($ids))) . ')'))->loadColumn();
        return array_map('intval', $valid);
    }


    /**
     * Return a bounded diagnostic for administrator logs without exposing raw
     * database messages, server paths or arbitrary exception text.
     */
    public static function diagnosticSummary(\Throwable $error): string
    {
        if ($error instanceof \Error) {
            $message = $error->getMessage();

            if (preg_match('/^Call to undefined method ([\\\\A-Za-z0-9_]+)::([A-Za-z_][A-Za-z0-9_]*)\\(\\)$/', $message, $matches)) {
                return 'undefined method ' . $matches[1] . '::' . $matches[2];
            }

            if (preg_match('/^Class "([\\\\A-Za-z0-9_]+)" not found$/', $message, $matches)) {
                return 'missing class ' . $matches[1];
            }

            if (preg_match('/^Call to undefined function ([\\\\A-Za-z0-9_]+)$/', $message, $matches)) {
                return 'undefined function ' . $matches[1];
            }

            return 'PHP Error at ' . basename($error->getFile()) . ':' . $error->getLine();
        }

        if ($error instanceof \RuntimeException) {
            $safeMessages = [
                'Could not create Opera+ TV custom field group.' => 'custom-field-group-creation-failed',
                'Missing Opera+ TV field group ID.' => 'custom-field-group-id-missing',
                'Could not create Opera+ TV YouTube field.' => 'youtube-field-creation-failed',
                'Missing Opera+ TV field ID.' => 'youtube-field-id-missing',
                'Conflicting Opera+ TV custom field: opera-tv-youtube' => 'youtube-field-name-conflict',
            ];
            $message = $error->getMessage();

            if (isset($safeMessages[$message])) {
                return $safeMessages[$message];
            }

            if (preg_match('/^Opera\\+ TV category association verification failed for field [0-9]+\\.$/', $message)) {
                return 'category-association-verification-failed';
            }
        }

        return 'exception type ' . get_class($error);
    }

    public static function install(): bool
    {
        $categories = self::configuredCategories();
        if (!$categories) return false;
        $app = Factory::getApplication();
        $db = Factory::getContainer()->get(DatabaseInterface::class);
        $factory = $app->bootComponent('com_fields')->getMVCFactory();
        $context = 'com_content.article';
        $groupTitle = 'Opera+ TV';
        $group = (int) $db->setQuery($db->getQuery(true)->select($db->quoteName('id'))
            ->from($db->quoteName('#__fields_groups'))
            ->where($db->quoteName('context') . ' = ' . $db->quote($context))
            ->where($db->quoteName('title') . ' = ' . $db->quote($groupTitle)))->loadResult();
        if (!$group) {
            $model = $factory->createModel('Group', 'Administrator', ['ignore_request' => true]);
            $table = $model->getTable();
            $groupData = ['id'=>0,'context'=>$context,'title'=>$groupTitle,'state'=>1,'access'=>1,'language'=>'*','description'=>'','params'=>[]];
            if (!$table->bind($groupData) || !$table->check() || !$table->store()) {
                throw new \RuntimeException('Could not create Opera+ TV custom field group.');
            }
            $group = (int) $table->id;
        }
        if (!$group) throw new \RuntimeException('Missing Opera+ TV field group ID.');

        $name = 'opera-tv-youtube';
        $existing = $db->setQuery($db->getQuery(true)->select($db->quoteName(['id','context','type','group_id']))
            ->from($db->quoteName('#__fields'))->where($db->quoteName('name') . ' = ' . $db->quote($name)))->loadObject();
        if ($existing) {
            if ($existing->context !== $context || $existing->type !== 'url') {
                throw new \RuntimeException('Conflicting Opera+ TV custom field: ' . $name);
            }
            $fieldId = (int) $existing->id;

            // Recover a field left behind by a partial install: keep its ID,
            // values and ACL, while restoring the Opera+ TV group.
            if ((int) $existing->group_id !== $group) {
                $db->setQuery($db->getQuery(true)->update($db->quoteName('#__fields'))
                    ->set($db->quoteName('group_id') . ' = ' . $group)
                    ->where($db->quoteName('id') . ' = ' . $fieldId))->execute();
            }
        } else {
            $model = $factory->createModel('Field', 'Administrator', ['ignore_request' => true]);
            $data = ['id'=>0,'context'=>$context,'group_id'=>$group,'name'=>$name,'title'=>'Video YouTube','label'=>'Video YouTube',
                'type'=>'url','state'=>1,'access'=>1,'language'=>'*','required'=>0,'default_value'=>'','description'=>'',
                'only_use_in_subform'=>0,'params'=>['display'=>0,'searchindex'=>0,'show_on'=>2],'fieldparams'=>[]];
            $table = $model->getTable();
            if (!$table->bind($data) || !$table->check() || !$table->store()) {
                throw new \RuntimeException('Could not create Opera+ TV YouTube field.');
            }
            $fieldId = (int) $table->id;
            if (!$fieldId) throw new \RuntimeException('Missing Opera+ TV field ID.');
        }

        // Restrict only this field to selected TV categories; keep its values and ACL.
        $db->transactionStart();
        try {
            $db->setQuery($db->getQuery(true)->delete($db->quoteName('#__fields_categories'))
                ->where($db->quoteName('field_id') . ' = ' . $fieldId))->execute();
            foreach ($categories as $categoryId) {
                $query = $db->getQuery(true)->insert($db->quoteName('#__fields_categories'))
                    ->columns([$db->quoteName('field_id'), $db->quoteName('category_id')])
                    ->values($fieldId . ', ' . (int) $categoryId);
                $db->setQuery($query)->execute();
            }

            $assigned = $db->setQuery($db->getQuery(true)->select($db->quoteName('category_id'))
                ->from($db->quoteName('#__fields_categories'))
                ->where($db->quoteName('field_id') . ' = ' . $fieldId)
                ->order($db->quoteName('category_id')))->loadColumn();
            $expected = $categories;
            sort($expected);
            $assigned = array_map('intval', $assigned);
            sort($assigned);
            if ($assigned !== $expected) {
                throw new \RuntimeException('Opera+ TV category association verification failed for field ' . $fieldId . '.');
            }

            $db->transactionCommit();
        } catch (\Throwable $error) {
            $db->transactionRollback();
            throw $error;
        }
        \Joomla\Component\Fields\Administrator\Helper\FieldsHelper::clearFieldsCache();
        return true;
    }
}
