<?php

use Mk4U\Cache\KeyHelperTrait;
use Psr\SimpleCache\InvalidArgumentException as PsrInvalidArgumentException;

$keys = new class
{
    use KeyHelperTrait;

    public function check(string $key): void
    {
        $this->validateKey($key);
    }

    public function normalize(mixed $key): string
    {
        return $this->normalizeIterableKey($key);
    }
};

test('legal psr-16 keys are accepted', function () use ($keys) {
    $keys->check('abc.123_X');

    expect(true)->toBeTrue();
});

test('illegal keys throw a psr-16 invalid argument exception', function (string $key) use ($keys) {
    expect(fn () => $keys->check($key))->toThrow(PsrInvalidArgumentException::class);
})->with([
    '',
    'bad key',
    'a/b',
    'a\\b',
    'a:b',
    'a@b',
    '{key}',
    '(key)',
]);

test('integer keys from iterable operations are normalized to strings', function () use ($keys) {
    expect($keys->normalize(123))->toBe('123');
});

test('non scalar keys are rejected', function () use ($keys) {
    expect(fn () => $keys->normalize(['key']))->toThrow(PsrInvalidArgumentException::class);
});
