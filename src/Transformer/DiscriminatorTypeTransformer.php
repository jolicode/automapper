<?php

declare(strict_types=1);

namespace AutoMapper\Transformer;

use AutoMapper\Generator\UniqueVariableScope;
use AutoMapper\Metadata\PropertyMetadata;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar;
use PhpParser\Node\Stmt;

use function AutoMapper\PhpParser\create_expr_array_item;
use function AutoMapper\PhpParser\create_scalar_int;

/**
 * Writes the discriminator type of an object whose class is mapped by several types.
 *
 * The type carried by the object is used when it is one of the types of its class, otherwise the default type is used.
 * Like the Symfony Serializer, the discriminator property is read by reflection, whatever its visibility.
 *
 * ```php
 * try {
 *     $value = (new \ReflectionProperty($source, 'type'))->getValue($source);
 * } catch (\ReflectionException|\Error) {
 *     $value = null;
 * }
 * $value = $value instanceof \BackedEnum ? $value->value : $value;
 * (\is_string($value) || \is_int($value)) && \in_array((string) $value, ['type_a', 'type_b'], true) ? (string) $value : 'type_a'
 * ```
 *
 * @internal
 */
final readonly class DiscriminatorTypeTransformer implements TransformerInterface, AllowNullValueTransformerInterface
{
    /**
     * @param list<string> $types
     */
    public function __construct(
        private string $property,
        private array $types,
        private string|int $defaultType,
    ) {
    }

    public function transform(Expr $input, Expr $target, PropertyMetadata $propertyMapping, UniqueVariableScope $uniqueVariableScope, Expr $source, ?Expr $existingValue = null): array
    {
        $value = new Expr\Variable($uniqueVariableScope->getUniqueName('discriminatorType'));

        $statements = [
            new Stmt\TryCatch(
                [
                    new Stmt\Expression(new Expr\Assign($value, new Expr\MethodCall(
                        new Expr\New_(new Name\FullyQualified(\ReflectionProperty::class), [
                            new Arg($source),
                            new Arg(new Scalar\String_($this->property)),
                        ]),
                        'getValue',
                        [new Arg($source)],
                    ))),
                ],
                [
                    new Stmt\Catch_(
                        [new Name\FullyQualified(\ReflectionException::class), new Name\FullyQualified(\Error::class)],
                        null,
                        [new Stmt\Expression(new Expr\Assign($value, new Expr\ConstFetch(new Name('null'))))],
                    ),
                ],
            ),
            new Stmt\Expression(new Expr\Assign($value, new Expr\Ternary(
                new Expr\Instanceof_($value, new Name\FullyQualified(\BackedEnum::class)),
                new Expr\PropertyFetch($value, 'value'),
                $value,
            ))),
        ];

        $output = new Expr\Ternary(
            new Expr\BinaryOp\BooleanAnd(
                new Expr\BinaryOp\BooleanOr(
                    new Expr\FuncCall(new Name('is_string'), [new Arg($value)]),
                    new Expr\FuncCall(new Name('is_int'), [new Arg($value)]),
                ),
                new Expr\FuncCall(new Name('in_array'), [
                    new Arg(new Expr\Cast\String_($value)),
                    new Arg(new Expr\Array_(array_map(
                        static fn (string $type) => create_expr_array_item(new Scalar\String_($type)),
                        $this->types,
                    ))),
                    new Arg(new Expr\ConstFetch(new Name('true'))),
                ]),
            ),
            new Expr\Cast\String_($value),
            \is_int($this->defaultType) ? create_scalar_int($this->defaultType) : new Scalar\String_($this->defaultType),
        );

        return [$output, $statements];
    }
}
