<?php

namespace App\Service\Cart;

use App\Entity\Catalog\ProductInterface;

class CartItem
{
    public function __construct(
        private ProductInterface $product,
        private int $quantity,
    ) {
    }

    /**
     * @return ProductInterface
     */
    public function getProduct(): ProductInterface
    {
        return $this->product;
    }

    /**
     * @return int
     */
    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function getUnitPrice(): int
    {
        return $this->product->getPrice();
    }

    public function getTotalPrice(): int
    {
        return $this->quantity * $this->getUnitPrice();
    }
}
