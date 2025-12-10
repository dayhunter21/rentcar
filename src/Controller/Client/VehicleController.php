<?php

namespace App\Controller\Client;

use App\Repository\VehicleRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use App\Service\VehicleService;

class VehicleController extends AbstractController
{
    public function __construct(private VehicleService $vehicleService)
    {
    }

    #[Route('/vehicles', name: 'client_vehicles_list')]
    public function list(Request $request): Response
    {
        $brand = $request->query->get('brand');
        $fuel = $request->query->get('fuel');
        $maxPrice = $request->query->get('maxPrice');

        $vehicles = $this->vehicleService->searchVehicles(
            $brand,
            $fuel,
            $maxPrice ? (float)$maxPrice : null
        );

        return $this->render('client/vehicle/list.html.twig', [
            'vehicles' => $vehicles,
            'filters' => ['brand' => $brand, 'fuel' => $fuel, 'maxPrice' => $maxPrice],
        ]);
    }

    #[Route('/vehicle/{id}', name: 'client_vehicle_detail')]
    public function detail(int $id, VehicleRepository $vehicleRepository): Response
    {
        $vehicle = $vehicleRepository->find($id);

        if (!$vehicle) {
            throw $this->createNotFoundException('Véhicule non trouvé');
        }

        return $this->render('client/vehicle/detail.html.twig', [
            'vehicle' => $vehicle,
        ]);
    }
}
