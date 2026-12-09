<?php

namespace App\Controller\Cart;

use App\Dto\Cart\CartCalculateRequest;
use App\Dto\Cart\CartCalculateResponse;
use App\Dto\Cart\CartProductInput;
use App\Dto\Cart\CartProductOutput;
use App\Dto\Cart\PaymentOutput;
use App\Repository\DeliveryMethodRepository;
use App\Repository\ProductRepository;
use App\Service\Cart\Cart;
use App\Service\Cart\CartCalculator;
use App\Service\Cart\CartItem;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

final class CalculateController extends AbstractController
{
    public function __construct(
        private CartCalculator $cartCalculator,
        private ProductRepository $productRepository,
        private DeliveryMethodRepository $deliveryMethodRepository,
    ) {
    }

    #[Route('/api/cart/calculate', name: 'app_cart_calculate', methods: ['POST'], format: 'json')]
    public function __invoke(CartCalculateRequest $payload): JsonResponse
    {
        $productsByIds = $this->productRepository->findByIds(
            array_map(fn (CartProductInput $cpi) => $cpi->id, $payload->products),
        );

        $items = [];
        foreach ($payload->products as $product) {
            if (!isset($productsByIds[$product->id])) {
                throw new NotFoundHttpException('Товар не найден');
            }

            $items[] = new CartItem($productsByIds[$product->id], $product->quantity);
        }

        $deliveryMethod = $this->deliveryMethodRepository->findById($payload->deliveryMethodId);
        if (empty($deliveryMethod)) {
            throw new NotFoundHttpException('Способ доставки не найден');
        }

        $cart = new Cart($items, $deliveryMethod, $payload->promoCode, $this->getUser());

        $calculatedCart = $this->cartCalculator->calculate($cart);

        $products = [];
        $payments = [];

        foreach ($calculatedCart->getItems() as $calculatedCartItem) {
            $products[] = new CartProductOutput(
                $calculatedCartItem->getProduct()->getId(),
                $calculatedCartItem->getQuantity(),
                $calculatedCartItem->getUnitPrice(),
                $calculatedCartItem->getUnitPriceWithDiscount(),
                $calculatedCartItem->getTotalPrice(),
                $calculatedCartItem->getTotalPriceWithDiscount(),
            );

            if (!isset($payments[$calculatedCartItem->getProduct()->getLegalEntityId()])) {
                $payments[$calculatedCartItem->getProduct()->getLegalEntityId()] = new PaymentOutput(
                    $payments[$calculatedCartItem->getProduct()->getLegalEntityId()],
                    0,
                    0,
                );
            }

            $payments[$calculatedCartItem->getProduct()->getLegalEntityId()]->productsCostWithoutDiscount += $calculatedCartItem->getTotalPrice();
            $payments[$calculatedCartItem->getProduct()->getLegalEntityId()]->totalCost += $calculatedCartItem->getTotalPriceWithDiscount();
        }

        $response = new CartCalculateResponse(
            products: $products,
            payments: $payments,
            deliveryCost: $calculatedCart->getDeliveryPrice(),
            productsCostWithoutDiscount: $calculatedCart->getItemsPrice(),
            totalCost: $calculatedCart->getTotalPriceWithDiscount(),
        );

        return new JsonResponse($response);
    }
}
