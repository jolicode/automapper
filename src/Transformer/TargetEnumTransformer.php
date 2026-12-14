<?php

declare(strict_types=1);

namespace AutoMapper\Transformer;

use AutoMapper\Exception\InvalidEnumTypeException;
use AutoMapper\Exception\InvalidEnumValueException;
use AutoMapper\Generator\UniqueVariableScope;
use AutoMapper\Metadata\PropertyMetadata;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt;

/**
 * Transform a scalar into a BackendEnum.
 *
 * @author Baptiste Leduc <baptiste.leduc@gmail.com>
 *
 * @internal
 */
final readonly class TargetEnumTransformer implements TransformerInterface, CheckTypeInterface
{
    public function __construct(
        private string $targetClassName,
    ) {
    }

    public function transform(Expr $input, Expr $target, PropertyMetadata $propertyMapping, UniqueVariableScope $uniqueVariableScope, Expr $source, ?Expr $existingValue = null): array
    {
        /*
         * Transform a string into a BackendEnum, the errors are rethrown as AutoMapper exceptions (still \ValueError and \TypeError).
         *
         * try {
         *     $enumValue = \Backend\Enum\TargetEnum::from($input);
         * } catch (\ValueError $exception) {
         *     throw new InvalidEnumValueException($exception->getMessage(), \Backend\Enum\TargetEnum::class, $input, $exception);
         * } catch (\TypeError $exception) {
         *     throw new InvalidEnumTypeException($exception->getMessage(), \Backend\Enum\TargetEnum::class, $input, $exception);
         * }
         */
        $enumValue = new Expr\Variable($uniqueVariableScope->getUniqueName('enumValue'));
        $exception = new Expr\Variable($uniqueVariableScope->getUniqueName('exception'));

        $rethrow = fn (string $exceptionClass) => new Stmt\Expression(new Expr\Throw_(new Expr\New_(new Name\FullyQualified($exceptionClass), [
            new Arg(new Expr\MethodCall($exception, 'getMessage')),
            new Arg(new Expr\ClassConstFetch(new Name\FullyQualified($this->targetClassName), 'class')),
            new Arg($input),
            new Arg($exception),
        ])));

        return [$enumValue, [
            new Stmt\TryCatch(
                [new Stmt\Expression(new Expr\Assign($enumValue, new Expr\StaticCall(new Name\FullyQualified($this->targetClassName), 'from', [
                    new Arg($input),
                ])))],
                [
                    new Stmt\Catch_([new Name\FullyQualified(\ValueError::class)], $exception, [$rethrow(InvalidEnumValueException::class)]),
                    new Stmt\Catch_([new Name\FullyQualified(\TypeError::class)], $exception, [$rethrow(InvalidEnumTypeException::class)]),
                ],
            ),
        ]];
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
