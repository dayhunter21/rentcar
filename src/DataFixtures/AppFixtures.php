<?php

namespace App\DataFixtures;

use App\Entity\User;
use App\Entity\Vehicle;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class AppFixtures extends Fixture
{
    public function __construct(private UserPasswordHasherInterface $passwordHasher)
    {
    }

    public function load(ObjectManager $manager): void
    {
        // Admin user
        $admin = new User();
        $admin->setEmail('admin@example.com');
        $admin->setFirstName('Admin');
        $admin->setLastName('User');
        $admin->setRoles(['ROLE_ADMIN']);
        $admin->setPhone(null);
        $admin->setIsBanned(false);
        $hashed = $this->passwordHasher->hashPassword($admin, 'AdminPass123!');
        $admin->setPassword($hashed);
        $manager->persist($admin);

        // Sample vehicles
        $vehiclesData = [
            ['Toyota', 'Corolla', 2019, 'Petrol', 45000, 35.50],
            ['Peugeot', '208', 2021, 'Diesel', 20000, 28.00],
            ['Renault', 'Clio', 2020, 'Hybrid', 15000, 30.00],
        ];

        foreach ($vehiclesData as [$brand, $model, $year, $fuel, $mileage, $price]) {
            $v = new Vehicle();
            $v->setBrand($brand);
            $v->setModel($model);
            $v->setYear($year);
            $v->setFuel($fuel);
            $v->setMileage($mileage);
            $v->setPricePerDay((float) $price);
            $v->setIsAvailable(true);
            $v->setDescription(sprintf('%s %s, excellent condition.', $brand, $model));
            $manager->persist($v);
        }

        $manager->flush();
    }
}
