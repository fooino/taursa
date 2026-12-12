<?php

namespace App\Support\Input;

final class InputNormalizer
{
    /**
     * Run the same pipeline as a form request:
     * normalizeInput -> nullIfBlank/nullIfBlankOrZero -> custom pipes.
     *
     * @param  array<string, mixed>  $config
     */
    public static function prepare(mixed $value, array $config = []): mixed
    {
        $value = self::normalize(value: $value, config: $config);

        $value = self::nullIfBlank(value: $value, config: $config);

        return self::applyPipes(value: $value, config: $config);
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private static function normalize(mixed $value, array $config): mixed
    {
        if (($config['skipNormalize'] ?? false) === true) {
            return $value;
        }

        return normalizeInput(value: $value, includeHTMLTags: $config['includeHTMLTags'] ?? []);
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private static function nullIfBlank(mixed $value, array $config): mixed
    {
        if (($config['keepBlank'] ?? false) === true) {
            return $value;
        }

        $default = $config['default'] ?? null;

        if (($config['nullOnZero'] ?? false) === true) {
            return nullIfBlankOrZero(value: $value, fallback: $default);
        }

        return nullIfBlank(value: $value, fallback: $default);
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private static function applyPipes(mixed $value, array $config): mixed
    {
        $pipes = $config['pipe'] ?? null;

        if ($pipes === null) {
            return $value;
        }

        if (!is_array($pipes)) {
            $pipes = [$pipes];
        }

        foreach ($pipes as $pipe) {
            $value = $pipe($value, null);
        }

        return $value;
    }
}
