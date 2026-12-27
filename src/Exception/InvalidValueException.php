<?php

declare(strict_types=1);

namespace AutoMapper\Exception;

/**
 * Thrown when a source value cannot be converted to the type of the target property, like a date
 * string which cannot be parsed.
 */
final class InvalidValueException extends InvalidArgumentException
{
}
