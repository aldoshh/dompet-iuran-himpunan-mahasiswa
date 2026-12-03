<?php

namespace Tests\Support;

use Elliptic\EC;
use kornrunner\Eth;
use kornrunner\Keccak;

/**
 * Deterministic Ethereum signer used to produce real personal_sign signatures
 * inside tests. It never touches the browser or a blockchain node.
 */
final class EthereumTestSigner
{
    public function __construct(
        private readonly string $privateKey = '1111111111111111111111111111111111111111111111111111111111111111',
    ) {}

    public function address(): string
    {
        $ec = new EC('secp256k1');
        $key = $ec->keyFromPrivate($this->privateKey, 'hex');
        $publicKey = $key->getPublic('hex');

        return '0x'.substr(Keccak::hash(hex2bin(substr($publicKey, 2)), 256), 24);
    }

    public function sign(string $message): string
    {
        return Eth::signPersonalMessage($message, '0x'.$this->privateKey)['signature'];
    }
}
