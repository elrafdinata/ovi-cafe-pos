<?php

namespace App\Exceptions;

use RuntimeException;

/** Kesalahan bisnis saat membuat pesanan (pesannya aman ditampilkan ke kasir). */
class OrderException extends RuntimeException
{
}
