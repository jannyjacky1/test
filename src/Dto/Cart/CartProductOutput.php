<?php

namespace App\Dto\Cart;

final readonly class CartProductOutput
{
    public function __construct(
        public int $id,
        public int $quantity,
        public int $unitPriceWithoutDiscount,
        public int $unitPriceWithDiscount,
        public int $totalWithoutDiscount,
        public int $totalWithDiscount,
    ) {
    }
}
