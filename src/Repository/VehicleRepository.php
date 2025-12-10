<?php

namespace App\Repository;

use App\Entity\Vehicle;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Vehicle>
 */
class VehicleRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Vehicle::class);
    }

    /**
     * Recherche les véhicules disponibles
     */
    public function findAvailable(): array
    {
        return $this->createQueryBuilder('v')
            ->andWhere('v.isAvailable = :isAvailable')
            ->setParameter('isAvailable', true)
            ->orderBy('v.brand', 'ASC')
            ->addOrderBy('v.model', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Recherche avec filtres
     */
    public function findByFilters(?string $brand = null, ?string $fuel = null, ?float $maxPrice = null): array
    {
        $qb = $this->createQueryBuilder('v')
            ->andWhere('v.isAvailable = :isAvailable')
            ->setParameter('isAvailable', true);

        if ($brand) {
            $qb->andWhere('v.brand LIKE :brand')
                ->setParameter('brand', '%' . $brand . '%');
        }

        if ($fuel) {
            $qb->andWhere('v.fuel = :fuel')
                ->setParameter('fuel', $fuel);
        }

        if ($maxPrice) {
            $qb->andWhere('v.pricePerDay <= :maxPrice')
                ->setParameter('maxPrice', $maxPrice);
        }

        return $qb->orderBy('v.pricePerDay', 'ASC')
            ->getQuery()
            ->getResult();
    }
}
