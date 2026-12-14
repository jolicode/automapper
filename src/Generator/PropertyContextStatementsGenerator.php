<?php

declare(strict_types=1);

namespace AutoMapper\Generator;

use AutoMapper\Exception\LogicException;
use AutoMapper\MapperContext;
use AutoMapper\Metadata\PropertyMetadata;
use PhpParser\BuilderHelpers;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt;

use function AutoMapper\PhpParser\create_expr_array_item;

/**
 * Maps a property with its own context, e.g. the one of the Serializer `#[Context]` attribute.
 *
 * ```php
 * $contextBackup = $context;
 * $context = array_merge($context, ['datetime_format' => 'Y-m-d']);
 * // or, with contexts bound to groups
 * $context = MapperContext::withPropertyContext($context, ['*' => [...], 'group' => [...]]);
 *
 * ... property statements
 *
 * $context = $contextBackup;
 * ```
 *
 * @internal
 */
final readonly class PropertyContextStatementsGenerator
{
    /**
     * @param Stmt[] $statements
     *
     * @return Stmt[]
     */
    public static function wrap(VariableRegistry $variableRegistry, PropertyMetadata $propertyMetadata, array $statements): array
    {
        if (!$propertyMetadata->context || [] === $statements) {
            return $statements;
        }

        $context = $variableRegistry->getContext();
        $contextBackup = $variableRegistry->getVariableWithUniqueName('contextBackup');

        if (['*'] === array_keys($propertyMetadata->context)) {
            $propertyContext = new Expr\FuncCall(new Name('array_merge'), [
                new Arg($context),
                new Arg(self::export($propertyMetadata->context['*'])),
            ]);
        } else {
            $propertyContext = new Expr\StaticCall(new Name\FullyQualified(MapperContext::class), 'withPropertyContext', [
                new Arg($context),
                new Arg(self::export($propertyMetadata->context)),
            ]);
        }

        return [
            new Stmt\Expression(new Expr\Assign($contextBackup, $context)),
            new Stmt\Expression(new Expr\Assign($context, $propertyContext)),
            ...$statements,
            new Stmt\Expression(new Expr\Assign($context, $contextBackup)),
        ];
    }

    private static function export(mixed $value): Expr
    {
        if ($value instanceof \UnitEnum) {
            return new Expr\ClassConstFetch(new Name\FullyQualified($value::class), $value->name);
        }

        if (null === $value || \is_scalar($value)) {
            return BuilderHelpers::normalizeValue($value);
        }

        if (!\is_array($value)) {
            throw new LogicException(\sprintf('The value of type "%s" cannot be written in the context of a property.', get_debug_type($value)));
        }

        $items = [];

        foreach ($value as $key => $item) {
            $items[] = create_expr_array_item(self::export($item), BuilderHelpers::normalizeValue($key));
        }

        return new Expr\Array_($items);
    }
}
