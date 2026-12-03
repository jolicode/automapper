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

/**
 * Transformer for array shape types (array{key: type, ...}) and object shape types (object{key: type, ...}).
 *
 * Applies per-key sub-transformers instead of a uniform loop, reading the keys from an array or the public properties
 * of an object, and writing them to an array or a \stdClass.
 *
 * @internal
 */
final readonly class ArrayShapeTransformer implements \Stringable, TransformerInterface, DependentTransformerInterface
{
    /** The source is an array, or an \ArrayAccess object */
    public const SOURCE_ARRAY = 'array';
    /** The public and initialized properties of the source object are read */
    public const SOURCE_OBJECT = 'object';
    /** The source is checked at runtime, and read as an object or as an array */
    public const SOURCE_MIXED = 'mixed';

    /**
     * @param array<string|int, array{transformer: TransformerInterface, optional: bool}>      $fieldTransformers       Transformers of the fields, read from an array for a mixed source
     * @param self::SOURCE_*                                                                   $sourceAccess
     * @param array<string|int, array{transformer: TransformerInterface, optional: bool}>|null $objectFieldTransformers Transformers of the fields read from an object for a mixed source
     */
    public function __construct(
        private array $fieldTransformers,
        private string $sourceAccess = self::SOURCE_ARRAY,
        private ?array $objectFieldTransformers = null,
        private bool $targetIsObject = false,
    ) {
    }

    public function transform(Expr $input, Expr $target, PropertyMetadata $propertyMapping, UniqueVariableScope $uniqueVariableScope, Expr $source, ?Expr $existingValue = null): array
    {
        $valuesVar = new Expr\Variable($uniqueVariableScope->getUniqueName('values'));

        $statements = [
            new Stmt\Expression(new Expr\Assign($valuesVar, $this->targetIsObject ? new Expr\New_(new Name\FullyQualified(\stdClass::class)) : new Expr\Array_())),
        ];

        if (self::SOURCE_ARRAY === $this->sourceAccess) {
            array_push($statements, ...$this->transformFields($this->fieldTransformers, $input, $valuesVar, $target, $propertyMapping, $uniqueVariableScope, $source));

            return [$valuesVar, $statements];
        }

        // Only the public and initialized properties are read: get_object_vars() is called from the mapper scope
        $varsVar = new Expr\Variable($uniqueVariableScope->getUniqueName('vars'));
        $objectStatements = [
            new Stmt\Expression(new Expr\Assign($varsVar, new Expr\FuncCall(new Name('get_object_vars'), [new Arg($input)]))),
            ...$this->transformFields($this->objectFieldTransformers ?? $this->fieldTransformers, $varsVar, $valuesVar, $target, $propertyMapping, $uniqueVariableScope, $source),
        ];

        if (self::SOURCE_OBJECT === $this->sourceAccess) {
            array_push($statements, ...$objectStatements);

            return [$valuesVar, $statements];
        }

        $statements[] = new Stmt\If_(
            new Expr\BinaryOp\BooleanAnd(
                new Expr\FuncCall(new Name('is_object'), [new Arg($input)]),
                new Expr\BooleanNot(new Expr\Instanceof_($input, new Name\FullyQualified(\ArrayAccess::class))),
            ),
            [
                'stmts' => $objectStatements,
                'else' => new Stmt\Else_($this->transformFields($this->fieldTransformers, $input, $valuesVar, $target, $propertyMapping, $uniqueVariableScope, $source)),
            ],
        );

        return [$valuesVar, $statements];
    }

    /**
     * @param array<string|int, array{transformer: TransformerInterface, optional: bool}> $fieldTransformers
     *
     * @return list<Stmt>
     */
    private function transformFields(array $fieldTransformers, Expr $input, Expr\Variable $valuesVar, Expr $target, PropertyMetadata $propertyMapping, UniqueVariableScope $uniqueVariableScope, Expr $source): array
    {
        $statements = [];

        foreach ($fieldTransformers as $key => $field) {
            $keyExpr = \is_int($key) ? new Scalar\Int_($key) : new Scalar\String_($key);

            [$fieldOutput, $fieldStatements] = $field['transformer']->transform(
                new Expr\ArrayDimFetch($input, $keyExpr),
                $target,
                $propertyMapping,
                $uniqueVariableScope,
                $source,
                null,
            );

            $fieldStatements[] = new Stmt\Expression(
                new Expr\Assign($this->targetIsObject ? $this->propertyFetch($valuesVar, $key) : new Expr\ArrayDimFetch($valuesVar, $keyExpr), $fieldOutput)
            );

            if ($field['optional']) {
                $statements[] = new Stmt\If_(
                    new Expr\FuncCall(new Name('array_key_exists'), [new Arg($keyExpr), new Arg($input)]),
                    ['stmts' => $fieldStatements],
                );
            } else {
                array_push($statements, ...$fieldStatements);
            }
        }

        return $statements;
    }

    private function propertyFetch(Expr $object, string|int $key): Expr\PropertyFetch
    {
        $key = (string) $key;

        if (preg_match('/^[a-zA-Z_\x80-\xff][a-zA-Z0-9_\x80-\xff]*$/', $key)) {
            return new Expr\PropertyFetch($object, $key);
        }

        return new Expr\PropertyFetch($object, new Scalar\String_($key));
    }

    public function getDependencies(): array
    {
        $dependencies = [];

        foreach ([...array_values($this->fieldTransformers), ...array_values($this->objectFieldTransformers ?? [])] as $field) {
            if ($field['transformer'] instanceof DependentTransformerInterface) {
                array_push($dependencies, ...$field['transformer']->getDependencies());
            }
        }

        return $dependencies;
    }

    public function __toString(): string
    {
        $fields = [];
        foreach ($this->fieldTransformers as $key => $field) {
            $transformerName = $field['transformer'] instanceof \Stringable
                ? (string) $field['transformer']
                : \get_class($field['transformer']);
            $fields[] = \sprintf('%s: %s', $key, $transformerName);
        }

        return \sprintf('%sShapeTransformer{%s}', $this->targetIsObject ? 'Object' : 'Array', implode(', ', $fields));
    }
}
