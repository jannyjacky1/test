<?php

namespace App\DataFixtures;

use App\Entity\Catalog\Category;
use App\Entity\Catalog\Product;
use App\Entity\Delivery\DeliveryMethod;
use App\Entity\Organization\Organization;
use App\Entity\Promotion\AuthorizedDiscountPromotion;
use App\Entity\Promotion\CategoryDiscountPromotion;
use App\Entity\Promotion\GiftPromotion;
use App\Entity\Promotion\PromoCodePromotion;
use App\Entity\Promotion\Promotion;
use App\Repository\CategoryRepository;
use App\Repository\DeliveryMethodRepository;
use App\Repository\OrganizationRepository;
use App\Repository\ProductRepository;
use App\Repository\PromotionRepository;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class AppFixtures extends Fixture
{
    public function __construct(
        private readonly OrganizationRepository $organizations,
        private readonly CategoryRepository $categories,
        private readonly ProductRepository $products,
        private readonly DeliveryMethodRepository $deliveryMethods,
        private readonly PromotionRepository $promotions,
    ) {
    }

    public function load(ObjectManager $manager): void
    {
        $data = json_decode(file_get_contents(__DIR__.'/data.json'), true, 512, JSON_THROW_ON_ERROR);

        $organizations = $this->loadOrganizations($data['organizations']);
        $categories = $this->loadCategories($data['categories']);
        $products = $this->loadProducts($data['products'], $organizations, $categories);
        $this->loadDeliveryMethods($data['deliveryMethods']);
        $this->loadPromotions($data['promotions'], $categories, $products);

        $manager->flush();
    }

    /**
     * @param array<int, array{key: string, name: string}> $rows
     * @return array<string, Organization>
     */
    private function loadOrganizations(array $rows): array
    {
        $organizations = [];

        foreach ($rows as $row) {
            $organization = (new Organization())->setName($row['name']);
            $this->organizations->save($organization);
            $organizations[$row['key']] = $organization;
        }

        return $organizations;
    }

    /**
     * @param array<int, array{key: string, name: string, parent: string|null, active: bool}> $rows
     * @return array<string, Category>
     */
    private function loadCategories(array $rows): array
    {
        $categories = [];

        foreach ($rows as $row) {
            $category = (new Category())
                ->setName($row['name'])
                ->setActive($row['active']);

            if (null !== $row['parent']) {
                $category->setParent($categories[$row['parent']]);
            }

            $this->categories->save($category);
            $categories[$row['key']] = $category;
        }

        return $categories;
    }

    /**
     * @param array<int, array{key: string, name: string, price: int, organization: string, categories: string[]}> $rows
     * @param array<string, Organization> $organizations
     * @param array<string, Category> $categories
     * @return array<string, Product>
     */
    private function loadProducts(array $rows, array $organizations, array $categories): array
    {
        $products = [];

        foreach ($rows as $row) {
            $product = (new Product())
                ->setName($row['name'])
                ->setPrice($row['price'])
                ->setOrganization($organizations[$row['organization']]);

            foreach ($row['categories'] as $categoryKey) {
                $product->addCategory($categories[$categoryKey]);
            }

            $this->products->save($product);
            $products[$row['key']] = $product;
        }

        return $products;
    }

    /**
     * @param array<int, array{name: string, price: int, freeFrom: int|null}> $rows
     */
    private function loadDeliveryMethods(array $rows): void
    {
        foreach ($rows as $row) {
            $deliveryMethod = (new DeliveryMethod())
                ->setName($row['name'])
                ->setPrice($row['price'])
                ->setFreeFrom($row['freeFrom']);

            $this->deliveryMethods->save($deliveryMethod);
        }
    }

    /**
     * @param array<int, array<string, mixed>> $rows
     * @param array<string, Category> $categories
     * @param array<string, Product> $products
     */
    private function loadPromotions(array $rows, array $categories, array $products): void
    {
        foreach ($rows as $row) {
            $promotion = match ($row['type']) {
                'category_discount' => $this->createCategoryDiscountPromotion($row, $categories),
                'promo_code' => $this->createPromoCodePromotion($row),
                'gift' => $this->createGiftPromotion($row, $products),
                'authorized_discount' => $this->createAuthorizedDiscountPromotion($row),
                default => throw new \InvalidArgumentException(\sprintf('Unknown promotion type "%s".', $row['type'])),
            };

            $this->promotions->save($promotion);
        }
    }

    /**
     * @param array<string, mixed> $row
     * @param array<string, Category> $categories
     */
    private function createCategoryDiscountPromotion(array $row, array $categories): CategoryDiscountPromotion
    {
        $promotion = (new CategoryDiscountPromotion())
            ->setDiscount($row['discount'])
            ->setDateFrom($this->createDate($row['dateFrom'] ?? null))
            ->setDateTo($this->createDate($row['dateTo'] ?? null));

        foreach ($row['categories'] as $categoryKey) {
            $promotion->addCategory($categories[$categoryKey]);
        }

        return $promotion;
    }

    /**
     * @param array<string, mixed> $row
     */
    private function createPromoCodePromotion(array $row): PromoCodePromotion
    {
        return (new PromoCodePromotion())
            ->setDiscount($row['discount'])
            ->setDateFrom($this->createDate($row['dateFrom'] ?? null))
            ->setDateTo($this->createDate($row['dateTo'] ?? null))
            ->setMinimumAmount($row['minimumAmount'] ?? 0)
            ->setPromoCode($row['promoCode']);
    }

    /**
     * @param array<string, mixed> $row
     * @param array<string, Product> $products
     */
    private function createGiftPromotion(array $row, array $products): GiftPromotion
    {
        return (new GiftPromotion())
            ->setDiscount($row['discount'] ?? 0)
            ->setDateFrom($this->createDate($row['dateFrom'] ?? null))
            ->setDateTo($this->createDate($row['dateTo'] ?? null))
            ->setMinimumAmount($row['minimumAmount'] ?? 0)
            ->setProduct($products[$row['product']]);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function createAuthorizedDiscountPromotion(array $row): AuthorizedDiscountPromotion
    {
        return (new AuthorizedDiscountPromotion())
            ->setDiscount($row['discount'])
            ->setDateFrom($this->createDate($row['dateFrom'] ?? null))
            ->setDateTo($this->createDate($row['dateTo'] ?? null))
            ->setMinimumAmount($row['minimumAmount'] ?? 0);
    }

    private function createDate(?string $date): ?\DateTimeImmutable
    {
        return null === $date ? null : new \DateTimeImmutable($date);
    }
}
