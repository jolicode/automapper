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
 * Applies per-key sub-transformers instead of a uniform loop, reading the keys from an array or the properties
 * of an object, and writing them to an array or a \stdClass.
 *
 * @internal
 */
final readonly class ArrayShapeTransformer implements \Stringable, TransformerInterface, DependentTransformerInterface
{
    /**
     * @param array<string|int, array{transformer: TransformerInterface, optional: bool}> $fieldTransformers
     */
    public function __construct(
        private array $fieldTransformers,
        private bool $sourceIsObject = false,
        private bool $targetIsObject = false,
    ) {
    }

    public function transform(Expr $input, Expr $target, PropertyMetadata $propertyMapping, UniqueVariableScope $uniqueVariableScope, Expr $source, ?Expr $existingValue = null): array
    {
        $valuesVar = new Expr\Variable($uniqueVariableScope->getUniqueName('values'));

        $statements = [
            new Stmt\Expression(new Expr\Assign($valuesVar, $this->targetIsObject ? new Expr\New_(new Name\FullyQualified(\stdClass::class)) : new Expr\Array_())),
        ];

        foreach ($this->fieldTransformers as $key => $field) {
            $keyExpr = \is_int($key) ? new Scalar\Int_($key) : new Scalar\String_($key);
            $fieldInput = $this->sourceIsObject ? $this->propertyFetch($input, $key) : new Expr\ArrayDimFetch($input, $keyExpr);

            [$fieldOutput, $fieldStatements] = $field['transformer']->transform(
                $fieldInput,
                $target,
                $propertyMapping,
                $uniqueVariableScope,
                $source,
                null,
            );

            $assignStmt = new Stmt\Expression(
                new Expr\Assign($this->targetIsObject ? $this->propertyFetch($valuesVar, $key) : new Expr\ArrayDimFetch($valuesVar, $keyExpr), $fieldOutput)
            );
            $fieldStatements[] = $assignStmt;

            if ($field['optional']) {
                $statements[] = new Stmt\If_(
                    $this->sourceIsObject
                        ? new Expr\FuncCall(new Name('property_exists'), [new Arg($input), new Arg(new Scalar\String_((string) $key))])
                        : new Expr\FuncCall(new Name('array_key_exists'), [new Arg($keyExpr), new Arg($input)]),
                    ['stmts' => $fieldStatements],
                );
            } else {
                array_push($statements, ...$fieldStatements);
            }
        }

        return [$valuesVar, $statements];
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

        foreach ($this->fieldTransformers as $field) {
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
