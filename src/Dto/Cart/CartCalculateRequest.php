<?php

namespace App\Dto\Cart;

use Symfony\Component\Validator\Constraints as Assert;

final class CartCalculateRequest
{
    /**
     * @var list<CartProductInput>
     */
    #[Assert\Count(min: 1)]
    #[Assert\Valid]
    public array $products = [];

    #[Assert\NotNull]
    #[Assert\Positive]
    public ?int $deliveryMethodId = null;

    #[Assert\Length(max: 255)]
    public ?string $promoCode = null;
}
