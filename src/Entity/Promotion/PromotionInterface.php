<?php

namespace App\Entity\Promotion;

use App\Enum\PromotionTypeEnum;

interface PromotionInterface
{
    public function getDiscount(): int;

    public function getType(): PromotionTypeEnum;

    public function isSuitableByDate(\DateTimeImmutable $date): bool;

    public function isSuitableByPrice(int $price): bool;
}
