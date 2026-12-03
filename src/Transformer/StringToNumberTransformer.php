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
 * Transform a numeric string (or an integer, or the other number class) to a `BcMath\Number` or `GMP` object.
 *
 * @internal
 */
final readonly class StringToNumberTransformer implements TransformerInterface, CheckTypeInterface
{
    /**
     * @param class-string      $className
     * @param class-string|null $sourceNumberClassName set when converting from the other number class
     */
    public function __construct(
        private string $className,
        private ?string $sourceNumberClassName = null,
    ) {
    }

    public function transform(Expr $input, Expr $target, PropertyMetadata $propertyMapping, UniqueVariableScope $uniqueVariableScope, Expr $source, ?Expr $existingValue = null): array
    {
        /* \AutoMapper\Transformer\StringToNumberTransformer::createNumber(\BcMath\Number::class, $input) */
        return [new Expr\StaticCall(new Name\FullyQualified(self::class), 'createNumber', [
            new Arg(new Expr\ClassConstFetch(new Name\FullyQualified($this->className), 'class')),
            new Arg($input),
        ]), []];
    }

    public function getCheckExpression(Expr $input, Expr $target, PropertyMetadata $propertyMapping, UniqueVariableScope $uniqueVariableScope, Expr $source): Expr
    {
        if (null !== $this->sourceNumberClassName) {
            /* $input instanceof \GMP */
            return new Expr\Instanceof_($input, new Name\FullyQualified($this->sourceNumberClassName));
        }

        /* is_string($input) || is_int($input) */
        return new Expr\BinaryOp\BooleanOr(
            new Expr\FuncCall(new Name('is_string'), [new Arg($input)]),
            new Expr\FuncCall(new Name('is_int'), [new Arg($input)]),
        );
    }

    /**
     * Called by the generated mappers: like the Symfony serializer and JsonStreamer, only a numeric
     * string or an integer (or the other number class) is accepted, a float would lose precision.
     *
     * @template T of \BcMath\Number|\GMP
     *
     * @param class-string<T> $className
     *
     * @return T
     */
    public static function createNumber(string $className, mixed $value): object
    {
        if ($value instanceof \BcMath\Number || $value instanceof \GMP) {
            $value = (string) $value;
        }

        if (!\is_string($value) && !\is_int($value)) {
            throw new InvalidArgumentException(\sprintf('Cannot create a "%s" from a value of type "%s", a numeric string or an integer is expected.', $className, get_debug_type($value)));
        }

        try {
            // the constructor validates the string
            return new $className($value); // @phpstan-ignore argument.type
        } catch (\ValueError $e) {
            throw new InvalidArgumentException(\sprintf('Cannot create a "%s" from "%s": %s', $className, $value, $e->getMessage()), 0, $e);
        }
    }
}
