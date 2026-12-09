<?php

namespace App\Service\Cart;

use App\Entity\Catalog\ProductInterface;

class CalculatedCartItem extends CartItem
{
    public function __construct(
        private ProductInterface $product,
        private int $quantity,
        private int $discount,
    ) {
        parent::__construct($this->product, $this->quantity);
    }

    /**
     * @return int
     */
    public function getDiscount(): int
    {
        return $this->discount;
    }

    public function getUnitPriceWithDiscount(): int
    {
        return $this->getUnitPrice() - round(($this->discount * $this->getUnitPrice()) / 100);
    }

    public function getTotalPriceWithDiscount(): int
    {
        return $this->quantity * $this->getUnitPriceWithDiscount();
    }
}
