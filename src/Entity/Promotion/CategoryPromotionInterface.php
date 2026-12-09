<?php

namespace App\Entity\Promotion;

use App\Entity\Catalog\Category;
use Doctrine\Common\Collections\ArrayCollection;

interface CategoryPromotionInterface extends PromotionInterface
{
    /**
     * @return ArrayCollection<int,Category>
     */
    public function getCategories(): ArrayCollection;
}
