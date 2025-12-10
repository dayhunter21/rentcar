<?php

namespace App\Controller\Admin;

use App\Service\StatisticsService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin')]
#[IsGranted('ROLE_ADMIN')]
class AdminDashboardController extends AbstractController
{
    public function __construct(private StatisticsService $statisticsService)
    {
    }

    #[Route('', name: 'admin_dashboard')]
    public function index(): Response
    {
        $statistics = $this->statisticsService->getDashboardStatistics();
        $urgentReservations = $this->statisticsService->getUrgentReservations();
        $unavailableVehicles = $this->statisticsService->getUnavailableVehicles();

        return $this->render('admin/dashboard.html.twig', [
            'stats' => $statistics,
            'urgentReservations' => $urgentReservations,
            'unavailableVehicles' => $unavailableVehicles,
        ]);
    }
}
