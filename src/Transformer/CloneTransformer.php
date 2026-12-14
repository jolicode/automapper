<?php

declare(strict_types=1);

namespace AutoMapper\Transformer;

use AutoMapper\Generator\UniqueVariableScope;
use AutoMapper\Metadata\PropertyMetadata;
use PhpParser\Node\Expr;
use PhpParser\Node\Name\FullyQualified;

/**
 * Clone a mutable value object, so the target does not share the source instance.
 *
 * @internal
 */
final readonly class CloneTransformer implements TransformerInterface, CheckTypeInterface
{
    /**
     * @param class-string $className
     */
    public function __construct(
        private string $className,
    ) {
    }

    public function transform(Expr $input, Expr $target, PropertyMetadata $propertyMapping, UniqueVariableScope $uniqueVariableScope, Expr $source, ?Expr $existingValue = null): array
    {
        /* clone $input */
        return [new Expr\Clone_($input), []];
    }

    public function getCheckExpression(Expr $input, Expr $target, PropertyMetadata $propertyMapping, UniqueVariableScope $uniqueVariableScope, Expr $source): Expr
    {
        return new Expr\Instanceof_($input, new FullyQualified($this->className));
    }
}
