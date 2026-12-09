<?php

namespace App\Repository;

use App\Entity\Delivery\DeliveryMethod;
use App\Entity\Delivery\DeliveryMethodInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<DeliveryMethod>
 */
final class DeliveryMethodRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, DeliveryMethod::class);
    }

    public function findById(int $id): ?DeliveryMethodInterface
    {
        return $this->find($id);
    }

    public function save(DeliveryMethod $deliveryMethod, bool $flush = false): void
    {
        $this->getEntityManager()->persist($deliveryMethod);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }
}
