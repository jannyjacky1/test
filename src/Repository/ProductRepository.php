<?php

namespace App\Repository;

use App\Entity\Catalog\ProductInterface;

class ProductRepository
{
    /**
     * @param int[] $ids
     * @return array<int,ProductInterface>
     */
    public function findByIds(array $ids): array
    {
        return [];
    }
}
