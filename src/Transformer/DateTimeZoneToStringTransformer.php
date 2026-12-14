<?php

declare(strict_types=1);

namespace AutoMapper\Transformer;

use AutoMapper\Generator\UniqueVariableScope;
use AutoMapper\Metadata\PropertyMetadata;
use PhpParser\Node\Expr;
use PhpParser\Node\Name\FullyQualified;

/**
 * Transform a \DateTimeZone object to its name.
 *
 * @internal
 */
final readonly class DateTimeZoneToStringTransformer implements TransformerInterface, CheckTypeInterface
{
    public function transform(Expr $input, Expr $target, PropertyMetadata $propertyMapping, UniqueVariableScope $uniqueVariableScope, Expr $source, ?Expr $existingValue = null): array
    {
        /* $input->getName() */
        return [new Expr\MethodCall($input, 'getName'), []];
    }

    public function getCheckExpression(Expr $input, Expr $target, PropertyMetadata $propertyMapping, UniqueVariableScope $uniqueVariableScope, Expr $source): Expr
    {
        return new Expr\Instanceof_($input, new FullyQualified(\DateTimeZone::class));
    }
}
