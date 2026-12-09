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
            $percent = $this->promotionRepository->findByCategoryRecursively($category, $date)?->getDiscount() ?? 0;
            if ($percent > $maxCategoryDiscount) {
                $maxCategoryDiscount = $percent;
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
        return is_null($cart->getUser()) ? 0 : $this->promotionRepository->findAuthorized()?->getDiscount();
    }

    public function findGift(Cart $cart): ?ProductInterface
    {
        return $this->promotionRepository->findGiftByPrice($cart->getItemsPrice())?->getProduct();
    }
}
