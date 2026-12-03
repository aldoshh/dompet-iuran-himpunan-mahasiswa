<?php

namespace App\Support;

class EthereumAddress
{
    /**
     * Determine whether the value is a valid 20-byte Ethereum address.
     */
    public static function isValid(string $address): bool
    {
        return preg_match('/^0x[a-fA-F0-9]{40}$/', trim($address)) === 1;
    }

    /**
     * Normalize an Ethereum address for storage and comparison.
     */
    public static function normalize(string $address): string
    {
        return strtolower(trim($address));
    }

    /**
     * Format an address for compact table display.
     */
    public static function short(?string $address): string
    {
        if ($address === null || trim($address) === '') {
            return 'Belum terhubung';
        }

        $address = trim($address);

        if (strlen($address) <= 14) {
            return $address;
        }

        return substr($address, 0, 8).'…'.substr($address, -6);
    }
}
