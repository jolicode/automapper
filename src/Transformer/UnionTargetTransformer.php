<?php

declare(strict_types=1);

namespace AutoMapper\Transformer;

use AutoMapper\Exception\MissingConstructorArgumentsException;
use AutoMapper\Generator\UniqueVariableScope;
use AutoMapper\Metadata\PropertyMetadata;
use PhpParser\Node\Expr;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt;

/**
 * Maps a value into the first type of a union that can be created from it.
 *
 * Each type is tried in order, and the next one is used when the constructor arguments of the previous one are
 * missing from the value.
 *
 * ```php
 * try {
 *     $value = [...transformation to Foo...];
 * } catch (MissingConstructorArgumentsException) {
 *     $value = [...transformation to Bar...];
 * }
 * ```
 *
 * @internal
 */
final readonly class UnionTargetTransformer implements TransformerInterface, DependentTransformerInterface
{
    /**
     * @param non-empty-list<TransformerInterface> $transformers
     */
    public function __construct(
        private array $transformers,
    ) {
    }

    public function transform(Expr $input, Expr $target, PropertyMetadata $propertyMapping, UniqueVariableScope $uniqueVariableScope, Expr $source, ?Expr $existingValue = null): array
    {
        $output = new Expr\Variable($uniqueVariableScope->getUniqueName('value'));
        $statements = [];

        foreach (array_reverse($this->transformers) as $transformer) {
            [$transformerOutput, $transformerStatements] = $transformer->transform($input, $target, $propertyMapping, $uniqueVariableScope, $source, $existingValue);

            $transformerStatements[] = new Stmt\Expression(new Expr\Assign($output, $transformerOutput));

            if ([] === $statements) {
                // The last type is not guarded, so its error is reported when no type can be created
                $statements = $transformerStatements;

                continue;
            }

            $statements = [
                new Stmt\TryCatch($transformerStatements, [
                    new Stmt\Catch_([new Name\FullyQualified(MissingConstructorArgumentsException::class)], null, $statements),
                ]),
            ];
        }

        return [$output, $statements];
    }

    public function getDependencies(): array
    {
        $dependencies = [];

        foreach ($this->transformers as $transformer) {
            if ($transformer instanceof DependentTransformerInterface) {
                $dependencies = [...$dependencies, ...$transformer->getDependencies()];
            }
        }

        return $dependencies;
    }
}
