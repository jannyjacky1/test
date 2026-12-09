<?php

namespace App\Dto\Cart;

final class PaymentOutput
{
    public function __construct(
        public int $legalEntityId,
        public int $productsCostWithoutDiscount,
        public int $totalCost,
    ) {
    }
}
