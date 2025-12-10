<?php

namespace App\Repository;

use App\Entity\Reservation;
use App\Entity\Vehicle;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Reservation>
 */
class ReservationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Reservation::class);
    }

    /**
     * Vérifie si un véhicule est disponible pour les dates données
     */
    public function isVehicleAvailable(Vehicle $vehicle, \DateTimeImmutable $startDate, \DateTimeImmutable $endDate): bool
    {
        $conflicting = $this->createQueryBuilder('r')
            ->andWhere('r.vehicle = :vehicle')
            ->andWhere('r.status IN (:statuses)')
            ->andWhere('r.startDate < :endDate')
            ->andWhere('r.endDate > :startDate')
            ->setParameter('vehicle', $vehicle)
            ->setParameter('statuses', ['pending', 'confirmed', 'completed'])
            ->setParameter('startDate', $startDate)
            ->setParameter('endDate', $endDate)
            ->getQuery()
            ->getResult();

        return empty($conflicting);
    }

    /**
     * Récupère les réservations en attente
     */
    public function findPending(): array
    {
        return $this->createQueryBuilder('r')
            ->andWhere('r.status = :status')
            ->setParameter('status', 'pending')
            ->orderBy('r.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Récupère les réservations d'un client
     */
    public function findByUser($user): array
    {
        return $this->createQueryBuilder('r')
            ->andWhere('r.user = :user')
            ->setParameter('user', $user)
            ->orderBy('r.startDate', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
