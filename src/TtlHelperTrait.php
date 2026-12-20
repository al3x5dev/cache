<?php

namespace Mk4U\Cache;

/**
 * Shared TTL normalization for the PSR-16 stores.
 */
trait TtlHelperTrait
{
    /**
     * Converts a PSR-16 TTL (null, seconds or DateInterval) to seconds.
     */
    private function normalizeTtl(null|int|\DateInterval $ttl, int $default): int
    {
        if ($ttl === null) {
            return $default;
        }

        if ($ttl instanceof \DateInterval) {
            return $this->dateIntervalToSeconds($ttl);
        }

        return $ttl;
    }

    /**
     * Resolves a DateInterval using a fixed reference date.
     *
     * DateInterval::$days is false for intervals created with `new DateInterval()`,
     * so months and years would otherwise be silently converted to zero seconds.
     */
    private function dateIntervalToSeconds(\DateInterval $interval): int
    {
        $start = new \DateTimeImmutable('@0');

        return $start->add($interval)->getTimestamp() - $start->getTimestamp();
    }
}
