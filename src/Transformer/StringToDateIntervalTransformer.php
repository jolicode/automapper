<?php

declare(strict_types=1);

namespace AutoMapper\Transformer;

use AutoMapper\Exception\InvalidArgumentException;
use AutoMapper\Generator\UniqueVariableScope;
use AutoMapper\Metadata\PropertyMetadata;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Name;

/**
 * Transform an ISO 8601 duration string, optionally signed, to a \DateInterval object.
 *
 * @internal
 */
final readonly class StringToDateIntervalTransformer implements TransformerInterface, CheckTypeInterface
{
    public function transform(Expr $input, Expr $target, PropertyMetadata $propertyMapping, UniqueVariableScope $uniqueVariableScope, Expr $source, ?Expr $existingValue = null): array
    {
        /* \AutoMapper\Transformer\StringToDateIntervalTransformer::createDateInterval($input) */
        return [new Expr\StaticCall(new Name\FullyQualified(self::class), 'createDateInterval', [new Arg($input)]), []];
    }

    /**
     * Called by the generated mappers.
     */
    public static function createDateInterval(mixed $value): \DateInterval
    {
        if (!\is_string($value)) {
            throw new InvalidArgumentException(\sprintf('Cannot create a "DateInterval" from a value of type "%s", an ISO 8601 duration string is expected.', get_debug_type($value)));
        }

        try {
            $interval = new \DateInterval(ltrim($value, '+-'));
        } catch (\DateMalformedIntervalStringException $e) {
            throw new InvalidArgumentException(\sprintf('Cannot create a "DateInterval" from "%s": %s', $value, $e->getMessage()), 0, $e);
        }

        $interval->invert = (int) str_starts_with($value, '-');

        return $interval;
    }

    public function getCheckExpression(Expr $input, Expr $target, PropertyMetadata $propertyMapping, UniqueVariableScope $uniqueVariableScope, Expr $source): Expr
    {
        /* is_string($input) */
        return new Expr\FuncCall(new Name('is_string'), [new Arg($input)]);
    }
}
