<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Web3 / Blockchain Configuration
    |--------------------------------------------------------------------------
    |
    | Ketua/Admin login memakai email & password. Anggota login memakai
    | MetaMask dengan tanda tangan pesan SIWE (EIP-4361). Chain ID harus sama
    | dengan jaringan blockchain lokal yang dipakai saat pengujian manual.
    |
    */

    'chain_id' => (int) env('WEB3_CHAIN_ID', 31337),

    'chain_name' => env('WEB3_CHAIN_NAME', 'Hardhat Local'),

    /*
    | Masa berlaku challenge/nonce autentikasi dalam detik.
    */
    'challenge_ttl' => (int) env('WEB3_CHALLENGE_TTL', 300),

];
