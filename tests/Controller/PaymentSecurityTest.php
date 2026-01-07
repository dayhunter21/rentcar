<?php

namespace App\Tests\Controller;

use App\Entity\User;
use App\Entity\Vehicle;
use App\Entity\Reservation;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class PaymentSecurityTest extends WebTestCase
{
    public function testInvalidCsrfBlocksPayment(): void
    {
        $client = static::createClient();
        $container = static::getContainer();
        $em = $container->get('doctrine')->getManager();

        $user = new User();
        $user->setEmail('csrf@example.com');
        $user->setFirstName('Csrf');
        $user->setLastName('User');
        $user->setPassword('x');
        $em->persist($user);

        $vehicle = new Vehicle();
        $vehicle->setBrand('CSRF');
        $vehicle->setModel('Car');
        $vehicle->setYear(2020);
        $vehicle->setFuel('essence');
        $vehicle->setMileage(100);
        $vehicle->setPricePerDay('10.00');
        $vehicle->setIsAvailable(true);
        $em->persist($vehicle);

        $reservation = new Reservation();
        $reservation->setUser($user);
        $reservation->setVehicle($vehicle);
        $reservation->setStartDate(new \DateTimeImmutable('2026-01-10'));
        $reservation->setEndDate(new \DateTimeImmutable('2026-01-11'));
        $reservation->setTotalPrice('10.00');
        $reservation->setStatus('pending');
        $em->persist($reservation);

        $em->flush();

        $client->loginUser($user);

        // POST directly with invalid _token
        $client->request('POST', '/reservations/'.$reservation->getId().'/pay', [
            'payment_checkout' => ['method' => 'card', '_token' => 'invalid']
        ]);

        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('.alert', 'Formulaire invalide');
    }

    public function testDoublePaymentIsBlocked(): void
    {
        $client = static::createClient();
        $container = static::getContainer();
        $em = $container->get('doctrine')->getManager();

        $user = new User();
        $user->setEmail('double@example.com');
        $user->setFirstName('Double');
        $user->setLastName('User');
        $user->setPassword('x');
        $em->persist($user);

        $vehicle = new Vehicle();
        $vehicle->setBrand('DOUBLE');
        $vehicle->setModel('Car');
        $vehicle->setYear(2020);
        $vehicle->setFuel('essence');
        $vehicle->setMileage(100);
        $vehicle->setPricePerDay('10.00');
        $vehicle->setIsAvailable(true);
        $em->persist($vehicle);

        $reservation = new Reservation();
        $reservation->setUser($user);
        $reservation->setVehicle($vehicle);
        $reservation->setStartDate(new \DateTimeImmutable('2026-01-10'));
        $reservation->setEndDate(new \DateTimeImmutable('2026-01-11'));
        $reservation->setTotalPrice('10.00');
        $reservation->setStatus('pending');
        $em->persist($reservation);

        $em->flush();

        $client->loginUser($user);

        // First payment (simulate via form submission)
        $crawler = $client->request('GET', '/reservations/'.$reservation->getId().'/pay');
        $form = $crawler->selectButton('Payer maintenant')->form();
        $form['payment_checkout[method]'] = 'card';
        $client->submit($form);
        $client->followRedirect();

        // Attempt second payment - should be blocked
        $client->request('GET', '/reservations/'.$reservation->getId().'/pay');
        $this->assertSelectorTextContains('.alert', 'déjà été payée');
    }

    public function testUnauthorizedInvoiceAccessIsForbidden(): void
    {
        $client = static::createClient();
        $container = static::getContainer();
        $em = $container->get('doctrine')->getManager();

        // Create two users
        $user1 = new User();
        $user1->setEmail('owner@example.com');
        $user1->setFirstName('Owner');
        $user1->setLastName('User');
        $user1->setPassword('x');
        $em->persist($user1);

        $user2 = new User();
        $user2->setEmail('other@example.com');
        $user2->setFirstName('Other');
        $user2->setLastName('User');
        $user2->setPassword('x');
        $em->persist($user2);

        $vehicle = new Vehicle();
        $vehicle->setBrand('OWNER');
        $vehicle->setModel('Car');
        $vehicle->setYear(2020);
        $vehicle->setFuel('essence');
        $vehicle->setMileage(100);
        $vehicle->setPricePerDay('10.00');
        $vehicle->setIsAvailable(true);
        $em->persist($vehicle);

        $reservation = new Reservation();
        $reservation->setUser($user1);
        $reservation->setVehicle($vehicle);
        $reservation->setStartDate(new \DateTimeImmutable('2026-01-10'));
        $reservation->setEndDate(new \DateTimeImmutable('2026-01-11'));
        $reservation->setTotalPrice('10.00');
        $reservation->setStatus('pending');
        $em->persist($reservation);

        $em->flush();

        // Make a payment and invoice for reservation
        $client->loginUser($user1);
        $crawler = $client->request('GET', '/reservations/'.$reservation->getId().'/pay');
        $form = $crawler->selectButton('Payer maintenant')->form();
        $form['payment_checkout[method]'] = 'card';
        $client->submit($form);
        $client->followRedirect();

        // Now login as user2 and attempt to access invoice page
        $client->loginUser($user2);
        $client->request('GET', '/reservations/'.$reservation->getId().'/invoice');

        $this->assertResponseStatusCodeSame(403);
    }
}
