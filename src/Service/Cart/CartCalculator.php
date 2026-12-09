<?php

namespace App\Service\Cart;

use App\Service\Promotion\PromotionService;

class CartCalculator
{
    public function __construct(
        private PromotionService $promotionService,
    ) {
    }

    /**
     * @param Cart $cart
     * @return CalculatedCart
     *
     * Дополняет каждый элемент корзины процентом скидки
     * Если товар акционный (скидка по категории), другие скидки не действуют
     * Выбирается самая выгодная из подходящих акций категории, если их несколько
     * Если введен промокод - скидка авторизованному не действует
     * Подарок начисляется по сумме корзины без скидки
     * Доставка бесплатная по сумме корзины без скидки
     * @throws \Exception
     */
    public function calculate(Cart $cart): CalculatedCart
    {
        $promoCodeDiscountPercent = $this->promotionService->getPromoCodeDiscountPercent($cart);
        $authorizedDiscountPercent = $this->promotionService->getAuthorizedDiscountPercent($cart);

        $userDiscountPercent = $promoCodeDiscountPercent > 0 ? $promoCodeDiscountPercent : $authorizedDiscountPercent;

        $calculatedItems = [];

        foreach ($cart->getItems() as $item) {
            $discountPercent = $this->promotionService->getCategoryDiscountPercent($item, $cart->getDate());

            $calculatedItems[] = new CalculatedCartItem(
                $item->getProduct(),
                $item->getQuantity(),
                $discountPercent > 0 ? $discountPercent : $userDiscountPercent,
            );
        }

        $gift = $this->promotionService->findGift($cart);
        if (!empty($gift)) {
            $calculatedItems[] = new CalculatedCartItem($gift, 1, 100);
        }

        return new CalculatedCart($calculatedItems, $cart->getDeliveryMethod());
    }
}
