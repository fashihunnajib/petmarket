<?php

namespace App\Support\Tokens;

use InvalidArgumentException;

/**
 * Helper terpusat untuk menerbitkan dan melakukan hashing token opaque kriptografis.
 */
final class OpaqueToken
{
    /**
     * Menerbitkan pasangan token polos (plain) dan hash SHA-256-nya.
     *
     * @return array{plain: string, hash: string}
     */
    public static function issue(int $bytes = 32): array
    {
        if ($bytes < 1) {
            throw new InvalidArgumentException('Panjang byte token minimal 1.');
        }

        $plain = bin2hex(random_bytes($bytes));

        return [
            'plain' => $plain,
            'hash' => self::hash($plain),
        ];
    }

    public static function hash(string $plain): string
    {
        return hash('sha256', $plain);
    }
}
