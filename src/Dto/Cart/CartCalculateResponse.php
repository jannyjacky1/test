<?php

namespace App\Dto\Cart;

final readonly class CartCalculateResponse
{
    /**
     * @param list<CartProductOutput> $products
     * @param list<PaymentOutput>           $payments
     */
    public function __construct(
        public array $products,
        public array $payments,
        public float $deliveryCost,
        public float $productsCostWithoutDiscount,
        public float $totalCost,
    ) {
    }
}
