<?php

namespace Mk4U\Cache\Stores;

use Mk4U\Cache\Exceptions\CacheException;
use Mk4U\Cache\KeyHelperTrait;
use Mk4U\Cache\TtlHelperTrait;
use Psr\SimpleCache\CacheInterface;

/**
 * APCu class
 */
class Apcu implements CacheInterface
{
    use KeyHelperTrait;
    use TtlHelperTrait;

    protected int $ttl = 300;

    private const PREFIX = 'mk4u_cache_';
    private const REGISTRY = 'registry';

    public function __construct(array $config = [])
    {
        if (!extension_loaded('apcu')) {
            throw new CacheException('Error: APCu is not enabled.');
        }

        $this->ttl = $config['ttl'] ?? $this->ttl;
    }

    private function storeKey(string $key): string
    {
        return self::PREFIX . $this->hashedKey($key);
    }

    private function registryKey(): string
    {
        return self::PREFIX . self::REGISTRY;
    }

    /** @return array<string, true> */
    private function registry(): array
    {
        $keys = apcu_fetch($this->registryKey(), $success);

        return ($success && is_array($keys)) ? $keys : [];
    }

    private function register(string $storedKey): void
    {
        $keys = $this->registry();
        if (!isset($keys[$storedKey])) {
            $keys[$storedKey] = true;
            apcu_store($this->registryKey(), $keys);
        }
    }

    private function unregister(string $storedKey): void
    {
        $keys = $this->registry();
        if (isset($keys[$storedKey])) {
            unset($keys[$storedKey]);
            apcu_store($this->registryKey(), $keys);
        }
    }

    /**
     * Recupera un valor de la caché por su clave.
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $this->validateKey($key);

        $value = apcu_fetch($this->storeKey($key), $success);

        return $success ? $value : $default;
    }

    /**
     * Almacena un valor en la caché con una clave especificada.
     */
    public function set(string $key, mixed $value, null|int|\DateInterval $ttl = null): bool
    {
        $this->validateKey($key);
        $ttl = $this->normalizeTtl($ttl, $this->ttl);

        // En APCu un TTL de 0 significa "no expirar nunca".
        if ($ttl <= 0) {
            return $this->delete($key);
        }

        $storedKey = $this->storeKey($key);
        if (!apcu_store($storedKey, $value, $ttl)) {
            return false;
        }

        $this->register($storedKey);

        return true;
    }

    /**
     * Elimina un valor de la caché por su clave.
     */
    public function delete(string $key): bool
    {
        $this->validateKey($key);

        $storedKey = $this->storeKey($key);
        $this->unregister($storedKey);

        return apcu_delete($storedKey) || !apcu_exists($storedKey);
    }

    /**
     * Limpia solo las claves creadas por este driver.
     */
    public function clear(): bool
    {
        $registryKey = $this->registryKey();
        $keys = apcu_fetch($registryKey, $success);
        if (!$success || !is_array($keys)) {
            return true;
        }

        foreach (array_keys($keys) as $key) {
            apcu_delete($key);
        }

        return apcu_delete($registryKey) || !apcu_exists($registryKey);
    }

    public function getMultiple(iterable $keys, mixed $default = null): iterable
    {
        $values = [];

        foreach ($keys as $key) {
            $key = $this->normalizeIterableKey($key);
            $values[$key] = $this->get($key, $default);
        }

        return $values;
    }

    public function setMultiple(iterable $values, null|int|\DateInterval $ttl = null): bool
    {
        $result = true;

        foreach ($values as $key => $value) {
            if (!$this->set($this->normalizeIterableKey($key), $value, $ttl)) {
                $result = false;
            }
        }

        return $result;
    }

    public function deleteMultiple(iterable $keys): bool
    {
        $result = true;

        foreach ($keys as $key) {
            if (!$this->delete($this->normalizeIterableKey($key))) {
                $result = false;
            }
        }

        return $result;
    }

    /**
     * Verifica si un valor existe en la caché por su clave.
     */
    public function has(string $key): bool
    {
        $this->validateKey($key);

        return apcu_exists($this->storeKey($key));
    }
}
