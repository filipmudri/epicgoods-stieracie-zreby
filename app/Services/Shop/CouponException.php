<?php

namespace App\Services\Shop;

use RuntimeException;

/** Kupón sa nedá uplatniť – správa je určená priamo zákazníkovi. */
class CouponException extends RuntimeException
{
}
