<?php

namespace App\Entity\Delivery;

interface DeliveryMethodInterface
{
    public function getId(): int;

    public function getPrice(): int;

    public function isFree(int $price): bool;
}
