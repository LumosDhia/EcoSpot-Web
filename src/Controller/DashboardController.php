<?php

declare(strict_types=1);

namespace App\Controller;

use App\Enum\TicketStatus;
use App\Repository\TicketRepository;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class DashboardController extends AbstractController
{
    public function __construct(
        private readonly TicketRepository $ticketRepository
    ) {
    }

    #[Route('/dashboard', name: 'dashboard', methods: ['GET'])]
    public function index(): Response
    {
        $this->denyAccessUnlessGranted('ROLE_USER');

        if ($this->isGranted('ROLE_ADMIN')) {
            return $this->redirectToRoute('admin_dashboard');
        }
        if ($this->isGranted('ROLE_NGO')) {
            return $this->redirectToRoute('ngo_dashboard');
        }

        $myTicketsCount = 0;
        $openCount = 0;
        $doneCount = 0;
        /** @var \App\Entity\User|null $user */
        $user = $this->getUser();
        if ($user) {
            $tickets = $this->ticketRepository->findByUser($user);
            $myTicketsCount = \count($tickets);
            foreach ($tickets as $ticket) {
                if ($ticket->getStatus() === TicketStatus::COMPLETED) {
                    $doneCount++;
                } elseif ($ticket->getStatus() !== TicketStatus::REFUSED) {
                    $openCount++;
                }
            }
        }

        return $this->render('dashboard/index.html.twig', [
            'my_tickets_count' => $myTicketsCount,
            'open_count' => $openCount,
            'done_count' => $doneCount,
            'community_count' => $this->ticketRepository->countByStatus(TicketStatus::PUBLISHED),
        ]);
    }
}
