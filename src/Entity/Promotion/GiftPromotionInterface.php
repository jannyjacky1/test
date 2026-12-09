<?php

namespace App\Entity\Promotion;

use App\Entity\Catalog\ProductInterface;

interface GiftPromotionInterface extends PromotionInterface
{
    public function getProduct(): ProductInterface;
}
