<?php

namespace App\Enum;

enum PromotionTypeEnum: int
{
    case AUTHORIZED_DISCOUNT_PROMOTION = 1;
    case CATEGORY_DISCOUNT_PROMOTION = 2;
    case PROMO_CODE_PROMOTION = 3;
    case GIFT_PROMOTION = 4;
}
