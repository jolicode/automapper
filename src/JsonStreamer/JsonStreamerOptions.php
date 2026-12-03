<?php

declare(strict_types=1);

namespace AutoMapper\JsonStreamer;

use AutoMapper\MapperContext;

/**
 * Translates the Symfony JsonStreamer options into their AutoMapper context equivalent, so they
 * keep applying to the types streamed by the AutoMapper.
 *
 * When both namings are given in the same options, the AutoMapper context key takes precedence. The
 * `uid_format` option has the same name on both sides and does not need any translation.
 *
 * @internal
 *
 * @phpstan-import-type MapperContextArray from MapperContext
 */
final class JsonStreamerOptions
{
    private const array MAPPING = [
        'date_time_format' => MapperContext::DATETIME_FORMAT,
        'date_time_timezone' => MapperContext::DATETIME_TIMEZONE,
        'date_interval_format' => MapperContext::DATEINTERVAL_FORMAT,
    ];

    /**
     * The options given at call time always win over the default ones, whichever naming (Symfony or
     * AutoMapper) each of them uses: both are translated before being merged.
     *
     * @param array<string, mixed> $options
     * @param array<string, mixed> $defaultOptions
     *
     * @return MapperContextArray
     */
    public static function toMapperContext(array $options, array $defaultOptions = []): array
    {
        /** @var MapperContextArray */
        return self::translate($options) + self::translate($defaultOptions);
    }

    /**
     * @param array<string, mixed> $options
     *
     * @return array<string, mixed>
     */
    private static function translate(array $options): array
    {
        foreach (self::MAPPING as $option => $contextKey) {
            if (!isset($options[$option]) || \array_key_exists($contextKey, $options)) {
                continue;
            }

            $options[$contextKey] = $options[$option];
        }

        return $options;
    }
}
