<?php

namespace App\Controller\Client;

use App\Entity\Vehicle;
use App\Entity\Reservation;
use App\Repository\ReservationRepository;
use App\Repository\VehicleRepository;
use App\Service\ReservationService;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

#[Route('/reservations')]
#[IsGranted('ROLE_USER')]
class ReservationController extends AbstractController
{
    public function __construct(
        private ReservationService $reservationService,
        private ReservationRepository $reservationRepository,
        private VehicleRepository $vehicleRepository,
        private \App\Service\PaymentGatewayInterface $paymentGateway,
        private \Doctrine\ORM\EntityManagerInterface $em,
        private \Symfony\Component\Mailer\MailerInterface $mailer
    ) {
    }

    #[Route('/{id}/pay', name: 'client_reservation_pay', methods: ['GET', 'POST'])]
    public function pay(Reservation $reservation, Request $request): Response
    {
        if ($reservation->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        if (!in_array($reservation->getStatus(), ['pending'])) {
            $this->addFlash('error', 'Cette réservation ne peut être payée.');
            return $this->redirectToRoute('client_reservation_detail', ['id' => $reservation->getId()]);
        }

        // Prevent double payment (idempotency)
        if ($reservation->getPayment() !== null) {
            $this->addFlash('error', 'Cette réservation a déjà été payée.');
            return $this->redirectToRoute('client_reservation_detail', ['id' => $reservation->getId()]);
        }

        $form = $this->createForm(\App\Form\PaymentCheckoutType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            if (!$form->isValid()) {
                $this->addFlash('error', 'Formulaire invalide. Veuillez réessayer.');
                return $this->render('client/reservation/pay.html.twig', [
                    'reservation' => $reservation,
                    'form' => $form->createView(),
                ]);
            }

            $data = $form->getData();
            $method = $data['method'] ?? 'card';

            // Server-side amount verification
            $amount = $reservation->getTotalPrice();

            $payment = new \App\Entity\Payment();
            $payment->setReservation($reservation);
            $payment->setAmount($amount);
            $payment->setMethod($method);
            $payment->setStatus('pending');

            $this->em->persist($payment);
            $this->em->flush();

            // Charge via gateway
            try {
                $success = $this->paymentGateway->charge($payment);
            } catch (\Throwable $e) {
                $this->get('logger')->error('Payment charge failed: ' . $e->getMessage());
                $success = false;
            }

            if ($success) {
                // Automatically confirm reservation on successful payment
                $this->reservationService->confirmReservation($reservation);

                // Create an Invoice for this reservation
                $invoice = new \App\Entity\Invoice();
                $invoice->setReservation($reservation);
                $invoice->setAmount($amount);
                $invoice->setIssuedAt(new \DateTimeImmutable());
                // Mark invoice as paid since payment succeeded
                $invoice->setStatus('paid');

                $this->em->persist($invoice);
                $this->em->flush();

                // Generate PDF if Dompdf is available
                $pdfGenerated = false;
                if (class_exists(\Dompdf\Dompdf::class)) {
                    $html = $this->renderView('admin/invoice/pdf.html.twig', ['invoice' => $invoice]);
                    $dompdf = new \Dompdf\Dompdf(['chroot' => $this->getParameter('kernel.project_dir') . '/public']);
                    $dompdf->loadHtml($html);
                    $dompdf->setPaper('A4', 'portrait');
                    $dompdf->render();

                    $pdf = $dompdf->output();
                    $filename = sprintf('facture_%d.pdf', $invoice->getId());

                    $uploadDir = $this->getParameter('kernel.project_dir') . '/public/uploads/invoices';
                    if (!is_dir($uploadDir)) {
                        mkdir($uploadDir, 0755, true);
                    }

                    file_put_contents($uploadDir . '/' . $filename, $pdf);
                    $invoice->setFilename('uploads/invoices/' . $filename);
                    $this->em->flush();

                    $pdfGenerated = true;
                }

                // Send email with PDF if available
                try {
                    $email = (new \Symfony\Component\Mime\Email())
                        ->from('no-reply@carrental.local')
                        ->to($this->getUser()->getEmail())
                        ->subject('Votre facture de réservation #' . $reservation->getId())
                        ->text('Merci pour votre paiement. Vous trouverez votre facture en pièce jointe.')
                    ;

                    if ($pdfGenerated) {
                        $email->attachFromPath($this->getParameter('kernel.project_dir') . '/public/' . $invoice->getFilename(), basename($invoice->getFilename()), 'application/pdf');
                    }

                    $this->mailer->send($email);
                } catch (\Throwable $e) {
                    $this->get('logger')->warning('Failed to send invoice email: ' . $e->getMessage());
                }

                $this->addFlash('success', 'Paiement effectué et réservation confirmée. Une facture a été générée et envoyée.');
                // Redirect to the invoice page so user can immediately view/download it
                return $this->redirectToRoute('client_reservation_invoice', ['id' => $reservation->getId()]);
            }

            $this->addFlash('error', 'Le paiement a échoué.');
            return $this->redirectToRoute('client_reservation_detail', ['id' => $reservation->getId()]);
        }

        return $this->render('client/reservation/pay.html.twig', [
            'reservation' => $reservation,
            'form' => $form->createView(),
        ]);
    }

    #[Route('/{id}/invoice', name: 'client_reservation_invoice')]
    public function invoice(Reservation $reservation): Response
    {
        if ($reservation->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        $invoice = $reservation->getInvoice();

        return $this->render('client/reservation/invoice.html.twig', [
            'reservation' => $reservation,
            'invoice' => $invoice,
        ]);
    }

    #[Route('/invoice/{id}/download', name: 'client_reservation_invoice_download')]
    public function invoiceDownload(\App\Entity\Invoice $invoice): Response
    {
        $reservation = $invoice->getReservation();
        if ($reservation->getUser() !== $this->getUser()) {
            throw $this->createAccessDeniedException();
        }

        // If PDF already generated, serve it
        if ($invoice->getFilename()) {
            $path = $this->getParameter('kernel.project_dir') . '/public/' . $invoice->getFilename();
            if (file_exists($path)) {
                return $this->file($path, basename($path));
            }
        }

        // Otherwise try to generate on demand
        if (!class_exists(\Dompdf\Dompdf::class)) {
            $this->addFlash('error', 'Dompdf n\'est pas installé. Lancez : composer require dompdf/dompdf');
            return $this->redirectToRoute('client_reservation_invoice', ['id' => $reservation->getId()]);
        }

        $html = $this->renderView('admin/invoice/pdf.html.twig', ['invoice' => $invoice]);
        $dompdf = new \Dompdf\Dompdf(['chroot' => $this->projectDir . '/public']);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $pdf = $dompdf->output();
        $filename = sprintf('facture_%d.pdf', $invoice->getId());

        $uploadDir = $this->projectDir . '/public/uploads/invoices';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }

        file_put_contents($uploadDir . '/' . $filename, $pdf);
        $invoice->setFilename('uploads/invoices/' . $filename);
        $this->em->flush();

        return $this->file($uploadDir . '/' . $filename, $filename);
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
        $vehicle = $this->vehicleRepository->find($vehicleId);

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
