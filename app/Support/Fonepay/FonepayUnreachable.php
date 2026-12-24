<?php

namespace App\Support\Fonepay;

use RuntimeException;

/**
 * Fonepay could not be reached at all (timeout, refused connection, blocked network).
 * Not retried: asking again straight away only makes the customer wait twice as long.
 */
class FonepayUnreachable extends RuntimeException
{
}
