<?php

namespace App\Controller\Admin;

use App\Entity\Vehicle;
use App\Form\VehicleType;
use App\Repository\VehicleRepository;
use App\Service\VehicleService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/vehicles')]
#[IsGranted('ROLE_ADMIN')]
class VehicleController extends AbstractController
{
    public function __construct(
        private VehicleRepository $vehicleRepository,
        private VehicleService $vehicleService,
        private EntityManagerInterface $entityManager
    ) {
    }

    #[Route('', name: 'admin_vehicles_list')]
    public function list(Request $request): Response
    {
        $brand = $request->query->get('brand');
        $fuel = $request->query->get('fuel');
        $maxPrice = $request->query->get('maxPrice');

        $vehicles = $this->vehicleService->searchVehicles($brand, $fuel, $maxPrice ? (float)$maxPrice : null);

        return $this->render('admin/vehicle/list.html.twig', [
            'vehicles' => $vehicles,
            'filters' => ['brand' => $brand, 'fuel' => $fuel, 'maxPrice' => $maxPrice],
        ]);
    }

    #[Route('/create', name: 'admin_vehicle_create', methods: ['GET', 'POST'])]
    public function create(Request $request): Response
    {
        $vehicle = new Vehicle();
        $form = $this->createForm(VehicleType::class, $vehicle);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->vehicleService->createVehicle(
                $vehicle->getBrand(),
                $vehicle->getModel(),
                $vehicle->getYear(),
                $vehicle->getFuel(),
                $vehicle->getMileage(),
                $vehicle->getPricePerDay(),
                $vehicle->getDescription()
            );

            $this->addFlash('success', 'Véhicule créé avec succès!');
            return $this->redirectToRoute('admin_vehicles_list');
        }

        return $this->render('admin/vehicle/form.html.twig', [
            'form' => $form,
            'title' => 'Ajouter un véhicule'
        ]);
    }

    #[Route('/{id}/edit', name: 'admin_vehicle_edit', methods: ['GET', 'POST'])]
    public function edit(Vehicle $vehicle, Request $request): Response
    {
        $form = $this->createForm(VehicleType::class, $vehicle);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->vehicleService->updateVehicle($vehicle);
            $this->addFlash('success', 'Véhicule mis à jour avec succès!');
            return $this->redirectToRoute('admin_vehicles_list');
        }

        return $this->render('admin/vehicle/form.html.twig', [
            'form' => $form,
            'vehicle' => $vehicle,
            'title' => 'Modifier un véhicule'
        ]);
    }

    #[Route('/{id}/toggle', name: 'admin_vehicle_toggle', methods: ['POST'])]
    public function toggleAvailability(Vehicle $vehicle, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('toggle' . $vehicle->getId(), $request->request->get('_token'))) {
            $this->addFlash('error', 'Jeton CSRF invalide.');
            return $this->redirectToRoute('admin_vehicles_list');
        }

        $this->vehicleService->toggleAvailability($vehicle);
        $status = $vehicle->isAvailable() ? 'disponible' : 'indisponible';
        $this->addFlash('success', "Véhicule marqué comme $status.");

        return $this->redirectToRoute('admin_vehicles_list');
    }

    #[Route('/{id}/delete', name: 'admin_vehicle_delete', methods: ['POST'])]
    public function delete(Vehicle $vehicle, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('delete' . $vehicle->getId(), $request->request->get('_token'))) {
            $this->addFlash('error', 'Jeton CSRF invalide.');
            return $this->redirectToRoute('admin_vehicles_list');
        }

        $this->vehicleService->deleteVehicle($vehicle);
        $this->addFlash('success', 'Véhicule supprimé avec succès!');

        return $this->redirectToRoute('admin_vehicles_list');
    }
}
