<?php

use App\Support\Input\InputNormalizer;

if (!function_exists('prepareInput')) {
    /**
     * Normalize a single input value with the project input pipeline.
     *
     * @param  array<string, mixed>  $config
     */
    function prepareInput(mixed $value, array $config = []): mixed
    {
        return InputNormalizer::prepare(value: $value, config: $config);
    }
}
