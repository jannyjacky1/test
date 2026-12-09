<?php

namespace App\Entity\Delivery;

use App\Repository\DeliveryMethodRepository;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: DeliveryMethodRepository::class)]
#[ORM\Table(name: 'delivery_method')]
class DeliveryMethod implements DeliveryMethodInterface
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    private string $name = '';

    #[ORM\Column]
    private int $price = 0;

    #[ORM\Column(nullable: true)]
    private ?int $freeFrom = null;

    public function getId(): int
    {
        return $this->id ?? throw new \LogicException('The delivery method is not persisted yet.');
    }

    public function getPrice(): int
    {
        return $this->price;
    }

    public function isFree(int $price): bool
    {
        return null !== $this->freeFrom && $price >= $this->freeFrom;
    }

    public function getName(): string
    {
        return $this->name;
    }

    public function setName(string $name): self
    {
        $this->name = $name;

        return $this;
    }

    public function setPrice(int $price): self
    {
        $this->price = $price;

        return $this;
    }

    public function setFreeFrom(?int $freeFrom): self
    {
        $this->freeFrom = $freeFrom;

        return $this;
    }
}
