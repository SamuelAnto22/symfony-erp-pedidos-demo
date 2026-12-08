<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Producto;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Producto>
 */
class ProductoRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Producto::class);
    }

    /**
     * @return Producto[]
     */
    public function findStockBajo(): array
    {
        return $this->createQueryBuilder('p')
            ->where('p.activo = :activo')
            ->andWhere('p.stockActual <= p.stockMinimo')
            ->setParameter('activo', true)
            ->orderBy('p.stockActual', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
