<?php

namespace App\Entity\Promotion;

use App\Entity\Catalog\Product;
use App\Entity\Catalog\ProductInterface;
use App\Enum\PromotionTypeEnum;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class GiftPromotion extends Promotion implements GiftPromotionInterface
{
    #[ORM\ManyToOne(targetEntity: Product::class)]
    #[ORM\JoinColumn(nullable: true)]
    private ?Product $product = null;

    public function getProduct(): ProductInterface
    {
        return $this->product ?? throw new \LogicException('The gift product is not set.');
    }

    public function setProduct(Product $product): self
    {
        $this->product = $product;

        return $this;
    }

    public function getType(): PromotionTypeEnum
    {
        return PromotionTypeEnum::GIFT_PROMOTION;
    }
}
