<?php

namespace App\Controller\Client;

use App\Entity\Vehicle;
use App\Entity\Reservation;
use App\Repository\ReservationRepository;
use App\Service\ReservationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/reservations')]
#[IsGranted('ROLE_USER')]
class ReservationController extends AbstractController
{
    public function __construct(
        private ReservationService $reservationService,
        private ReservationRepository $reservationRepository
    ) {
    }

    #[Route('', name: 'client_reservations_list')]
    public function myReservations(): Response
    {
        $user = $this->getUser();
        $reservations = $this->reservationRepository->findByUser($user);

        return $this->render('client/reservation/list.html.twig', [
            'reservations' => $reservations,
        ]);
    }

    #[Route('/create/{vehicleId}', name: 'client_reservation_create', methods: ['GET', 'POST'])]
    public function create(int $vehicleId, Request $request): Response
    {
        $vehicle = $this->getDoctrine()->getRepository(Vehicle::class)->find($vehicleId);

        if (!$vehicle || !$vehicle->isAvailable()) {
            $this->addFlash('error', 'Véhicule non disponible.');
            return $this->redirectToRoute('client_vehicles_list');
        }

        if ($request->isMethod('POST')) {
            try {
                $startDate = \DateTimeImmutable::createFromFormat('Y-m-d', $request->request->get('startDate'));
                $endDate = \DateTimeImmutable::createFromFormat('Y-m-d', $request->request->get('endDate'));

                if (!$startDate || !$endDate) {
                    throw new \Exception('Dates invalides');
                }

                if ($startDate > $endDate) {
                    throw new \Exception('La date de début doit être avant la date de fin');
                }

                $user = $this->getUser();
                $reservation = $this->reservationService->createReservation(
                    $user,
                    $vehicle,
                    $startDate,
                    $endDate
                );

                $this->addFlash('success', 'Réservation créée! En attente de confirmation.');
                return $this->redirectToRoute('client_reservations_list');
            } catch (\Exception $e) {
                $this->addFlash('error', 'Erreur: ' . $e->getMessage());
            }
        }

        return $this->render('client/reservation/create.html.twig', [
            'vehicle' => $vehicle,
        ]);
    }

    #[Route('/{id}/detail', name: 'client_reservation_detail')]
    public function detail(Reservation $reservation): Response
    {
        if ($reservation->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        return $this->render('client/reservation/detail.html.twig', [
            'reservation' => $reservation,
        ]);
    }

    #[Route('/{id}/cancel', name: 'client_reservation_cancel', methods: ['POST'])]
    public function cancel(Reservation $reservation, Request $request): Response
    {
        if ($reservation->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        if (!$this->isCsrfTokenValid('cancel' . $reservation->getId(), $request->request->get('_token'))) {
            $this->addFlash('error', 'Jeton CSRF invalide.');
            return $this->redirectToRoute('client_reservations_list');
        }

        if (in_array($reservation->getStatus(), ['pending', 'confirmed'])) {
            $this->reservationService->cancelReservation($reservation);
            $this->addFlash('success', 'Réservation annulée.');
        } else {
            $this->addFlash('error', 'Cette réservation ne peut pas être annulée.');
        }

        return $this->redirectToRoute('client_reservations_list');
    }
}
