<?php

namespace rethink\typedphp;

use JsonSchema\Constraints\Constraint;
use JsonSchema\Constraints\Factory;
use JsonSchema\Validator;
use rethink\typedphp\constraints\DiscriminatedUnionConstraint;

/**
 * Class TypeValidator
 *
 * @package rethink\typedphp
 */
class TypeValidator
{
    protected $errors = [];

    public function validate($data, $definition, $flags = Constraint::CHECK_MODE_TYPE_CAST)
    {
        $this->errors = [];

        $factory = new Factory();
        $factory->setConstraintClass('undefined', DiscriminatedUnionConstraint::class);

        $validator = new Validator($factory);
        $validator->validate($data, $definition, $flags);

        foreach ($validator->getErrors() as $error) {
            $this->errors[] = $this->formatError($error);
        }

        return $this->errors === [];
    }

    protected function formatError(array $error)
    {
        if (empty($error['property'])) {
            return $error['message'];
        } else {
            return "The data of \"{$error['property']}\" is invalid, " . lcfirst($error['message']);
        }
    }

    public function getErrors()
    {
        return $this->errors;
    }
}
