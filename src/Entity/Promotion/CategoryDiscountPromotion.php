<?php

namespace App\Entity\Promotion;

use App\Entity\Catalog\Category;
use App\Enum\PromotionTypeEnum;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
class CategoryDiscountPromotion extends Promotion implements CategoryPromotionInterface
{
    /**
     * @var Collection<int, Category>
     */
    #[ORM\ManyToMany(targetEntity: Category::class)]
    #[ORM\JoinTable(name: 'category_discount_promotion_category')]
    private Collection $categories;

    public function __construct()
    {
        $this->categories = new ArrayCollection();
    }

    public function getCategories(): ArrayCollection
    {
        return new ArrayCollection($this->categories->toArray());
    }

    public function addCategory(Category $category): self
    {
        if (!$this->categories->contains($category)) {
            $this->categories->add($category);
        }

        return $this;
    }

    public function getType(): PromotionTypeEnum
    {
        return PromotionTypeEnum::CATEGORY_DISCOUNT_PROMOTION;
    }
}
