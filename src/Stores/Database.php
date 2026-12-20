<?php

namespace Mk4U\Cache\Stores;

use Mk4U\Cache\Connections\DB;
use Mk4U\Cache\Connections\Drivers\Mysql;
use Mk4U\Cache\Connections\Drivers\Sqlite;
use Mk4U\Cache\Exceptions\InvalidArgumentException;
use Mk4U\Cache\KeyHelperTrait;
use Mk4U\Cache\TtlHelperTrait;
use Psr\SimpleCache\CacheInterface;

/**
 * Database store
 */
class Database implements CacheInterface
{
    use KeyHelperTrait;
    use TtlHelperTrait;

    protected DB $db;
    protected int $ttl = 300;

    public function __construct(array $config)
    {
        if (empty($config['database']) || !is_string($config['database'])) {
            throw new InvalidArgumentException('The database path/name is required.');
        }

        $connection = $config['connection'] ?? 'sqlite';
        $this->db = match ($connection) {
            'sqlite' => new Sqlite($config['database']),
            'mysql' => new Mysql(
                (string) ($config['host'] ?? 'localhost'),
                (string) ($config['port'] ?? 3306),
                $config['database'],
                (string) ($config['user'] ?? 'root'),
                // Se acepta tanto `password` (documentado) como `pass` (histórico).
                (string) ($config['password'] ?? $config['pass'] ?? '')
            ),
            default => throw new InvalidArgumentException("Unsupported database drivers: {$connection}")
        };

        $this->db->makeTable();

        $this->ttl = $config['ttl'] ?? $this->ttl;
    }

    /**
     * Recupera un valor de la caché por su clave.
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $this->validateKey($key);

        $cache = $this->db->get($this->hashedKey($key));
        if (!isset($cache[0])) {
            return $default;
        }

        if ($cache[0]->expire <= time()) {
            $this->delete($key);

            return $default;
        }

        $serialized = $cache[0]->value;
        $value = @unserialize($serialized);

        // Un valor false legítimo se serializa como 'b:0;'.
        if ($value === false && $serialized !== serialize(false)) {
            return $default;
        }

        return $value;
    }

    /**
     * Almacena un valor en la caché con una clave especificada.
     */
    public function set(string $key, mixed $value, null|int|\DateInterval $ttl = null): bool
    {
        $this->validateKey($key);
        $ttl = $this->normalizeTtl($ttl, $this->ttl);

        if ($ttl <= 0) {
            return $this->delete($key);
        }

        return $this->db->set(
            $this->hashedKey($key),
            serialize($value),
            time() + $ttl
        );
    }

    /**
     * Elimina un valor de la caché por su clave.
     */
    public function delete(string $key): bool
    {
        $this->validateKey($key);

        return $this->db->delete($this->hashedKey($key));
    }

    /**
     * Limpia toda la caché.
     */
    public function clear(): bool
    {
        return $this->db->clear();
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
     * Verifica si un valor existe y no ha expirado.
     */
    public function has(string $key): bool
    {
        $this->validateKey($key);

        $cache = $this->db->get($this->hashedKey($key));

        return isset($cache[0]) && $cache[0]->expire > time();
    }
}
