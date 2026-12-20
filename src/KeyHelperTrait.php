<?php

namespace Mk4U\Cache;

use Mk4U\Cache\Exceptions\InvalidArgumentException;

trait KeyHelperTrait
{
    /**
     * Valida que la clave cumpla con PSR-16.
     */
    private function validateKey(string $key): void
    {
        if ($key === '' || !preg_match('/^[A-Za-z0-9_.]+$/D', $key)) {
            throw new InvalidArgumentException(
                sprintf('Invalid cache key: %s', var_export($key, true))
            );
        }
    }

    /**
     * Normaliza las claves recibidas en las operaciones múltiples.
     */
    private function normalizeIterableKey(mixed $key): string
    {
        if (is_string($key)) {
            return $key;
        }

        if (is_int($key)) {
            return (string) $key;
        }

        throw new InvalidArgumentException(
            sprintf('Cache key must be a string, %s given.', get_debug_type($key))
        );
    }

    /**
     * Hashea el key pasado.
     */
    private function hashedKey(string $key): string
    {
        return hash('sha256', $key);
    }
}
