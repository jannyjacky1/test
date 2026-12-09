<?php

namespace App\Service\Cart;

use App\Entity\Delivery\DeliveryMethodInterface;
use Symfony\Component\Security\Core\User\UserInterface;

class Cart
{
    /**
     * @param CartItem[] $items
     * @param DeliveryMethodInterface $deliveryMethod
     * @param string|null $promoCode
     * @param UserInterface|null $user
     * @param \DateTimeImmutable|null $date
     */
    public function __construct(
        private array $items,
        private DeliveryMethodInterface $deliveryMethod,
        private ?string $promoCode = '',
        private ?UserInterface $user = null,
        private ?\DateTimeImmutable $date = null,
    ) {
    }

    /**
     * @return array
     */
    public function getItems(): array
    {
        return $this->items;
    }

    /**
     * @return DeliveryMethodInterface
     */
    public function getDeliveryMethod(): DeliveryMethodInterface
    {
        return $this->deliveryMethod;
    }

    /**
     * @return string|null
     */
    public function getPromoCode(): ?string
    {
        return $this->promoCode;
    }

    /**
     * @return UserInterface|null
     */
    public function getUser(): ?UserInterface
    {
        return $this->user;
    }

    /**
     * @return \DateTimeImmutable
     * @throws \Exception
     */
    public function getDate(): \DateTimeImmutable
    {
        return $this->date ?? new \DateTimeImmutable(timezone: new \DateTimeZone('Europe/Moscow'));
    }

    public function getItemsPrice(): int
    {
        $price = 0;

        foreach ($this->items as $item) {
            $price += $item->getTotalPrice();
        }

        return $price;
    }

    public function getDeliveryPrice(): int
    {
        return $this->deliveryMethod->isFree($this->getItemsPrice()) ? 0 : $this->deliveryMethod->getPrice();
    }

    public function getTotalPrice(): int
    {
        return $this->getItemsPrice() + $this->getDeliveryPrice();
    }
}
