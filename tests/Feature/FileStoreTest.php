<?php

use Mk4U\Cache\Stores\File;
use Psr\SimpleCache\CacheInterface;
use Psr\SimpleCache\InvalidArgumentException as PsrInvalidArgumentException;

$dir = makeTempDir('mk4u_file_');

beforeEach(function () use ($dir) {
    if (! is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
});

afterEach(function () use ($dir) {
    purgeTempDir($dir);
});

test('implements the psr-16 interface', function () use ($dir) {
    expect(new File(['dir' => $dir]))->toBeInstanceOf(CacheInterface::class);
});

test('stores, reads and deletes values', function () use ($dir) {
    $cache = new File(['dir' => $dir]);

    expect($cache->set('key', 'value'))->toBeTrue()
        ->and($cache->get('key'))->toBe('value')
        ->and($cache->has('key'))->toBeTrue()
        ->and($cache->delete('key'))->toBeTrue()
        ->and($cache->has('key'))->toBeFalse()
        ->and($cache->get('key', 'default'))->toBe('default');
});

test('has returns false for an expired item', function () use ($dir) {
    $cache = new File(['dir' => $dir]);
    $cache->set('expired', 'value', -10);

    expect($cache->has('expired'))->toBeFalse()
        ->and($cache->get('expired', 'default'))->toBe('default');
});

test('deleting a missing key is not an error', function () use ($dir) {
    $cache = new File(['dir' => $dir]);

    expect($cache->delete('missing'))->toBeTrue()
        ->and($cache->deleteMultiple(['a', 'b']))->toBeTrue();
});

test('a zero ttl removes the item', function () use ($dir) {
    $cache = new File(['dir' => $dir]);
    $cache->set('key', 'value', 60);
    $cache->set('key', 'value', 0);

    expect($cache->has('key'))->toBeFalse();
});

test('a negative ttl removes the item', function () use ($dir) {
    $cache = new File(['dir' => $dir]);
    $cache->set('key', 'value', 60);
    $cache->set('key', 'value', -60);

    expect($cache->has('key'))->toBeFalse();
});

test('a P1M interval produces a 31 day ttl', function () use ($dir) {
    $cache = new File(['dir' => $dir]);
    $cache->set('month', 'value', new DateInterval('P1M'));

    $path = $dir.DIRECTORY_SEPARATOR.hash('sha256', 'month').'.cache';
    $data = unserialize(file_get_contents($path));
    $ttl = $data['expire'] - time();

    expect($ttl)->toBeGreaterThan(31 * 86400 - 5)
        ->toBeLessThan(31 * 86400 + 5);
});

test('invalid keys are rejected', function (string $key) use ($dir) {
    $cache = new File(['dir' => $dir]);

    expect(fn () => $cache->get($key))->toThrow(PsrInvalidArgumentException::class)
        ->and(fn () => $cache->set($key, 'v'))->toThrow(PsrInvalidArgumentException::class)
        ->and(fn () => $cache->has($key))->toThrow(PsrInvalidArgumentException::class)
        ->and(fn () => $cache->delete($key))->toThrow(PsrInvalidArgumentException::class);
})->with(['bad key', 'a/b', 'a:b', '']);

test('absolute directories are preserved', function () {
    $absolute = makeTempDir('mk4u_absolute_');

    try {
        $cache = new File(['dir' => $absolute]);
        $property = new ReflectionProperty(File::class, 'cacheDir');

        expect($property->getValue($cache))->toBe($absolute);
    } finally {
        purgeTempDir($absolute);
    }
});

test('a path with a leading slash is not trimmed into a relative path', function () {
    $name = 'mk4u_missing_'.bin2hex(random_bytes(4));

    expect(fn () => new File(['dir' => '/'.$name]))
        ->toThrow(RuntimeException::class, "'/{$name}' directory not found");
});

test('clear only removes cache files', function () use ($dir) {
    $cache = new File(['dir' => $dir]);
    $cache->set('key', 'value');
    $unrelated = $dir.DIRECTORY_SEPARATOR.'notes.txt';
    file_put_contents($unrelated, 'keep me');

    expect($cache->clear())->toBeTrue()
        ->and($cache->has('key'))->toBeFalse()
        ->and(file_exists($unrelated))->toBeTrue();

    expect($cache->clear())->toBeTrue();
});

test('multiple operations work', function () use ($dir) {
    $cache = new File(['dir' => $dir]);

    expect($cache->setMultiple(['a' => 1, 'b' => 2]))->toBeTrue()
        ->and($cache->getMultiple(['a', 'b', 'c'], 'default'))->toBe(['a' => 1, 'b' => 2, 'c' => 'default'])
        ->and($cache->deleteMultiple(['a', 'b']))->toBeTrue()
        ->and($cache->has('a'))->toBeFalse();
});
