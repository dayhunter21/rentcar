<?php

namespace App\Service;

use App\Repository\PaymentRepository;
use App\Repository\ReservationRepository;
use App\Repository\UserRepository;
use App\Repository\VehicleRepository;

class StatisticsService
{
    public function __construct(
        private VehicleRepository $vehicleRepository,
        private ReservationRepository $reservationRepository,
        private UserRepository $userRepository,
        private PaymentRepository $paymentRepository
    ) {
    }

    /**
     * Récupère les statistiques globales du dashboard
     */
    public function getDashboardStatistics(): array
    {
        return [
            'totalVehicles' => count($this->vehicleRepository->findAll()),
            'availableVehicles' => count($this->vehicleRepository->findAvailable()),
            'totalCustomers' => count($this->userRepository->findAll()),
            'bannedCustomers' => count($this->userRepository->createQueryBuilder('u')
                ->andWhere('u.isBanned = :isBanned')
                ->setParameter('isBanned', true)
                ->getQuery()
                ->getResult()),
            'totalReservations' => count($this->reservationRepository->findAll()),
            'pendingReservations' => count($this->reservationRepository->findPending()),
            'totalRevenue' => $this->paymentRepository->getTotalRevenue(),
        ];
    }

    /**
     * Récupère les revenus mensuels
     */
    public function getMonthlyRevenue(\DateTime $month): string
    {
        return $this->paymentRepository->getMonthlyRevenue($month);
    }

    /**
     * Récupère les véhicules indisponibles
     */
    public function getUnavailableVehicles(): array
    {
        return $this->vehicleRepository->createQueryBuilder('v')
            ->andWhere('v.isAvailable = :isAvailable')
            ->setParameter('isAvailable', false)
            ->getQuery()
            ->getResult();
    }

    /**
     * Récupère les réservations récentes urgentes
     */
    public function getUrgentReservations(): array
    {
        $tomorrow = (new \DateTime())->modify('+1 day');

        return $this->reservationRepository->createQueryBuilder('r')
            ->andWhere('r.startDate <= :tomorrow')
            ->andWhere('r.status IN (:statuses)')
            ->setParameter('tomorrow', $tomorrow)
            ->setParameter('statuses', ['pending', 'confirmed'])
            ->orderBy('r.startDate', 'ASC')
            ->setMaxResults(5)
            ->getQuery()
            ->getResult();
    }
}
