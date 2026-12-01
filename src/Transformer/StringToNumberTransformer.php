<?php

declare(strict_types=1);

namespace AutoMapper\Transformer;

use AutoMapper\Generator\UniqueVariableScope;
use AutoMapper\Metadata\PropertyMetadata;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Name;

/**
 * Transform a numeric string (or an integer) to a `BcMath\Number` or `GMP` object.
 *
 * @internal
 */
final readonly class StringToNumberTransformer implements TransformerInterface, CheckTypeInterface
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
        /* new \BcMath\Number($input) */
        return [new Expr\New_(new Name\FullyQualified($this->className), [new Arg($input)]), []];
    }

    public function getCheckExpression(Expr $input, Expr $target, PropertyMetadata $propertyMapping, UniqueVariableScope $uniqueVariableScope, Expr $source): Expr
    {
        /* is_string($input) || is_int($input) */
        return new Expr\BinaryOp\BooleanOr(
            new Expr\FuncCall(new Name('is_string'), [new Arg($input)]),
            new Expr\FuncCall(new Name('is_int'), [new Arg($input)]),
        );
    }
}
