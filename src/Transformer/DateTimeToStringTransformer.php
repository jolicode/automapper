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
 * Transform a \DateTimeInterface object to a string.
 *
 * @author Joel Wurtz <jwurtz@jolicode.com>
 *
 * @internal
 */
final class DateTimeToStringTransformer implements TransformerInterface, CheckTypeInterface
{
    public function __construct(
        private readonly string $format = \DateTimeInterface::RFC3339,
    ) {
    }

    public function transform(Expr $input, Expr $target, PropertyMetadata $propertyMapping, UniqueVariableScope $uniqueVariableScope, Expr $source, ?Expr $existingValue = null): array
    {
        /*
         * Format the date time object to a string.
         *
         * (isset($context[MapperContext::DATETIME_FORCE_TIMEZONE]) ? MapperContext::withForcedTimezone($input, $context) : $input)
         *     ->format($context[MapperContext::DATETIME_FORMAT] ?? \DateTimeInterface::RFC3339);
         */
        $dateTime = new Expr\Ternary(
            new Expr\Isset_([new Expr\ArrayDimFetch(new Expr\Variable('context'), new Scalar\String_(MapperContext::DATETIME_FORCE_TIMEZONE))]),
            new Expr\StaticCall(new FullyQualified(MapperContext::class), 'withForcedTimezone', [new Arg($input), new Arg(new Expr\Variable('context'))]),
            $input,
        );

        return [new Expr\MethodCall($dateTime, 'format', [
            new Arg(
                new Expr\BinaryOp\Coalesce(
                    new Expr\ArrayDimFetch(new Expr\Variable('context'), new Scalar\String_(MapperContext::DATETIME_FORMAT)),
                    new Scalar\String_($this->format),
                )
            ),
        ]), []];
    }

    public function getCheckExpression(Expr $input, Expr $target, PropertyMetadata $propertyMapping, UniqueVariableScope $uniqueVariableScope, Expr $source): Expr
    {
        return new Expr\Instanceof_($input, new FullyQualified(\DateTimeInterface::class));
    }
}
