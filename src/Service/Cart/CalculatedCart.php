<?php

namespace App\Service\Cart;

use App\Entity\Delivery\DeliveryMethodInterface;

class CalculatedCart extends Cart
{
    /**
     * @param CalculatedCartItem[] $items
     * @param DeliveryMethodInterface $deliveryMethod
     */
    public function __construct(
        private array $items,
        private DeliveryMethodInterface $deliveryMethod,
    ) {
        parent::__construct($this->items, $this->deliveryMethod);
    }

    /**
     * @return array
     */
    public function getItems(): array
    {
        return $this->items;
    }

    /**
     * @return DeliveryMethodInterface
     */
    public function getDeliveryMethod(): DeliveryMethodInterface
    {
        return $this->deliveryMethod;
    }

    public function getItemsPriceWithDiscount(): int
    {
        $price = 0;

        foreach ($this->items as $item) {
            $price += $item->getTotalPriceWithDiscount();
        }

        return $price;
    }

    public function getTotalPriceWithDiscount(): int
    {
        return $this->getItemsPriceWithDiscount() + $this->getDeliveryPrice();
    }
}
