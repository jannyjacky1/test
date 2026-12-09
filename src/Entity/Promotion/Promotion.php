<?php

namespace App\Entity\Promotion;

use App\Enum\PromotionTypeEnum;
use App\Repository\PromotionRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PromotionRepository::class)]
#[ORM\Table(name: 'promotion')]
#[ORM\InheritanceType('SINGLE_TABLE')]
#[ORM\DiscriminatorColumn(name: 'type', type: 'string', length: 32)]
#[ORM\DiscriminatorMap([
    'category_discount' => CategoryDiscountPromotion::class,
    'promo_code' => PromoCodePromotion::class,
    'gift' => GiftPromotion::class,
    'authorized_discount' => AuthorizedDiscountPromotion::class,
])]
abstract class Promotion implements PromotionInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column]
    private int $discount = 0;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $dateFrom = null;

    #[ORM\Column(type: 'date_immutable', nullable: true)]
    private ?\DateTimeImmutable $dateTo = null;

    #[ORM\Column]
    private int $minimumAmount = 0;

    abstract public function getType(): PromotionTypeEnum;

    public function getDiscount(): int
    {
        return $this->discount;
    }

    public function setDiscount(int $discount): self
    {
        $this->discount = $discount;

        return $this;
    }

    public function isSuitableByDate(\DateTimeImmutable $date): bool
    {
        $day = $date->format('Y-m-d');

        return (null === $this->dateFrom || $this->dateFrom->format('Y-m-d') <= $day)
            && (null === $this->dateTo || $this->dateTo->format('Y-m-d') >= $day);
    }

    public function isSuitableByPrice(int $price): bool
    {
        return $price >= $this->minimumAmount;
    }

    public function setDateFrom(?\DateTimeImmutable $dateFrom): self
    {
        $this->dateFrom = $dateFrom;

        return $this;
    }

    public function setDateTo(?\DateTimeImmutable $dateTo): self
    {
        $this->dateTo = $dateTo;

        return $this;
    }

    public function setMinimumAmount(int $minimumAmount): self
    {
        $this->minimumAmount = $minimumAmount;

        return $this;
    }
}
