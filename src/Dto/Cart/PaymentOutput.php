<?php

namespace App\Dto\Cart;

final class PaymentOutput
{
    public function __construct(
        public int $legalEntityId,
        public float $productsCostWithoutDiscount,
        public float $totalCost,
    ) {
    }
}
