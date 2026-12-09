<?php

namespace App\Service\Promotion;

use App\Entity\Catalog\ProductInterface;
use App\Service\Cart\Cart;
use App\Service\Cart\CartItem;

class PromotionService
{
    public function getCategoryDiscountPercent(CartItem $cartItem): int
    {
        return 0;
    }

    public function getPromoCodeDiscountPercent(Cart $cart): int
    {
        return 0;
    }

    public function getAuthorizedDiscountPercent(Cart $cart): int
    {
        return 0;
    }

    public function findGift(Cart $cart): ?ProductInterface
    {
        return null;
    }
}
