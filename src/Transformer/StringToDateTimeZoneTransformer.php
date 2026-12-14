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
 * Transform a timezone name to a \DateTimeZone object.
 *
 * @internal
 */
final readonly class StringToDateTimeZoneTransformer implements TransformerInterface, CheckTypeInterface
{
    public function transform(Expr $input, Expr $target, PropertyMetadata $propertyMapping, UniqueVariableScope $uniqueVariableScope, Expr $source, ?Expr $existingValue = null): array
    {
        /* \AutoMapper\Transformer\StringToDateTimeZoneTransformer::createDateTimeZone($input) */
        return [new Expr\StaticCall(new Name\FullyQualified(self::class), 'createDateTimeZone', [new Arg($input)]), []];
    }

    /**
     * Called by the generated mappers, accepts the same values as the Symfony serializer.
     */
    public static function createDateTimeZone(mixed $value): \DateTimeZone
    {
        if ((!\is_string($value) && !\is_int($value)) || '' === $value) {
            throw new InvalidArgumentException(\sprintf('Cannot create a "DateTimeZone" from a value of type "%s", a non empty timezone name is expected.', get_debug_type($value)));
        }

        try {
            return new \DateTimeZone((string) $value);
        } catch (\Exception $e) {
            throw new InvalidArgumentException(\sprintf('Cannot create a "DateTimeZone" from "%s": %s', $value, $e->getMessage()), 0, $e);
        }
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
