<?php

namespace App\Dto\Cart;

final readonly class CartCalculateResponse
{
    /**
     * @param list<CartProductOutput> $products
     * @param list<PaymentOutput>      $payments
     */
    public function __construct(
        public array $products,
        public array $payments,
        public int $deliveryCost,
        public int $productsCostWithoutDiscount,
        public int $totalCost,
    ) {
    }
}
