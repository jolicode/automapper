<?php

declare(strict_types=1);

namespace AutoMapper\JsonStreamer;

use AutoMapper\MapperContext;

/**
 * Translates the Symfony JsonStreamer options into their AutoMapper context equivalent, so they
 * keep applying to the types streamed by the AutoMapper.
 *
 * The AutoMapper context keys take precedence when both are given. The `uid_format` option has
 * the same name on both sides and does not need any translation.
 *
 * @internal
 *
 * @phpstan-import-type MapperContextArray from MapperContext
 */
final class JsonStreamerOptions
{
    private const array MAPPING = [
        'date_time_format' => MapperContext::DATETIME_FORMAT,
        'date_time_timezone' => MapperContext::DATETIME_FORCE_TIMEZONE,
        'date_interval_format' => MapperContext::DATEINTERVAL_FORMAT,
    ];

    /**
     * @param array<string, mixed> $options
     *
     * @return MapperContextArray
     */
    public static function toMapperContext(array $options): array
    {
        foreach (self::MAPPING as $option => $contextKey) {
            if (!isset($options[$option]) || \array_key_exists($contextKey, $options)) {
                continue;
            }

            $value = $options[$option];
            $options[$contextKey] = $value instanceof \DateTimeZone ? $value->getName() : $value;
        }

        /** @var MapperContextArray */
        return $options;
    }
}
