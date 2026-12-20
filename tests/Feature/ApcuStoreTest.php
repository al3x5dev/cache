<?php

use Mk4U\Cache\Stores\Apcu;
use Psr\SimpleCache\InvalidArgumentException as PsrInvalidArgumentException;

$skip = ! extension_loaded('apcu')
    || (function_exists('apcu_enabled') && ! apcu_enabled());

beforeEach(function () {
    if (function_exists('apcu_clear_cache')) {
        apcu_clear_cache();
    }
});

test('stores and reads values', function () {
    $cache = new Apcu();

    expect($cache->set('key', 'value'))->toBeTrue()
        ->and($cache->get('key'))->toBe('value')
        ->and($cache->has('key'))->toBeTrue()
        ->and($cache->delete('key'))->toBeTrue()
        ->and($cache->get('key', 'default'))->toBe('default');
})->skip($skip);

test('a zero ttl removes the item instead of storing it forever', function () {
    $cache = new Apcu();
    $cache->set('key', 'value', 60);
    $cache->set('key', 'value', 0);

    expect($cache->has('key'))->toBeFalse();
})->skip($skip);

test('date intervals are supported', function () {
    $cache = new Apcu();

    expect($cache->set('key', 'value', new DateInterval('P1M')))->toBeTrue()
        ->and($cache->get('key'))->toBe('value');
})->skip($skip);

test('deleting a missing key is not an error', function () {
    $cache = new Apcu();

    expect($cache->delete('missing'))->toBeTrue();
})->skip($skip);

test('clear only wipes keys created by this driver', function () {
    apcu_store('unrelated_app_key', 'keep me', 0);
    $cache = new Apcu();
    $cache->set('key', 'value');

    expect($cache->clear())->toBeTrue()
        ->and($cache->has('key'))->toBeFalse()
        ->and(apcu_exists('unrelated_app_key'))->toBeTrue();

    apcu_delete('unrelated_app_key');
})->skip($skip);

test('invalid keys are rejected', function (string $key) {
    $cache = new Apcu();

    expect(fn () => $cache->get($key))->toThrow(PsrInvalidArgumentException::class);
})->with(['bad key', 'a/b', ''])->skip($skip);
