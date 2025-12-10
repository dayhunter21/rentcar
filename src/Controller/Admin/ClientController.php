<?php

namespace App\Controller\Admin;

use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use App\Entity\User;

#[Route('/admin/clients')]
#[IsGranted('ROLE_ADMIN')]
class ClientController extends AbstractController
{
    public function __construct(
        private UserRepository $userRepository,
        private EntityManagerInterface $entityManager
    ) {
    }

    #[Route('', name: 'admin_clients_list')]
    public function list(): Response
    {
        $clients = $this->userRepository->createQueryBuilder('u')
            ->andWhere('u.roles NOT LIKE :admin')
            ->setParameter('admin', '%ROLE_ADMIN%')
            ->orderBy('u.createdAt', 'DESC')
            ->getQuery()
            ->getResult();

        return $this->render('admin/client/list.html.twig', [
            'clients' => $clients,
        ]);
    }

    #[Route('/{id}', name: 'admin_client_view')]
    public function view(User $user): Response
    {
        return $this->render('admin/client/view.html.twig', [
            'client' => $user,
        ]);
    }

    #[Route('/{id}/toggle-ban', name: 'admin_client_toggle_ban', methods: ['POST'])]
    public function toggleBan(User $user, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('ban' . $user->getId(), $request->request->get('_token'))) {
            $this->addFlash('error', 'Jeton CSRF invalide.');
            return $this->redirectToRoute('admin_clients_list');
        }

        $user->setIsBanned(!$user->isBanned());
        $this->entityManager->flush();

        $status = $user->isBanned() ? 'banné' : 'réactivé';
        $this->addFlash('success', "Client $status avec succès!");

        return $this->redirectToRoute('admin_clients_list');
    }
}
