<?php
declare(strict_types=1);

final class RateLimit
{
    /** Incrémente le compteur et lève 429 au-delà de $max sur la fenêtre. */
    public static function hit(string $bucket, int $max, int $windowSeconds): void
    {
        $key = substr($bucket, 0, 100);
        $now = time();
        $row = Db::one('SELECT hits, reset_at FROM nps_rate_limits WHERE bucket = ?', [$key]);
        if (!$row || (int)$row['reset_at'] <= $now) {
            Db::exec('DELETE FROM nps_rate_limits WHERE bucket = ?', [$key]);
            Db::insert('nps_rate_limits', ['bucket' => $key, 'hits' => 1, 'reset_at' => $now + $windowSeconds]);
            return;
        }
        if ((int)$row['hits'] >= $max) {
            header('Retry-After: ' . max(1, (int)$row['reset_at'] - $now));
            throw new HttpError(429, 'too_many_requests');
        }
        Db::exec('UPDATE nps_rate_limits SET hits = hits + 1 WHERE bucket = ?', [$key]);
    }

    public static function reset(string $bucket): void
    {
        Db::exec('DELETE FROM nps_rate_limits WHERE bucket = ?', [substr($bucket, 0, 100)]);
    }
}
