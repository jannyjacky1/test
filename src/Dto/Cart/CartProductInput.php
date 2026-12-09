<?php

namespace App\Dto\Cart;

use Symfony\Component\Validator\Constraints as Assert;

final class CartProductInput
{
    #[Assert\NotNull]
    #[Assert\Positive]
    public ?int $id = null;

    #[Assert\NotNull]
    #[Assert\Positive]
    public ?int $quantity = null;
}
