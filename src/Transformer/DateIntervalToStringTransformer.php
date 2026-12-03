<?php

declare(strict_types=1);

namespace AutoMapper\Transformer;

use AutoMapper\Generator\UniqueVariableScope;
use AutoMapper\MapperContext;
use AutoMapper\Metadata\PropertyMetadata;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Name\FullyQualified;
use PhpParser\Node\Scalar;

/**
 * Transform a \DateInterval object to a string.
 *
 * @internal
 */
final readonly class DateIntervalToStringTransformer implements TransformerInterface, CheckTypeInterface
{
    /**
     * The ISO 8601 duration, as formatted by the Symfony serializer and JsonStreamer.
     */
    public const string DEFAULT_FORMAT = '%rP%yY%mM%dDT%hH%iM%sS';

    public function transform(Expr $input, Expr $target, PropertyMetadata $propertyMapping, UniqueVariableScope $uniqueVariableScope, Expr $source, ?Expr $existingValue = null): array
    {
        /* $input->format($context[MapperContext::DATEINTERVAL_FORMAT] ?? '%rP%yY%mM%dDT%hH%iM%sS'); */
        return [new Expr\MethodCall($input, 'format', [
            new Arg(
                new Expr\BinaryOp\Coalesce(
                    new Expr\ArrayDimFetch(new Expr\Variable('context'), new Scalar\String_(MapperContext::DATEINTERVAL_FORMAT)),
                    new Scalar\String_(self::DEFAULT_FORMAT),
                )
            ),
        ]), []];
    }

    public function getCheckExpression(Expr $input, Expr $target, PropertyMetadata $propertyMapping, UniqueVariableScope $uniqueVariableScope, Expr $source): Expr
    {
        return new Expr\Instanceof_($input, new FullyQualified(\DateInterval::class));
    }
}
