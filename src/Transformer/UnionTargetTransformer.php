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
 * missing from the value. When no type can be created, the error of the first one is thrown, like the Symfony Serializer.
 *
 * ```php
 * try {
 *     $value = [...transformation to Bar...];
 * } catch (MissingConstructorArgumentsException $exception) {
 *     try {
 *         $value = [...transformation to Foo...];
 *     } catch (MissingConstructorArgumentsException) {
 *         throw $exception;
 *     }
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
        $firstException = new Expr\Variable($uniqueVariableScope->getUniqueName('exception'));
        $catchedClass = [new Name\FullyQualified(MissingConstructorArgumentsException::class)];

        $tries = [];

        foreach ($this->transformers as $transformer) {
            [$transformerOutput, $transformerStatements] = $transformer->transform($input, $target, $propertyMapping, $uniqueVariableScope, $source, $existingValue);
            $transformerStatements[] = new Stmt\Expression(new Expr\Assign($output, $transformerOutput));
            $tries[] = $transformerStatements;
        }

        // When no class can be created, the error of the first class tried is reported
        $statements = [new Stmt\Expression(new Expr\Throw_($firstException))];

        foreach (array_reverse(\array_slice($tries, 1)) as $tryStatements) {
            $statements = [new Stmt\TryCatch($tryStatements, [new Stmt\Catch_($catchedClass, null, $statements)])];
        }

        return [$output, [new Stmt\TryCatch($tries[0], [new Stmt\Catch_($catchedClass, $firstException, $statements)])]];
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
