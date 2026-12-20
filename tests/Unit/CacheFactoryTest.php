<?php

use Mk4U\Cache\CacheFactory;
use Mk4U\Cache\Exceptions\InvalidArgumentException;
use Mk4U\Cache\Stores\Database;
use Mk4U\Cache\Stores\File;
use Psr\SimpleCache\InvalidArgumentException as PsrInvalidArgumentException;

$dir = makeTempDir('mk4u_factory_');
$otherDir = makeTempDir('mk4u_factory_other_');

beforeEach(function () use ($dir, $otherDir) {
    foreach ([$dir, $otherDir] as $path) {
        if (! is_dir($path)) {
            mkdir($path, 0777, true);
        }
    }
});

afterEach(function () use ($dir, $otherDir) {
    purgeTempDir($dir);
    purgeTempDir($otherDir);
});

test('creates a new store on every call', function () use ($dir) {
    $a = CacheFactory::create('file', ['dir' => $dir]);
    $b = CacheFactory::create('file', ['dir' => $dir]);

    expect($a)->toBeInstanceOf(File::class)
        ->and($a)->not->toBe($b);
});

test('honours the configuration of each call', function () use ($dir, $otherDir) {
    $a = CacheFactory::create('file', ['dir' => $dir]);
    $a->set('key', 'value');

    $b = CacheFactory::create('file', ['dir' => $otherDir]);

    expect($b->has('key'))->toBeFalse();
});

test('a later database store is not replaced by the first file store', function () use ($dir) {
    CacheFactory::create('file', ['dir' => $dir]);

    $database = CacheFactory::create('database', [
        'database' => $dir.DIRECTORY_SEPARATOR.'cache.sqlite',
    ]);

    expect($database)->toBeInstanceOf(Database::class);
});

test('an unsupported store throws a psr-16 invalid argument exception', function () {
    try {
        CacheFactory::create('redis');
        expect(false)->toBeTrue();
    } catch (PsrInvalidArgumentException $e) {
        expect($e)->toBeInstanceOf(InvalidArgumentException::class);
    }
});
