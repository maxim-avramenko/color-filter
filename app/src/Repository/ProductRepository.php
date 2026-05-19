<?php

namespace App\Repository;

use App\Entity\Product;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Product>
 */
class ProductRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Product::class);
    }

    /**
     * Поиск товаров по близости цвета (LAB)
     *
     * @param float $l LAB L
     * @param float $a LAB A
     * @param float $b LAB B
     * @param float $deltaE Максимальное отклонение ΔE (например 10)
     * @return Product[]
     */
    public function findBySimilarColor(
        float $l,
        float $a,
        float $b,
        float $deltaE = 10
    ): array {
        $conn = $this->getEntityManager()->getConnection();

        // Используем формулу ΔE76:
        // ΔE = sqrt( (L1-L2)^2 + (A1-A2)^2 + (B1-B2)^2 )
        $sql = "
            SELECT 
                *,
                sqrt(
                    power(color_l - :l, 2) +
                    power(color_a - :a, 2) +
                    power(color_b - :b, 2)
                ) AS delta
            FROM product
            WHERE 
                sqrt(
                    power(color_l - :l, 2) +
                    power(color_a - :a, 2) +
                    power(color_b - :b, 2)
                ) <= :deltaE
            ORDER BY delta ASC
        ";

        $stmt = $conn->prepare($sql);
        $results = $stmt->executeQuery([
            'l' => $l,
            'a' => $a,
            'b' => $b,
            'deltaE' => $deltaE,
        ])->fetchAllAssociative();

        // Превращаем array → объекты Product
        $products = [];
        foreach ($results as $row) {
            $product = $this->find($row['id']);
            if ($product) {
                $products[] = $product;
            }
        }

        return $products;
    }
}