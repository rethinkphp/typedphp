<?php

declare(strict_types=1);

namespace rethink\typedphp\constraints;

use JsonSchema\Constraints\TypeCheck\LooseTypeCheck;
use JsonSchema\Constraints\UndefinedConstraint;
use JsonSchema\Entity\JsonPointer;

/**
 * 判别式联合只校验数据命中的分支，不把其他分支的报错一并抛出。
 */
class DiscriminatedUnionConstraint extends UndefinedConstraint
{
    protected function validateOfProperties(&$value, $schema, JsonPointer $path, $i = '')
    {
        $union = isset($schema->oneOf) ? $this->discriminatedUnion($schema->oneOf) : null;

        if ($union === null || ! LooseTypeCheck::isObject($value)) {
            parent::validateOfProperties($value, $schema, $path, $i);

            return;
        }

        $field = $union['field'];
        $branches = $union['branches'];

        $schema = clone $schema;
        unset($schema->oneOf);
        parent::validateOfProperties($value, $schema, $path, $i);

        if (! LooseTypeCheck::propertyExists($value, $field)) {
            $this->addError($path, sprintf(
                'The property %s is required, expected one of: %s',
                $field,
                implode(', ', array_keys($branches))
            ), 'oneOf');

            return;
        }

        $actual = LooseTypeCheck::propertyGet($value, $field);

        if (! is_string($actual) || ! isset($branches[$actual])) {
            $this->addError(
                $path->withPropertyPaths(array_merge($path->getPropertyPaths(), [$field])),
                sprintf('Does not have a value in the enumeration %s', json_encode(array_keys($branches))),
                'oneOf'
            );

            return;
        }

        $this->checkUndefined($value, $branches[$actual], $path, $i);
    }

    /**
     * 找出判别字段：每个分支都是对象，且存在一个字段在每个分支中都必须出现、取值是单值 enum，
     * 取值与分支一一对应。字段名不固定。
     */
    protected function discriminatedUnion($oneOf)
    {
        if (! is_array($oneOf) || count($oneOf) < 2) {
            return null;
        }

        $branches = [];
        $common = null;

        foreach ($oneOf as $branch) {
            $branch = $this->factory->getSchemaStorage()->resolveRefSchema($branch);

            if (! is_object($branch) || ($branch->type ?? null) !== 'object' || ! isset($branch->properties)) {
                return null;
            }

            $branches[] = $branch;
            $fields = array_keys((array)$branch->properties);
            $common = $common === null ? $fields : array_intersect($common, $fields);
        }

        foreach ($common as $field) {
            $byValue = [];

            foreach ($branches as $branch) {
                $properties = (array)$branch->properties;
                $enum = ((array)($properties[$field] ?? []))['enum'] ?? null;
                $required = in_array($field, (array)($branch->required ?? []), true);

                if (! $required || ! is_array($enum) || count($enum) !== 1 || ! is_string($enum[0])) {
                    continue 2;
                }

                $byValue[$enum[0]] = $branch;
            }

            if (count($byValue) === count($branches)) {
                return ['field' => (string)$field, 'branches' => $byValue];
            }
        }

        return null;
    }
}
