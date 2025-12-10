<?php

namespace App\Controller\Admin;

use App\Repository\ReservationRepository;
use App\Service\ReservationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Entity\Reservation;

#[Route('/admin/reservations')]
#[IsGranted('ROLE_ADMIN')]
class ReservationController extends AbstractController
{
    public function __construct(
        private ReservationRepository $reservationRepository,
        private ReservationService $reservationService
    ) {
    }

    #[Route('', name: 'admin_reservations_list')]
    public function list(Request $request): Response
    {
        $status = $request->query->get('status', 'all');
        $query = $this->reservationRepository->createQueryBuilder('r');

        if ($status !== 'all') {
            $query->andWhere('r.status = :status')
                ->setParameter('status', $status);
        }

        $reservations = $query->orderBy('r.createdAt', 'DESC')
            ->getQuery()
            ->getResult();

        return $this->render('admin/reservation/list.html.twig', [
            'reservations' => $reservations,
            'currentStatus' => $status,
        ]);
    }

    #[Route('/{id}/confirm', name: 'admin_reservation_confirm', methods: ['POST'])]
    public function confirm(Reservation $reservation, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('confirm' . $reservation->getId(), $request->request->get('_token'))) {
            $this->addFlash('error', 'Jeton CSRF invalide.');
            return $this->redirectToRoute('admin_reservations_list');
        }

        $this->reservationService->confirmReservation($reservation);
        $this->addFlash('success', 'Réservation confirmée!');

        return $this->redirectToRoute('admin_reservations_list');
    }

    #[Route('/{id}/reject', name: 'admin_reservation_reject', methods: ['POST'])]
    public function reject(Reservation $reservation, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('reject' . $reservation->getId(), $request->request->get('_token'))) {
            $this->addFlash('error', 'Jeton CSRF invalide.');
            return $this->redirectToRoute('admin_reservations_list');
        }

        $this->reservationService->rejectReservation($reservation);
        $this->addFlash('success', 'Réservation rejetée!');

        return $this->redirectToRoute('admin_reservations_list');
    }

    #[Route('/{id}/view', name: 'admin_reservation_view')]
    public function view(Reservation $reservation): Response
    {
        return $this->render('admin/reservation/view.html.twig', [
            'reservation' => $reservation,
        ]);
    }
}
