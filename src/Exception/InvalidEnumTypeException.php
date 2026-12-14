<?php

declare(strict_types=1);

namespace AutoMapper\Exception;

/**
 * Thrown when a value cannot be mapped to a backed enum because its type does not match the backing type.
 */
final class InvalidEnumTypeException extends \TypeError implements AutoMapperException
{
    /**
     * @param class-string<\BackedEnum> $enumClass
     */
    public function __construct(
        string $message,
        public readonly string $enumClass,
        public readonly mixed $value,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }
}
