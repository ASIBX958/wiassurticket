<?php

namespace App\Repository;

use App\Entity\Ticket;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Ticket>
 */
class TicketRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Ticket::class);
    }

    public function findByProjectGrouped(int $projectId): array
    {
        $tickets = $this->createQueryBuilder('t')
            ->leftJoin('t.assignee', 'u')
            ->addSelect('u')
            ->where('t.project = :project')
            ->setParameter('project', $projectId)
            ->orderBy('t.createdAt', 'DESC')
            ->getQuery()
            ->getResult();

        $grouped = ['backlog' => [], 'todo' => [], 'done' => []];
        foreach ($tickets as $ticket) {
            $grouped[$ticket->getStatus()][] = $ticket;
        }
        return $grouped;
    }
}
