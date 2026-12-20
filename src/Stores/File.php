<?php

namespace Mk4U\Cache\Stores;

use Mk4U\Cache\KeyHelperTrait;
use Mk4U\Cache\TtlHelperTrait;
use Psr\SimpleCache\CacheInterface;

/**
 * File class
 */
class File implements CacheInterface
{
    use KeyHelperTrait;
    use TtlHelperTrait;

    /** Extensión de los archivos de caché. */
    protected string $ext = 'cache';

    /** Directorio raíz donde se almacena toda la caché. */
    protected string $cacheDir;

    /** Tiempo de vida de la caché en segundos. */
    protected int $ttl = 300;

    public function __construct(array $config = [])
    {
        $this->ext = $config['ext'] ?? $this->ext;

        // No se recorta la barra inicial: las rutas absolutas deben seguir siéndolo.
        $dir = $config['dir'] ?? null;
        $this->cacheDir = (!empty($dir) && is_string($dir))
            ? $dir
            : getcwd() . DIRECTORY_SEPARATOR . 'cache';

        if (!is_dir($this->cacheDir)) {
            throw new \RuntimeException(sprintf("'%s' directory not found", $this->cacheDir));
        }

        $this->ttl = $config['ttl'] ?? $this->ttl;
    }

    /**
     * @return array{data: mixed, expire: int}|null
     */
    private function readCache(string $key): ?array
    {
        $path = $this->filePath($key);
        if (!is_file($path)) {
            return null;
        }

        $contents = file_get_contents($path);
        if ($contents === false) {
            return null;
        }

        $data = @unserialize($contents);
        if (!is_array($data) || !array_key_exists('data', $data) || !isset($data['expire'])) {
            return null;
        }

        return $data;
    }

    /**
     * Recupera un valor de la caché por su clave.
     */
    public function get(string $key, mixed $default = null): mixed
    {
        $this->validateKey($key);

        $cache = $this->readCache($key);
        if ($cache === null) {
            return $default;
        }

        if ($cache['expire'] <= time()) {
            $this->delete($key);

            return $default;
        }

        return $cache['data'];
    }

    /**
     * Almacena un valor en la caché con una clave especificada.
     */
    public function set(string $key, mixed $value, null|int|\DateInterval $ttl = null): bool
    {
        $this->validateKey($key);
        $ttl = $this->normalizeTtl($ttl, $this->ttl);

        // PSR-16: un TTL de cero o negativo debe eliminar el elemento.
        if ($ttl <= 0) {
            return $this->delete($key);
        }

        $data = [
            'data' => $value,
            'expire' => time() + $ttl,
        ];

        return file_put_contents(
            $this->filePath($key),
            serialize($data),
            LOCK_EX
        ) !== false;
    }

    /**
     * Elimina un valor de la caché por su clave.
     */
    public function delete(string $key): bool
    {
        $this->validateKey($key);

        $path = $this->filePath($key);
        if (!is_file($path)) {
            return true;
        }

        return unlink($path);
    }

    /**
     * Limpia toda la caché (solo los archivos generados por este driver).
     */
    public function clear(): bool
    {
        $suffix = '.' . trim($this->ext, '.');
        $result = true;

        foreach (scandir($this->cacheDir) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..' || !str_ends_with($entry, $suffix)) {
                continue;
            }

            $path = $this->cacheDir . DIRECTORY_SEPARATOR . $entry;
            if (is_file($path) && !unlink($path)) {
                $result = false;
            }
        }

        return $result;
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

        $cache = $this->readCache($key);

        return $cache !== null && $cache['expire'] > time();
    }

    /**
     * Establece el nombre del archivo de caché.
     */
    private function filePath(string $name): string
    {
        return $this->cacheDir . DIRECTORY_SEPARATOR
            . $this->hashedKey($name) . '.' . trim($this->ext, '.');
    }
}
