<?php

namespace App\Entity\Catalog;

interface CategoryInterface
{
    public function getId(): int;

    public function getParent(): ?CategoryInterface;

    public function isActive(): bool;
}
