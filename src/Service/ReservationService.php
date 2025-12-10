<?php

namespace App\Service;

use App\Entity\Reservation;
use App\Entity\Vehicle;
use App\Repository\ReservationRepository;
use Doctrine\ORM\EntityManagerInterface;

class ReservationService
{
    public function __construct(
        private ReservationRepository $reservationRepository,
        private EntityManagerInterface $entityManager
    ) {
    }

    /**
     * Crée une nouvelle réservation
     */
    public function createReservation(
        $user,
        Vehicle $vehicle,
        \DateTimeImmutable $startDate,
        \DateTimeImmutable $endDate
    ): Reservation {
        // Vérifier la disponibilité
        if (!$this->isVehicleAvailable($vehicle, $startDate, $endDate)) {
            throw new \Exception('Véhicule non disponible pour ces dates');
        }

        $reservation = new Reservation();
        $reservation->setUser($user);
        $reservation->setVehicle($vehicle);
        $reservation->setStartDate($startDate);
        $reservation->setEndDate($endDate);
        $reservation->setTotalPrice($this->calculateTotalPrice($vehicle, $startDate, $endDate));
        $reservation->setStatus('pending');

        $this->entityManager->persist($reservation);
        $this->entityManager->flush();

        return $reservation;
    }

    /**
     * Confirme une réservation
     */
    public function confirmReservation(Reservation $reservation): void
    {
        $reservation->setStatus('confirmed');
        $reservation->setUpdatedAt(new \DateTimeImmutable());
        $this->entityManager->flush();
    }

    /**
     * Rejette une réservation
     */
    public function rejectReservation(Reservation $reservation): void
    {
        $reservation->setStatus('rejected');
        $reservation->setUpdatedAt(new \DateTimeImmutable());
        $this->entityManager->flush();
    }

    /**
     * Annule une réservation
     */
    public function cancelReservation(Reservation $reservation): void
    {
        $reservation->setStatus('cancelled');
        $reservation->setUpdatedAt(new \DateTimeImmutable());
        $this->entityManager->flush();
    }

    /**
     * Met à jour les dates d'une réservation
     */
    public function updateReservationDates(
        Reservation $reservation,
        \DateTimeImmutable $newStartDate,
        \DateTimeImmutable $newEndDate
    ): void {
        if (!$this->isVehicleAvailable($reservation->getVehicle(), $newStartDate, $newEndDate, $reservation)) {
            throw new \Exception('Véhicule non disponible pour ces nouvelles dates');
        }

        $reservation->setStartDate($newStartDate);
        $reservation->setEndDate($newEndDate);
        $reservation->setTotalPrice($this->calculateTotalPrice(
            $reservation->getVehicle(),
            $newStartDate,
            $newEndDate
        ));
        $reservation->setUpdatedAt(new \DateTimeImmutable());

        $this->entityManager->flush();
    }

    /**
     * Vérifie si un véhicule est disponible
     */
    public function isVehicleAvailable(
        Vehicle $vehicle,
        \DateTimeImmutable $startDate,
        \DateTimeImmutable $endDate,
        ?Reservation $currentReservation = null
    ): bool {
        $conflicting = $this->reservationRepository->createQueryBuilder('r')
            ->andWhere('r.vehicle = :vehicle')
            ->andWhere('r.status IN (:statuses)')
            ->andWhere('r.startDate < :endDate')
            ->andWhere('r.endDate > :startDate')
            ->setParameter('vehicle', $vehicle)
            ->setParameter('statuses', ['pending', 'confirmed'])
            ->setParameter('startDate', $startDate)
            ->setParameter('endDate', $endDate)
            ->getQuery()
            ->getResult();

        if ($currentReservation) {
            $conflicting = array_filter($conflicting, fn($r) => $r->getId() !== $currentReservation->getId());
        }

        return empty($conflicting);
    }

    /**
     * Calcule le prix total d'une réservation
     */
    public function calculateTotalPrice(
        Vehicle $vehicle,
        \DateTimeImmutable $startDate,
        \DateTimeImmutable $endDate
    ): string {
        $days = (int) $endDate->diff($startDate)->format('%d');
        $days = max(1, $days);

        $price = (float) $vehicle->getPricePerDay() * $days;

        return number_format($price, 2, '.', '');
    }

    /**
     * Récupère les réservations en attente
     */
    public function getPendingReservations(): array
    {
        return $this->reservationRepository->findPending();
    }
}
