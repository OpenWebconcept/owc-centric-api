<?php

declare(strict_types=1);

namespace OWC\Centric\Support;

use InvalidArgumentException;

class Bsn
{
    public static function isValid(string $bsn): bool
    {
        if (preg_match('/^\d{9}$/', $bsn) !== 1 || $bsn === '000000000') {
            return false;
        }

        // Elfproef
        $total = 0;
        foreach (str_split($bsn) as $i => $digit) {
            $total += (int) $digit * ($i === 8 ? -1 : 9 - $i);
        }

        return $total % 11 === 0;
    }

    public static function assertValid(string $bsn): void
    {
        if (! self::isValid($bsn)) {
            // Never include the value itself in the message: it ends up in logs.
            throw new InvalidArgumentException('Invalid BSN given.');
        }
    }
}
