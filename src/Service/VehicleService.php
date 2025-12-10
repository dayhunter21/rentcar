<?php

namespace App\Service;

use App\Entity\Vehicle;
use App\Repository\VehicleRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\File\UploadedFile;

class VehicleService
{
    private string $vehicleImagePath = 'uploads/vehicles';

    public function __construct(
        private VehicleRepository $vehicleRepository,
        private EntityManagerInterface $entityManager,
        private string $projectDir
    ) {
    }

    /**
     * Crée un nouveau véhicule
     */
    public function createVehicle(
        string $brand,
        string $model,
        int $year,
        string $fuel,
        int $mileage,
        string $pricePerDay,
        string $description = ''
    ): Vehicle {
        $vehicle = new Vehicle();
        $vehicle->setBrand($brand);
        $vehicle->setModel($model);
        $vehicle->setYear($year);
        $vehicle->setFuel($fuel);
        $vehicle->setMileage($mileage);
        $vehicle->setPricePerDay($pricePerDay);
        $vehicle->setDescription($description);
        $vehicle->setIsAvailable(true);

        $this->entityManager->persist($vehicle);
        $this->entityManager->flush();

        return $vehicle;
    }

    /**
     * Met à jour un véhicule
     */
    public function updateVehicle(Vehicle $vehicle): void
    {
        $vehicle->setUpdatedAt(new \DateTimeImmutable());
        $this->entityManager->flush();
    }

    /**
     * Supprime un véhicule
     */
    public function deleteVehicle(Vehicle $vehicle): void
    {
        $this->entityManager->remove($vehicle);
        $this->entityManager->flush();
    }

    /**
     * Ajoute une photo au véhicule
     */
    public function addVehicleImage(Vehicle $vehicle, UploadedFile $file): string
    {
        $originalFilename = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $safeFilename = transliterator_transliterate('Any-Latin; Latin-ASCII; [^A-Za-z0-9_] remove; Lower()', $originalFilename);
        $newFilename = $safeFilename . '-' . uniqid() . '.' . $file->guessExtension();

        $uploadDir = $this->projectDir . '/public/' . $this->vehicleImagePath;
        
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        $file->move($uploadDir, $newFilename);

        return $this->vehicleImagePath . '/' . $newFilename;
    }

    /**
     * Récupère les véhicules disponibles
     */
    public function getAvailableVehicles(): array
    {
        return $this->vehicleRepository->findAvailable();
    }

    /**
     * Recherche avec filtres
     */
    public function searchVehicles(?string $brand = null, ?string $fuel = null, ?float $maxPrice = null): array
    {
        return $this->vehicleRepository->findByFilters($brand, $fuel, $maxPrice);
    }

    /**
     * Change la disponibilité d'un véhicule
     */
    public function toggleAvailability(Vehicle $vehicle): void
    {
        $vehicle->setIsAvailable(!$vehicle->isAvailable());
        $this->updateVehicle($vehicle);
    }
}
