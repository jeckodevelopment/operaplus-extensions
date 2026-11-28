<?php
declare(strict_types=1);

namespace OperaPlus\EditorialBox;

defined('_JEXEC') or die;

use Joomla\Component\Fields\Administrator\Helper\FieldsHelper;

final class Fields
{
    public const NAME = 'operaplus-editorial-boxes';
    public const CONTEXT = 'com_content.article';
    public const KEYS = ['type','title','body','signature','id'];

    public static function schema(): array
    {
        $map = [];
        foreach (FieldsHelper::getFields(self::CONTEXT, null, false, null, true) as $field) {
            foreach (self::KEYS as $key) {
                if ($field->name === 'operaplus-box-' . $key && $field->only_use_in_subform) {
                    $map[$key] = 'field' . (int) $field->id;
                }
            }
        }
        return count($map) === count(self::KEYS) ? $map : [];
    }

    public static function rows(object $item): array
    {
        if (empty($item->id) || empty($item->catid)) {
            return [];
        }
        $map = self::schema();
        if (!$map) {
            return [];
        }
        foreach (FieldsHelper::getFields(self::CONTEXT, $item, false) as $field) {
            if ($field->name !== self::NAME || $field->type !== 'subform') {
                continue;
            }
            $value = $field->rawvalue ?? '';
            $rows = is_string($value) ? json_decode($value, true, 16) : $value;
            if (!is_array($rows)) {
                return [];
            }
            $out = [];
            foreach (array_slice($rows, 0, 20) as $row) {
                if (!is_array($row)) {
                    continue;
                }
                $mapped = [];
                foreach ($map as $key => $name) {
                    $mapped[$key] = $row[$name] ?? '';
                }
                $out[] = $mapped;
            }
            return $out;
        }
        return [];
    }
}
