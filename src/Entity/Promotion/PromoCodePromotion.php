<?php

namespace App\Entity\Promotion;

use App\Enum\PromotionTypeEnum;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class PromoCodePromotion extends Promotion
{
    #[ORM\Column(length: 64, unique: true)]
    private string $promoCode = '';

    public function getPromoCode(): string
    {
        return $this->promoCode;
    }

    public function setPromoCode(string $promoCode): self
    {
        $this->promoCode = $promoCode;

        return $this;
    }

    public function getType(): PromotionTypeEnum
    {
        return PromotionTypeEnum::PROMO_CODE_PROMOTION;
    }
}
