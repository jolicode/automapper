<?php

declare(strict_types=1);

namespace AutoMapper\Transformer;

use AutoMapper\Generator\UniqueVariableScope;
use AutoMapper\Metadata\PropertyMetadata;
use PhpParser\Node\Expr;
use PhpParser\Node\Name;

/**
 * Transform a `BcMath\Number` or `GMP` object to its numeric string.
 *
 * @internal
 */
final readonly class NumberToStringTransformer implements TransformerInterface, CheckTypeInterface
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
        /* (string) $input */
        return [new Expr\Cast\String_($input), []];
    }

    public function getCheckExpression(Expr $input, Expr $target, PropertyMetadata $propertyMapping, UniqueVariableScope $uniqueVariableScope, Expr $source): Expr
    {
        /* $input instanceof \BcMath\Number */
        return new Expr\Instanceof_($input, new Name\FullyQualified($this->className));
    }
}
