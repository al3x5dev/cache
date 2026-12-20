<?php

use Mk4U\Cache\TtlHelperTrait;

$ttl = new class
{
    use TtlHelperTrait;

    public function normalize(null|int|DateInterval $ttl, int $default = 300): int
    {
        return $this->normalizeTtl($ttl, $default);
    }
};

test('a null ttl uses the configured default', function () use ($ttl) {
    expect($ttl->normalize(null, 120))->toBe(120);
});

test('an integer ttl is used as-is', function () use ($ttl) {
    expect($ttl->normalize(45, 120))->toBe(45);
    expect($ttl->normalize(-10, 120))->toBe(-10);
});

test('an hour interval becomes 3600 seconds', function () use ($ttl) {
    expect($ttl->normalize(new DateInterval('PT1H')))->toBe(3600);
});

test('a month interval is resolved to 31 days from the epoch', function () use ($ttl) {
    // Regression: DateInterval::$days es false para intervalos creados con new.
    expect($ttl->normalize(new DateInterval('P1M')))->toBe(31 * 86400);
});

test('a year interval is resolved to 365 days from the epoch', function () use ($ttl) {
    expect($ttl->normalize(new DateInterval('P1Y')))->toBe(365 * 86400);
});

test('an inverted interval stays negative', function () use ($ttl) {
    $interval = new DateInterval('PT1H');
    $interval->invert = 1;

    expect($ttl->normalize($interval))->toBe(-3600);
});
