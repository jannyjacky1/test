<?php

namespace App\Dto\Cart;

final readonly class CartProductOutput
{
    public function __construct(
        public int $id,
        public int $quantity,
        public float $unitPriceWithoutDiscount,
        public float $unitPriceWithDiscount,
        public float $totalWithoutDiscount,
        public float $totalWithDiscount,
    ) {
    }
}
