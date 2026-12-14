<?php

declare(strict_types=1);

namespace AutoMapper\Exception;

/**
 * @author Joel Wurtz <jwurtz@jolicode.com>
 */
final class CircularReferenceException extends RuntimeException
{
    /**
     * @param string|null $type  the type of the object referenced too many times, when the limit is reached
     * @param int|null    $limit the configured limit, when it is reached
     */
    public function __construct(
        string $message = '',
        int $code = 0,
        ?\Throwable $previous = null,
        public readonly ?string $type = null,
        public readonly ?int $limit = null,
    ) {
        parent::__construct($message, $code, $previous);
    }
}
