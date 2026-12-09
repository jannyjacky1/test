<?php

namespace App\Service\Promotion;

use App\Entity\Catalog\ProductInterface;
use App\Repository\PromotionRepository;
use App\Service\Cart\Cart;
use App\Service\Cart\CartItem;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;

class PromotionService
{
    public function __construct(
        private PromotionRepository $promotionRepository,
    ) {
    }

    public function getCategoryDiscountPercent(CartItem $cartItem, \DateTimeImmutable $date): int
    {
        $maxCategoryDiscount = 0;

        foreach ($cartItem->getProduct()->getCategories() as $category) {
            if (!$category->isActive()) {
                continue;
            }

            $promotion = $this->promotionRepository->findByCategoryRecursively($category, $date);

            if (null !== $promotion && $promotion->isSuitableByDate($date)) {
                $maxCategoryDiscount = max($maxCategoryDiscount, $promotion->getDiscount());
            }
        }

        return $maxCategoryDiscount;
    }

    public function getPromoCodeDiscountPercent(Cart $cart): int
    {
        $promoCodePromotion = $cart->getPromoCode()
            ? $this->promotionRepository->findByPromoCode($cart->getPromoCode())
            : null;

        if ($promoCodePromotion) {
            if (!$promoCodePromotion->isSuitableByDate($cart->getDate())) {
                throw new BadRequestHttpException('Промокод не подходит по датам');
            }

            if (!$promoCodePromotion->isSuitableByPrice($cart->getItemsPrice())) {
                throw new BadRequestHttpException('Промокод не подходит по стоимости корзины');
            }

            return $promoCodePromotion->getDiscount();
        }

        return 0;
    }

    public function getAuthorizedDiscountPercent(Cart $cart): int
    {
        if (null === $cart->getUser()) {
            return 0;
        }

        $promotion = $this->promotionRepository->findAuthorized();

        if (null === $promotion || !$promotion->isSuitableByDate($cart->getDate())) {
            return 0;
        }

        return $promotion->getDiscount();
    }

    public function findGift(Cart $cart): ?ProductInterface
    {
        $promotion = $this->promotionRepository->findGiftByPrice($cart->getItemsPrice());

        if (null === $promotion
            || !$promotion->isSuitableByDate($cart->getDate())
            || !$promotion->isSuitableByPrice($cart->getItemsPrice())
        ) {
            return null;
        }

        return $promotion->getProduct();
    }
}
