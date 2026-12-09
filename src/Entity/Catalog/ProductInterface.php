<?php

namespace App\Entity\Catalog;

use Doctrine\Common\Collections\ArrayCollection;

interface ProductInterface
{
    public function getId(): int;

    public function getPrice(): int;

    public function getLegalEntityId(): int;

    /**
     * @return ArrayCollection<int,CategoryInterface>
     */
    public function getCategories(): ArrayCollection;
}
