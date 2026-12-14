<?php

declare(strict_types=1);

namespace AutoMapper\Exception;

/**
 * Thrown when a value cannot be mapped to a backed enum because it is not one of its backing values.
 */
final class InvalidEnumValueException extends \ValueError implements AutoMapperException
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
