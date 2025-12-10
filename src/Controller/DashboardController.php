<?php

namespace App\Controller;

use App\Repository\VehicleRepository;
use App\Repository\ReservationRepository;
use App\Service\StatisticsService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/dashboard')]
#[IsGranted('ROLE_USER')]
class DashboardController extends AbstractController
{
    #[Route('', name: 'app_dashboard')]
    public function dashboard(
        VehicleRepository $vehicleRepository,
        ReservationRepository $reservationRepository
    ): Response {
        if ($this->isGranted('ROLE_ADMIN')) {
            return $this->redirectToRoute('admin_dashboard');
        }

        $user = $this->getUser();
        $reservations = $reservationRepository->findByUser($user);

        return $this->render('dashboard/user_dashboard.html.twig', [
            'reservations' => $reservations,
            'totalVehicles' => count($vehicleRepository->findAvailable()),
        ]);
    }
}
