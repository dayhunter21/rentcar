<?php

namespace App\Tests\Controller;

use App\Entity\Reservation;
use App\Entity\Payment;
use App\Entity\User;
use App\Entity\Vehicle;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

class PaymentCheckoutTest extends WebTestCase
{
    public function testClientCanPayAndReservationIsConfirmed(): void
    {
        $client = static::createClient();
        $container = static::getContainer();
        $em = $container->get('doctrine')->getManager();

        // Create user
        $user = new User();
        $user->setEmail('paying@example.com');
        $user->setFirstName('Paying');
        $user->setLastName('User');
        $user->setPassword('not-used');
        $em->persist($user);

        // Create vehicle
        $vehicle = new Vehicle();
        $vehicle->setBrand('Test');
        $vehicle->setModel('Car');
        $vehicle->setYear(2020);
        $vehicle->setFuel('essence');
        $vehicle->setMileage(1000);
        $vehicle->setPricePerDay('50.00');
        $vehicle->setIsAvailable(true);
        $em->persist($vehicle);

        // Create reservation
        $reservation = new Reservation();
        $reservation->setUser($user);
        $reservation->setVehicle($vehicle);
        $reservation->setStartDate(new \DateTimeImmutable('2026-01-10'));
        $reservation->setEndDate(new \DateTimeImmutable('2026-01-12'));
        $reservation->setTotalPrice('100.00');
        $reservation->setStatus('pending');
        $em->persist($reservation);

        $em->flush();

        // Log in the user
        $client->loginUser($user);

        // Visit the payment page (GET)
        $crawler = $client->request('GET', '/reservations/'.$reservation->getId().'/pay');
        $this->assertResponseIsSuccessful();
        $this->assertSelectorTextContains('h1', 'Paiement de la réservation');

        // Submit the form via crawler
        $button = $crawler->selectButton('Payer maintenant');
        $form = $button->form();
        $form['payment_checkout[method]'] = 'card';

        $client->submit($form);

        // Should redirect (to invoice page)
        $this->assertTrue($client->getResponse()->isRedirection());
        $client->followRedirect();

        // The invoice page should be displayed
        $this->assertSelectorTextContains('h1', 'Facture');

        // Refresh entities
        $em->refresh($reservation);

        $payment = $em->getRepository(Payment::class)->findOneBy(['reservation' => $reservation]);
        $this->assertNotNull($payment, 'A payment record should be created.');
        $this->assertEquals('completed', $payment->getStatus());
        $this->assertEquals('confirmed', $reservation->getStatus());

        // Invoice should be created
        $invoice = $em->getRepository(\App\Entity\Invoice::class)->findOneBy(['reservation' => $reservation]);
        $this->assertNotNull($invoice, 'An invoice should be created after successful payment.');
        $this->assertEquals('paid', $invoice->getStatus(), 'Invoice status should be "paid" after successful payment.');

        // If Dompdf available, filename should be set
        if (class_exists(\Dompdf\Dompdf::class)) {
            $this->assertNotNull($invoice->getFilename());
        }
    }
}
