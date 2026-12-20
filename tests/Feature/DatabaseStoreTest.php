<?php

use Mk4U\Cache\Stores\Database;
use Psr\SimpleCache\CacheInterface;
use Psr\SimpleCache\InvalidArgumentException as PsrInvalidArgumentException;

$dir = makeTempDir('mk4u_database_');

beforeEach(function () use ($dir) {
    if (! is_dir($dir)) {
        mkdir($dir, 0777, true);
    }
});

afterEach(function () use ($dir) {
    purgeTempDir($dir);
});

/** @return array{0: Database, 1: string} */
$makeStore = function () use ($dir): array {
    $path = $dir.DIRECTORY_SEPARATOR.bin2hex(random_bytes(6)).'.sqlite';

    return [new Database(['database' => $path]), $path];
};

test('implements the psr-16 interface', function () use ($makeStore) {
    [$store] = $makeStore();

    expect($store)->toBeInstanceOf(CacheInterface::class);
});

test('stores, reads and deletes values', function () use ($makeStore) {
    [$store] = $makeStore();

    expect($store->set('key', 'value'))->toBeTrue()
        ->and($store->get('key'))->toBe('value')
        ->and($store->has('key'))->toBeTrue()
        ->and($store->delete('key'))->toBeTrue()
        ->and($store->has('key'))->toBeFalse()
        ->and($store->get('key', 'default'))->toBe('default');
});

test('false values are returned unchanged', function () use ($makeStore) {
    [$store] = $makeStore();
    $store->set('false', false);

    expect($store->get('false'))->toBeFalse();
});

test('has returns false for an expired item', function () use ($makeStore) {
    [$store] = $makeStore();
    $store->set('expired', 'value', -10);

    expect($store->has('expired'))->toBeFalse()
        ->and($store->get('expired', 'default'))->toBe('default');
});

test('deleting a missing key is not an error', function () use ($makeStore) {
    [$store] = $makeStore();

    expect($store->delete('missing'))->toBeTrue()
        ->and($store->deleteMultiple(['a', 'b']))->toBeTrue();
});

test('a zero ttl removes the item', function () use ($makeStore) {
    [$store] = $makeStore();
    $store->set('key', 'value', 60);
    $store->set('key', 'value', 0);

    expect($store->has('key'))->toBeFalse();
});

test('a P1M interval produces a 31 day expiration', function () use ($makeStore) {
    [$store, $path] = $makeStore();
    $store->set('month', 'value', new DateInterval('P1M'));

    $pdo = new PDO('sqlite:'.$path);
    $expire = (int) $pdo->query('SELECT expire FROM cache')->fetchColumn();
    $ttl = $expire - time();

    expect($ttl)->toBeGreaterThan(31 * 86400 - 5)
        ->toBeLessThan(31 * 86400 + 5);
});

test('clear succeeds on an empty cache', function () use ($makeStore) {
    [$store] = $makeStore();

    expect($store->clear())->toBeTrue();

    $store->set('key', 'value');

    expect($store->clear())->toBeTrue()
        ->and($store->has('key'))->toBeFalse();
});

test('invalid keys are rejected', function (string $key) use ($makeStore) {
    [$store] = $makeStore();

    expect(fn () => $store->get($key))->toThrow(PsrInvalidArgumentException::class)
        ->and(fn () => $store->set($key, 'v'))->toThrow(PsrInvalidArgumentException::class)
        ->and(fn () => $store->has($key))->toThrow(PsrInvalidArgumentException::class)
        ->and(fn () => $store->delete($key))->toThrow(PsrInvalidArgumentException::class);
})->with(['bad key', 'a/b', 'a:b', '']);

test('multiple operations work', function () use ($makeStore) {
    [$store] = $makeStore();

    expect($store->setMultiple(['a' => 1, 'b' => 2]))->toBeTrue()
        ->and($store->getMultiple(['a', 'b', 'c'], 'default'))->toBe(['a' => 1, 'b' => 2, 'c' => 'default'])
        ->and($store->deleteMultiple(['a', 'b']))->toBeTrue()
        ->and($store->has('a'))->toBeFalse();
});
