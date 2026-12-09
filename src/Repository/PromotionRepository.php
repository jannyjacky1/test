<?php

namespace App\Repository;

use App\Entity\Catalog\CategoryInterface;
use App\Entity\Promotion\AuthorizedDiscountPromotion;
use App\Entity\Promotion\CategoryDiscountPromotion;
use App\Entity\Promotion\GiftPromotion;
use App\Entity\Promotion\GiftPromotionInterface;
use App\Entity\Promotion\PromoCodePromotion;
use App\Entity\Promotion\Promotion;
use App\Entity\Promotion\PromotionInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Promotion>
 */
final class PromotionRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Promotion::class);
    }

    /**
     * Подходящая по дате акция категории с самым лучшим процентом
     * @param CategoryInterface $category
     * @param \DateTimeImmutable $date
     * @return PromotionInterface|null
     */
    public function findByCategoryRecursively(CategoryInterface $category, \DateTimeImmutable $date): ?PromotionInterface
    {
        for ($current = $category; null !== $current; $current = $current->getParent()) {
            if (!$current->isActive()) {
                continue;
            }

            /**
             * @var PromotionInterface[] $promotions
             */
            $promotions = $this->getEntityManager()
                ->createQueryBuilder()
                ->select('promotion')
                ->from(CategoryDiscountPromotion::class, 'promotion')
                ->innerJoin('promotion.categories', 'category')
                ->where('category.id = :categoryId')
                ->setParameter('categoryId', $current->getId())
                ->orderBy('promotion.discount', 'DESC')
                ->getQuery()
                ->getResult();

            foreach ($promotions as $promotion) {
                if ($promotion->isSuitableByDate($date)) {
                    return $promotion;
                }
            }
        }

        return null;
    }

    public function findByPromoCode(string $promoCode): ?PromotionInterface
    {
        return $this->getEntityManager()
            ->createQueryBuilder()
            ->select('promotion')
            ->from(PromoCodePromotion::class, 'promotion')
            ->where('promotion.promoCode = :promoCode')
            ->setParameter('promoCode', $promoCode)
            ->getQuery()
            ->getOneOrNullResult();
    }

    public function findAuthorized(): ?PromotionInterface
    {
        $now = new \DateTimeImmutable();

        $promotions = $this->getEntityManager()
            ->createQueryBuilder()
            ->select('promotion')
            ->from(AuthorizedDiscountPromotion::class, 'promotion')
            ->getQuery()
            ->getResult();

        foreach ($promotions as $promotion) {
            if ($promotion->isSuitableByDate($now)) {
                return $promotion;
            }
        }

        return null;
    }

    public function findGiftByPrice(int $minPrice): ?GiftPromotionInterface
    {
        $now = new \DateTimeImmutable();

        $gifts = $this->getEntityManager()
            ->createQueryBuilder()
            ->select('promotion')
            ->from(GiftPromotion::class, 'promotion')
            ->where('promotion.minimumAmount <= :price')
            ->setParameter('price', $minPrice)
            ->orderBy('promotion.minimumAmount', 'DESC')
            ->getQuery()
            ->getResult();

        foreach ($gifts as $gift) {
            if ($gift->isSuitableByDate($now) && $gift->isSuitableByPrice($minPrice)) {
                return $gift;
            }
        }

        return null;
    }

    public function save(Promotion $promotion, bool $flush = false): void
    {
        $this->getEntityManager()->persist($promotion);

        if ($flush) {
            $this->getEntityManager()->flush();
        }
    }
}
