<?php

namespace App\Controller;

use App\Entity\Project;
use App\Entity\Ticket;
use App\Repository\ProjectRepository;
use App\Repository\TicketRepository;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[IsGranted('ROLE_USER')]
class DashboardController extends AbstractController
{
    #[Route('/', name: 'app_home')]
    public function home(ProjectRepository $projectRepo): Response
    {
        return $this->redirectToRoute('app_dashboard');
    }

    #[Route('/dashboard', name: 'app_dashboard')]
    public function index(ProjectRepository $projectRepo, TicketRepository $ticketRepo): Response
    {
        $projects = $projectRepo->findAll();

        // Create default project if none exists
        if (empty($projects)) {
            return $this->redirectToRoute('app_project_create');
        }

        $project = $projects[0];
        $tickets = $ticketRepo->findBy(['project' => $project]);

        $grouped = [
            'backlog' => array_filter($tickets, fn($t) => $t->getStatus() === Ticket::STATUS_BACKLOG),
            'todo'    => array_filter($tickets, fn($t) => $t->getStatus() === Ticket::STATUS_TODO),
            'done'    => array_filter($tickets, fn($t) => $t->getStatus() === Ticket::STATUS_DONE),
        ];

        return $this->render('dashboard/index.html.twig', [
            'project'  => $project,
            'projects' => $projects,
            'grouped'  => $grouped,
            'tickets'  => $tickets,
        ]);
    }

    // ── API ENDPOINTS (called by Vue.js) ──────────────────────────

    #[Route('/api/tickets', name: 'api_tickets_list', methods: ['GET'])]
    public function apiList(Request $request, TicketRepository $repo): JsonResponse
    {
        $projectId = $request->query->getInt('project');
        $tickets = $repo->findBy(['project' => $projectId]);

        return $this->json(array_map(fn($t) => $this->serializeTicket($t), $tickets));
    }

    #[Route('/api/tickets', name: 'api_tickets_create', methods: ['POST'])]
    public function apiCreate(Request $request, EntityManagerInterface $em, ProjectRepository $projectRepo): JsonResponse
    {
        $data = json_decode($request->getContent(), true);

        $ticket = new Ticket();
        $ticket->setTitle($data['title']);
        $ticket->setDescription($data['description'] ?? null);
        $ticket->setStatus($data['status'] ?? Ticket::STATUS_BACKLOG);
        $ticket->setPriority($data['priority'] ?? Ticket::PRIORITY_MEDIUM);
        $ticket->setTag($data['tag'] ?? null);
        $ticket->setCreatedBy($this->getUser());

        $project = $projectRepo->find($data['projectId']);
        $ticket->setProject($project);

        // Generate reference
        $count = $em->getRepository(Ticket::class)->count(['project' => $project]);
        $ticket->setReference($project->getSlug() . '-' . str_pad($count + 1, 3, '0', STR_PAD_LEFT));

        $em->persist($ticket);
        $em->flush();

        return $this->json($this->serializeTicket($ticket), 201);
    }

    #[Route('/api/tickets/{id}/status', name: 'api_ticket_status', methods: ['PATCH'])]
    public function apiUpdateStatus(Ticket $ticket, Request $request, EntityManagerInterface $em): JsonResponse
    {
        $data = json_decode($request->getContent(), true);
        $ticket->setStatus($data['status']);
        $em->flush();

        return $this->json($this->serializeTicket($ticket));
    }

    #[Route('/api/tickets/{id}', name: 'api_ticket_delete', methods: ['DELETE'])]
    public function apiDelete(Ticket $ticket, EntityManagerInterface $em): JsonResponse
    {
        $em->remove($ticket);
        $em->flush();

        return $this->json(['success' => true]);
    }

    #[Route('/api/users', name: 'api_users_list', methods: ['GET'])]
    public function apiUsers(UserRepository $repo): JsonResponse
    {
        return $this->json(array_map(fn($u) => [
            'id'       => $u->getId(),
            'fullName' => $u->getFullName(),
            'initials' => $u->getInitials(),
            'color'    => $u->getAvatarColor(),
        ], $repo->findBy(['isActive' => true])));
    }

    private function serializeTicket(Ticket $t): array
    {
        return [
            'id'          => $t->getId(),
            'reference'   => $t->getReference(),
            'title'       => $t->getTitle(),
            'description' => $t->getDescription(),
            'status'      => $t->getStatus(),
            'priority'    => $t->getPriority(),
            'tag'         => $t->getTag(),
            'assignee'    => $t->getAssignee() ? [
                'id'       => $t->getAssignee()->getId(),
                'initials' => $t->getAssignee()->getInitials(),
                'color'    => $t->getAssignee()->getAvatarColor(),
                'fullName' => $t->getAssignee()->getFullName(),
            ] : null,
            'createdAt'   => $t->getCreatedAt()?->format('Y-m-d H:i'),
        ];
    }
}
