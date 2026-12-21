<?php

namespace App\Support;

use RuntimeException;

/** Thrown when a merchant may not generate a QR right now. The message is shown to customers as is. */
class WalletBlocked extends RuntimeException
{
    public function __construct(
        public readonly string $reason = 'insufficient',
        string $message = WalletGuard::MESSAGE,
        public readonly string $errorCode = 'wallet_insufficient',
    ) {
        parent::__construct($message);
    }
}
