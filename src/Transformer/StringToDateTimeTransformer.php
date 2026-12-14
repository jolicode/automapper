<?php

declare(strict_types=1);

namespace AutoMapper\Transformer;

use AutoMapper\Exception\InvalidValueException;
use AutoMapper\Generator\UniqueVariableScope;
use AutoMapper\MapperContext;
use AutoMapper\Metadata\PropertyMetadata;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar;

/**
 * Transform a string to a \DateTimeInterface object.
 *
 * @author Joel Wurtz <jwurtz@jolicode.com>
 *
 * @internal
 */
final readonly class StringToDateTimeTransformer implements TransformerInterface, CheckTypeInterface
{
    public function __construct(
        private string $className,
        private string $format = \DateTimeInterface::RFC3339,
    ) {
    }

    public function transform(Expr $input, Expr $target, PropertyMetadata $propertyMapping, UniqueVariableScope $uniqueVariableScope, Expr $source, ?Expr $existingValue = null): array
    {
        $className = \DateTimeInterface::class === $this->className ? \DateTimeImmutable::class : $this->className;

        /*
         * Create a \DateTime[Immutable] object from a string.
         *
         * ```php
         * \AutoMapper\Transformer\StringToDateTimeTransformer::createDateTime(
         *      \DateTimeImmutable::class,
         *      $context[MapperContext::DATETIME_FORMAT] ?? \DateTimeInterface::RFC3339,
         *      $input,
         *      MapperContext::getForcedTimezone($context) ?? MapperContext::getTimezone($context)
         * );
         * ```
         */
        return [new Expr\StaticCall(new Name\FullyQualified(self::class), 'createDateTime', [
            new Arg(new Expr\ClassConstFetch(new Name\FullyQualified($className), 'class')),
            new Arg(
                new Expr\BinaryOp\Coalesce(
                    new Expr\ArrayDimFetch(new Expr\Variable('context'), new Scalar\String_(MapperContext::DATETIME_FORMAT)),
                    new Scalar\String_($this->format),
                )
            ),
            new Arg($input),
            new Arg(
                new Expr\BinaryOp\Coalesce(
                    new Expr\StaticCall(new Name(MapperContext::class), 'getForcedTimezone', [new Arg(new Expr\Variable('context'))]),
                    new Expr\StaticCall(new Name(MapperContext::class), 'getTimezone', [new Arg(new Expr\Variable('context'))]),
                )
            ),
        ]), []];
    }

    /**
     * Called by the generated mappers.
     *
     * @template T of \DateTime|\DateTimeImmutable
     *
     * @param class-string<T> $className
     *
     * @return T
     */
    public static function createDateTime(string $className, string $format, string $value, ?\DateTimeZone $timezone): \DateTimeInterface
    {
        $dateTime = $className::createFromFormat($format, $value, $timezone);

        if (false !== $dateTime) {
            return $dateTime;
        }

        $errors = $className::getLastErrors() ?: ['error_count' => 0, 'errors' => []];
        $messages = [];

        foreach ($errors['errors'] as $position => $message) {
            $messages[] = \sprintf('at position %d: %s', $position, $message);
        }

        throw new InvalidValueException(\sprintf('Parsing datetime string "%s" using format "%s" resulted in %d errors: ', $value, $format, $errors['error_count']) . "\n" . implode("\n", $messages));
    }

    public function getCheckExpression(Expr $input, Expr $target, PropertyMetadata $propertyMapping, UniqueVariableScope $uniqueVariableScope, Expr $source): Expr
    {
        /* is_string($input) */
        return new Expr\FuncCall(new Name('is_string'), [new Arg($input)]);
    }
}
