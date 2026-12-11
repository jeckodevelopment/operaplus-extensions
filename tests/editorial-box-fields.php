<?php
declare(strict_types=1);

namespace Joomla\Component\Fields\Administrator\Helper {
    final class FieldsHelper {
        public static array $schema = [], $rows = [];
        public static function getFields($context, $item, ...$args): array {
            return $item === null ? self::$schema : self::$rows;
        }
    }
}
namespace {
    define('_JEXEC', 1);
    require __DIR__ . '/../lib_operaplus/src/EditorialBoxFields.php';
    use Joomla\Component\Fields\Administrator\Helper\FieldsHelper;
    use OperaPlus\EditorialBox\Fields;
    function check(bool $ok): void {
        if (!$ok) throw new \RuntimeException('Editorial field boundary assertion failed');
    }
    $types = ['type'=>'list','title'=>'text','body'=>'editor','signature'=>'text','id'=>'text'];
    $id = 0;
    $raw = [];
    foreach ($types as $key => $type) {
        ++$id;
        FieldsHelper::$schema[] = (object) ['id'=>$id,'name'=>'operaplus-box-'.$key,'type'=>$type,'only_use_in_subform'=>1,'access'=>1];
        $raw['field'.$id] = $key;
    }
    FieldsHelper::$rows = [(object) ['name'=>Fields::NAME,'type'=>'subform','access'=>1,'rawvalue'=>json_encode([$raw])]];
    $item = (object) ['id'=>10,'catid'=>2];
    check(Fields::rows($item,[1]) === [array_combine(array_keys($types),array_keys($types))]);
    FieldsHelper::$rows[0]->access = 3;
    check(Fields::rows($item,[1]) === []);
    FieldsHelper::$rows[0]->access = 1;
    FieldsHelper::$schema[2]->access = 3;
    check(Fields::rows($item,[1]) === []);
    check(count(Fields::rows($item,[1,3])) === 1);
    FieldsHelper::$schema[2]->access = 1;
    FieldsHelper::$schema[2]->type = 'text';
    check(Fields::rows($item,[1]) === []);
    FieldsHelper::$schema[2]->type = 'editor';
    FieldsHelper::$schema[] = clone FieldsHelper::$schema[2];
    check(Fields::rows($item,[1]) === []);
    echo "Editorial field schema and access boundaries passed.\n";
}
