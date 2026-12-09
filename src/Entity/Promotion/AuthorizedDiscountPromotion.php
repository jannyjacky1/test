<?php

namespace App\Entity\Promotion;

use App\Enum\PromotionTypeEnum;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class AuthorizedDiscountPromotion extends Promotion
{
    public function getType(): PromotionTypeEnum
    {
        return PromotionTypeEnum::AUTHORIZED_DISCOUNT_PROMOTION;
    }
}
